<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @var array<int, string> */
    public const ROLES = ['operator', 'admin', 'user'];

    /**
     * Роли, которые можно назначить через интерфейс.
     * Роль operator назначается только через сидер/консоль.
     *
     * @var array<int, string>
     */
    public const ASSIGNABLE_ROLES = ['admin', 'user'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function client(): HasOne
    {
        return $this->hasOne(Client::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    public static function roleLabelFor(string $role): string
    {
        return match ($role) {
            'admin' => 'Администратор',
            'operator' => 'Оператор',
            default => 'Пользователь',
        };
    }

    public function roleLabel(): string
    {
        return self::roleLabelFor($this->role);
    }
}
