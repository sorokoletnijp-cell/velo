<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CityBike;
use App\Models\Client;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function regularUser(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    private function makeRental(): Rental
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();

        $this->actingAs($admin)->post(route('rentals.store'), [
            'client_id' => $client->id,
            'bicycle_id' => $bike->id,
            'hours' => 2,
        ])->assertRedirect();

        return Rental::query()->firstOrFail();
    }

    public function test_regular_user_sees_read_only_pages_without_admin_controls(): void
    {
        $user = $this->regularUser();
        $client = Client::factory()->create();
        CityBike::factory()->create();
        $rental = $this->makeRental();

        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Режим просмотра')
            ->assertDontSee('Оформить аренду')
            ->assertDontSee('Добавить велосипед');

        $this->get(route('bicycles.index'))
            ->assertOk()
            ->assertDontSee('Добавить велосипед')
            ->assertDontSee('Выдать');

        $this->get(route('bicycles.show', $rental->rentable))
            ->assertOk()
            ->assertDontSee('Редактировать')
            ->assertDontSee('На обслуживание')
            ->assertDontSee('Удалить');

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee($client->full_name)
            ->assertDontSee('Добавить клиента')
            ->assertDontSee('Заблокировать')
            ->assertDontSee('Удалить');

        $this->get(route('rentals.index'))
            ->assertOk()
            ->assertDontSee('Оформить аренду')
            ->assertDontSee('Вернуть');

        $this->get(route('rentals.show', $rental))
            ->assertOk()
            ->assertDontSee('Вернуть велосипед');
    }

    public function test_regular_user_cannot_manage_bicycles(): void
    {
        $this->actingAs($this->regularUser());
        $bike = CityBike::factory()->create();

        $this->get(route('bicycles.create'))->assertForbidden();
        $this->get(route('bicycles.edit', $bike))->assertForbidden();
        $this->post(route('bicycles.store'), [
            'type' => 'city',
            'serial' => 'VLR-9999',
            'brand' => 'Stels',
            'model' => 'Test',
            'year' => 2024,
            'station' => 'Пункт',
            'hourly_rate' => 250,
            'speeds' => 21,
        ])->assertForbidden();
        $this->put(route('bicycles.update', $bike), [
            'type' => 'city',
            'serial' => $bike->serial,
            'brand' => 'Hack',
            'model' => 'Hack',
            'year' => 2024,
            'station' => 'Пункт',
            'hourly_rate' => 250,
            'speeds' => 21,
        ])->assertForbidden();
        $this->post(route('bicycles.toggle-maintenance', $bike))->assertForbidden();
        $this->delete(route('bicycles.destroy', $bike))->assertForbidden();

        $this->assertDatabaseCount('city_bikes', 1);
        $this->assertDatabaseHas('city_bikes', ['id' => $bike->id, 'brand' => $bike->brand]);
    }

    public function test_regular_user_cannot_manage_clients(): void
    {
        $this->actingAs($this->regularUser());
        $client = Client::factory()->create(['blocked' => false]);

        $this->get(route('clients.create'))->assertForbidden();
        $this->get(route('clients.edit', $client))->assertForbidden();
        $this->post(route('clients.store'), [
            'full_name' => 'Новый клиент',
            'phone' => '+7 999 000-00-00',
            'tier' => 'standard',
        ])->assertForbidden();
        $this->put(route('clients.update', $client), [
            'full_name' => 'Изменённый клиент',
            'phone' => $client->phone,
            'tier' => 'standard',
        ])->assertForbidden();
        $this->post(route('clients.toggle-block', $client))->assertForbidden();
        $this->delete(route('clients.destroy', $client))->assertForbidden();

        $this->assertDatabaseCount('clients', 1);
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'blocked' => false]);
    }

    public function test_regular_user_cannot_issue_or_return_rentals(): void
    {
        $user = $this->regularUser();
        $rental = $this->makeRental();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();

        $this->actingAs($user);

        $this->get(route('rentals.create'))->assertForbidden();
        $this->post(route('rentals.store'), [
            'client_id' => $client->id,
            'bicycle_id' => $bike->id,
            'hours' => 2,
        ])->assertForbidden();
        $this->post(route('rentals.return', $rental))->assertForbidden();

        $this->assertDatabaseCount('rentals', 1);
        $this->assertTrue($rental->refresh()->isActive());
    }

    public function test_regular_user_cannot_open_admin_section(): void
    {
        $this->actingAs($this->regularUser())
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }
}
