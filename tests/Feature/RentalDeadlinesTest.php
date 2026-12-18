<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BikeStatus;
use App\Models\CityBike;
use App\Models\Client;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalDeadlinesTest extends TestCase
{
    use RefreshDatabase;

    private function makeActiveRental(): Rental
    {
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create([
            'brand' => 'Trek',
            'model' => 'Marlin 5',
            'status' => BikeStatus::Rented,
        ]);

        return Rental::query()->create([
            'rentable_type' => $bike::class,
            'rentable_id' => $bike->id,
            'client_id' => $client->id,
            'started_at' => now(),
            'due_at' => now()->addHours(2)->addMinutes(30),
            'hourly_rate' => $bike->hourly_rate,
            'discount' => 0,
        ]);
    }

    public function test_admin_sees_remaining_time_for_all_active_rentals(): void
    {
        $this->travelTo(now()->startOfHour());
        $rental = $this->makeActiveRental();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('rentals.remaining'))
            ->assertOk()
            ->assertSee('Сроки аренд')
            ->assertSee('Trek Marlin 5')
            ->assertSee($rental->client->full_name)
            ->assertSee('2 ч 30 мин');
    }

    public function test_operator_sees_remaining_time_for_all_active_rentals(): void
    {
        $this->travelTo(now()->startOfHour());
        $rental = $this->makeActiveRental();
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($operator)
            ->get(route('rentals.remaining'))
            ->assertOk()
            ->assertSee('Trek Marlin 5')
            ->assertSee($rental->client->full_name)
            ->assertSee('2 ч 30 мин');
    }

    public function test_regular_user_cannot_open_remaining_time_page(): void
    {
        $this->travelTo(now()->startOfHour());
        $this->makeActiveRental();
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('rentals.remaining'))->assertForbidden();
    }

    public function test_remaining_time_page_shows_only_active_rentals(): void
    {
        $this->travelTo(now()->startOfHour());
        $this->makeActiveRental();

        $closedBike = CityBike::factory()->create(['brand' => 'ClosedBike', 'model' => 'Old']);
        $client = Client::factory()->create();
        Rental::query()->create([
            'rentable_type' => $closedBike::class,
            'rentable_id' => $closedBike->id,
            'client_id' => $client->id,
            'started_at' => now()->subDays(2),
            'due_at' => now()->subDays(2)->addHour(),
            'returned_at' => now()->subDays(2)->addHours(2),
            'hourly_rate' => $closedBike->hourly_rate,
            'discount' => 0,
        ]);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('rentals.remaining'))
            ->assertOk()
            ->assertSee('Trek Marlin 5')
            ->assertDontSee('ClosedBike');
    }
}
