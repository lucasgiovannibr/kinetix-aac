<?php

namespace App\Models;

use Database\Factories\NewsFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    /** @use HasFactory<NewsFactory> */
    use HasFactory;

    public const CATEGORIES = ['updates' => 'Updates', 'events' => 'Events', 'community' => 'Community', 'guides' => 'Guides'];

    /** Tipos: notícia completa (página própria), item da lista "Últimas Atualizações" e dica do client (/hints). */
    public const TYPES = ['article' => 'Notícia', 'ticker' => 'Atualização rápida', 'hint' => 'Dica do client'];

    /** Situação no painel (ver status()). */
    public const STATUSES = ['draft' => 'Rascunho', 'scheduled' => 'Agendada', 'published' => 'Publicada'];

    protected $table = 'news';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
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
