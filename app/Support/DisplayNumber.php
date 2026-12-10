<?php

namespace App\Support;

/**
 * Números como o site mostra: no formato brasileiro (1.234.567) ou curto (1,2 mi) — <x-number>, <x-gold>.
 */
class DisplayNumber
{
    /**
     * "1.234.567" (ou "12,5" com casas decimais). Vazio vira 0.
     */
    public static function format(mixed $value, int $decimals = 0): string
    {
        return number_format((float) $value, $decimals, ',', '.');
    }

    /**
     * Curto para números grandes: "950", "12,3 mil", "1,2 mi", "3 bi".
     */
    public static function compact(mixed $value): string
    {
        $number = (float) $value;
        $abs = abs($number);

        foreach ([1_000_000_000 => 'bi', 1_000_000 => 'mi', 1_000 => 'mil'] as $size => $suffix) {
            if ($abs >= $size) {
                $short = floor($number / $size * 10) / 10;

                return rtrim(rtrim(number_format($short, 1, ',', '.'), '0'), ',').' '.$suffix;
            }
        }

        return self::format($number);
    }
}
