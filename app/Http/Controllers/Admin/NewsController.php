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
    public function index(Request $request): View
    {
        $type = array_key_exists($t = (string) $request->query('type'), News::TYPES) ? $t : '';
        $status = array_key_exists($s = (string) $request->query('status'), News::STATUSES) ? $s : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);

        $news = News::query()
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($status === 'draft', fn ($q) => $q->whereNull('published_at'))
            ->when($status === 'scheduled', fn ($q) => $q->where('published_at', '>', now()))
            ->when($status === 'published', fn ($q) => $q->published())
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderByRaw('published_at is null desc')
            ->latest('published_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.news.index', [
            'news' => $news, 'type' => $type, 'status' => $status, 'search' => $search,
            'types' => News::TYPES, 'statuses' => News::STATUSES,
            'counts' => [
                '' => News::count(),
                'draft' => News::whereNull('published_at')->count(),
                'scheduled' => News::where('published_at', '>', now())->count(),
                'published' => News::published()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return $this->form(new News(['type' => 'article', 'category' => 'updates']));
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
        return view('admin.news.form', ['news' => $news, 'types' => News::TYPES, 'categories' => News::CATEGORIES]);
    }

    /** @param  array<string, mixed>  $data */
    private function audit(string $action, News $news, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'news', 'id' => $news->id, 'label' => $news->title], data: $data);
    }
}
