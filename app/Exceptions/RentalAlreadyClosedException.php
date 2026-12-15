<?php

declare(strict_types=1);

namespace App\Exceptions;

/** Попытка вернуть уже закрытую аренду. */
final class RentalAlreadyClosedException extends RentalException
{
}
