<?php

namespace App\Support;

/** Duração curta para tela: 95 → "1 h 35 min"; 2000 → "1 d 9 h". */
class DisplayDuration
{
    public static function minutes(int $minutes): string
    {
        return match (true) {
            $minutes < 60 => "{$minutes} min",
            $minutes < 1440 => intdiv($minutes, 60).' h'.($minutes % 60 ? ' '.($minutes % 60).' min' : ''),
            default => intdiv($minutes, 1440).' d'.(intdiv($minutes % 1440, 60) ? ' '.intdiv($minutes % 1440, 60).' h' : ''),
        };
    }
}
