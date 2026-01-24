<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class Quotes
{
    // Stooq symbols
    private const NASDAQ = '^ndq';
    private const EURUSD = 'eurusd';
    private const GBPUSD = 'gbpusd';
    private const XAUUSD = 'xauusd';
    private const OIL    = 'cl.f';

    public static function example()
    {
        //example: https://stooq.com/q/l/?s=^ndq&e=json
        $uri = config('quotes.uri');
        // TODO
    }
}
