<?php

declare(strict_types=1);

namespace Tests\Feature;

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

        $this->updateRole($operator, $user, 'operator')
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame('operator', $user->refresh()->role);

        $this->updateRole($operator, $user, 'user')->assertRedirect();
        $this->assertSame('user', $user->refresh()->role);
    }

    public function test_operator_cannot_assign_admin_role(): void
    {
        $operator = $this->operator();
        $user = $this->regularUser();

        $this->updateRole($operator, $user, 'admin')->assertForbidden();

        $this->assertSame('user', $user->refresh()->role);
    }

    public function test_operator_cannot_change_admin_or_own_role(): void
    {
        $operator = $this->operator();
        $admin = $this->admin();

        $this->updateRole($operator, $admin, 'user')->assertForbidden();
        $this->updateRole($operator, $operator, 'admin')->assertForbidden();

        $this->assertSame('admin', $admin->refresh()->role);
        $this->assertSame('operator', $operator->refresh()->role);
    }

    public function test_operator_can_demote_another_operator(): void
    {
        $operator = $this->operator();
        $anotherOperator = User::factory()->create(['role' => 'operator']);

        $this->updateRole($operator, $anotherOperator, 'user')->assertRedirect();

        $this->assertSame('user', $anotherOperator->refresh()->role);
    }

    public function test_admin_can_assign_and_demote_any_role_for_other_users(): void
    {
        $admin = $this->admin();
        $user = $this->regularUser();

        $this->updateRole($admin, $user, 'operator')->assertRedirect();
        $this->assertSame('operator', $user->refresh()->role);

        $this->updateRole($admin, $user, 'admin')->assertRedirect();
        $this->assertSame('admin', $user->refresh()->role);

        $this->updateRole($admin, $user, 'user')->assertRedirect();
        $this->assertSame('user', $user->refresh()->role);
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

        $this->updateRole($user, $target, 'operator')->assertForbidden();

        $this->assertSame('user', $target->refresh()->role);
    }

    public function test_invalid_role_is_rejected(): void
    {
        $admin = $this->admin();
        $user = $this->regularUser();

        $this->updateRole($admin, $user, 'superadmin')->assertSessionHasErrors('role');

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
}
