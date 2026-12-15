<?php

declare(strict_types=1);

namespace App\Models;

class MountainBike extends Bicycle
{
    protected $fillable = ['serial', 'brand', 'model', 'year', 'station', 'hourly_rate', 'status', 'photo_path', 'suspension', 'wheel_size'];

    protected $table = 'mountain_bikes';

    public const SUSPENSIONS = [
        'rigid' => 'жёсткая вилка',
        'hardtail' => 'хардтейл',
        'full' => 'двухподвес',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'wheel_size' => 'float',
        ]);
    }

    public function typeCode(): string
    {
        return 'mountain';
    }

    public function typeLabel(): string
    {
        return 'Горный';
    }

    public function suspensionLabel(): string
    {
        return self::SUSPENSIONS[$this->suspension] ?? $this->suspension;
    }

    /** @return array<int, array{label: string, value: string}> */
    protected function typeSpecs(): array
    {
        return [
            ['label' => 'Подвеска', 'value' => $this->suspensionLabel()],
            ['label' => 'Колёса', 'value' => rtrim(rtrim(number_format((float) $this->wheel_size, 1, ',', ''), '0'), ',').'″'],
        ];
    }
}
