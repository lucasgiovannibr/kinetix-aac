<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Conta GOD e personagens de exemplo, iguais aos do final do schema.sql do Canary.
 *
 * SOMENTE PARA DESENVOLVIMENTO: a conta `god` usa a senha `god` (SHA1 conhecido).
 * Não rode em produção sem trocar a senha logo em seguida.
 *
 *   php artisan db:seed --class=CanarySampleSeeder
 */
class CanarySampleSeeder extends Seeder
{
    public function run(): void
    {
        $db = DB::connection('canary');

        $db->table('accounts')->insertOrIgnore([
            'id' => 1, 'name' => 'god', 'email' => '@god', 'type' => 6,
            'password' => sha1('god'), 'creation' => time(),
        ]);

        $base = [
            'group_id' => 1, 'account_id' => 1, 'conditions' => '', 'sex' => 1,
            'lookbody' => 113, 'lookfeet' => 115, 'lookhead' => 95, 'looklegs' => 39, 'looktype' => 129,
            'level' => 8, 'health' => 185, 'healthmax' => 185, 'experience' => 4200,
            'maglevel' => 0, 'mana' => 90, 'manamax' => 90, 'manaspent' => 0, 'town_id' => 8, 'cap' => 470,
        ];

        $players = [
            ['id' => 1, 'name' => 'Rook Sample', 'vocation' => 0, 'level' => 2, 'health' => 155, 'healthmax' => 155,
                'experience' => 100, 'maglevel' => 2, 'mana' => 60, 'manamax' => 60, 'manaspent' => 5936,
                'town_id' => 1, 'cap' => 410, 'skill_club' => 12, 'skill_club_tries' => 155,
                'skill_sword' => 12, 'skill_sword_tries' => 155, 'skill_axe' => 12, 'skill_axe_tries' => 155,
                'skill_dist' => 12, 'skill_dist_tries' => 93],
            ['id' => 2, 'name' => 'Sorcerer Sample', 'vocation' => 1],
            ['id' => 3, 'name' => 'Druid Sample', 'vocation' => 2],
            ['id' => 4, 'name' => 'Paladin Sample', 'vocation' => 3],
            ['id' => 5, 'name' => 'Knight Sample', 'vocation' => 4],
            ['id' => 6, 'name' => 'Monk Sample', 'vocation' => 9],
            ['id' => 7, 'name' => 'GOD', 'vocation' => 0, 'group_id' => 6, 'looktype' => 75, 'level' => 2,
                'health' => 155, 'healthmax' => 155, 'experience' => 100, 'mana' => 60, 'manamax' => 60, 'cap' => 410],
        ];

        foreach ($players as $player) {
            if (! $db->table('players')->where('id', $player['id'])->exists()) {
                $db->table('players')->insert($player + $base);
            }
        }
    }
}
