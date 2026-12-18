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

class SelfRentalTest extends TestCase
{
    use RefreshDatabase;

    private function userWithClient(string $phone = '+7 999 000-00-01'): User
    {
        $user = User::factory()->create(['role' => 'user', 'name' => 'Анна Пользователь']);
        $user->client()->create([
            'full_name' => $user->name,
            'phone' => $phone,
            'tier' => 'standard',
        ]);

        return $user->load('client');
    }

    public function test_regular_user_can_open_self_rental_form(): void
    {
        $user = $this->userWithClient();
        $bike = CityBike::factory()->create();

        $this->actingAs($user)
            ->get(route('rentals.create', ['bicycle_id' => $bike->id]))
            ->assertOk()
            ->assertSee('Аренда велосипеда')
            ->assertSee($user->name)
            ->assertSee('Клиент определяется по вашему профилю автоматически');
    }

    public function test_regular_user_can_rent_a_bike_for_themselves(): void
    {
        $user = $this->userWithClient();
        $bike = CityBike::factory()->create();

        $response = $this->actingAs($user)->post(route('rentals.store'), [
            'bicycle_id' => $bike->id,
            'hours' => 2,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rentals', [
            'client_id' => $user->client->id,
            'rentable_id' => $bike->id,
            'rentable_type' => $bike::class,
        ]);
        $this->assertSame(BikeStatus::Rented, $bike->refresh()->status);
    }

    public function test_regular_user_cannot_rent_for_another_client(): void
    {
        $user = $this->userWithClient();
        $anotherClient = Client::factory()->create(['phone' => '+7 999 000-00-02']);
        $bike = CityBike::factory()->create();

        $this->actingAs($user)->post(route('rentals.store'), [
            'client_id' => $anotherClient->id,
            'bicycle_id' => $bike->id,
            'hours' => 1,
        ])->assertRedirect();

        $rental = Rental::query()->firstOrFail();
        $this->assertSame($user->client->id, $rental->client_id);
        $this->assertDatabaseMissing('rentals', ['client_id' => $anotherClient->id]);
    }

    public function test_user_without_client_profile_cannot_rent(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $bike = CityBike::factory()->create();

        $this->actingAs($user)->get(route('rentals.create'))->assertForbidden();
        $this->actingAs($user)->post(route('rentals.store'), [
            'bicycle_id' => $bike->id,
            'hours' => 1,
        ])->assertForbidden();

        $this->assertDatabaseCount('rentals', 0);
    }

    public function test_operator_without_client_profile_cannot_rent(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $bike = CityBike::factory()->create();

        $this->actingAs($operator)->get(route('rentals.create'))->assertForbidden();
        $this->actingAs($operator)->post(route('rentals.store'), [
            'bicycle_id' => $bike->id,
            'hours' => 1,
        ])->assertForbidden();

        $this->assertDatabaseCount('rentals', 0);
    }
}
