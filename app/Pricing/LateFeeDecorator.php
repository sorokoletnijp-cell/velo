<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Models\Rental;
use App\Support\RentalPrice;
use Carbon\CarbonInterface;

final class LateFeeDecorator implements PriceCalculatorInterface
{
    public const LATE_MULTIPLIER = 1.5;

    public function __construct(private readonly PriceCalculatorInterface $inner)
    {
    }

    public function quote(Rental $rental, CarbonInterface $at): RentalPrice
    {
        $price = $this->inner->quote($rental, $at);
        $lateHours = $rental->lateHours($at);

        if ($lateHours === 0) {
            return $price;
        }

        $lateFee = $rental->rate()->multiply($lateHours * self::LATE_MULTIPLIER);

        return $price->withLateFee($lateFee);
    }
}
