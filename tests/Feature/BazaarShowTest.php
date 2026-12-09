<?php

namespace Tests\Feature;

use App\Models\Canary\Account;
use App\Support\CanaryKv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BazaarShowTest extends TestCase
{
    use RefreshDatabase;

    private int $player;

    protected function setUp(): void
    {
        parent::setUp();
        // Sem a pasta do servidor: os nomes de outfits/itens não vêm dos XMLs da máquina.
        config(['ot.client.canary_config' => '']);
    }

    private function auction(): int
    {
        $seller = Account::create(['name' => 'seller', 'email' => 'seller@example.com', 'password' => sha1('x'), 'creation' => time()]);
        $db = DB::connection('canary');
        $this->player = $db->table('players')->insertGetId([
            'name' => 'Knight For Sale', 'account_id' => $seller->id, 'level' => 150, 'vocation' => 8, 'sex' => 1, 'deletion' => 0, 'conditions' => '',
            'healthmax' => 2000, 'blessings2' => 1, 'blessings3' => 2,
        ]);
        $db->table('player_stash')->insert(['player_id' => $this->player, 'item_id' => 3043, 'item_count' => 5]);
        $db->table('player_items')->insert(['player_id' => $this->player, 'pid' => 1, 'sid' => 101, 'itemtype' => 3031, 'count' => 40, 'attributes' => '']);
        // Montarias 1 e 3 (bits 0 e 2) e um outfit comprado com os dois addons.
        $db->table('player_storage')->insert([
            ['player_id' => $this->player, 'key' => 10_002_001, 'value' => 0b101],
            ['player_id' => $this->player, 'key' => 10_001_001, 'value' => (999 << 16) | 3],
        ]);
        // Charm Wound (id 0) tier 2: raceId uint16 + tier uint8.
        $db->table('player_charms')->insert(['player_id' => $this->player, 'charm_points' => 30, 'charms' => pack('vC', 12, 2).str_repeat("\0", 72)]);
        $db->table('player_hirelings')->insert(['player_id' => $this->player, 'name' => 'Bob', 'active' => 1, 'sex' => 1]);
        $db->table('kv_store')->insert(['key_name' => "player.{$this->player}.titles.unlocked.Legend of the Club", 'timestamp' => 0, 'value' => "\x10\x01"]);
        foreach (['general.bounty-points' => 114, 'bounty.daily-rerolls' => 9, 'upgrades.damage' => 11, 'upgrades.double-bestiary' => 60] as $key => $value) {
            $db->table('kv_store')->insert(['key_name' => "player.{$this->player}.task-board.{$key}", 'timestamp' => 0, 'value' => "\x10".chr($value)]);
        }

        return (int) $db->table('character_auctions')->insertGetId([
            'player_id' => $this->player, 'seller_account_id' => $seller->id, 'status' => 1, 'start_bid' => 100, 'current_bid' => 0,
            'fee' => 50, 'commission_percent' => 12, 'created_at' => time(), 'start_at' => time() - 3600, 'end_at' => time() + 7200,
        ]);
    }

    public function test_detail_page_shows_character_data_per_tab(): void
    {
        $id = $this->auction();

        $this->get(route('bazaar.show', $id))->assertOk()
            ->assertSee('Knight For Sale')->assertSee('Detalhes do Leilão')
            ->assertSee('2.000')->assertSee('2/8')                 // vida e bênçãos
            ->assertSee('Sword Fighting')->assertSee('Ouro')
            ->assertSee('50.040');                                  // 5 crystal + 40 gold
        // Só as bênçãos que o personagem tem, com a quantidade.
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'blessings']))->assertOk()
            ->assertSeeInOrder(['1 x', 'Wisdom of Solitude', '2 x', 'Spark of the Phoenix'])->assertDontSee('Twist of Fate');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'blessings', 'sort' => 'amount', 'dir' => 'desc']))
            ->assertSeeInOrder(['Spark of the Phoenix', 'Wisdom of Solitude']);
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'charms']))->assertOk()->assertSee('Wound');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'titles']))->assertOk()->assertSee('Legend of the Club');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'hirelings']))->assertOk()->assertSee('Bob');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'cosmetics']))->assertOk()->assertSee('Montarias: 2')->assertSee('Addons 1 e 2');
        // Dano nível 11 = 2,5 + 11 × 0,5; bestiário nível 60 = 40 + 5 × 0,2; nível 0 ainda dá 2,5%.
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'bounty']))->assertOk()
            ->assertSeeInOrder(['Pontos de Bounty:', '114', 'Tokens de Reroll:', '9'])
            ->assertSeeInOrder(['Dano Bônus Contra Criaturas de Tarefa', '11', '8,00%'])
            ->assertSeeInOrder(['Roubo de Vida de Criaturas de Tarefa', '0', '2,50%'])
            ->assertSeeInOrder(['Chance de Progresso Duplo no Bestiário', '60', '41,00%']);
    }

    public function test_unknown_auction_is_404_and_unknown_tab_falls_back(): void
    {
        $this->get(route('bazaar.show', 999))->assertNotFound();
        $this->get(route('bazaar.show', ['auction' => $this->auction(), 'tab' => 'nope']))->assertOk()->assertSee('Pontos de Vida');
    }

    public function test_achievements_tab_searches_and_paginates(): void
    {
        $id = $this->auction();
        foreach (range(1, 16) as $i) {
            DB::connection('canary')->table('kv_store')->insert(['key_name' => "player.{$this->player}.achievements.unlocked.Feat ".sprintf('%02d', $i), 'timestamp' => 0, 'value' => '']);
        }

        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'achievements']))->assertOk()
            ->assertSee('Total de conquistas:')->assertSee('Feat 15')->assertDontSee('Feat 16');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'achievements', 'page' => 2]))->assertOk()->assertSee('Feat 16');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'achievements', 'q' => 'feat 07']))->assertOk()
            ->assertSee('Feat 07')->assertDontSee('Feat 08');
    }

    public function test_quests_tab_reads_server_catalog_and_storages(): void
    {
        $root = sys_get_temp_dir().'/bazaar-quests-'.uniqid();
        mkdir("{$root}/data", 0777, true);
        mkdir("{$root}/data-otservbr-global/lib/core/quests/catalog", 0777, true);
        file_put_contents("{$root}/config.lua", '');
        file_put_contents("{$root}/data-otservbr-global/lib/core/storages.lua", "--[[ comentário = { ]]\nStorage = {\n\tQuest = {\n\t\tYalahar = {\n\t\t\tLine = 500, -- início\n\t\t\tM1 = 501,\n\t\t},\n\t},\n}\n");
        $quest = fn (string $name, string $start, array $missions) => "local quest = {\n\tname = \"{$name}\",\n\tstartStorageId = {$start},\n\tstartStorageValue = 1,\n\tmissions = {\n"
            .implode('', array_map(fn ($m) => "\t\t[1] = {\n\t\t\tname = \"M\",\n\t\t\tstorageId = {$m[0]},\n\t\t\tmissionId = 1,\n\t\t\tstartValue = 1,\n\t\t\tendValue = {$m[1]},\n\t\t},\n", $missions))
            ."\t},\n}\n\nreturn quest\n";
        file_put_contents("{$root}/data-otservbr-global/lib/core/quests/catalog/001_a.lua", $quest('In Service of Yalahar', 'Storage.Quest.Yalahar.Line', [['Storage.Quest.Yalahar.M1', 6]]));
        file_put_contents("{$root}/data-otservbr-global/lib/core/quests/catalog/002_b.lua", $quest('Paradise Lost', '700', [['701', 3]]));
        file_put_contents("{$root}/data-otservbr-global/lib/core/quests/catalog/003_c.lua", $quest('Soul War', '800', [['801', 2]]));
        config(['ot.client.canary_config' => "{$root}/config.lua"]);

        $id = $this->auction();
        DB::connection('canary')->table('player_storage')->insert([
            ['player_id' => $this->player, 'key' => 500, 'value' => 1], ['player_id' => $this->player, 'key' => 501, 'value' => 6],
            ['player_id' => $this->player, 'key' => 701, 'value' => 1],
        ]);

        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'quests']))->assertOk()
            ->assertSeeInOrder(['Concluída', 'In Service of Yalahar', 'Em andamento', 'Paradise Lost', 'Não iniciada', 'Soul War']);

        File::deleteDirectory($root);
    }

    public function test_bosstiary_tab_shows_kills_and_stage(): void
    {
        $root = sys_get_temp_dir().'/bazaar-bosses-'.uniqid();
        mkdir("{$root}/data-otservbr-global/monster/bosses", 0777, true);
        file_put_contents("{$root}/config.lua", '');
        $boss = fn (string $name, int $raceId, string $rarity) => "local mType = Game.createMonsterType(\"{$name}\")\nmonster.bosstiary = {\n\tbossRaceId = {$raceId},\n\tbossRace = RARITY_{$rarity},\n}\n";
        file_put_contents("{$root}/data-otservbr-global/monster/bosses/abyssador.lua", $boss('Abyssador', 1100, 'ARCHFOE'));
        file_put_contents("{$root}/data-otservbr-global/monster/bosses/ghazbaran.lua", $boss('Ghazbaran', 1200, 'NEMESIS'));
        file_put_contents("{$root}/data-otservbr-global/monster/bosses/orshabaal.lua", $boss('Orshabaal', 1300, 'NEMESIS'));
        config(['ot.client.canary_config' => "{$root}/config.lua"]);

        $id = $this->auction();
        DB::connection('canary')->table('player_storage')->insert([
            ['player_id' => $this->player, 'key' => 61305000 + 1100, 'value' => 20],
            ['player_id' => $this->player, 'key' => 61305000 + 1200, 'value' => 1],
        ]);

        // Archfoe: 5/20/60 mortes; Nemesis: 1/3/5. Orshabaal sem mortes não aparece.
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'bosstiary']))->assertOk()
            ->assertSee('Total de bosses: <strong class="text-ink">2</strong>', false)
            ->assertSeeInOrder(['2', '20 x', 'Abyssador', '1', '1 x', 'Ghazbaran'])
            ->assertDontSee('Orshabaal');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'bosstiary', 'sort' => 'name', 'dir' => 'desc']))
            ->assertSeeInOrder(['Ghazbaran', 'Abyssador']);
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'bosstiary', 'q' => 'ghaz']))
            ->assertSee('Ghazbaran')->assertDontSee('Abyssador');

        File::deleteDirectory($root);
    }

    public function test_mastery_tab_lists_and_searches_monsters(): void
    {
        $id = $this->auction();
        $blob = implode('', array_map(fn ($name) => pack('v', strlen($name)).$name, ['bony sea devil', 'bloated man-maggot']));
        DB::connection('canary')->table('players')->where('id', $this->player)->update(['animus_mastery' => $blob]);

        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'mastery']))->assertOk()
            ->assertSee('Mastery: <strong class="text-ink">2</strong>', false)
            ->assertSeeInOrder(['Bony Sea Devil', 'Bloated Man-Maggot']);
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'mastery', 'q' => 'maggot']))
            ->assertSee('Bloated Man-Maggot')->assertDontSee('Bony Sea Devil');
    }

    public function test_bestiary_tab_shows_kills_and_completed_count(): void
    {
        $root = sys_get_temp_dir().'/bazaar-bestiary-'.uniqid();
        mkdir("{$root}/data-otservbr-global/monster/vermin", 0777, true);
        file_put_contents("{$root}/config.lua", '');
        $monster = fn (string $name, int $raceId, int $toKill) => "local mType = Game.createMonsterType(\"{$name}\")\nmonster.raceId = {$raceId}\nmonster.Bestiary = {\n\tclass = \"Vermin\",\n\ttoKill = {$toKill},\n}\n";
        file_put_contents("{$root}/data-otservbr-global/monster/vermin/rat.lua", $monster('Rat', 21, 250));
        file_put_contents("{$root}/data-otservbr-global/monster/vermin/rotworm.lua", $monster('Rotworm', 26, 1000));
        file_put_contents("{$root}/data-otservbr-global/monster/vermin/cave_rat.lua", $monster('Cave Rat', 56, 500));
        config(['ot.client.canary_config' => "{$root}/config.lua"]);

        $id = $this->auction();
        DB::connection('canary')->table('player_storage')->insert([
            ['player_id' => $this->player, 'key' => 61305000 + 21, 'value' => 300],
            ['player_id' => $this->player, 'key' => 61305000 + 26, 'value' => 1492],
        ]);

        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'bestiary']))->assertOk()
            ->assertSee('Completo: <strong class="text-ink">2 / 3</strong>', false)
            ->assertSeeInOrder(['Rotworm', '1.492', 'Rat', '300'])
            ->assertDontSee('Cave Rat');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'bestiary', 'q' => 'rot']))
            ->assertSee('Rotworm')->assertDontSee('Rat');

        File::deleteDirectory($root);
    }

    public function test_titles_tab_lists_newest_first_with_show_all(): void
    {
        $id = $this->auction();
        $rows = [];
        foreach (range(1, 11) as $i) {
            $rows[] = ['key_name' => "player.{$this->player}.titles.unlocked.Title {$i}x", 'timestamp' => 0, 'value' => $this->kv(1_700_000_000 + $i)];
        }
        DB::connection('canary')->table('kv_store')->insert($rows);

        // 12 títulos (11 + o do leilão base, desbloqueado em 1); os mais recentes primeiro e 10 por padrão.
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'titles']))->assertOk()
            ->assertSeeInOrder(['Title 11x', 'Title 10x', 'Title 2x', '(2 mais entradas)', '[mostrar todos]'])
            ->assertDontSee('Legend of the Club');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'titles', 'all' => 1]))
            ->assertSeeInOrder(['Title 1x', 'Legend of the Club'])->assertDontSee('mais entradas');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'titles', 'sort' => 'name', 'dir' => 'asc']))
            ->assertSeeInOrder(['Legend of the Club', 'Title 10x', 'Title 11x']);
    }

    public function test_charms_tab_shows_cost_type_and_grade(): void
    {
        $root = sys_get_temp_dir().'/bazaar-charms-'.uniqid();
        mkdir("{$root}/data/scripts/systems", 0777, true);
        file_put_contents("{$root}/config.lua", '');
        file_put_contents("{$root}/data/scripts/systems/bestiary_charms.lua", "local charms = {\n\t[0] = {\n\t\tname = \"Wound\",\n\t\tpoints = { 240, 360, 1200 },\n\t},\n\t[1] = {\n\t\tname = \"Enflame\",\n\t\tpoints = { 400, 600, 2000 },\n\t},\n\t[14] = {\n\t\tname = \"Gut\",\n\t\tpoints = { 100, 150, 225 },\n\t},\n}\n");
        config(['ot.client.canary_config' => "{$root}/config.lua"]);

        $id = $this->auction();
        // Blob: 3 bytes por charm (raceId + grau). Wound grau 2, Enflame grau 3, Gut (índice 14) grau 1.
        $blob = str_repeat("\0", 75);
        $blob[2] = chr(2);
        $blob[5] = chr(3);
        $blob[14 * 3 + 2] = chr(1);
        DB::connection('canary')->table('player_charms')->where('player_id', $this->player)->update(['charms' => $blob]);

        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'charms']))->assertOk()
            ->assertSeeInOrder(['3.000', 'Major', 'Enflame', '3', '600', 'Major', 'Wound', '2', '100', 'Minor', 'Gut', '1']);
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'charms', 'sort' => 'cost', 'dir' => 'asc']))
            ->assertSeeInOrder(['Gut', 'Wound', 'Enflame']);

        File::deleteDirectory($root);
    }

    public function test_items_tab_separates_store_inbox(): void
    {
        $id = $this->auction();
        DB::connection('canary')->table('player_items')->insert([
            ['player_id' => $this->player, 'pid' => 11, 'sid' => 200, 'itemtype' => 23396, 'count' => 1, 'attributes' => ''],
            ['player_id' => $this->player, 'pid' => 200, 'sid' => 201, 'itemtype' => 2854, 'count' => 1, 'attributes' => ''],
            ['player_id' => $this->player, 'pid' => 201, 'sid' => 202, 'itemtype' => 3035, 'count' => 150, 'attributes' => ''],
        ]);

        // A store inbox (slot 11) e o que está dentro dela, mesmo em container, ficam na segunda grade.
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'items']))->assertOk()
            ->assertSee('Total de itens únicos: <strong class="text-ink">2</strong>', false)
            ->assertSee('Total de itens da store inbox: <strong class="text-ink">2</strong>', false)
            ->assertSeeInOrder(['Item #3031', '40', 'Total de itens da store inbox', 'Item #2854', 'Item #3035', '99+'])
            ->assertDontSee('Item #23396');
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'items', 'inbox_q' => '2854']))
            ->assertSee('Item #2854')->assertDontSee('Item #3035');
    }

    public function test_general_and_hirelings_tabs_show_hireling_data(): void
    {
        $id = $this->auction();
        $db = DB::connection('canary');
        $db->table('player_storage')->insert(['player_id' => $this->player, 'key' => 14897, 'value' => 12]);
        $db->table('kv_store')->insert([
            ['key_name' => "player.{$this->player}.task-board.general.weekly-expansion-unlocked", 'timestamp' => 0, 'value' => $this->kv(true)],
            ['key_name' => "player.{$this->player}.hireling-skills.banker", 'timestamp' => 0, 'value' => $this->kv(true)],
            ['key_name' => "player.{$this->player}.hireling-skills.cooker", 'timestamp' => 0, 'value' => $this->kv(true)],
            ['key_name' => "player.{$this->player}.hireling-outfits.banker", 'timestamp' => 0, 'value' => $this->kv(true)],
            ['key_name' => "player.{$this->player}.wheel-of-destiny.scrolls.basic", 'timestamp' => 0, 'value' => $this->kv(true)],
        ]);
        // Wheel: 2 slots com 30 e 12 pontos.
        $db->table('player_wheeldata')->insert(['player_id' => $this->player, 'slot' => pack('Cv', 1, 30).pack('Cv', 2, 12)]);
        $level = (int) $db->table('players')->where('id', $this->player)->value('level');

        $this->get(route('bazaar.show', ['auction' => $id]))->assertOk()
            ->assertSeeInOrder(['Sequência de Recompensa Diária', '12', 'Expansão Permanente de Task Semanal', 'sim',
                'Slots de Prey Permanentes', '0', 'Trabalhos de Hireling', '2', 'Outfits de Hireling', '1',
                'Pontos de Wheel', '42/'.(max(0, $level - 50) + ($level >= 51 ? 5 : 0))]);
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'hirelings']))->assertOk()
            ->assertSeeInOrder(['Trabalhos de Hireling: <strong class="text-ink">2</strong>', 'Banker', 'Cooking', 'Outfits de Hireling: 1', 'Banker Dress'], false);
    }

    /** ValueWrapper do Canary (protobuf) para int, bool, texto, lista ou mapa. */
    private function kv(mixed $value): string
    {
        $varint = function (int $n): string {
            $out = '';
            do {
                $byte = $n & 0x7F;
                $n >>= 7;
                $out .= chr($n ? $byte | 0x80 : $byte);
            } while ($n);

            return $out;
        };
        $bytes = fn (int $field, string $data): string => chr($field << 3 | 2).$varint(strlen($data)).$data;

        return match (true) {
            is_bool($value) => "\x30".chr((int) $value),
            is_int($value) => "\x10".$varint($value),
            is_string($value) => $bytes(1, $value),
            array_is_list($value) => $bytes(4, implode('', array_map(fn ($v) => $bytes(1, $this->kv($v)), $value))),
            default => $bytes(5, implode('', array_map(fn ($k, $v) => $bytes(1, $bytes(1, $k).$bytes(2, $this->kv($v))), array_keys($value), $value))),
        };
    }

    public function test_proficiency_tab_shows_level_from_experience(): void
    {
        $id = $this->auction();
        $db = DB::connection('canary');
        $db->table('kv_store')->insert([
            ['key_name' => "player.{$this->player}.weapon-proficiency.3288", 'timestamp' => 0, 'value' => $this->kv(['mastered' => true, 'experience' => 30000, 'perks' => [['level' => 0], ['level' => 1]]])],
            ['key_name' => "player.{$this->player}.weapon-proficiency.3066", 'timestamp' => 0, 'value' => $this->kv(['mastered' => false, 'experience' => 100, 'perks' => []])],
        ]);

        // Tabela padrão: 1.750 e 25.000 alcançados = nível 2.
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'proficiency']))->assertOk()
            ->assertSeeInOrder(['Item #3288', '2', '30.000', 'sim', '2', 'Item #3066', '0', '100', 'não', '0']);
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'proficiency', 'sort' => 'experience', 'dir' => 'asc']))->assertOk()
            ->assertSeeInOrder(['Item #3066', 'Item #3288']);
    }

    public function test_gems_tab_shows_mods_with_grade(): void
    {
        $id = $this->auction();
        $prefix = "player.{$this->player}.wheel-of-destiny.gems";
        DB::connection('canary')->table('kv_store')->insert([
            ['key_name' => "{$prefix}.revealed.g1", 'timestamp' => 0, 'value' => $this->kv(['uuid' => 'g1', 'locked' => false, 'affinity' => 3, 'quality' => 2, 'basicModifier1' => 39, 'basicModifier2' => 30, 'supremeModifier' => 3])],
            ['key_name' => "{$prefix}.revealed.g2", 'timestamp' => 0, 'value' => $this->kv(['uuid' => 'g2', 'locked' => false, 'affinity' => 0, 'quality' => 0, 'basicModifier1' => 3, 'basicModifier2' => 4, 'supremeModifier' => 0])],
            ['key_name' => "{$prefix}.active.vessel0", 'timestamp' => 0, 'value' => "\x0a\x02g1"],
            ['key_name' => "{$prefix}.Lesser.39.grade", 'timestamp' => 0, 'value' => $this->kv(2)],
            ['key_name' => "{$prefix}.Greater.3.grade", 'timestamp' => 0, 'value' => $this->kv(3)],
        ]);

        // Knight: vida 150 × 1,2 = 180; resistência 1% × 1,2; mitigação sem grau 20%; mana leech 0,8% × 1,5.
        $this->get(route('bazaar.show', ['auction' => $id, 'tab' => 'gems']))->assertOk()
            ->assertSeeInOrder(['Ativa', '+180 Pontos de Vida +1,2% Resistência a Energia', '+20% Multiplicador de Mitigação', '+1,2% Roubo de Mana'])
            ->assertSeeInOrder(['Lesser', '+2% Resistência a Fogo', '—', '—']);
    }

    public function test_kv_values_are_decoded(): void
    {
        $this->assertSame(150, CanaryKv::decode("\x10\x96\x01"));
        $this->assertSame('abc', CanaryKv::decode("\x0a\x03abc"));
        $this->assertTrue(CanaryKv::decode("\x30\x01"));
        // map { "a": 1 }
        $this->assertSame(['a' => 1], CanaryKv::decode("\x2a\x09\x0a\x07\x0a\x01a\x12\x02\x10\x01"));
    }
}
