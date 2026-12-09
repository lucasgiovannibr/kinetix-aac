<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Conquistas exibidas na página pública do personagem (como no tibia.com): o dono escolhe até 5 entre as
 * conquistas obtidas por qualquer personagem da conta (kv "player.<id>.achievements.unlocked.<nome>").
 */
class DisplayedAchievements
{
    /**
     * Nomes das conquistas obtidas por algum personagem da conta.
     *
     * @return array<string, true>
     */
    public static function unlockedByAccount(int $accountId): array
    {
        $unlocked = [];
        foreach (DB::connection('canary')->table('players')->where('account_id', $accountId)->pluck('id') as $playerId) {
            foreach (array_keys(CanaryKv::scope("player.{$playerId}.achievements.unlocked")) as $name) {
                $unlocked[(string) $name] = true;
            }
        }

        return $unlocked;
    }

    /**
     * Todas as conquistas do servidor por grau (1 a 4), em ordem de nome, marcando as que a conta já tem.
     *
     * @return array<int, list<array{name: string, description: string, secret: bool, unlocked: bool}>>
     */
    public static function groups(int $accountId): array
    {
        $unlocked = self::unlockedByAccount($accountId);
        $groups = [];
        foreach (CanaryData::achievements() as $name => $info) {
            $groups[$info['grade']][] = [
                'name' => $name, 'description' => $info['description'], 'secret' => $info['secret'], 'unlocked' => isset($unlocked[$name]),
            ];
        }
        ksort($groups);
        foreach ($groups as &$list) {
            usort($list, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        }

        return $groups;
    }

    /**
     * As conquistas escolhidas que a conta ainda tem, na ordem escolhida, com grau e descrição.
     *
     * @param  list<string>  $chosen
     * @return list<array{name: string, grade: int, description: string}>
     */
    public static function shown(array $chosen, int $accountId): array
    {
        if ($chosen === []) {
            return [];
        }
        $catalog = CanaryData::achievements();
        $unlocked = self::unlockedByAccount($accountId);
        $out = [];
        foreach ($chosen as $name) {
            if (isset($unlocked[$name])) {
                $info = $catalog[$name] ?? ['grade' => 1, 'description' => ''];
                $out[] = ['name' => $name, 'grade' => (int) $info['grade'], 'description' => (string) $info['description']];
            }
        }

        return $out;
    }
}
