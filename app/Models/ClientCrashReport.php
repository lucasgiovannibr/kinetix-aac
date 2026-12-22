<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Relatório de erro do client. O completo tem comentário, personagem e o detalhe técnico; o mínimo (o jogador
 * cancelou a janela) só tem versão, sistema e tipo do erro. O IP de quem enviou não é guardado.
 */
class ClientCrashReport extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['full' => 'boolean'];
    }

    /** Lê uma linha "chave: valor" dos dados mínimos. */
    public static function field(string $minimal, string $key): ?string
    {
        return preg_match('/^'.preg_quote($key, '/').':[ \t]*(.+)$/mi', $minimal, $found) ? trim($found[1]) : null;
    }

    /** Apaga os relatórios mais antigos que o prazo e devolve quantos saíram. */
    public static function prune(int $days): int
    {
        return static::where('created_at', '<', now()->subDays($days))->delete();
    }
}
