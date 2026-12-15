<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use Stringable;

/**
 * Денежный объект-значение. Хранит сумму в копейках, поэтому
 * арифметика не накапливает ошибки округления.
 */
final class Money implements Stringable
{
    private function __construct(private readonly int $minor)
    {
    }

    public static function fromRubles(int|float|string $rubles): self
    {
        $value = (float) $rubles;

        if ($value < 0) {
            throw new InvalidArgumentException('Сумма не может быть отрицательной.');
        }

        return new self((int) round($value * 100));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(self $other): self
    {
        return new self($this->minor + $other->minor);
    }

    public function subtract(self $other): self
    {
        return new self(max(0, $this->minor - $other->minor));
    }

    public function multiply(int|float $factor): self
    {
        return new self((int) round($this->minor * $factor));
    }

    public function toRubles(): float
    {
        return $this->minor / 100;
    }

    public function isZero(): bool
    {
        return $this->minor === 0;
    }

    public function format(): string
    {
        $decimals = $this->minor % 100 === 0 ? 0 : 2;

        return number_format($this->minor / 100, $decimals, ',', ' ').' ₽';
    }

    public function __toString(): string
    {
        return $this->format();
    }

    public function __invoke(): string
    {
        return $this->format();
    }

    /** @return array<string, float> */
    public function __debugInfo(): array
    {
        return ['rubles' => $this->toRubles()];
    }
}
