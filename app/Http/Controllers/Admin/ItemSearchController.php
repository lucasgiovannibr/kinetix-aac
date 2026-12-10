<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Support\ItemSearch;
use App\Support\Worlds;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Busca de itens: quais personagens têm um item e onde ele está guardado (só leitura). */
class ItemSearchController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(StaffPermission::PlayersView->value, Worlds::default());

        $search = mb_substr(trim((string) $request->query('q')), 0, 60);
        $resolved = ItemSearch::resolve($search);

        return view('admin.items.index', [
            'search' => $search,
            'item' => $resolved['item'],
            'suggestions' => $resolved['suggestions'],
            'catalog' => $resolved['catalog'],
            'result' => $resolved['item'] ? ItemSearch::holders($resolved['item']['ids']) : null,
            'places' => array_map(fn (array $place) => $place[3], ItemSearch::PLACES),
        ]);
    }
}
