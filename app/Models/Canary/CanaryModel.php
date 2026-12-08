<?php

namespace App\Models\Canary;

use Illuminate\Database\Eloquent\Model;

/**
 * Base dos models das tabelas do Canary (banco do jogo).
 * O Canary gerencia o schema; o site apenas lê/escreve nas tabelas existentes.
 */
abstract class CanaryModel extends Model
{
    protected $connection = 'canary';

    public $timestamps = false;

    protected $guarded = [];
}
