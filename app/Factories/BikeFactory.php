<?php

declare(strict_types=1);

namespace App\Factories;

use App\Enums\BikeStatus;
use App\Models\Bicycle;
use App\Models\CityBike;
use App\Models\EBike;
use App\Models\MountainBike;
use Illuminate\Support\Arr;
use InvalidArgumentException;

/** Фабрика: строка type превращается в конкретный класс велосипеда. */
final class BikeFactory
{
    /** @var array<string, class-string<Bicycle>> */
    public const TYPES = [
        'city' => CityBike::class,
        'mountain' => MountainBike::class,
        'e_bike' => EBike::class,
    ];

    /** @return array<string, string> */
    public static function typeLabels(): array
    {
        return [
            'city' => 'Городской',
            'mountain' => 'Горный',
            'e_bike' => 'Электро',
        ];
    }

    public static function make(string $type): Bicycle
    {
        $class = self::TYPES[$type] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException("Неизвестный тип велосипеда: {$type}");
        }

        return new $class();
    }

    /** @param array<string, mixed> $data */
    public static function create(array $data): Bicycle
    {
        $type = (string) ($data['type'] ?? 'city');
        $bike = self::make($type);
        $payload = self::payload($type, $data);
        $payload['status'] ??= BikeStatus::Available;
        $bike->fill($payload);
        $bike->save();

        return $bike->refresh();
    }

    /** @param array<string, mixed> $data */
    public static function update(Bicycle $bike, array $data): Bicycle
    {
        $bike->fill(self::payload($bike->typeCode(), $data));
        $bike->save();

        return $bike->refresh();
    }

    /** @param array<string, mixed> $data */
    public static function payload(string $type, array $data): array
    {
        $common = Arr::only($data, [
            'serial', 'brand', 'model', 'year', 'station', 'hourly_rate', 'status', 'photo_path',
        ]);

        $extra = match ($type) {
            'city' => Arr::only($data, ['speeds', 'has_basket']),
            'mountain' => Arr::only($data, ['suspension', 'wheel_size']),
            'e_bike' => Arr::only($data, ['battery_level', 'range_km']),
            default => throw new InvalidArgumentException("Неизвестный тип велосипеда: {$type}"),
        };

        return array_merge($common, $extra);
    }
}
