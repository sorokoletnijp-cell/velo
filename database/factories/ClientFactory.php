<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ClientTier;
use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Client> */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        return [
            'full_name' => $this->faker->randomElement([
                'Анна Смирнова', 'Пётр Ковалёв', 'Ирина Логинова', 'Олег Дрозд',
                'Мария Орлова', 'Дмитрий Савельев', 'Елена Крылова',
            ]),
            'phone' => '+7 999 '.$this->faker->unique()->numerify('###-##-##'),
            'tier' => ClientTier::Standard,
            'blocked' => false,
        ];
    }

    public function vip(): static
    {
        return $this->state(fn (): array => ['tier' => ClientTier::Vip]);
    }

    public function blocked(): static
    {
        return $this->state(fn (): array => ['blocked' => true]);
    }
}
