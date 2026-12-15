<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_guest_sees_login_page(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Вход в систему');
    }

    public function test_user_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'employee@example.com',
            'password' => 'secret',
        ]);

        $response = $this->post('/login', [
            'email' => 'employee@example.com',
            'password' => 'secret',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'employee@example.com',
            'password' => 'secret',
        ]);

        $response = $this->from(route('login'))->post('/login', [
            'email' => 'employee@example.com',
            'password' => 'wrong',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_guest_cannot_see_catalogue(): void
    {
        $this->get(route('bicycles.index'))->assertRedirect(route('login'));
    }
}
