<?php

namespace App\Http\Controllers;

use App\Support\CanaryWorld;
use App\Support\ServerInfo;

/** Páginas informativas da Biblioteca: Info do Servidor, VIP, Guia e Download. */
class InfoPageController extends Controller
{
    public function serverInfo()
    {
        $c = ServerInfo::config();
        $num = fn (string $key, $default = null) => isset($c[$key]) && is_numeric($c[$key]) ? $c[$key] + 0 : $default;

        return view('pages.serverinfo', [
            'configured' => $c !== [],
            'saveTime' => isset($c['globalServerSaveTime']) ? substr((string) $c['globalServerSaveTime'], 0, 5) : null,
            'worldType' => CanaryWorld::pvpTypeName(),
            'protectionLevel' => $num('protectionLevel'),
            'lowLevelBonus' => $num('lowLevelBonusExp', 0),
            'useStages' => (bool) ($c['rateUseStages'] ?? false),
            'stages' => ServerInfo::stages(),
            'rates' => array_filter([
                'Experiência' => $num('rateExp'), 'Skill' => $num('rateSkill'), 'Magic Level' => $num('rateMagic'),
                'Loot' => $num('rateLoot'), 'Spawn' => $num('rateSpawn'),
            ], fn ($v) => $v !== null),
            'house' => [
                'level' => $num('houseBuyLevel'),
                'period' => ['daily' => 'Diário', 'weekly' => 'Semanal', 'monthly' => 'Mensal', 'yearly' => 'Anual'][$c['houseRentPeriod'] ?? ''] ?? null,
                'inactivity' => $num('houseLoseAfterInactivity'),
                'byAccount' => $c['houseOwnedByAccount'] ?? null,
            ],
            'stamina' => [
                'enabled' => (bool) ($c['staminaSystem'] ?? true),
                'pz' => (bool) ($c['staminaPz'] ?? false),
                'trainer' => (bool) ($c['staminaTrainer'] ?? false),
                'orangeDelay' => $num('staminaOrangeDelay', 1),
                'greenDelay' => $num('staminaGreenDelay', 5),
                'pzGain' => $num('staminaPzGain', 1),
                'trainerDelay' => $num('staminaTrainerDelay', 5),
                'trainerGain' => $num('staminaTrainerGain', 1),
            ],
            'frags' => [
                'fragHours' => ($f = $num('timeToDecreaseFrags')) ? round($f / 3600000, 1) : null,
                'red' => $num('redSkullDuration'),
                'black' => $num('blackSkullDuration'),
                'day' => $num('dayKillsToRedSkull'),
                'week' => $num('weekKillsToRedSkull'),
                'month' => $num('monthKillsToRedSkull'),
            ],
            'skulls' => CanaryWorld::pvpType() !== 1,
        ]);
    }

    public function vip(\Illuminate\Http\Request $request)
    {
        $rules = \App\Support\Loyalty::rules();
        $account = $request->user();

        return view('pages.vip', [
            'rules' => $rules,
            'mine' => $account ? \App\Support\Loyalty::status(\App\Support\Loyalty::points($account, $rules), $rules) : null,
        ]);
    }

    public function guide()
    {
        return view('pages.guide');
    }

    public function download()
    {
        return view('pages.download');
    }
}
