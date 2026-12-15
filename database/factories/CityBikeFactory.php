<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BikeStatus;
use App\Models\CityBike;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CityBike> */
class CityBikeFactory extends Factory
{
    protected $model = CityBike::class;

    public function definition(): array
    {
        return [
            'serial' => 'VLR-'.$this->faker->unique()->numerify('####'),
            'brand' => $this->faker->randomElement(['Stels', 'Forward', 'GT', 'Aist']),
            'model' => $this->faker->randomElement(['Navigator 700', 'Apache 27.5', 'Aggressor Comp', 'Altair']),
            'year' => $this->faker->numberBetween(2019, 2025),
            'station' => 'Пункт «Парк Победы»',
            'hourly_rate' => 250,
            'status' => BikeStatus::Available,
            'photo_path' => null,
            'speeds' => 7,
            'has_basket' => true,
        ];
    }
}
