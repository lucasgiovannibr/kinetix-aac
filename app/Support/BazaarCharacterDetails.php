<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Dados do personagem para a página de detalhes do Char Bazaar.
 *
 * Durante o leilão o personagem não loga, então os dados não mudam: o controller guarda o resultado em cache.
 * Fontes: players, player_items/depot/inbox/stash, player_storage (outfits, montarias, familiares),
 * player_charms, player_hirelings e kv_store (títulos, conquistas).
 */
class BazaarCharacterDetails
{
    /** Abas da página: chave => [rótulo, ícone Lucide]. */
    public const TABS = [
        'general' => ['Geral', 'layout-dashboard'],
        'items' => ['Itens', 'backpack'],
        'cosmetics' => ['Cosméticos', 'sparkles'],
        'blessings' => ['Bênçãos', 'shield-check'],
        'charms' => ['Charms', 'zap'],
        'titles' => ['Títulos', 'crown'],
        'bestiary' => ['Bestiário', 'book-open'],
        'mastery' => ['Mastery', 'crown'],
        'bosstiary' => ['Bosstiary', 'skull'],
        'gems' => ['Gems', 'gem'],
        'proficiency' => ['Proficiência', 'sword'],
        'quests' => ['Quests', 'scroll-text'],
        'achievements' => ['Conquistas', 'trophy'],
        'bounty' => ['Bounty', 'target'],
        'hirelings' => ['Hirelings', 'bot'],
    ];

    /** Skills na ordem da tabela (coluna do players, id da skill no vocations.xml). */
    private const SKILLS = [
        'Axe Fighting' => ['axe', 3], 'Club Fighting' => ['club', 1], 'Distance Fighting' => ['dist', 4], 'Fishing' => ['fishing', 6],
        'Fist Fighting' => ['fist', 0], 'Shielding' => ['shielding', 5], 'Sword Fighting' => ['sword', 2],
    ];

    /** Tries da skill no nível 11 (Vocation::skillBase). */
    private const SKILL_BASE = [50, 50, 50, 50, 30, 100, 20];

    private const OUTFITS_KEY = 10_001_000;

    private const MOUNTS_KEY = 10_002_001;

    private const FAMILIARS_KEY = 10_003_000;

    /** Moedas de ouro, platina e cristal (id => valor em gold). */
    private const GOLD = [3031 => 1, 3035 => 100, 3043 => 10_000];

    /** @return array<string, mixed> */
    public static function build(object $player): array
    {
        $id = (int) $player->id;
        $allItems = self::items($id);
        $items = $allItems['items'];
        $cosmetics = self::cosmetics($id, (int) $player->sex);
        $charms = self::charms($id);
        // Títulos: kv "titles.unlocked.<nome>" = data do desbloqueio; os mais recentes primeiro.
        $titles = [];
        foreach (CanaryKv::scope("player.{$id}.titles.unlocked") as $name => $unlockedAt) {
            $titles[] = ['name' => $name, 'unlocked_at' => (int) $unlockedAt];
        }
        usort($titles, fn ($a, $b) => [$b['unlocked_at'], $a['name']] <=> [$a['unlocked_at'], $b['name']]);
        $hirelings = DB::connection('canary')->table('player_hirelings')->where('player_id', $id)->orderBy('id')->get(['name', 'sex', 'active'])
            ->map(fn ($h) => ['name' => (string) $h->name, 'sex' => (int) $h->sex === 2 ? 'Feminino' : 'Masculino', 'active' => (bool) $h->active])->all();
        // Trabalhos e outfits de hireling: kv "hireling-skills.<chave>" e "hireling-outfits.<chave>" = true (data/libs/systems/hireling.lua).
        $hirelingJobs = array_values(array_map(fn ($key) => self::HIRELING_JOBS[$key] ?? ucfirst($key), array_keys(array_filter(CanaryKv::scope("player.{$id}.hireling-skills")))));
        $hirelingOutfits = array_values(array_map(fn ($key) => self::HIRELING_OUTFITS[$key] ?? ucfirst($key).' Dress', array_keys(array_filter(CanaryKv::scope("player.{$id}.hireling-outfits")))));
        sort($hirelingJobs);
        sort($hirelingOutfits);
        $blessings = [];
        foreach (CanaryData::BLESSINGS as $n => $name) {
            $blessings[] = ['name' => $name, 'amount' => (int) ($player->{"blessings{$n}"} ?? 0)];
        }

        $gold = (int) $player->balance;
        foreach ($items as $item) {
            $gold += (self::GOLD[$item['id']] ?? 0) * $item['count'];
        }

        return [
            'general' => [
                'Pontos de Vida' => (int) $player->healthmax,
                'Mana' => (int) $player->manamax,
                'Capacidade' => (int) $player->cap,
                'Bênçãos' => count(array_filter($blessings, fn ($b) => $b['amount'] > 0)).'/'.count($blessings),
                'Montarias' => count($cosmetics['mounts']),
                'Outfits' => count($cosmetics['outfits']),
                'Títulos' => count($titles),
            ],
            'skills' => self::skills($player),
            // Três blocos como no RubinOT: progresso, charms e o restante.
            'progress' => [
                'Experiência' => (int) $player->experience,
                'Ouro' => $gold,
                'Pontos de Conquista' => (int) (CanaryKv::get("player.{$id}.achievements.points") ?? 0),
            ],
            'charm_points' => [
                'Expansão de Charm' => $charms['expansion'] ? 'sim' : 'não',
                'Charm Points Disponíveis' => $charms['points'],
                'Charm Points Gastos' => max(0, $charms['max_points'] - $charms['points']),
                'Minor Charm Echoes Disponíveis' => $charms['echoes'],
                'Minor Charm Echoes Gastos' => max(0, $charms['max_echoes'] - $charms['echoes']),
            ],
            'extra' => [
                'Sequência de Recompensa Diária' => max(0, (int) DB::connection('canary')->table('player_storage')
                    ->where('player_id', $id)->where('key', self::DAILY_STREAK_KEY)->value('value')),
                'Pontos de Hunting Task' => (int) $player->task_points,
                'Expansão Permanente de Task Semanal' => CanaryKv::get("player.{$id}.task-board.general.weekly-expansion-unlocked") ? 'sim' : 'não',
                // Terceiro slot de prey (PreySlot_Three) liberado na store: estado diferente de bloqueado.
                'Slots de Prey Permanentes' => DB::connection('canary')->table('player_prey')
                    ->where('player_id', $id)->where('slot', 2)->where('state', '>', 0)->exists() ? 1 : 0,
                'Prey Wildcards' => (int) $player->prey_wildcard,
                'Hirelings' => count($hirelings),
                'Trabalhos de Hireling' => count($hirelingJobs),
                'Outfits de Hireling' => count($hirelingOutfits),
                'Exalted Dust' => number_format((int) $player->forge_dusts, 0, ',', '.').'/'.number_format((int) $player->forge_dust_level, 0, ',', '.'),
                'Pontos de Boss' => (int) $player->boss_points,
                'Pontos de Wheel' => self::wheelPoints($player),
            ],
            'items' => $items,
            'store_inbox' => $allItems['store_inbox'],
            'cosmetics' => $cosmetics,
            'blessings' => $blessings,
            'charms' => $charms['list'],
            'titles' => $titles,
            'achievements' => self::achievements($id),
            'hirelings' => $hirelings,
            'hireling_jobs' => $hirelingJobs,
            'hireling_outfits' => $hirelingOutfits,
            'bounty' => self::bounty($player),
            'quests' => self::quests($id),
            'proficiency' => self::proficiency($id),
            'gems' => self::gems($player),
            'bosstiary' => self::bosstiary($id),
            'bestiary' => self::bestiary($id),
            'mastery' => self::mastery((string) ($player->animus_mastery ?? '')),
        ];
    }

    /**
     * Nível e % para o próximo nível de cada skill (fórmula do Canary: Vocation::getReqSkillTries e getReqMana).
     *
     * @return list<array{name: string, level: int, percent: float, magic: bool}>
     */
    public static function skills(object $player): array
    {
        $voc = CanaryData::vocations()[(int) $player->vocation] ?? null;
        $out = [];
        foreach (self::SKILLS as $name => [$column, $skillId]) {
            $level = (int) $player->{"skill_{$column}"};
            $need = $voc ? self::SKILL_BASE[$skillId] * ($voc['skills'][$skillId] ?? 1) ** ($level - 10) : 0;
            $out[] = ['name' => $name, 'level' => $level, 'percent' => self::percent((int) $player->{"skill_{$column}_tries"}, $need), 'magic' => false];
        }
        $magic = (int) $player->maglevel;
        $need = $voc ? floor(1600 * $voc['mana'] ** $magic) : 0;
        $out[] = ['name' => 'Magic Level', 'level' => $magic, 'percent' => self::percent((int) $player->manaspent, $need), 'magic' => true];
        usort($out, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $out;
    }

    private static function percent(int $done, float $need): float
    {
        return $need > 0 ? round(min(100, $done * 100 / $need), 2) : 0.0;
    }

    /**
     * Itens do personagem (inventário, depot, inbox e stash), somados por id.
     *
     * @return list<array{id: int, name: string, count: int}>
     */
    private static function items(int $playerId): array
    {
        $db = DB::connection('canary');
        $counts = [];
        $inboxCounts = [];
        $add = function (array &$into, int $itemId, int $count): void {
            $into[$itemId] = ($into[$itemId] ?? 0) + $count;
        };

        // Store inbox: container no slot 11 (CONST_SLOT_STORE_INBOX); o que está dentro dele (pid = sid do pai) vai à parte.
        $rows = $db->table('player_items')->where('player_id', $playerId)->get(['pid', 'sid', 'itemtype', 'count']);
        $inboxSids = $rows->where('pid', self::STORE_INBOX_SLOT)->pluck('sid')->map(fn ($sid) => (int) $sid)->flip()->all();
        foreach ($rows->sortBy('sid') as $row) {
            $count = max(1, (int) $row->count);
            if ((int) $row->pid === self::STORE_INBOX_SLOT) {
                continue;
            }
            if (isset($inboxSids[(int) $row->pid])) {
                $inboxSids[(int) $row->sid] = true;
                $add($inboxCounts, (int) $row->itemtype, $count);
            } else {
                $add($counts, (int) $row->itemtype, $count);
            }
        }
        foreach (['player_depotitems', 'player_inboxitems'] as $table) {
            foreach ($db->table($table)->where('player_id', $playerId)->get(['itemtype', 'count']) as $row) {
                $add($counts, (int) $row->itemtype, max(1, (int) $row->count));
            }
        }
        foreach ($db->table('player_stash')->where('player_id', $playerId)->get(['item_id', 'item_count']) as $row) {
            $add($counts, (int) $row->item_id, (int) $row->item_count);
        }

        $names = CanaryData::itemNames();
        $list = function (array $counts) use ($names): array {
            $out = [];
            foreach ($counts as $itemId => $count) {
                $out[] = ['id' => $itemId, 'name' => $names[$itemId] ?? "Item #{$itemId}", 'count' => $count];
            }
            usort($out, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

            return $out;
        };

        return ['items' => $list($counts), 'store_inbox' => $list($inboxCounts)];
    }

    /** @return array{outfits: list<array{name: string, addons: int}>, mounts: list<string>, familiars: list<string>} */
    private static function cosmetics(int $playerId, int $sex): array
    {
        $storage = DB::connection('canary')->table('player_storage')->where('player_id', $playerId)
            ->whereBetween('key', [self::OUTFITS_KEY, self::FAMILIARS_KEY + 999])->pluck('value', 'key');

        // Outfits liberados para todos (unlocked="yes") mais os guardados no personagem (looktype << 16 | addons).
        $names = [];
        $owned = [];
        foreach (CanaryData::outfits() as $o) {
            if ($o['type'] === $sex) {
                $names[$o['looktype']] = $o['name'];
                if ($o['unlocked']) {
                    $owned[$o['looktype']] = 0;
                }
            }
        }
        $mountNames = CanaryData::mounts();
        $familiarNames = CanaryData::familiars();
        $mounts = [];
        $familiars = [];
        foreach ($storage as $key => $value) {
            $key = (int) $key;
            $value = (int) $value;
            if ($key > self::OUTFITS_KEY && $key < self::OUTFITS_KEY + 1000) {
                $owned[$value >> 16] = ($owned[$value >> 16] ?? 0) | ($value & 0xFF);
            } elseif ($key >= self::MOUNTS_KEY && $key < self::MOUNTS_KEY + 10 && $value > 0) {
                for ($bit = 0; $bit < 31; $bit++) {
                    if ($value & (1 << $bit)) {
                        $mountId = ($key - self::MOUNTS_KEY) * 31 + $bit + 1;
                        $mounts[] = $mountNames[$mountId] ?? "Montaria #{$mountId}";
                    }
                }
            } elseif ($key > self::FAMILIARS_KEY && $key < self::FAMILIARS_KEY + 1000) {
                $familiars[] = $familiarNames[$value >> 16] ?? 'Familiar #'.($value >> 16);
            }
        }

        // O servidor guarda a versão masculina e a feminina de cada outfit: mostra só as do sexo do personagem.
        $outfits = [];
        foreach ($owned as $lookType => $addons) {
            if ($names === [] || isset($names[$lookType])) {
                $outfits[] = ['name' => $names[$lookType] ?? "Outfit #{$lookType}", 'addons' => $addons & 3];
            }
        }
        usort($outfits, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        sort($mounts);
        sort($familiars);

        return ['outfits' => $outfits, 'mounts' => $mounts, 'familiars' => $familiars];
    }

    /**
     * player_charms: pontos e o BLOB `charms` (por charm, na ordem do enum: raceId uint16 + tier uint8).
     *
     * @return array{expansion: bool, points: int, max_points: int, echoes: int, max_echoes: int, list: list<array{name: string, category: string, type: string, tier: int}>}
     */
    private static function charms(int $playerId): array
    {
        $row = DB::connection('canary')->table('player_charms')->where('player_id', $playerId)->first();
        $list = [];
        $blob = (string) ($row->charms ?? '');
        $costs = CanaryData::charmCosts();
        foreach (CanaryData::CHARMS as $i => [$name, $category, $type]) {
            $chunk = substr($blob, $i * 3, 3);
            if (strlen($chunk) === 3 && ($tier = ord($chunk[2])) > 0) {
                // Custo = soma dos pontos até o grau atual (Major em Charm Points, Minor em Echoes).
                $cost = array_sum(array_slice($costs[$name] ?? [], 0, $tier));
                $list[] = ['name' => $name, 'category' => $category, 'type' => $type, 'tier' => $tier, 'cost' => $cost];
            }
        }
        usort($list, fn ($a, $b) => [$a['category'], $b['tier'], $a['name']] <=> [$b['category'], $a['tier'], $b['name']]);

        return [
            'expansion' => (bool) ($row->charm_expansion ?? false),
            'points' => (int) ($row->charm_points ?? 0), 'max_points' => (int) ($row->max_charm_points ?? 0),
            'echoes' => (int) ($row->minor_charm_echoes ?? 0), 'max_echoes' => (int) ($row->max_minor_charm_echoes ?? 0),
            'list' => $list,
        ];
    }

    /** Graus das conquistas (campo grade do register_achievements.lua) => [rótulo, variante do x-badge]. */
    public const ACHIEVEMENT_GRADES = [1 => ['Normal', 'neutral'], 2 => ['Raro', 'info'], 3 => ['Elite', 'purple'], 4 => ['Lendário', 'gold']];

    /**
     * Conquistas desbloqueadas, da mais rara para a mais comum e depois por nome.
     *
     * @return list<array{name: string, grade_label: string, grade_variant: string, grade: int, points: int, description: string}>
     */
    public static function achievements(int $playerId): array
    {
        $known = CanaryData::achievements();
        $out = [];
        foreach (array_keys(CanaryKv::scope("player.{$playerId}.achievements.unlocked")) as $name) {
            $info = $known[$name] ?? ['grade' => 1, 'points' => 0, 'description' => ''];
            [$label, $variant] = self::ACHIEVEMENT_GRADES[$info['grade']] ?? self::ACHIEVEMENT_GRADES[1];
            $out[] = ['name' => (string) $name, 'grade_label' => $label, 'grade_variant' => $variant] + $info;
        }
        usort($out, fn ($a, $b) => [$b['grade'], strtolower($a['name'])] <=> [$a['grade'], strtolower($b['name'])]);

        return $out;
    }

    /**
     * Task Board do servidor (data/modules/scripts/taskboard): kv "task-board" do personagem.
     * Os % seguem talismanPercent e talismanDoubleBestiaryChance do rules.lua.
     *
     * @return array{points: int, earned: int, rerolls: int, effects: list<array{name: string, level: int, value: float}>}
     */
    public static function bounty(object $player): array
    {
        $kv = CanaryKv::scope("player.{$player->id}.task-board");
        $level = fn (string $key) => max(0, (int) ($kv["upgrades.{$key}"] ?? 0));
        $talisman = fn (int $l) => $l <= 15 ? 2.5 + $l * 0.5 : ($l <= 55 ? 10 + ($l - 15) * 0.25 : 20 + ($l - 55) * 0.1);
        $bestiary = fn (int $l) => $l <= 15 ? 5 + $l : ($l <= 55 ? 20 + ($l - 15) * 0.5 : 40 + ($l - 55) * 0.2);

        $effects = [];
        foreach ([
            'damage' => 'Dano Bônus Contra Criaturas de Tarefa',
            'life-leech' => 'Roubo de Vida de Criaturas de Tarefa',
            'more-loot' => 'Loot Bônus de Criaturas de Tarefa',
            'double-bestiary' => 'Chance de Progresso Duplo no Bestiário',
        ] as $key => $name) {
            $l = $level($key);
            $effects[] = ['name' => $name, 'level' => $l, 'value' => round($key === 'double-bestiary' ? $bestiary($l) : $talisman($l), 2)];
        }

        return [
            'points' => (int) ($kv['general.bounty-points'] ?? 0),
            'earned' => (int) ($player->bounty_points_earned ?? 0),
            'rerolls' => (int) ($kv['bounty.daily-rerolls'] ?? 0),
            'effects' => $effects,
        ];
    }

    /**
     * Situação de cada quest do servidor: done (todas as missões no valor final), started ou none.
     *
     * @return list<array{name: string, status: string}>
     */
    private static function quests(int $playerId): array
    {
        $quests = CanaryData::quests();
        $keys = [];
        foreach ($quests as $q) {
            $keys[] = $q['start'][0];
            foreach ($q['missions'] as [$key]) {
                $keys[] = $key;
            }
        }
        $values = $keys === [] ? collect() : DB::connection('canary')->table('player_storage')
            ->where('player_id', $playerId)->whereIn('key', array_unique($keys))->pluck('value', 'key');
        $get = fn (int $key) => (int) ($values[$key] ?? -1);

        $out = [];
        foreach ($quests as $q) {
            $done = $q['missions'] !== [];
            $started = $get($q['start'][0]) >= $q['start'][1];
            foreach ($q['missions'] as [$key, $end]) {
                $value = $get($key);
                $done = $done && $value >= $end;
                $started = $started || $value > 0;
            }
            $out[] = ['name' => $q['name'], 'status' => $done ? 'done' : ($started ? 'started' : 'none')];
        }

        return $out;
    }

    /** Experiência para cada nível de proficiência (weapon_proficiency.cpp). */
    private const PROFICIENCY_EXPERIENCE = [
        'crossbow' => [600, 8_000, 30_000, 150_000, 650_000, 2_500_000, 10_000_000, 20_000_000, 30_000_000],
        'knight' => [1_250, 20_000, 80_000, 300_000, 1_500_000, 6_000_000, 20_000_000, 40_000_000, 60_000_000],
        'standard' => [1_750, 25_000, 100_000, 400_000, 2_000_000, 8_000_000, 30_000_000, 60_000_000, 90_000_000],
    ];

    /** Maior número de níveis de uma proficiência (Levels do proficiencies.json). */
    private const PROFICIENCY_MAX_LEVEL = 7;

    /**
     * Proficiência de armas (kv "weapon-proficiency.<id da arma>"): nível pelos limites de experiência,
     * experiência total, maestria e perks escolhidos.
     *
     * @return list<array{id: int, name: string, level: int, experience: int, mastered: bool, perks: int}>
     */
    private static function proficiency(int $playerId): array
    {
        $names = CanaryData::itemNames();
        $tables = CanaryData::weaponProficiencyTables();
        $out = [];
        foreach (CanaryKv::scope("player.{$playerId}.weapon-proficiency") as $itemId => $data) {
            if (! ctype_digit((string) $itemId) || ! is_array($data)) {
                continue;
            }
            $itemId = (int) $itemId;
            $experience = max(0, (int) ($data['experience'] ?? 0));
            $level = 0;
            foreach (array_slice(self::PROFICIENCY_EXPERIENCE[$tables[$itemId] ?? 'standard'], 0, self::PROFICIENCY_MAX_LEVEL) as $needed) {
                if ($experience < $needed) {
                    break;
                }
                $level++;
            }
            $out[] = [
                'id' => $itemId, 'name' => $names[$itemId] ?? "Item #{$itemId}", 'level' => $level, 'experience' => $experience,
                'mastered' => (bool) ($data['mastered'] ?? false), 'perks' => count((array) ($data['perks'] ?? [])),
            ];
        }
        usort($out, fn ($a, $b) => [$b['level'], $b['experience']] <=> [$a['level'], $a['experience']]);

        return $out;
    }

    /** Vocação base (Vocation_t do servidor) de cada vocação. */
    private const BASE_VOCATION = [1 => 1, 5 => 1, 2 => 2, 6 => 2, 3 => 3, 7 => 3, 4 => 4, 8 => 4, 9 => 9, 10 => 9];

    /** Afinidade da gem (WheelGemAffinity_t) => [nome, classe de cor]. */
    private const GEM_AFFINITY = [0 => ['Verde', 'text-success'], 1 => ['Vermelha', 'text-danger'], 2 => ['Azul', 'text-info'], 3 => ['Roxa', 'text-purple']];

    private const GEM_QUALITY = [0 => 'Lesser', 1 => 'Regular', 2 => 'Greater'];

    private const GEM_ELEMENTS = [
        'physical' => 'Resistência Física', 'holy' => 'Resistência Sagrada', 'death' => 'Resistência à Morte', 'fire' => 'Resistência a Fogo',
        'earth' => 'Resistência a Terra', 'ice' => 'Resistência a Gelo', 'energy' => 'Resistência a Energia',
        'manadrain' => 'Resistência a Mana Drain', 'lifedrain' => 'Resistência a Life Drain',
    ];

    private const GEM_STATS = [
        'health' => ['Pontos de Vida', false], 'mana' => ['Mana', false], 'capacity' => ['Capacidade', false],
        'dodge' => ['Esquiva', true], 'life_leech' => ['Roubo de Vida', true], 'mana_leech' => ['Roubo de Mana', true],
        'critical_damage' => ['Dano Crítico Extra', true], 'mitigation' => ['Multiplicador de Mitigação', true],
    ];

    /**
     * Gems reveladas da Wheel of Destiny (kv "wheel-of-destiny.gems"), com o texto de cada mod já no grau do personagem.
     * Lesser tem só o Mod 1; Regular, Mod 1 e 2; Greater, os três (PlayerWheel do servidor).
     *
     * @return list<array{affinity: string, color: string, quality: string, active: bool, mods: list<?array{text: string, spell: ?string}>}>
     */
    public static function gems(object $player): array
    {
        $kv = CanaryKv::scope("player.{$player->id}.wheel-of-destiny.gems");
        $vocation = self::BASE_VOCATION[(int) $player->vocation] ?? 0;
        $active = [];
        $gems = [];
        foreach ($kv as $key => $value) {
            if (str_starts_with($key, 'active.')) {
                $active[(string) $value] = true;
            } elseif (str_starts_with($key, 'revealed.') && is_array($value)) {
                $gems[substr($key, 9)] = $value;
            }
        }
        $grade = fn (string $type, int $pos) => (int) ($kv["{$type}.{$pos}.grade"] ?? 0);

        $out = [];
        foreach ($gems as $uuid => $gem) {
            $quality = (int) ($gem['quality'] ?? 0);
            $basic1 = (int) ($gem['basicModifier1'] ?? 0);
            $basic2 = (int) ($gem['basicModifier2'] ?? 0);
            $supreme = (int) ($gem['supremeModifier'] ?? 0);
            [$affinity, $color] = self::GEM_AFFINITY[(int) ($gem['affinity'] ?? 0)] ?? self::GEM_AFFINITY[0];
            $out[] = [
                'affinity' => $affinity, 'color' => $color, 'quality' => self::GEM_QUALITY[$quality] ?? 'Lesser',
                'active' => isset($active[$uuid]),
                'mods' => [
                    self::gemMod(WheelGemModifiers::BASIC[$basic1] ?? [], $grade('Lesser', $basic1), $vocation, $basic1),
                    $quality >= 1 ? self::gemMod(WheelGemModifiers::BASIC[$basic2] ?? [], $grade('Lesser', $basic2), $vocation, $basic2) : null,
                    $quality >= 2 ? self::gemMod(WheelGemModifiers::SUPREME[$supreme] ?? [], $grade('Greater', $supreme), $vocation, $supreme) : null,
                ],
            ];
        }
        usort($out, fn ($a, $b) => [$b['active'], array_search($b['quality'], self::GEM_QUALITY)] <=> [$a['active'], array_search($a['quality'], self::GEM_QUALITY)]);

        return $out;
    }

    /**
     * Texto de um mod: valor base × multiplicador do grau (0 = 1; 1 = 1,1; 2 = 1,2; 3 = 1,5), truncado como no servidor.
     *
     * @param  list<array{0: string, 1: ?string, 2: int|string, 3: bool}>  $effects
     * @return array{text: string, spell: ?string}
     */
    private static function gemMod(array $effects, int $grade, int $vocation, int $modifier): array
    {
        $multiplier = [1 => 1.1, 2 => 1.2, 3 => 1.5][$grade] ?? 1.0;
        $pct = fn (float $v) => rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
        $signed = fn (float $v, string $suffix = '') => ($v >= 0 ? '+' : '').$pct($v).$suffix;

        $parts = [];
        $spell = null;
        foreach ($effects as [$type, $target, $base, $scales]) {
            if (is_string($base)) {
                $base = constant(WheelGemModifiers::class.'::'.strtoupper($base))[$modifier][$vocation] ?? 0;
            }
            $value = $scales ? (int) ($base * $multiplier) : (int) $base;
            $parts[] = match ($type) {
                'res' => $signed($value / 100, '% ').(self::GEM_ELEMENTS[$target] ?? $target),
                'stat' => self::GEM_STATS[$target][1] ?? false
                    ? $signed($value / 100, '% ').self::GEM_STATS[$target][0]
                    : $signed($value, ' ').(self::GEM_STATS[$target][0] ?? $target),
                'revelation' => "+{$value} {$target}",
                'damage' => $signed($value, '% Dano Base'),
                'critical' => $signed($value, '% Dano Crítico Extra'),
                'heal' => $signed($value, '% Cura Base'),
                'cooldown' => "-{$value}s de Recarga",
                'chain' => '+'.[0, 1, 2, 2][min($grade, 3)].' de alcance, +'.[1, 1, 1, 2][min($grade, 3)].' alvo',
                default => '',
            };
            if (in_array($type, ['damage', 'critical', 'heal', 'cooldown', 'chain'], true)) {
                $spell = $target;
            }
        }

        return ['text' => $parts === [] ? 'Mod desconhecido' : implode(' ', $parts), 'spell' => $spell];
    }

    /** Mortes necessárias para cada etapa do Bosstiary, por raridade (IOBosstiary::levelInfos). */
    private const STORE_INBOX_SLOT = 11;

    /** STORAGEVALUE_WAY_OF_THE_MONK_SHRINES_COUNT (src/utils/const.hpp). */
    private const MONK_SHRINES_KEY = 49102;

    /** Chave do kv => nome do trabalho de hireling (HIRELING_SKILLS). */
    private const HIRELING_JOBS = ['banker' => 'Banker', 'cooker' => 'Cooking', 'steward' => 'Steward', 'trader' => 'Trader'];

    /** Chave do kv => nome do outfit de hireling (HIRELING_OUTFITS_TABLE). */
    private const HIRELING_OUTFITS = [
        'banker' => 'Banker Dress', 'cooker' => 'Cook Dress', 'steward' => 'Stewart Dress', 'trader' => 'Trader Dress', 'servant' => 'Servant Dress',
        'hydra' => 'Hydra Dress', 'ferumbras' => 'Ferumbras Dress', 'bonelord' => 'Bonelord Dress', 'dragon' => 'Dragon Dress',
    ];

    /** DailyReward.storages.currentDayStreak (data/modules/scripts/daily_reward/daily_reward.lua). */
    private const DAILY_STREAK_KEY = 14897;

    private const BOSS_STAGES = ['bane' => [25, 100, 300], 'archfoe' => [5, 20, 60], 'nemesis' => [1, 3, 5]];

    /**
     * Bosses que o personagem já matou: mortes na storage 61305000 + raceId (STORAGEVALUE_BESTIARYKILLCOUNT).
     *
     * @return list<array{name: string, kills: int, stage: int, rarity: string}>
     */
    public static function bosstiary(int $playerId): array
    {
        $bosses = CanaryData::bosses();
        if ($bosses === []) {
            return [];
        }
        $kills = DB::connection('canary')->table('player_storage')->where('player_id', $playerId)
            ->whereIn('key', array_map(fn ($raceId) => 61305000 + $raceId, array_keys($bosses)))
            ->where('value', '>', 0)->pluck('value', 'key');

        $out = [];
        foreach ($kills as $key => $count) {
            $boss = $bosses[$key - 61305000];
            $stages = self::BOSS_STAGES[$boss['rarity']] ?? self::BOSS_STAGES['nemesis'];
            $out[] = [
                'name' => $boss['name'], 'kills' => (int) $count, 'rarity' => $boss['rarity'],
                'stage' => count(array_filter($stages, fn ($need) => $count >= $need)),
            ];
        }
        usort($out, fn ($a, $b) => [$b['stage'], $b['kills'], $a['name']] <=> [$a['stage'], $a['kills'], $b['name']]);

        return $out;
    }

    /**
     * Animus Mastery: blob players.animus_mastery com os nomes dos monstros (uint16 de tamanho + texto, em minúsculas).
     *
     * @return list<string>
     */
    public static function mastery(string $blob): array
    {
        $names = [];
        for ($pos = 0; $pos + 2 <= strlen($blob);) {
            $length = unpack('v', $blob, $pos)[1];
            $names[] = ucwords(substr($blob, $pos + 2, $length), " -\t");
            $pos += 2 + $length;
        }

        return $names;
    }

    /**
     * Bestiário: mortes por monstro na mesma storage 61305000 + raceId; completo quando chega ao toKill do monstro.
     *
     * @return array{total: int, completed: int, monsters: list<array{name: string, kills: int, completed: bool}>}
     */
    public static function bestiary(int $playerId): array
    {
        $monsters = CanaryData::bestiary();
        $kills = $monsters === [] ? collect() : DB::connection('canary')->table('player_storage')->where('player_id', $playerId)
            ->whereIn('key', array_map(fn ($raceId) => 61305000 + $raceId, array_keys($monsters)))
            ->where('value', '>', 0)->pluck('value', 'key');

        $list = [];
        foreach ($kills as $key => $count) {
            $monster = $monsters[$key - 61305000];
            $list[] = ['name' => $monster['name'], 'kills' => (int) $count, 'completed' => $count >= $monster['to_kill']];
        }
        usort($list, fn ($a, $b) => [$b['kills'], $a['name']] <=> [$a['kills'], $b['name']]);

        return ['total' => count($monsters), 'completed' => count(array_filter($list, fn ($m) => $m['completed'])), 'monsters' => $list];
    }

    /** Promotion scrolls da Wheel (nome no kv => pontos extras), de PlayerWheel. */
    private const WHEEL_SCROLLS = ['abridged' => 3, 'basic' => 5, 'revised' => 9, 'extended' => 13, 'advanced' => 20];

    /**
     * Pontos da Wheel of Destiny "usados/total", como PlayerWheel::getWheelPoints:
     * (nível - 50) × wheelPointsPerLevel, mais scrolls, compras do Task Board e o bônus da quest do Monk.
     * Os usados são a soma dos pontos por slot no blob player_wheeldata.slot (uint8 slot + uint16 pontos).
     */
    private static function wheelPoints(object $player): string
    {
        $id = (int) $player->id;
        $level = (int) $player->level;
        $total = max(0, $level - 50) * CanaryData::configNumber('wheelPointsPerLevel', 1);
        if ($level >= 51) {
            foreach (self::WHEEL_SCROLLS as $name => $points) {
                if (CanaryKv::get("player.{$id}.wheel-of-destiny.scrolls.{$name}")) {
                    $total += $points;
                }
            }
            foreach (['wheel', 'elite-wheel'] as $scope) {
                $multiplier = CanaryKv::get("player.{$id}.task-board.{$scope}.multiplier");
                if (is_numeric($multiplier)) {
                    $total += (int) floor(min(51, max(1, (float) $multiplier))) - 1;
                }
            }
            $isMonk = in_array((int) $player->vocation, [9, 10], true);
            $shrines = (int) DB::connection('canary')->table('player_storage')->where('player_id', $id)->where('key', self::MONK_SHRINES_KEY)->value('value');
            if ($isMonk && $shrines >= max(1, CanaryData::configNumber('monkQuestTotalShrines', 11))) {
                $total += max(0, CanaryData::configNumber('wheelMonkQuestBonus', 10));
            }
        }

        $blob = (string) DB::connection('canary')->table('player_wheeldata')->where('player_id', $id)->value('slot');
        $used = 0;
        for ($pos = 0; $pos + 3 <= strlen($blob); $pos += 3) {
            $used += unpack('v', $blob, $pos + 1)[1];
        }

        return "{$used}/{$total}";
    }
}
