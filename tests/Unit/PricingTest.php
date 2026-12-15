<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Rental;
use App\Pricing\BaseRentCalculator;
use App\Pricing\DiscountDecorator;
use App\Pricing\LateFeeDecorator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PricingTest extends TestCase
{
    private function calculator(): LateFeeDecorator
    {
        return new LateFeeDecorator(new DiscountDecorator(new BaseRentCalculator()));
    }

    private function makeRental(CarbonImmutable $startedAt, float $discount = 0.0): Rental
    {
        return new Rental([
            'started_at' => $startedAt,
            'due_at' => $startedAt->addHours(2),
            'hourly_rate' => 250,
            'discount' => $discount,
        ]);
    }

    public function test_billable_time_rounds_up_to_full_hours(): void
    {
        $startedAt = CarbonImmutable::parse('2026-05-18 10:00:00');
        $rental = $this->makeRental($startedAt);

        $price = $this->calculator()->quote($rental, $startedAt->addMinutes(90));

        $this->assertSame(2, $rental->billableHours($startedAt->addMinutes(90)));
        $this->assertSame(500.0, $price->total->toRubles());
    }

    public function test_minimum_rental_is_one_hour(): void
    {
        $startedAt = CarbonImmutable::parse('2026-05-18 10:00:00');
        $rental = $this->makeRental($startedAt);

        $price = $this->calculator()->quote($rental, $startedAt);

        $this->assertSame(1, $rental->billableHours($startedAt));
        $this->assertSame(250.0, $price->total->toRubles());
    }

    public function test_vip_discount_applies_to_base_only(): void
    {
        $startedAt = CarbonImmutable::parse('2026-05-18 10:00:00');
        $rental = $this->makeRental($startedAt, 0.10);

        $price = $this->calculator()->quote($rental, $startedAt->addHours(5));

        $this->assertSame(1250.0, $price->base->toRubles());
        $this->assertSame(125.0, $price->discount->toRubles());
        $this->assertSame(1125.0, $price->lateFee->toRubles());
        $this->assertSame(2250.0, $price->total->toRubles());
    }

    public function test_late_rental_gets_penalty_for_each_started_hour(): void
    {
        $startedAt = CarbonImmutable::parse('2026-05-18 10:00:00');
        $rental = $this->makeRental($startedAt);

        $price = $this->calculator()->quote($rental, $startedAt->addHours(5));

        $this->assertSame(3, $rental->lateHours($startedAt->addHours(5)));
        $this->assertSame(3 * 250 * 1.5, $price->lateFee->toRubles());
        $this->assertSame(1250.0 + 1125.0, $price->total->toRubles());
    }

    public function test_closed_rental_uses_return_time_instead_of_now(): void
    {
        $startedAt = CarbonImmutable::parse('2026-05-18 10:00:00');
        $rental = $this->makeRental($startedAt);
        $rental->returned_at = $startedAt->addHours(1);

        $price = $this->calculator()->quote($rental, $startedAt->addHours(10));

        $this->assertSame(0, $rental->lateHours($startedAt->addHours(10)));
        $this->assertSame(250.0, $price->total->toRubles());
    }
}
