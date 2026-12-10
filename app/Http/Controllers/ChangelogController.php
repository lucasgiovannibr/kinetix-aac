<?php

namespace App\Http\Controllers;

use App\Models\Changelog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Changelog: versões do cliente e do servidor, da mais recente para a mais antiga, com filtro e busca. */
class ChangelogController extends Controller
{
    public function index(Request $request): View
    {
        $type = array_key_exists($t = (string) $request->query('type'), Changelog::TYPES) ? $t : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);
        $like = '%'.addcslashes($search, '%_\\').'%';

        $releases = Changelog::published()
            ->when($type !== '', fn ($q) => $q->where('type', $type))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('version', 'like', $like)->orWhere('entries', 'like', $like)))
            ->newest()
            ->paginate(10)
            ->withQueryString();

        // Última versão de cada categoria: cards do topo e selo "Mais recente".
        $latest = collect(array_keys(Changelog::TYPES))
            ->mapWithKeys(fn ($key) => [$key => Changelog::published()->where('type', $key)->newest()->first()]);

        // Abas de categoria (mantêm a busca atual).
        $searchQuery = $search !== '' ? $search : null;
        $typeTabs = ['' => ['label' => 'Todas', 'icon' => 'layers', 'href' => route('changelog', ['search' => $searchQuery])]];
        foreach (Changelog::TYPES as $key => [$label, $icon, $description]) {
            $typeTabs[$key] = ['label' => $label, 'icon' => $icon, 'hint' => $description, 'href' => route('changelog', ['type' => $key, 'search' => $searchQuery])];
        }

        return view('changelog.index', [
            'releases' => $releases,
            'latest' => $latest,
            'latestIds' => $latest->filter()->pluck('id')->all(),
            'types' => Changelog::TYPES,
            'typeTabs' => $typeTabs,
            'type' => $type,
            'search' => $search,
        ]);
    }
}
