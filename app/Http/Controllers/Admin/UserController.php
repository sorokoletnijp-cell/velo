<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update-role', $user);

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        $role = (string) $validated['role'];

        Gate::authorize('assign-role', $role);

        if ($user->role === $role) {
            return back()->with('success', 'Роль пользователя не изменилась.');
        }

        $user->update(['role' => $role]);

        return back()->with('success', 'Роль пользователя обновлена: '.$user->roleLabel().'.');
    }
}
