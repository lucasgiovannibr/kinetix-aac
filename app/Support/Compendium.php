<?php

namespace App\Support;

use App\Models\News;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Notícias do Compendium do OTClient (modules/game_compendium), servidas pelo /api/login com type "news".
 *
 * O client guarda as notícias em cache e só troca pelo que recebeu quando `lastupdatetimestamp` é maior que o
 * da cópia dele. Por isso o carimbo considera também quando algo saiu do Compendium (ver touch()).
 */
class Compendium
{
    private const TOUCHED_KEY = 'news.compendium.touched';

    /** Marca que o Compendium mudou (notícia saiu dele ou foi excluída). */
    public static function touch(): void
    {
        Cache::forever(self::TOUCHED_KEY, now()->timestamp);
    }

    /**
     * @return array{gamenews: list<array<string, mixed>>, lastupdatetimestamp: int, maxeditdate: int, isreturner: bool, showrewardnews: bool}
     */
    public static function payload(): array
    {
        $news = self::entries();
        $updated = self::updatedAt($news);

        return [
            'gamenews' => self::format($news),
            'lastupdatetimestamp' => $updated,
            'maxeditdate' => $updated,
            'isreturner' => false,
            'showrewardnews' => false,
        ];
    }

    /** @return Collection<int, News> */
    private static function entries(): Collection
    {
        return News::query()->inCompendium()
            ->orderBy('compendium_parent_id')
            ->latest('published_at')
            ->latest('id')
            ->get();
    }

    /**
     * Grupos (GROUP HEADER) são as notícias que têm outras dentro; as de dentro levam o id do grupo.
     *
     * @param  Collection<int, News>  $news
     * @return list<array<string, mixed>>
     */
    private static function format(Collection $news): array
    {
        $ids = $news->pluck('id')->all();
        $groups = $news->pluck('compendium_parent_id')->filter(fn ($id) => in_array($id, $ids, true))->unique()->all();

        return $news->map(fn (News $item) => [
            'id' => $item->id,
            'headline' => $item->title,
            'message' => self::absoluteUrls($item->compendiumHtml()),
            'category' => $item->compendium,
            'type' => in_array($item->id, $groups, true) ? 'GROUP HEADER' : 'REGULAR',
            'groupheaderid' => in_array($item->compendium_parent_id, $ids, true) ? $item->compendium_parent_id : 0,
            'publishdate' => $item->published_at->timestamp,
            'unlocklevel' => 0,
            'isread' => false,
            'campaignid' => 0,
        ])->values()->all();
    }

    /** @param  Collection<int, News>  $news */
    private static function updatedAt(Collection $news): int
    {
        return (int) max(
            (int) Cache::get(self::TOUCHED_KEY, 0),
            (int) $news->max(fn (News $item) => $item->updated_at?->timestamp ?? 0),
            (int) $news->max(fn (News $item) => $item->published_at->timestamp),
        );
    }

    /** O client só carrega imagens e abre links com endereço completo (http/https). */
    private static function absoluteUrls(string $html): string
    {
        return (string) preg_replace_callback(
            '/\b(src|href)=(["\'])\/(?!\/)([^"\']*)\2/i',
            fn (array $m) => $m[1].'='.$m[2].url('/'.$m[3]).$m[2],
            $html,
        );
    }
}
