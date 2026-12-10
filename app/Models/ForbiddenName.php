<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * Nome ou palavra proibida em personagens e guildas (ofensas, cargos da equipe, marcas, nomes de NPC...).
 * A comparação ignora maiúsculas e espaços repetidos. Vale para o site, o client e as trocas de nome.
 */
class ForbiddenName extends Model
{
    protected $guarded = [];

    /** Formas de comparar: chave => [nome, explicação, exemplo]. */
    public const MATCHES = [
        'word' => ['Palavra', 'Bloqueia quando uma das palavras do nome é igual ao termo.', '"gm" bloqueia "Gm Lucas", mas não "Sigma".'],
        'contains' => ['Contém', 'Bloqueia quando o termo aparece em qualquer parte do nome.', '"admin" bloqueia "Superadmin" e "Admin Lucas".'],
        'exact' => ['Nome exato', 'Bloqueia só o nome inteiro igual ao termo.', '"Rook Sample" bloqueia só "Rook Sample".'],
    ];

    private const CACHE_KEY = 'forbidden-names';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Canary\Account::class, 'created_by');
    }

    public function matchLabel(): string
    {
        return self::MATCHES[$this->match][0] ?? $this->match;
    }

    /** Minúsculas e espaços simples: é assim que termos e nomes são comparados. */
    public static function normalize(string $text): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtolower($text)));
    }

    /** O termo bloqueia este nome (já normalizado)? */
    public static function blocks(string $term, string $match, string $name): bool
    {
        return match ($match) {
            'exact' => $name === $term,
            'contains' => str_contains($name, $term) || str_contains(str_replace(' ', '', $name), str_replace(' ', '', $term)),
            default => preg_match('/(^| )'.preg_quote($term, '/').'( |$)/', $name) === 1,
        };
    }

    /**
     * A primeira regra que bloqueia o nome, ou null. A lista fica em cache (dados simples) até alguém mudar uma regra.
     *
     * @return array{term: string, match: string, reason: ?string}|null
     */
    public static function firstMatch(string $name): ?array
    {
        $name = self::normalize($name);
        if ($name === '') {
            return null;
        }
        $rules = Cache::rememberForever(self::CACHE_KEY, fn () => self::query()->orderBy('id')->get(['term', 'match', 'reason'])
            ->map(fn (self $rule) => ['term' => $rule->term, 'match' => $rule->match, 'reason' => $rule->reason])->all());

        foreach ($rules as $rule) {
            if (self::blocks($rule['term'], $rule['match'], $name)) {
                return $rule;
            }
        }

        return null;
    }
}
