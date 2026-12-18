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

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function regularUser(string $phone = '+7 999 000-00-01'): User
    {
        $user = User::factory()->create([
            'role' => 'user',
            'name' => 'Анна Пользователь',
        ]);

        $user->client()->create([
            'full_name' => $user->name,
            'phone' => $phone,
            'tier' => 'standard',
        ]);

        return $user->load('client');
    }

    private function issueRental(User $admin, Client $client, CityBike $bike): Rental
    {
        $this->actingAs($admin)->post(route('rentals.store'), [
            'client_id' => $client->id,
            'bicycle_id' => $bike->id,
            'hours' => 2,
        ])->assertRedirect();

        return Rental::query()->latest('id')->firstOrFail();
    }

    public function test_regular_user_sees_catalog_and_own_history_without_admin_controls(): void
    {
        $user = $this->regularUser();
        $admin = $this->admin();
        $bike = CityBike::factory()->create();
        CityBike::factory()->create();
        $rental = $this->issueRental($admin, $user->client, $bike);

        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Мои аренды')
            ->assertSee('Арендовать велосипед')
            ->assertDontSee('Оформить аренду')
            ->assertDontSee('Добавить велосипед')
            ->assertDontSee('Клиенты')
            ->assertDontSee('Сроки аренд');

        $this->get(route('bicycles.index'))
            ->assertOk()
            ->assertSee('Арендовать')
            ->assertDontSee('Добавить велосипед')
            ->assertDontSee('Выдать')
            ->assertDontSee('Клиенты');

        $this->get(route('bicycles.show', $bike))
            ->assertOk()
            ->assertDontSee('Редактировать')
            ->assertDontSee('На обслуживание')
            ->assertDontSee('Удалить');

        $this->get(route('rentals.index'))
            ->assertOk()
            ->assertSee('Мои аренды')
            ->assertSee('Арендовать велосипед')
            ->assertSee('Отменить аренду')
            ->assertDontSee('Оформить аренду')
            ->assertDontSee('Вернуть');

        $this->get(route('rentals.show', $rental))
            ->assertOk()
            ->assertSee('Отменить аренду')
            ->assertDontSee('Вернуть велосипед');

        $this->get(route('rentals.create'))->assertOk();
    }

    public function test_regular_user_sees_only_own_rentals_and_no_clients(): void
    {
        $user = $this->regularUser();
        $admin = $this->admin();

        $ownBike = CityBike::factory()->create(['brand' => 'OwnBike']);
        $ownRental = $this->issueRental($admin, $user->client, $ownBike);

        $otherClient = Client::factory()->create([
            'full_name' => 'Чужой Клиент',
            'phone' => '+7 999 000-00-02',
        ]);
        $otherBike = CityBike::factory()->create(['brand' => 'OtherBike']);
        $otherRental = $this->issueRental($admin, $otherClient, $otherBike);

        $this->actingAs($user);

        $this->get(route('clients.index'))->assertForbidden();

        $this->get(route('rentals.index'))
            ->assertOk()
            ->assertSee('OwnBike')
            ->assertDontSee('OtherBike')
            ->assertDontSee('Чужой Клиент');

        $this->get(route('rentals.show', $ownRental))->assertOk();
        $this->get(route('rentals.show', $otherRental))->assertForbidden();

        $this->get(route('bicycles.show', $ownBike))
            ->assertOk()
            ->assertSee('Анна Пользователь');

        $this->get(route('bicycles.show', $otherBike))
            ->assertOk()
            ->assertDontSee('Чужой Клиент');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('OwnBike')
            ->assertDontSee('OtherBike');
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

        $this->get(route('clients.index'))->assertForbidden();
        $this->get(route('clients.create'))->assertForbidden();
        $this->get(route('clients.edit', $client))->assertForbidden();
        $this->post(route('clients.store'), [
            'full_name' => 'Новый клиент',
            'phone' => '+7 999 111-11-11',
            'tier' => 'standard',
        ])->assertForbidden();
        $this->put(route('clients.update', $client), [
            'full_name' => 'Изменённый клиент',
            'phone' => $client->phone,
            'tier' => 'standard',
        ])->assertForbidden();
        $this->post(route('clients.toggle-block', $client))->assertForbidden();
        $this->delete(route('clients.destroy', $client))->assertForbidden();

        $this->assertDatabaseCount('clients', 2);
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'blocked' => false]);
    }

    public function test_regular_user_can_cancel_own_rental(): void
    {
        $user = $this->regularUser();
        $admin = $this->admin();
        $bike = CityBike::factory()->create();
        $rental = $this->issueRental($admin, $user->client, $bike);

        $this->actingAs($user)
            ->post(route('rentals.return', $rental))
            ->assertRedirect(route('rentals.show', $rental));

        $this->assertFalse($rental->refresh()->isActive());
        $this->assertSame(BikeStatus::Available, $bike->refresh()->status);
    }

    public function test_regular_user_cannot_cancel_another_clients_rental(): void
    {
        $user = $this->regularUser();
        $admin = $this->admin();
        $otherClient = Client::factory()->create(['phone' => '+7 999 000-00-02']);
        $rental = $this->issueRental($admin, $otherClient, CityBike::factory()->create());

        $this->actingAs($user)->post(route('rentals.return', $rental))->assertForbidden();

        $this->assertTrue($rental->refresh()->isActive());
    }

    public function test_regular_user_cannot_view_rental_deadlines_tab(): void
    {
        $this->actingAs($this->regularUser())
            ->get(route('rentals.remaining'))
            ->assertForbidden();
    }

    public function test_regular_user_cannot_open_admin_section(): void
    {
        $this->actingAs($this->regularUser())
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }
}
