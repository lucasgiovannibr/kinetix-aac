<?php

namespace App\Models;

use App\Support\Compendium;
use Database\Factories\NewsFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class News extends Model
{
    /** @use HasFactory<NewsFactory> */
    use HasFactory;

    public const CATEGORIES = ['updates' => 'Updates', 'events' => 'Events', 'community' => 'Community', 'guides' => 'Guides'];

    /** Tipos: notícia completa (página própria), item da lista "Últimas Atualizações" e dica do client (/hints). */
    public const TYPES = ['article' => 'Notícia', 'ticker' => 'Atualização rápida', 'hint' => 'Dica do client'];

    /** Categorias do Compendium do OTClient (valor enviado ao client => nome no painel), na ordem do client. */
    public const COMPENDIUM = [
        'MAJOR UPDATES' => 'Grandes atualizações',
        'PLAYER GUIDE' => 'Guia do jogador',
        'CLIENT FEATURES' => 'Recursos do client',
        'USEFUL INFO' => 'Informações úteis',
        'SUPPORT' => 'Suporte',
    ];

    /** Situação no painel (ver status()). */
    public const STATUSES = ['draft' => 'Rascunho', 'scheduled' => 'Agendada', 'published' => 'Publicada'];

    protected $table = 'news';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Sair do Compendium não muda nenhuma notícia que continua lá: avisa o client por outro carimbo.
        static::saved(function (News $news) {
            if (! $news->wasChanged('compendium')) {
                return;
            }
            if ($news->getOriginal('compendium') !== null) {
                Compendium::touch();
            }
            // Grupo que troca de categoria leva as notícias de dentro junto; grupo que sai do Compendium as solta.
            $news->compendium === null
                ? $news->compendiumChildren()->update(['compendium_parent_id' => null])
                : $news->compendiumChildren()->update(['compendium' => $news->compendium]);
        });
        static::deleted(function (News $news) {
            if ($news->compendium !== null) {
                Compendium::touch();
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Publicadas e marcadas para o Compendium do client. */
    public function scopeInCompendium(Builder $query): Builder
    {
        return $query->published()->whereNotNull('compendium');
    }

    /** Grupo do Compendium em que esta notícia aparece. */
    public function compendiumParent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'compendium_parent_id');
    }

    /** Notícias dentro deste grupo do Compendium. */
    public function compendiumChildren(): HasMany
    {
        return $this->hasMany(self::class, 'compendium_parent_id');
    }

    public function compendiumLabel(): ?string
    {
        return $this->compendium ? (self::COMPENDIUM[$this->compendium] ?? $this->compendium) : null;
    }

    /** Conteúdo mostrado no Compendium: o texto da notícia completa ou o resumo dos outros tipos. */
    public function compendiumHtml(): string
    {
        return $this->type === 'article' && trim((string) $this->body) !== ''
            ? $this->bodyHtml()
            : self::asHtml((string) $this->summary, paragraphs: true);
    }

    /** draft (sem data), scheduled (data futura) ou published. */
    public function status(): string
    {
        return match (true) {
            $this->published_at === null => 'draft',
            $this->published_at->isFuture() => 'scheduled',
            default => 'published',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status()];
    }

    /** Variante do <x-badge> para a situação. */
    public function statusVariant(): string
    {
        return ['draft' => 'neutral', 'scheduled' => 'info', 'published' => 'success'][$this->status()];
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    /** Ícone e cor do selo do tipo no painel. */
    public function typeIcon(): string
    {
        return ['article' => 'newspaper', 'ticker' => 'zap', 'hint' => 'lightbulb'][$this->type] ?? 'file-text';
    }

    public function typeVariant(): string
    {
        return ['article' => 'info', 'ticker' => 'gold', 'hint' => 'purple'][$this->type] ?? 'neutral';
    }

    /** Já passou do fim da exibição (expires_at). */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Primeira linha de texto da notícia, sem HTML, para a lista do painel. */
    public function excerpt(int $length = 90): string
    {
        $text = trim((string) ($this->summary ?: $this->body));

        return Str::limit(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($text)))), $length);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? 'Updates';
    }

    public function categoryIcon(): string
    {
        return '/images/news/categories/'.(array_key_exists($this->category, self::CATEGORIES) ? $this->category : 'updates').'.gif';
    }

    public function url(): string
    {
        return '/news/'.($this->slug ?: $this->id);
    }

    /** "05 de dez. de 2026" */
    public function shortDate(): string
    {
        return $this->published_at->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y');
    }

    /** Linha da lista "Últimas Atualizações": "[Título] - texto" (resumo pode ter HTML). */
    public function tickerHtml(): string
    {
        $title = trim((string) $this->title);
        $summary = self::asHtml((string) $this->summary);

        // Resumo que já traz o título em negrito não precisa repeti-lo.
        return '<p><strong>'.e($title).'</strong> - '.$summary.'</p>';
    }

    /** Corpo da notícia: HTML do editor ou texto puro (parágrafos separados por linha em branco). */
    public function bodyHtml(): string
    {
        return self::asHtml((string) $this->body, paragraphs: true);
    }

    private static function asHtml(string $value, bool $paragraphs = false): string
    {
        if ($value !== strip_tags($value)) {
            return $value; // conteúdo HTML escrito pela equipe (painel/seed)
        }

        if (! $paragraphs) {
            return e($value);
        }

        return collect(preg_split("/\n{2,}/", $value))
            ->filter(fn ($p) => trim($p) !== '')
            ->map(fn ($p) => '<p>'.nl2br(e(trim($p))).'</p>')
            ->implode('');
    }
}
