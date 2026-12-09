<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Dados fixos do servidor lidos dos arquivos dele (pasta do config.lua, OT_CANARY_CONFIG):
 * nomes de itens, outfits, montarias, familiares e multiplicadores de skill das vocações.
 * Sem a pasta do servidor tudo volta vazio e o site mostra só os ids.
 */
class CanaryData
{
    /** Nomes das bênçãos, na ordem das colunas players.blessings1..8 (data/libs/systems/blessing.lua). */
    public const BLESSINGS = [
        1 => 'Twist of Fate', 2 => 'Wisdom of Solitude', 3 => 'Spark of the Phoenix', 4 => 'Fire of the Suns',
        5 => 'Spiritual Shielding', 6 => 'Embrace of Tibia', 7 => 'Heart of the Mountain', 8 => 'Blood of the Mountain',
    ];

    /** Charms na ordem do enum charmRune_t (id => [nome, categoria, tipo]), de data/scripts/systems/bestiary_charms.lua. */
    public const CHARMS = [
        ['Wound', 'Major', 'Ofensivo'], ['Enflame', 'Major', 'Ofensivo'], ['Poison', 'Major', 'Ofensivo'], ['Freeze', 'Major', 'Ofensivo'],
        ['Zap', 'Major', 'Ofensivo'], ['Curse', 'Major', 'Ofensivo'], ['Cripple', 'Minor', 'Ofensivo'], ['Parry', 'Major', 'Defensivo'],
        ['Dodge', 'Major', 'Defensivo'], ['Adrenaline Burst', 'Minor', 'Defensivo'], ['Numb', 'Minor', 'Defensivo'], ['Cleanse', 'Minor', 'Defensivo'],
        ['Bless', 'Minor', 'Passivo'], ['Scavenge', 'Minor', 'Passivo'], ['Gut', 'Minor', 'Passivo'], ['Low Blow', 'Major', 'Passivo'],
        ['Divine Wrath', 'Major', 'Ofensivo'], ['Vampiric Embrace', 'Minor', 'Passivo'], ["Void's Call", 'Minor', 'Passivo'], ['Savage Blow', 'Major', 'Passivo'],
        ['Fatal Hold', 'Minor', 'Passivo'], ['Void Inversion', 'Minor', 'Passivo'], ['Carnage', 'Major', 'Ofensivo'], ['Overpower', 'Major', 'Ofensivo'],
        ['Overflux', 'Major', 'Ofensivo'],
    ];

    /**
     * Pontos de cada grau dos charms (data/scripts/systems/bestiary_charms.lua: name e points = { g1, g2, g3 }).
     *
     * @return array<string, list<int>> nome => pontos por grau
     */
    public static function charmCosts(): array
    {
        return self::cachedFile('scripts/systems/bestiary_charms.lua', function (string $lua) {
            preg_match_all('/name = "([^"]+)",.*?points = \{([^}]*)\}/s', $lua, $m, PREG_SET_ORDER);
            $costs = [];
            foreach ($m as [, $name, $points]) {
                $costs[$name] = array_map('intval', array_filter(array_map('trim', explode(',', $points)), 'strlen'));
            }

            return $costs;
        });
    }

    /** @return array<int, string> id => nome */
    public static function itemNames(): array
    {
        return self::cached('items/items.xml', function (\SimpleXMLElement $xml) {
            $names = [];
            foreach ($xml->item as $item) {
                $name = (string) $item['name'];
                if ($name === '') {
                    continue;
                }
                if (isset($item['id'])) {
                    $names[(int) $item['id']] = $name;
                } elseif (isset($item['fromid'], $item['toid'])) {
                    for ($id = (int) $item['fromid']; $id <= (int) $item['toid']; $id++) {
                        $names[$id] = $name;
                    }
                }
            }

            return $names;
        });
    }

    /**
     * Tabela de experiência de proficiência de cada arma (WeaponProficiency::getExperienceArray do servidor):
     * crossbow (munição bolt), knight (espada/machado/clava de knight) ou standard.
     *
     * @return array<int, string> id do item => tabela
     */
    public static function weaponProficiencyTables(): array
    {
        return self::cached('items/items.xml', function (\SimpleXMLElement $xml) {
            $out = [];
            foreach ($xml->item as $item) {
                if (! isset($item['id'])) {
                    continue;
                }
                $attrs = [];
                foreach ($item->attribute as $a) {
                    $attrs[strtolower((string) $a['key'])] = strtolower((string) $a['value']);
                    foreach ($a->attribute as $sub) {
                        $attrs[strtolower((string) $sub['key'])] ??= strtolower((string) $sub['value']);
                    }
                }
                $type = $attrs['weapontype'] ?? '';
                $out[(int) $item['id']] = match (true) {
                    ($attrs['ammotype'] ?? '') === 'bolt' => 'crossbow',
                    in_array($type, ['sword', 'axe', 'club'], true) && str_contains($attrs['vocation'] ?? '', 'knight') => 'knight',
                    default => 'standard',
                };
            }

            return $out;
        }, 'weapon-tables');
    }

    /** @return list<array{type: int, looktype: int, name: string, unlocked: bool}> */
    public static function outfits(): array
    {
        return self::cached('XML/outfits.xml', function (\SimpleXMLElement $xml) {
            $out = [];
            foreach ($xml->outfit as $o) {
                if ((string) $o['enabled'] === 'no') {
                    continue;
                }
                $out[] = ['type' => (int) $o['type'], 'looktype' => (int) $o['looktype'], 'name' => (string) $o['name'], 'unlocked' => (string) $o['unlocked'] === 'yes'];
            }

            return $out;
        });
    }

    /** @return array<int, string> id => nome */
    public static function mounts(): array
    {
        return self::cached('XML/mounts.xml', function (\SimpleXMLElement $xml) {
            $out = [];
            foreach ($xml->mount as $m) {
                $out[(int) $m['id']] = (string) $m['name'];
            }

            return $out;
        });
    }

    /** @return array<int, string> looktype => nome */
    public static function familiars(): array
    {
        return self::cached('XML/familiars.xml', function (\SimpleXMLElement $xml) {
            $out = [];
            foreach ($xml->familiar as $f) {
                $out[(int) $f['lookType']] = (string) $f['name'];
            }

            return $out;
        });
    }

    /**
     * Multiplicadores por vocação: mana (magic level) e skills 0..6 (fist, club, sword, axe, distance, shielding, fishing).
     *
     * @return array<int, array{mana: float, skills: array<int, float>}>
     */
    public static function vocations(): array
    {
        return self::cached('XML/vocations.xml', function (\SimpleXMLElement $xml) {
            $out = [];
            foreach ($xml->vocation as $v) {
                $skills = [];
                foreach ($v->skill as $s) {
                    $skills[(int) $s['id']] = (float) $s['multiplier'];
                }
                $out[(int) $v['id']] = ['mana' => (float) $v['manamultiplier'], 'skills' => $skills];
            }

            return $out;
        });
    }

    /**
     * Conquistas do servidor (data/scripts/lib/register_achievements.lua): nome => grau (1 Normal, 2 Raro, 3 Elite), pontos e descrição.
     *
     * @return array<string, array{grade: int, points: int, description: string}>
     */
    public static function achievements(): array
    {
        return self::cachedFile('scripts/lib/register_achievements.lua#v2', function (string $lua) {
            preg_match_all('/name\s*=\s*"((?:[^"\\\\]|\\\\.)*)"\s*,\s*grade\s*=\s*(\d+)\s*,\s*points\s*=\s*(\d+)([^\n]*?)description\s*=\s*"((?:[^"\\\\]|\\\\.)*)"/', $lua, $m, PREG_SET_ORDER);
            $out = [];
            foreach ($m as [, $name, $grade, $points, $between, $description]) {
                $out[stripslashes($name)] = [
                    'grade' => (int) $grade, 'points' => (int) $points, 'description' => stripslashes($description),
                    'secret' => str_contains($between, 'secret = true'),
                ];
            }

            return $out;
        });
    }

    /**
     * Quests do servidor (data-otservbr-global/lib/core/quests/catalog), com os storages já resolvidos pelo storages.lua.
     * Concluída = todas as missões com valor >= endValue (Player.questIsCompleted do servidor).
     *
     * @return list<array{name: string, start: array{int, int}, missions: list<array{int, int}>}>
     */
    public static function quests(): array
    {
        $root = self::serverPath();
        $catalog = $root ? $root.'/data-otservbr-global/lib/core/quests/catalog' : null;
        $storagesFile = $root ? $root.'/data-otservbr-global/lib/core/storages.lua' : null;
        if (! $catalog || ! is_dir($catalog) || ! is_file($storagesFile)) {
            return [];
        }
        $files = glob($catalog.'/[0-9]*.lua') ?: [];
        $stamp = max(array_map('filemtime', [...$files, $storagesFile]));

        return Cache::rememberForever('canary-data.quests.'.md5($catalog).'.'.$stamp, function () use ($files, $storagesFile) {
            $storages = self::luaConstants((string) file_get_contents($storagesFile), 'Storage');
            $resolve = fn (string $ref) => ctype_digit($ref) ? (int) $ref : ($storages[$ref] ?? null);

            $quests = [];
            sort($files);
            foreach ($files as $file) {
                $lua = (string) file_get_contents($file);
                if (! preg_match('/^\tname = "([^"]+)"/m', $lua, $name)
                    || ! preg_match('/^\tstartStorageId = ([\w.]+)/m', $lua, $startId)
                    || ! preg_match('/^\tstartStorageValue = (\d+)/m', $lua, $startValue)) {
                    continue;
                }
                preg_match_all('/^\t\t\tstorageId = ([\w.]+),.*?^\t\t\tendValue = (\d+)/ms', $lua, $m, PREG_SET_ORDER);
                $missions = [];
                foreach ($m as [, $ref, $end]) {
                    if (($key = $resolve($ref)) !== null) {
                        $missions[] = [$key, (int) $end];
                    }
                }
                $start = $resolve($startId[1]);
                if ($start !== null) {
                    $quests[] = ['name' => $name[1], 'start' => [$start, (int) $startValue[1]], 'missions' => $missions];
                }
            }

            return $quests;
        });
    }

    /**
     * Bosses do Bosstiary (monster.bosstiary = { bossRaceId, bossRace }).
     *
     * @return array<int, array{name: string, rarity: string}> raceId => boss
     */
    public static function bosses(): array
    {
        return self::monsters()['bosses'];
    }

    /**
     * Monstros do Bestiário (monster.raceId e monster.Bestiary.toKill).
     *
     * @return array<int, array{name: string, to_kill: int}> raceId => monstro
     */
    public static function bestiary(): array
    {
        return self::monsters()['bestiary'];
    }

    /**
     * Lê uma vez todos os arquivos de monstro do servidor.
     *
     * @return array{bosses: array<int, array{name: string, rarity: string}>, bestiary: array<int, array{name: string, to_kill: int}>}
     */
    private static function monsters(): array
    {
        $root = self::serverPath();
        $dirs = array_filter([$root.'/data-otservbr-global/monster', $root.'/data/monster'], fn ($d) => $root && is_dir($d));
        if ($dirs === []) {
            return ['bosses' => [], 'bestiary' => []];
        }
        $files = [];
        foreach ($dirs as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->getExtension() === 'lua') {
                    $files[] = $file->getPathname();
                }
            }
        }
        $stamp = max(array_map('filemtime', $files ?: [__FILE__]));

        return Cache::rememberForever('canary-data.monsters.'.md5(implode('|', $dirs)).'.'.count($files).'.'.$stamp, function () use ($files) {
            $out = ['bosses' => [], 'bestiary' => []];
            foreach ($files as $file) {
                $lua = (string) file_get_contents($file);
                if (! preg_match('/createMonsterType\("([^"]+)"/', $lua, $name)) {
                    continue;
                }
                if (preg_match('/bossRaceId\s*=\s*(\d+)/', $lua, $id)) {
                    preg_match('/bossRace\s*=\s*RARITY_(\w+)/', $lua, $rarity);
                    $out['bosses'][(int) $id[1]] = ['name' => $name[1], 'rarity' => strtolower($rarity[1] ?? 'nemesis')];
                }
                if (preg_match('/monster\.raceId\s*=\s*(\d+)/', $lua, $id) && preg_match('/monster\.Bestiary\s*=\s*\{[^}]*?toKill\s*=\s*(\d+)/s', $lua, $toKill)) {
                    $out['bestiary'][(int) $id[1]] = ['name' => $name[1], 'to_kill' => (int) $toKill[1]];
                }
            }

            return $out;
        });
    }

    /**
     * Constantes numéricas de uma tabela Lua aninhada ("Storage = { Quest = { X = 123 } }") => ["Storage.Quest.X" => 123].
     *
     * @return array<string, int>
     */
    private static function luaConstants(string $lua, string $table): array
    {
        $lua = preg_replace(['/--\[(=*)\[.*?\]\1\]/s', '/--[^\n]*/'], '', $lua);
        $start = strpos($lua, $table.' = {');
        if ($start === false) {
            return [];
        }
        preg_match_all('/([A-Za-z_]\w*)\s*=\s*(\{|-?\d+)|\}/', substr($lua, $start), $tokens, PREG_SET_ORDER);
        $path = [];
        $out = [];
        foreach ($tokens as $t) {
            if ($t[0] === '}') {
                array_pop($path);
                if ($path === []) {
                    break;
                }
            } elseif ($t[2] === '{') {
                $path[] = $t[1];
            } else {
                $out[implode('.', [...$path, $t[1]])] = (int) $t[2];
            }
        }

        return $out;
    }

    /**
     * Títulos do personagem (src/game/game.cpp, Title(id, tipo, ..., "masculino", ["feminino",] "descrição", ...)).
     *
     * @return array<int, array{male: string, female: string}> id => nomes
     */
    public static function titles(): array
    {
        $root = self::serverPath();
        $file = $root ? $root.'/src/game/game.cpp' : null;
        if (! $file || ! is_file($file)) {
            return [];
        }

        return Cache::rememberForever('canary-data.titles.'.md5($file).'.'.filemtime($file), function () use ($file) {
            preg_match_all('/^\s*Title\((\d+),(.*)\),?\s*$/m', (string) file_get_contents($file), $m, PREG_SET_ORDER);
            $titles = [];
            foreach ($m as [, $id, $args]) {
                preg_match_all('/"([^"]*)"/', $args, $strings);
                $strings = $strings[1];
                if ($strings === []) {
                    continue;
                }
                // Com três textos o segundo é o nome feminino (vazio = igual ao masculino); com dois, é a descrição.
                $female = count($strings) >= 3 && $strings[1] !== '' ? $strings[1] : $strings[0];
                $titles[(int) $id] = ['male' => $strings[0], 'female' => $female];
            }

            return $titles;
        });
    }

    /** Número do config.lua do servidor (ex.: wheelPointsPerLevel), ou o padrão se não houver. */
    public static function configNumber(string $name, int $default): int
    {
        $config = (string) config('ot.client.canary_config');
        if ($config === '' || ! is_file($config)) {
            return $default;
        }
        $values = Cache::rememberForever('canary-data.config.'.md5($config).'.'.filemtime($config), function () use ($config) {
            preg_match_all('/^(\w+)\s*=\s*(-?\d+)\s*$/m', (string) file_get_contents($config), $m, PREG_SET_ORDER);

            return array_column(array_map(fn ($x) => [$x[1], (int) $x[2]], $m), 1, 0);
        });

        return $values[$name] ?? $default;
    }

    /** Pasta raiz do servidor (onde fica o config.lua), ou null. */
    private static function serverPath(): ?string
    {
        $config = (string) config('ot.client.canary_config');

        return $config !== '' && is_dir(dirname($config)) ? dirname($config) : null;
    }

    /** Pasta `data` do servidor, ou null se não configurada. */
    public static function dataPath(): ?string
    {
        $config = (string) config('ot.client.canary_config');

        return $config !== '' && is_dir(dirname($config).'/data') ? dirname($config).'/data' : null;
    }

    /** Lê e transforma um XML da pasta data, guardando em cache até o arquivo mudar. */
    private static function cached(string $file, \Closure $parse, string $variant = ''): array
    {
        return self::cachedFile($file.($variant !== '' ? '#'.$variant : ''), function (string $contents) use ($parse) {
            $xml = @simplexml_load_string($contents);

            return $xml === false ? [] : $parse($xml);
        });
    }

    /** Lê e transforma um arquivo da pasta data, guardando em cache até o arquivo mudar. */
    private static function cachedFile(string $file, \Closure $parse): array
    {
        [$file, $variant] = explode('#', $file, 2) + [1 => ''];
        $dir = self::dataPath();
        $path = $dir ? $dir.'/'.$file : null;
        if (! $path || ! is_file($path)) {
            return [];
        }

        return Cache::rememberForever('canary-data.'.md5($path.$variant).'.'.filemtime($path), fn () => $parse((string) file_get_contents($path)));
    }
}
