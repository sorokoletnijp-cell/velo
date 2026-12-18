<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BikeStatus;
use App\Models\CityBike;
use App\Models\Client;
use App\Models\EBike;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RentalFlowTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsUser(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']));
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function issue(Client $client, CityBike $bike, int $hours = 2): TestResponse
    {
        return $this->post(route('rentals.store'), [
            'client_id' => $client->id,
            'bicycle_id' => $bike->id,
            'hours' => $hours,
        ]);
    }

    public function test_rental_can_be_issued(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();

        $this->issue($client, $bike, 2)->assertRedirect();

        $this->assertDatabaseCount('rentals', 1);
        $this->assertSame(BikeStatus::Rented, $bike->refresh()->status);

        $rental = Rental::query()->firstOrFail();
        $this->assertSame($client->id, $rental->client_id);
        $this->assertTrue($rental->isActive());
        $this->assertTrue($rental->due_at->equalTo($rental->started_at->addHours(2)));
    }

    public function test_issued_bike_cannot_be_issued_twice(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $anotherClient = Client::factory()->create();
        $bike = CityBike::factory()->create();

        $this->issue($client, $bike);
        $this->issue($anotherClient, $bike)->assertSessionHas('error');

        $this->assertDatabaseCount('rentals', 1);
    }

    public function test_standard_client_limit_is_two_rentals(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bikes = CityBike::factory()->count(3)->create();

        $this->issue($client, $bikes[0]);
        $this->issue($client, $bikes[1]);
        $this->issue($client, $bikes[2])->assertSessionHas('error');

        $this->assertDatabaseCount('rentals', 2);
    }

    public function test_vip_client_gets_discount(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->vip()->create();
        $bike = CityBike::factory()->create();

        $this->issue($client, $bike);

        $rental = Rental::query()->firstOrFail();
        $this->assertEqualsWithDelta(0.10, (float) $rental->discount, 0.0001);
    }

    public function test_blocked_client_cannot_rent(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->blocked()->create();
        $bike = CityBike::factory()->create();

        $this->issue($client, $bike)->assertSessionHas('error');

        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_low_battery_ebike_cannot_be_rented(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = EBike::factory()->create(['battery_level' => 12]);

        $this->post(route('rentals.store'), [
            'client_id' => $client->id,
            'bicycle_id' => $bike->id,
            'hours' => 1,
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_bike_on_maintenance_cannot_be_rented(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create(['status' => BikeStatus::Maintenance]);

        $this->issue($client, $bike)->assertSessionHas('error');

        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_return_closes_rental_and_frees_bike(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();
        $this->issue($client, $bike, 1);

        $rental = Rental::query()->firstOrFail();
        $this->travel(30)->minutes();

        $this->post(route('rentals.return', $rental))->assertRedirect(route('rentals.show', $rental));

        $rental->refresh();
        $this->assertFalse($rental->isActive());
        $this->assertEquals(250.0, (float) $rental->total_cost);
        $this->assertSame(BikeStatus::Available, $bike->refresh()->status);
    }

    public function test_overdue_return_charges_penalty(): void
    {
        $this->travelTo(now()->startOfHour());
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();
        $this->issue($client, $bike, 2);

        $rental = Rental::query()->firstOrFail();
        $this->travel(5)->hours();

        $this->post(route('rentals.return', $rental))->assertRedirect();

        $rental->refresh();
        $this->assertEquals(1125.0, (float) $rental->late_fee);
        $this->assertEquals(2375.0, (float) $rental->total_cost);
    }

    public function test_rental_cannot_be_returned_twice(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();
        $this->issue($client, $bike, 1);

        $rental = Rental::query()->firstOrFail();
        $this->post(route('rentals.return', $rental));
        $this->post(route('rentals.return', $rental))->assertSessionHas('error');

        $this->assertDatabaseCount('rentals', 1);
    }

    public function test_invalid_rental_hours_fail_validation(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();

        $this->post(route('rentals.store'), [
            'client_id' => $client->id,
            'bicycle_id' => $bike->id,
            'hours' => 0,
        ])->assertSessionHasErrors('hours');

        $this->post(route('rentals.store'), [
            'client_id' => $client->id,
            'bicycle_id' => $bike->id,
            'hours' => 169,
        ])->assertSessionHasErrors('hours');

        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_rentals_index_and_show_pages_render(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();
        $this->issue($client, $bike);

        $rental = Rental::query()->firstOrFail();

        $this->get(route('rentals.index'))->assertOk()->assertSee('Аренды');
        $this->get(route('rentals.show', $rental))->assertOk()->assertSee('Аренда #'.$rental->id);
    }

    public function test_create_rental_page_renders(): void
    {
        $this->actingAsAdmin();
        Client::factory()->create();
        CityBike::factory()->create();

        $this->get(route('rentals.create'))->assertOk()->assertSee('Оформление аренды');
    }

    public function test_dashboard_renders_for_authenticated_user(): void
    {
        $this->actingAsUser();

        $this->get(route('dashboard'))->assertOk()->assertSee('Обзор проката');
    }
}
