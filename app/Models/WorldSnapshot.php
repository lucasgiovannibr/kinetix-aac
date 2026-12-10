<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Retrato de um mundo num instante: online e se o servidor de jogo respondia. Grave por App\Support\WorldHealth::record(). */
class WorldSnapshot extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['up' => 'boolean', 'online' => 'integer', 'taken_at' => 'datetime'];
    }
}
