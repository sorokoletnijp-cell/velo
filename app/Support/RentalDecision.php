<?php

declare(strict_types=1);

namespace App\Support;

/** Решение правила выдачи: разрешено ли и почему. */
final readonly class RentalDecision
{
    private function __construct(
        public bool $allowed,
        public string $reason = '',
    ) {
    }

    public static function allow(): self
    {
        return new self(true);
    }

    public static function deny(string $reason): self
    {
        return new self(false, $reason);
    }
}
