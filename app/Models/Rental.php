<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RentalStatus;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Stringable;

class Rental extends Model implements Stringable
{
    use HasFactory;

    protected $fillable = ['rentable_type', 'rentable_id', 'client_id', 'started_at', 'due_at', 'returned_at', 'hourly_rate', 'discount', 'late_fee', 'total_cost'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'due_at' => 'immutable_datetime',
            'returned_at' => 'immutable_datetime',
            'hourly_rate' => 'decimal:2',
            'discount' => 'decimal:2',
            'late_fee' => 'decimal:2',
            'total_cost' => 'decimal:2',
        ];
    }

    public function rentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('returned_at');
    }

    public function scopeOverdue(Builder $query, ?CarbonInterface $at = null): Builder
    {
        return $query->whereNull('returned_at')->where('due_at', '<', $at ?? now());
    }

    public function isActive(): bool
    {
        return $this->returned_at === null;
    }

    public function isOverdue(?CarbonInterface $at = null): bool
    {
        return $this->isActive() && $this->due_at->lessThan($at ?? now());
    }

    /**
     * Секунды до возврата. Отрицательное значение — просрочка.
     */
    public function secondsLeft(?CarbonInterface $at = null): int
    {
        return $this->due_at->getTimestamp() - ($at ?? now())->getTimestamp();
    }

    /**
     * Округлённое количество часов до возврата (вверх), отрицательное — просрочка.
     */
    public function remainingHours(?CarbonInterface $at = null): int
    {
        return (int) ceil($this->secondsLeft($at) / 3600);
    }

    /**
     * Человекочитаемый остаток: «2 ч 30 мин», «45 мин» или «Просрочено на 1 ч 05 мин».
     */
    public function remainingLabel(?CarbonInterface $at = null): string
    {
        $seconds = $this->secondsLeft($at);

        if ($seconds < 0) {
            return 'Просрочено на '.$this->formatDuration(abs($seconds));
        }

        return $this->formatDuration($seconds);
    }

    private function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours > 0) {
            return sprintf('%d ч %02d мин', $hours, $minutes);
        }

        return sprintf('%d мин', $minutes);
    }

    public function status(?CarbonInterface $at = null): RentalStatus
    {
        if (! $this->isActive()) {
            return RentalStatus::Closed;
        }

        return $this->isOverdue($at) ? RentalStatus::Overdue : RentalStatus::Active;
    }

    public function billableHours(?CarbonInterface $at = null): int
    {
        $end = $this->returned_at ?? ($at ?? now());
        $seconds = max(0, $end->getTimestamp() - $this->started_at->getTimestamp());

        return max(1, (int) ceil($seconds / 3600));
    }

    public function lateHours(?CarbonInterface $at = null): int
    {
        $end = $this->returned_at ?? ($at ?? now());

        if ($end->lessThanOrEqualTo($this->due_at)) {
            return 0;
        }

        $seconds = $end->getTimestamp() - $this->due_at->getTimestamp();

        return max(1, (int) ceil($seconds / 3600));
    }

    public function rate(): Money
    {
        return Money::fromRubles($this->hourly_rate);
    }

    public function __toString(): string
    {
        return sprintf('Аренда #%d: %s — %s', $this->id, $this->rentable?->title() ?? '—', $this->client?->full_name ?? '—');
    }
}
