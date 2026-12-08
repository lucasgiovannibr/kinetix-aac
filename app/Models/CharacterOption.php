<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Opções de exibição de um personagem que o Canary não guarda: oculto e principal (como no tibia.com).
 * Tabela do site (`character_options`), mostrada pelo client na lista "Select Character".
 */
class CharacterOption extends Model
{
    protected $primaryKey = 'player_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['player_id', 'account_id', 'hidden', 'main'];

    protected $casts = ['hidden' => 'boolean', 'main' => 'boolean'];
}
