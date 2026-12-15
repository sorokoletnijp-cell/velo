<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BikeStatus;
use App\Models\Concerns\HasAvailability;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;
use Stringable;

/**
 * Абстрактная модель велосипеда (Template Method + наследование).
 * Конкретные типы хранятся в собственных таблицах и наследуют общие правила.
 */
abstract class Bicycle extends Model implements Stringable
{
    use HasAvailability, HasFactory;

    protected $fillable = ['serial', 'brand', 'model', 'year', 'station', 'hourly_rate', 'status', 'photo_path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'hourly_rate' => 'decimal:2',
            'status' => BikeStatus::class,
        ];
    }

    abstract public function typeCode(): string;

    abstract public function typeLabel(): string;

    /** @return array<int, array{label: string, value: string}> */
    abstract protected function typeSpecs(): array;

    public function rentals(): MorphMany
    {
        return $this->morphMany(Rental::class, 'rentable');
    }

    public function activeRentals(): MorphMany
    {
        return $this->rentals()->whereNull('returned_at');
    }

    public function rate(): Money
    {
        return Money::fromRubles($this->hourly_rate);
    }

    public function title(): string
    {
        return trim($this->brand.' '.$this->model);
    }

    public function describe(): string
    {
        return sprintf(
            '%s %s %s, %d (%s) — %s/час',
            $this->typeLabel(),
            $this->brand,
            $this->model,
            $this->year,
            $this->station,
            $this->rate()->format(),
        );
    }

    /** @return array<int, array{label: string, value: string}> */
    public function specs(): array
    {
        return array_merge([
            ['label' => 'Серийный номер', 'value' => $this->serial],
            ['label' => 'Год выпуска', 'value' => (string) $this->year],
            ['label' => 'Пункт проката', 'value' => $this->station],
        ], $this->typeSpecs());
    }

    public function availabilityLabel(): string
    {
        if ($this->status === BikeStatus::Available && ! $this->isAvailable()) {
            return 'Недоступен';
        }

        return $this->status->label();
    }

    public function availabilityClass(): string
    {
        if ($this->status === BikeStatus::Available && ! $this->isAvailable()) {
            return 'unavailable';
        }

        return $this->status->value;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path
            ? Storage::disk('bikes')->url($this->photo_path)
            : null;
    }

    public function __toString(): string
    {
        return $this->describe();
    }
}
