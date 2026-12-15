<?php

declare(strict_types=1);

namespace App\Support;

/** Итог расчёта аренды: база, скидка, пеня и сумма к оплате. */
final readonly class RentalPrice
{
    public function __construct(
        public Money $base,
        public Money $discount,
        public Money $lateFee,
        public Money $total,
    ) {
    }

    public static function baseOnly(Money $base): self
    {
        return new self($base, Money::zero(), Money::zero(), $base);
    }

    public function withDiscount(Money $discount): self
    {
        $total = $this->base->subtract($discount)->add($this->lateFee);

        return new self($this->base, $discount, $this->lateFee, $total);
    }

    public function withLateFee(Money $lateFee): self
    {
        return new self($this->base, $this->discount, $lateFee, $this->total->add($lateFee));
    }
}
