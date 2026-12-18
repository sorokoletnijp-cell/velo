<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CityBike;
use App\Models\Client;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function operator(): User
    {
        return User::factory()->create(['role' => 'operator']);
    }

    private function regularUser(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    private function updateRole(User $actor, User $target, string $role)
    {
        return $this->actingAs($actor)->patch(route('admin.users.role.update', $target), ['role' => $role]);
    }

    public function test_operator_can_open_users_page_and_change_regular_user_roles(): void
    {
        $operator = $this->operator();
        $user = $this->regularUser();

        $this->actingAs($operator)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Пользователи');

        $this->updateRole($operator, $user, 'admin')
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('admin', $user->refresh()->role);

        $this->updateRole($operator, $user, 'user')->assertRedirect();
        $this->assertSame('user', $user->refresh()->role);
    }

    public function test_operator_can_change_admin_role(): void
    {
        $operator = $this->operator();
        $admin = $this->admin();

        $this->updateRole($operator, $admin, 'user')->assertRedirect();

        $this->assertSame('user', $admin->refresh()->role);
    }

    public function test_operator_cannot_assign_operator_role(): void
    {
        $operator = $this->operator();
        $user = $this->regularUser();

        $this->updateRole($operator, $user, 'operator')->assertForbidden();

        $this->assertSame('user', $user->refresh()->role);
    }

    public function test_operator_can_change_another_operator_role_but_not_to_operator(): void
    {
        $operator = $this->operator();
        $anotherOperator = User::factory()->create(['role' => 'operator']);

        $this->updateRole($operator, $anotherOperator, 'admin')->assertRedirect();
        $this->assertSame('admin', $anotherOperator->refresh()->role);

        $this->updateRole($operator, $anotherOperator, 'operator')->assertForbidden();
        $this->assertSame('admin', $anotherOperator->refresh()->role);
    }

    public function test_operator_cannot_change_own_role(): void
    {
        $operator = $this->operator();

        $this->updateRole($operator, $operator, 'admin')->assertForbidden();
        $this->updateRole($operator, $operator, 'user')->assertForbidden();

        $this->assertSame('operator', $operator->refresh()->role);
    }

    public function test_admin_can_change_regular_user_roles_but_cannot_assign_operator(): void
    {
        $admin = $this->admin();
        $user = $this->regularUser();

        $this->updateRole($admin, $user, 'admin')->assertRedirect();
        $this->assertSame('admin', $user->refresh()->role);

        $this->updateRole($admin, $user, 'user')->assertRedirect();
        $this->assertSame('user', $user->refresh()->role);

        $this->updateRole($admin, $user, 'operator')->assertForbidden();
        $this->assertSame('user', $user->refresh()->role);
    }

    public function test_admin_cannot_change_operator_role(): void
    {
        $admin = $this->admin();
        $operator = $this->operator();

        $this->updateRole($admin, $operator, 'user')->assertForbidden();

        $this->assertSame('operator', $operator->refresh()->role);
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $admin = $this->admin();

        $this->updateRole($admin, $admin, 'user')->assertForbidden();

        $this->assertSame('admin', $admin->refresh()->role);
    }

    public function test_regular_user_cannot_change_roles(): void
    {
        $user = $this->regularUser();
        $target = $this->regularUser();

        $this->updateRole($user, $target, 'admin')->assertForbidden();

        $this->assertSame('user', $target->refresh()->role);
    }

    public function test_invalid_role_is_rejected(): void
    {
        $operator = $this->operator();
        $user = $this->regularUser();

        $this->updateRole($operator, $user, 'superadmin')->assertSessionHasErrors('role');

        $this->assertSame('user', $user->refresh()->role);
    }

    public function test_operator_is_not_a_business_admin(): void
    {
        $operator = $this->operator();

        $this->actingAs($operator)->get(route('clients.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('bicycles.create'))->assertForbidden();
        $this->actingAs($operator)->get(route('rentals.create'))->assertForbidden();
    }

    public function test_role_labels(): void
    {
        $this->assertSame('Администратор', User::roleLabelFor('admin'));
        $this->assertSame('Оператор', User::roleLabelFor('operator'));
        $this->assertSame('Пользователь', User::roleLabelFor('user'));
    }

    public function test_operator_cannot_cancel_rentals(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $operator = User::factory()->create(['role' => 'operator']);
        $client = Client::factory()->create();
        $bike = CityBike::factory()->create();

        $this->actingAs($admin)->post(route('rentals.store'), [
            'client_id' => $client->id,
            'bicycle_id' => $bike->id,
            'hours' => 2,
        ])->assertRedirect();

        $rental = Rental::query()->firstOrFail();

        $this->actingAs($operator)->post(route('rentals.return', $rental))->assertForbidden();
        $this->assertTrue($rental->refresh()->isActive());
    }
}
