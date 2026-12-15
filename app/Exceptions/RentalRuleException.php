<?php

declare(strict_types=1);

namespace App\Exceptions;

/** Правило предметной области запрещает операцию (занятый велосипед, лимит, блокировка). */
final class RentalRuleException extends RentalException
{
}
