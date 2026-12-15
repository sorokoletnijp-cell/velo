<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@velorent.test'],
            [
                'name' => 'Ольга Кузнецова',
                'password' => 'password',
                'role' => 'admin',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'operator@velorent.test'],
            [
                'name' => 'Мария Оператор',
                'password' => 'password',
                'role' => 'operator',
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'user@velorent.test'],
            [
                'name' => 'Анна Смирнова',
                'password' => 'password',
                'role' => 'user',
                'email_verified_at' => now(),
            ],
        );
    }
}
