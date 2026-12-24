<?php

namespace App\Support;

final class BrandTheme
{
    /** Brand gold from IBF logo */
    public const GOLD = '#D4AF37';

    public const INK = '#1A1A1A';

    /**
     * Filament-compatible primary shade scale based on logo gold.
     *
     * @return array<int|string, string>
     */
    public static function primary(): array
    {
        return [
            50 => '#fbf8eb',
            100 => '#f5edc8',
            200 => '#ebda90',
            300 => '#e0c458',
            400 => '#d4af37',
            500 => '#c9a227',
            600 => '#ad841c',
            700 => '#8a641a',
            800 => '#73501c',
            900 => '#63431d',
            950 => '#39230d',
        ];
    }
}
