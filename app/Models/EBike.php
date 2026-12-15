<?php

declare(strict_types=1);

namespace App\Models;

class EBike extends Bicycle
{
    public const MIN_BATTERY_PERCENT = 20;

    protected $fillable = ['serial', 'brand', 'model', 'year', 'station', 'hourly_rate', 'status', 'photo_path', 'battery_level', 'range_km'];

    protected $table = 'ebikes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'battery_level' => 'integer',
            'range_km' => 'integer',
        ]);
    }

    public function typeCode(): string
    {
        return 'e_bike';
    }

    public function typeLabel(): string
    {
        return 'Электро';
    }

    protected function technicalUnavailableReason(): ?string
    {
        if ($this->battery_level < self::MIN_BATTERY_PERCENT) {
            return sprintf(
                'Заряд батареи %d%% ниже %d%% — велосипед нужно поставить на зарядку',
                $this->battery_level,
                self::MIN_BATTERY_PERCENT,
            );
        }

        return null;
    }

    /** @return array<int, array{label: string, value: string}> */
    protected function typeSpecs(): array
    {
        return [
            ['label' => 'Заряд батареи', 'value' => $this->battery_level.'%'],
            ['label' => 'Запас хода', 'value' => $this->range_km.' км'],
        ];
    }
}
