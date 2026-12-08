<?php

namespace App\Models\Canary;

class PlayerOnline extends CanaryModel
{
    protected $table = 'players_online';

    protected $primaryKey = 'player_id';

    public $incrementing = false;
}
