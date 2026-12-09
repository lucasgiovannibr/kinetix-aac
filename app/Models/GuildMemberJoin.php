<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Quando o personagem entrou na guilda atual (o Canary não guarda essa data). */
class GuildMemberJoin extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['joined_at' => 'datetime'];
    }
}
