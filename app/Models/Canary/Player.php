<?php

namespace App\Models\Canary;

class Player extends CanaryModel
{
    protected $table = 'players';

    public function getVocationNameAttribute(): string
    {
        return config('ot.vocations')[$this->vocation] ?? 'Desconhecida';
    }
}
