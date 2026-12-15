<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BikeStatus;
use App\Models\EBike;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EBike> */
class EBikeFactory extends Factory
{
    protected $model = EBike::class;

    public function definition(): array
    {
        return [
            'serial' => 'EBK-'.$this->faker->unique()->numerify('####'),
            'brand' => $this->faker->randomElement(['Aventon', 'Shulz', 'Eltreco']),
            'model' => $this->faker->randomElement(['Level.2', 'E-Goa', 'City']),
            'year' => $this->faker->numberBetween(2022, 2025),
            'station' => 'Пункт «Парк Победы»',
            'hourly_rate' => 650,
            'status' => BikeStatus::Available,
            'photo_path' => null,
            'battery_level' => 85,
            'range_km' => 60,
        ];
    }
}
