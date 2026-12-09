<?php

namespace App\Http\Controllers;

use App\Support\Highscores;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class HighscoreController extends Controller
{
    public function index(Request $request)
    {
        $category = array_key_exists($c = (string) $request->query('category'), Highscores::CATEGORIES) ? $c : 'experience';
        $vocation = array_key_exists($v = (int) $request->query('vocation', 0), Highscores::VOCATIONS) ? $v : 0;
        $types = array_values(array_intersect((array) $request->query('type', []), array_keys(Highscores::WORLD_TYPES)));

        ['rows' => $rows, 'updated_at' => $updatedAt] = Highscores::get($category, $vocation, $types);

        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, Highscores::PER_PAGE)->values(), $rows->count(), Highscores::PER_PAGE, $page,
            ['path' => $request->url(), 'query' => $request->except('page')],
        );

        return view('highscores.index', [
            'players' => $paginator,
            'offset' => ($page - 1) * Highscores::PER_PAGE,
            'category' => $category,
            'vocation' => $vocation,
            'types' => $types,
            'updatedAt' => $updatedAt,
            'valueTitle' => Highscores::CATEGORIES[$category][2],
        ]);
    }
}
