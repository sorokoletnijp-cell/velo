<?php

declare(strict_types=1);

namespace App\Exceptions;

/** Велосипед нельзя выдать: он занят, на обслуживании или разряжен. */
final class BikeUnavailableException extends RentalException
{
}
