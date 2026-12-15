<?php

declare(strict_types=1);

namespace App\Support;

final class RussianPlural
{
    public static function hours(int $count): string
    {
        $mod10 = $count % 10;
        $mod100 = $count % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            return 'час';
        }

        if ($mod10 >= 2 && $mod10 <= 4 && ($mod100 < 12 || $mod100 > 14)) {
            return 'часа';
        }

        return 'часов';
    }
}
