<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Models\Rental;
use App\Support\RentalPrice;
use Carbon\CarbonInterface;

/** Стратегия расчёта стоимости аренды. Реализации оборачивают друг друга (Decorator). */
interface PriceCalculatorInterface
{
    public function quote(Rental $rental, CarbonInterface $at): RentalPrice;
}
