<?php

declare(strict_types=1);

namespace App\Rules;

use App\Factories\BikeFactory;
use App\Models\Bicycle;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Серийный номер уникален across всех трёх таблиц типов велосипедов. */
final class UniqueBikeSerial implements ValidationRule
{
    public function __construct(private readonly ?Bicycle $ignore = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        foreach (BikeFactory::TYPES as $class) {
            $query = $class::query()->where('serial', $value);

            if ($this->ignore instanceof $class) {
                $query->whereKeyNot($this->ignore->getKey());
            }

            if ($query->exists()) {
                $fail('Велосипед с таким серийным номером уже есть в каталоге.');

                return;
            }
        }
    }
}
