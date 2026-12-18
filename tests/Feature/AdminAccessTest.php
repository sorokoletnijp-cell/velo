<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_receive_regular_user_role_by_default(): void
    {
        $user = User::factory()->create();

        $this->assertSame('user', $user->role);
        $this->assertFalse($user->isAdmin());
        $this->assertSame('Пользователь', $user->roleLabel());
    }

    public function test_admin_can_open_users_management_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Пользователи')
            ->assertSee('Администратор');
    }

    public function test_regular_user_cannot_open_users_management_page(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_regular_user_can_open_catalogue_and_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('bicycles.index'))->assertOk();
    }

    public function test_guest_cannot_open_admin_page(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_seeded_admin_and_user_can_log_in(): void
    {
        $this->seed();

        $this->assertSame('admin', User::query()->where('email', 'admin@velorent.test')->value('role'));
        $this->assertSame('operator', User::query()->where('email', 'operator@velorent.test')->value('role'));
        $this->assertSame('user', User::query()->where('email', 'user@velorent.test')->value('role'));

        $this->post('/login', ['email' => 'admin@velorent.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->post('/logout');

        $this->post('/login', ['email' => 'user@velorent.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'user@velorent.test')->firstOrFail();
        $this->assertNotNull($user->client);

        $this->post('/logout');
        $this->post('/login', ['email' => 'operator@velorent.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $operator = User::query()->where('email', 'operator@velorent.test')->firstOrFail();
        $this->assertTrue($operator->isOperator());
    }
}
