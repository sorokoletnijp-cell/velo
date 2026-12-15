<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Models\Rental;
use App\Support\RentalPrice;
use Carbon\CarbonInterface;

final class DiscountDecorator implements PriceCalculatorInterface
{
    public function __construct(private readonly PriceCalculatorInterface $inner)
    {
    }

    public function quote(Rental $rental, CarbonInterface $at): RentalPrice
    {
        $price = $this->inner->quote($rental, $at);
        $rate = (float) $rental->discount;

        if ($rate <= 0.0) {
            return $price;
        }

        return $price->withDiscount($price->base->multiply($rate));
    }
}
