<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BikeStatus;
use App\Models\MountainBike;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MountainBike> */
class MountainBikeFactory extends Factory
{
    protected $model = MountainBike::class;

    public function definition(): array
    {
        return [
            'serial' => 'MTB-'.$this->faker->unique()->numerify('####'),
            'brand' => $this->faker->randomElement(['Trek', 'Merida', 'Scott', 'GT']),
            'model' => $this->faker->randomElement(['Marlin 5', 'Big Nine 100', 'Aspect 970', 'Zaskar']),
            'year' => $this->faker->numberBetween(2019, 2025),
            'station' => 'Пункт «Набережная»',
            'hourly_rate' => 400,
            'status' => BikeStatus::Available,
            'photo_path' => null,
            'suspension' => 'hardtail',
            'wheel_size' => 29,
        ];
    }
}
