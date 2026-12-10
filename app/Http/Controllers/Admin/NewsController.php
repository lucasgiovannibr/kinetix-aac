<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveNewsRequest;
use App\Models\News;
use App\Models\StaffAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Notícias do site (notícias completas, atualizações rápidas e dicas do client) pelo painel da equipe. */
class NewsController extends Controller
{
    /** Abas da lista: os tipos e o Compendium (que reúne notícias de qualquer tipo). */
    private const TABS = ['' => 'Todas', 'article' => 'Notícias', 'ticker' => 'Atualizações rápidas', 'hint' => 'Dicas do client', 'compendium' => 'Compendium'];

    public function index(Request $request): View
    {
        $tab = array_key_exists($t = (string) $request->query('type'), self::TABS) ? $t : '';
        $status = array_key_exists($s = (string) $request->query('status'), News::STATUSES) ? $s : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);

        $inTab = fn ($q, string $tab) => match ($tab) {
            '' => $q,
            'compendium' => $q->whereNotNull('compendium'),
            default => $q->where('type', $tab),
        };
        $byStatus = fn ($q, string $status) => match ($status) {
            'draft' => $q->whereNull('published_at'),
            'scheduled' => $q->where('published_at', '>', now()),
            'published' => $q->published(),
            default => $q,
        };

        $news = News::query()
            ->tap(fn ($q) => $inTab($q, $tab))
            ->tap(fn ($q) => $byStatus($q, $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', $like = '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('summary', 'like', $like)))
            ->orderByRaw('published_at is null desc')
            ->latest('published_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $tabCounts = News::toBase()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');
        $tabs = collect(self::TABS)->map(fn (string $label, string $key) => [
            'label' => $label,
            'href' => route('admin.news', array_filter(['type' => $key, 'status' => $status, 'search' => $search])),
            'count' => match ($key) {
                '' => $tabCounts->sum(),
                'compendium' => News::whereNotNull('compendium')->count(),
                default => (int) ($tabCounts[$key] ?? 0),
            },
        ])->all();

        return view('admin.news.index', [
            'news' => $news, 'tab' => $tab, 'status' => $status, 'search' => $search,
            'tabs' => $tabs, 'statuses' => News::STATUSES,
            // Contagens da situação dentro da aba aberta.
            'counts' => collect(['' => ''] + News::STATUSES)
                ->map(fn ($label, $key) => $byStatus($inTab(News::query(), $tab), (string) $key)->count())->all(),
            'newType' => array_key_exists($tab, News::TYPES) ? $tab : 'article',
        ]);
    }

    public function create(Request $request): View
    {
        $type = array_key_exists($t = (string) $request->query('type'), News::TYPES) ? $t : 'article';

        return $this->form(new News(['type' => $type, 'category' => 'updates']));
    }

    public function store(SaveNewsRequest $request): RedirectResponse
    {
        $news = News::create($request->newsData());
        $this->audit('news.create', $news);

        return redirect()->route('admin.news.edit', $news)->with('status', 'Notícia criada.');
    }

    public function edit(News $news): View
    {
        return $this->form($news);
    }

    public function update(SaveNewsRequest $request, News $news): RedirectResponse
    {
        $news->fill($request->newsData());
        $changed = array_keys($news->getDirty());
        $news->save();

        if ($changed !== []) {
            $this->audit('news.update', $news, ['changed' => $changed]);
        }

        return redirect()->route('admin.news.edit', $news)->with('status', 'Notícia salva.');
    }

    public function destroy(News $news): RedirectResponse
    {
        $this->audit('news.delete', $news, ['type' => $news->type, 'published_at' => $news->published_at?->toIso8601String()]);
        $news->delete();

        return redirect()->route('admin.news')->with('status', 'Notícia excluída.');
    }

    /** Mostra a notícia como ela vai aparecer no site, mesmo sendo rascunho. */
    public function preview(News $news): View
    {
        return view('news.show', ['article' => $news]);
    }

    private function form(News $news): View
    {
        return view('admin.news.form', [
            'news' => $news, 'types' => News::TYPES, 'categories' => News::CATEGORIES,
            'compendiumCategories' => News::COMPENDIUM,
            // Grupos possíveis: notícias do Compendium que não estão dentro de outro grupo (nem a própria).
            'compendiumGroups' => News::whereNotNull('compendium')->whereNull('compendium_parent_id')
                ->when($news->exists, fn ($q) => $q->whereKeyNot($news->id))
                ->orderBy('title')->pluck('title', 'id')->all(),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function audit(string $action, News $news, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'news', 'id' => $news->id, 'label' => $news->title], data: $data);
    }
}
