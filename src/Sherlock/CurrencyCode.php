<?php

declare(strict_types=1);

namespace ContaoIsotopeSherlockBundle\Sherlock;

/**
 * ISO 4217 numeric codes of the currencies accepted by Sherlock's.
 */
final class CurrencyCode
{
    private const CODES = [
        'EUR' => '978',
        'USD' => '840',
        'CHF' => '756',
        'GBP' => '826',
        'CAD' => '124',
        'JPY' => '392',
        'MXN' => '484',
        'TRY' => '949',
        'AUD' => '036',
        'NZD' => '554',
        'NOK' => '578',
        'BRL' => '986',
        'ARS' => '032',
        'KHR' => '116',
        'TWD' => '901',
        'SEK' => '752',
        'DKK' => '208',
        'KRW' => '410',
        'SGD' => '702',
        'XPF' => '953',
        'XOF' => '952',
    ];

    public static function numeric(string $alpha): string|null
    {
        return self::CODES[strtoupper($alpha)] ?? null;
    }
}
