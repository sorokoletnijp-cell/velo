<?php

declare(strict_types=1);

namespace App\Models;

class CityBike extends Bicycle
{
    protected $fillable = ['serial', 'brand', 'model', 'year', 'station', 'hourly_rate', 'status', 'photo_path', 'speeds', 'has_basket'];

    protected $table = 'city_bikes';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'speeds' => 'integer',
            'has_basket' => 'boolean',
        ]);
    }

    public function typeCode(): string
    {
        return 'city';
    }

    public function typeLabel(): string
    {
        return 'Городской';
    }

    /** @return array<int, array{label: string, value: string}> */
    protected function typeSpecs(): array
    {
        return [
            ['label' => 'Скорости', 'value' => (string) $this->speeds],
            ['label' => 'Корзина', 'value' => $this->has_basket ? 'есть' : 'нет'],
        ];
    }
}
