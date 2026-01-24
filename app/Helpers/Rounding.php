<?php

namespace App\Helpers;

class Rounding
{
    public const ROUNDING_THOUSANDS = 'thousands';
    public const ROUNDING_HUNDREDS = 'hundreds';
    public const ROUNDING_TWENTY = 'twenty';
    public const ROUNDING_TENS = 'tens';
    public const ROUNDING_UNIT = 'unit';

    public static function values(): array
    {
        return [
            self::ROUNDING_UNIT,
            self::ROUNDING_TENS,
            self::ROUNDING_TWENTY,
            self::ROUNDING_HUNDREDS,
            self::ROUNDING_THOUSANDS,
        ];
    }

    // TODO   
}
