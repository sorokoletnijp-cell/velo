<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClientTier;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stringable;

class Client extends Model implements Stringable
{
    use HasFactory;

    protected $fillable = ['user_id', 'full_name', 'phone', 'tier', 'blocked'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tier' => ClientTier::class,
            'blocked' => 'boolean',
        ];
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function activeRentals(): HasMany
    {
        return $this->rentals()->whereNull('returned_at');
    }

    public function tierLabel(): string
    {
        return $this->tier->label();
    }

    public function isBlocked(): bool
    {
        return $this->blocked;
    }

    public function __toString(): string
    {
        return $this->full_name;
    }
}
