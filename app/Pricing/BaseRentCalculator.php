<?php

declare(strict_types=1);

namespace App\Pricing;

use App\Models\Rental;
use App\Support\RentalPrice;
use Carbon\CarbonInterface;

final class BaseRentCalculator implements PriceCalculatorInterface
{
    public function quote(Rental $rental, CarbonInterface $at): RentalPrice
    {
        $hours = $rental->billableHours($at);

        return RentalPrice::baseOnly($rental->rate()->multiply($hours));
    }
}
