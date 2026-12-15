<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_money_multiplies_and_formats(): void
    {
        $money = Money::fromRubles(250);

        $this->assertSame('750 ₽', $money->multiply(3)->format());
        $this->assertSame('500 ₽', $money->add($money)->format());
    }

    public function test_money_keeps_kopecks_without_float_drift(): void
    {
        $money = Money::fromRubles(0.1)->multiply(3);

        $this->assertSame(0.3, $money->toRubles());
    }

    public function test_money_can_be_cast_to_string_and_invoked(): void
    {
        $money = Money::fromRubles(1234.5);

        $this->assertSame('1 234,50 ₽', (string) $money);
        $this->assertSame('1 234,50 ₽', $money());
    }

    public function test_money_rejects_negative_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::fromRubles(-1);
    }
}
