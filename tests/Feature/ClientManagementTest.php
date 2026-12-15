<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CityBike;
use App\Models\Client;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
    }

    private function actingAsUser(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']));
    }

    /** @return array<string, string> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Анна Смирнова',
            'phone' => '+7 999 123-45-67',
            'tier' => 'standard',
        ], $overrides);
    }

    public function test_clients_index_shows_clients(): void
    {
        $this->actingAsAdmin();
        Client::factory()->create(['full_name' => 'Иван Петров']);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Клиенты')
            ->assertSee('Иван Петров');
    }

    public function test_staff_can_create_client(): void
    {
        $this->actingAsAdmin();

        $this->post(route('clients.store'), $this->payload())
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', [
            'full_name' => 'Анна Смирнова',
            'phone' => '+7 999 123-45-67',
            'tier' => 'standard',
        ]);
    }

    public function test_duplicate_phone_fails_validation(): void
    {
        $this->actingAsAdmin();
        Client::factory()->create(['phone' => '+7 999 123-45-67']);

        $this->post(route('clients.store'), $this->payload())
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseCount('clients', 1);
    }

    public function test_short_phone_fails_validation(): void
    {
        $this->actingAsAdmin();

        $this->post(route('clients.store'), $this->payload(['phone' => '12345']))
            ->assertSessionHasErrors('phone');
    }

    public function test_staff_can_update_client(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();

        $this->put(route('clients.update', $client), $this->payload([
            'full_name' => 'Мария Орлова',
            'phone' => '+7 999 000-11-22',
            'tier' => 'vip',
        ]))->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'full_name' => 'Мария Орлова',
            'tier' => 'vip',
        ]);
    }

    public function test_staff_can_block_and_unblock_client(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();

        $this->post(route('clients.toggle-block', $client))->assertRedirect();
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'blocked' => true]);

        $this->post(route('clients.toggle-block', $client))->assertRedirect();
        $this->assertDatabaseHas('clients', ['id' => $client->id, 'blocked' => false]);
    }

    public function test_admin_can_delete_client_without_rentals(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();

        $this->delete(route('clients.destroy', $client))->assertRedirect(route('clients.index'));

        $this->assertDatabaseMissing('clients', ['id' => $client->id]);
    }

    public function test_regular_user_cannot_delete_client(): void
    {
        $this->actingAsUser();
        $client = Client::factory()->create();

        $this->delete(route('clients.destroy', $client))->assertForbidden();

        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }

    public function test_client_with_active_rental_cannot_be_deleted(): void
    {
        $this->actingAsAdmin();
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();

        Rental::query()->create([
            'rentable_type' => $bike::class,
            'rentable_id' => $bike->id,
            'client_id' => $client->id,
            'started_at' => now(),
            'due_at' => now()->addHours(2),
            'hourly_rate' => $bike->hourly_rate,
            'discount' => 0,
        ]);

        $this->from(route('clients.index'))
            ->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('clients', ['id' => $client->id]);
    }
}
