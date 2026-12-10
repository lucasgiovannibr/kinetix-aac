<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Datas como o site mostra: no fuso do servidor, em português, com formatos com nome (<x-date>).
 */
class DisplayDate
{
    /**
     * Formatos com nome aceitos por <x-date format="...">. Outro valor é usado como formato do PHP.
     *
     * @var array<string, string>
     */
    public const FORMATS = [
        'datetime' => 'd/m/Y H:i',
        'date' => 'd/m/Y',
        'day' => 'd/m',
        'time' => 'H:i',
        'long' => 'd \d\e M. \d\e Y',
        'long-time' => 'd \d\e M. \d\e Y, H:i',
        'month' => 'F \d\e Y',
    ];

    /**
     * Converte Carbon/DateTime, timestamp do jogo (int) ou texto de data em data no fuso do site.
     */
    public static function parse(mixed $value): ?CarbonInterface
    {
        if ($value === null || $value === '' || $value === 0 || $value === '0') {
            return null;
        }

        $date = match (true) {
            $value instanceof DateTimeInterface => Carbon::instance($value),
            is_int($value), is_string($value) && ctype_digit($value) => Carbon::createFromTimestamp((int) $value),
            default => Carbon::parse($value),
        };

        return $date->setTimezone(config('app.timezone'))->locale('pt_BR');
    }

    public static function format(CarbonInterface $date, string $format = 'datetime'): string
    {
        if ($format === 'relative') {
            return $date->diffForHumans();
        }

        return $date->translatedFormat(self::FORMATS[$format] ?? $format);
    }

    /**
     * Texto da dica ao passar o mouse: a data completa para "há 3 dias" e o "há 3 dias" para as demais.
     */
    public static function hint(CarbonInterface $date, string $format = 'datetime'): string
    {
        return $format === 'relative' ? self::format($date, 'long-time') : $date->diffForHumans();
    }

    /**
     * Tempo que falta até a data, curto: "3d 4h", "1h 56m", "12m 30s"; depois dela, o texto $ended.
     */
    public static function remaining(CarbonInterface $until, string $ended = 'Encerrado'): string
    {
        $s = $until->getTimestamp() - Carbon::now()->getTimestamp();
        if ($s <= 0) {
            return $ended;
        }
        $d = intdiv($s, 86400);
        $h = intdiv($s % 86400, 3600);
        $m = intdiv($s % 3600, 60);

        return match (true) {
            $d > 0 => "{$d}d {$h}h",
            $h > 0 => "{$h}h {$m}m",
            default => "{$m}m ".($s % 60).'s',
        };
    }
}
