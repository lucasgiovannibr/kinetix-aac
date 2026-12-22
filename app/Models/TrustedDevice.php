<?php

namespace App\Models;

use App\Models\Canary\CanaryModel;

/**
 * Aparelho confiável do login do client ("Trusted Device" da verificação em duas etapas, 15.40).
 * Tabela do Canary `account_trusted_devices` (migração 67 do servidor); só o SHA-256 do token fica guardado.
 *
 * @property int $id
 * @property int $account_id
 * @property string $token_hash
 * @property int $created_at
 * @property int $expires_at
 * @property int $last_used_at
 */
class TrustedDevice extends CanaryModel
{
    protected $table = 'account_trusted_devices';

    protected $casts = [
        'account_id' => 'integer',
        'created_at' => 'integer',
        'expires_at' => 'integer',
        'last_used_at' => 'integer',
    ];
}
