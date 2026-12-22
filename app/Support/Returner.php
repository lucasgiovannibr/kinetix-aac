<?php

namespace App\Support;

use App\Models\Canary\Player;

/**
 * Campos `isreturner` e `returnernotification` da sessão do login do client 15.40 (janela "Welcome back!",
 * ReturnerRewardNotificationDialog.qml). O prêmio que o texto promete é dado pelo
 * servidor de jogo no primeiro login (returner.lua do datapack), com o mesmo prazo de `ot.client.returner_inactive_days`.
 * ASSUMED(15.40): 180 dias; o prazo oficial não é publicado, e 6 meses vem de uma resposta de fansite (TibiaQA, 2023).
 */
class Returner
{
    /** @return array{isreturner: bool, returnernotification: bool} */
    public static function forAccount(int $accountId, ?int $lastLogin = null): array
    {
        $days = config('ot.client.returner_inactive_days');
        if ($days === null || (int) $days <= 0) {
            return ['isreturner' => false, 'returnernotification' => false];
        }

        // Último login no jogo de qualquer personagem da conta (o Canary não guarda o da conta). Conta sem nenhum
        // login ainda é nova, não "returner".
        $lastLogin ??= (int) Player::where('account_id', $accountId)->max('lastlogin');
        $returner = $lastLogin > 0 && time() - $lastLogin >= (int) $days * 86400;

        return ['isreturner' => $returner, 'returnernotification' => $returner];
    }
}
