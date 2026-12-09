<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Opções de exibição de um personagem que o Canary não guarda: oculto, principal, conta oculta e conquistas exibidas (como no tibia.com).
 * Tabela do site (`character_options`), mostrada pelo client na lista "Select Character".
 */
class CharacterOption extends Model
{
    protected $primaryKey = 'player_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['player_id', 'account_id', 'hidden', 'main', 'hide_account', 'displayed_achievements'];

    protected $casts = ['hidden' => 'boolean', 'main' => 'boolean', 'hide_account' => 'boolean', 'displayed_achievements' => 'array'];

    /** Máximo de conquistas exibidas por personagem. */
    public const MAX_DISPLAYED_ACHIEVEMENTS = 5;

    /** Torna o personagem o principal da conta (sempre há exatamente um): desmarca o anterior. */
    public static function makeMain(int $accountId, int $playerId): void
    {
        static::where('account_id', $accountId)->where('player_id', '!=', $playerId)->update(['main' => false]);
        static::updateOrCreate(['player_id' => $playerId], ['account_id' => $accountId, 'main' => true]);
    }

    /**
     * Garante um principal entre os personagens da conta: sem nenhum (conta nova ou principal excluído), vira o primeiro da lista.
     *
     * @param  list<int>  $playerIds  personagens ativos da conta, na ordem da lista
     */
    public static function ensureMain(int $accountId, array $playerIds): void
    {
        if ($playerIds && ! static::whereIn('player_id', $playerIds)->where('main', true)->exists()) {
            static::makeMain($accountId, $playerIds[0]);
        }
    }
}
