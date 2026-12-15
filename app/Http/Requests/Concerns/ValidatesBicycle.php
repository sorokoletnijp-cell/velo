<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Models\Bicycle;
use App\Models\MountainBike;
use App\Rules\UniqueBikeSerial;
use Illuminate\Validation\Rule;

/** Общие правила формы велосипеда для создания и редактирования. */
trait ValidatesBicycle
{
    /** @return array<string, array<int, mixed>> */
    protected function commonRules(?Bicycle $ignore = null): array
    {
        return [
            'serial' => ['required', 'string', 'min:4', 'max:50', new UniqueBikeSerial($ignore)],
            'brand' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:120'],
            'year' => ['required', 'integer', 'between:1990,2026'],
            'station' => ['required', 'string', 'max:120'],
            'hourly_rate' => ['required', 'numeric', 'min:100', 'max:100000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    protected function typeRules(string $type): array
    {
        return match ($type) {
            'city' => [
                'speeds' => ['required', 'integer', 'between:1,24'],
                'has_basket' => ['nullable', 'boolean'],
            ],
            'mountain' => [
                'suspension' => ['required', 'string', Rule::in(array_keys(MountainBike::SUSPENSIONS))],
                'wheel_size' => ['required', 'numeric', Rule::in(['26', '27.5', '29'])],
            ],
            'e_bike' => [
                'battery_level' => ['required', 'integer', 'between:0,100'],
                'range_km' => ['required', 'integer', 'between:10,300'],
            ],
            default => [],
        };
    }

    /** @return array<string, string> */
    protected function bikeMessages(): array
    {
        return [
            'required' => 'Поле «:attribute» обязательно для заполнения.',
            'string' => 'Поле «:attribute» должно быть строкой.',
            'integer' => 'Поле «:attribute» должно быть целым числом.',
            'numeric' => 'Поле «:attribute» должно быть числом.',
            'min' => 'Поле «:attribute» слишком короткое или слишком маленькое (минимум :min).',
            'max' => 'Поле «:attribute» слишком длинное или слишком большое (максимум :max).',
            'between' => 'Поле «:attribute» должно быть в диапазоне :min…:max.',
            'in' => 'Поле «:attribute» содержит недопустимое значение.',
            'image' => 'Файл в поле «:attribute» должен быть изображением.',
            'mimes' => 'Допустимые форматы изображения: jpg, jpeg, png, webp.',
            'photo.max' => 'Размер изображения не должен превышать 2 МБ.',
            'serial.min' => 'Серийный номер должен содержать не меньше 4 символов.',
        ];
    }

    /** @return array<string, string> */
    protected function bikeAttributes(): array
    {
        return [
            'serial' => 'Серийный номер',
            'brand' => 'Марка',
            'model' => 'Модель',
            'year' => 'Год выпуска',
            'station' => 'Пункт проката',
            'hourly_rate' => 'Ставка, ₽/час',
            'type' => 'Тип',
            'speeds' => 'Число скоростей',
            'has_basket' => 'Корзина',
            'suspension' => 'Подвеска',
            'wheel_size' => 'Диаметр колеса',
            'battery_level' => 'Заряд батареи',
            'range_km' => 'Запас хода',
            'photo' => 'Фотография',
        ];
    }
}
