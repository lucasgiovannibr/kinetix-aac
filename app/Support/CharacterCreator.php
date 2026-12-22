<?php

namespace App\Support;

use App\Models\Canary\Player;
use App\Models\ForbiddenName;
use Illuminate\Support\Facades\DB;

/**
 * Regras de criação de personagem compartilhadas pelo client (POST /api/accountcreation) e pelo site.
 */
class CharacterCreator
{
    public const NAME_MIN = 2;

    public const NAME_MAX = 29;

    /**
     * Regras do tibia.com para nomes: 2 a 29 letras, só letras e espaço, no máximo 3 palavras, cada palavra
     * começando com maiúscula, sem espaço no começo/fim ou duplo. Não pode estar na lista de nomes proibidos
     * (painel › Nomes proibidos) nem existir no banco.
     *
     * @return array{0:int,1:string}|null [errorCode do client, mensagem em inglês]
     */
    public static function nameError(string $name): ?array
    {
        $length = strlen($name);
        if ($length === 0) {
            return [90, 'Please enter a name for your character.'];
        }
        if ($length < self::NAME_MIN || $length > self::NAME_MAX) {
            return [91, 'A name must have at least 2 and at most 29 letters.'];
        }
        if (preg_match('/^[A-Za-z ]+$/', $name) !== 1) {
            return [92, 'A name may only contain letters and spaces.'];
        }
        if (str_contains($name, '  ') || $name[0] === ' ' || $name[$length - 1] === ' ') {
            return [93, 'A name must not start or end with a space or contain two spaces in a row.'];
        }
        $words = explode(' ', $name);
        foreach ($words as $word) {
            if (! ctype_upper($word[0])) {
                // Texto de uma resposta oficial (errorCode 99).
                return [99, 'The first letter of a name has to be a capital letter.'];
            }
        }
        if (count($words) > 3) {
            return [94, 'A name must not consist of more than 3 words.'];
        }
        if (ForbiddenName::firstMatch($name) !== null) {
            return [96, 'This name is not allowed. Please choose another name!'];
        }
        if (Player::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists()) {
            return [95, 'This name is already used. Please choose another name!'];
        }

        return null;
    }

    /** Mesmas regras de nameError, com a mensagem em português para o site. */
    public static function nameErrorPt(string $name): ?string
    {
        $pt = [
            90 => 'Digite um nome para o personagem.',
            91 => 'O nome deve ter de 2 a 29 letras.',
            92 => 'O nome só pode ter letras e espaços.',
            93 => 'O nome não pode começar nem terminar com espaço, nem ter dois espaços seguidos.',
            99 => 'Cada palavra do nome deve começar com letra maiúscula.',
            94 => 'O nome pode ter no máximo 3 palavras.',
            95 => 'Este nome já está em uso. Escolha outro.',
            96 => 'Este nome não é permitido. Escolha outro.',
        ];
        $error = self::nameError($name);

        return $error ? ($pt[$error[0]] ?? $error[1]) : null;
    }

    public static function limitReached(int $accountId): bool
    {
        return Player::where('account_id', $accountId)->where('deletion', 0)->count() >= (int) config('ot.account_creation.max_characters');
    }

    /**
     * Personagem novo: copia o modelo "Rook Sample" do schema.sql do Canary (nível, vida, skills, cidade),
     * com o outfit de cidadão do sexo escolhido. Posição 0 = templo da cidade. Com $tutorial, o client toca o
     * tutorial antes da primeira entrada (o servidor zera `istutorial` nessa entrada).
     */
    public static function insert(int $accountId, string $name, bool $female, bool $tutorial = false): int
    {
        $sample = (array) (DB::connection('canary')->table('players')
            ->where('name', config('ot.account_creation.sample_character'))->first() ?? []);

        $copy = ['level', 'vocation', 'health', 'healthmax', 'experience', 'lookbody', 'lookfeet', 'lookhead',
            'looklegs', 'maglevel', 'mana', 'manamax', 'manaspent', 'soul', 'town_id', 'cap', 'stamina'];
        foreach (['fist', 'club', 'sword', 'axe', 'dist', 'shielding', 'fishing'] as $skill) {
            $copy[] = "skill_{$skill}";
            $copy[] = "skill_{$skill}_tries";
        }

        $row = [];
        foreach ($copy as $column) {
            if (array_key_exists($column, $sample)) {
                $row[$column] = $sample[$column];
            }
        }

        return (int) DB::connection('canary')->table('players')->insertGetId($row + [
            'name' => $name,
            'account_id' => $accountId,
            'group_id' => 1,
            'sex' => $female ? 0 : 1,
            'looktype' => $female ? 136 : 128,
            'lookaddons' => 0,
            'posx' => 0,
            'posy' => 0,
            'posz' => 0,
            'conditions' => '',
            'istutorial' => $tutorial ? 1 : 0,
        ]);
    }
}
