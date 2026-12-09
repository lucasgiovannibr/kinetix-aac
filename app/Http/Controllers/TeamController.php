<?php

namespace App\Http\Controllers;

use App\Models\Canary\PlayerOnline;
use Illuminate\Support\Facades\DB;

/** Equipe: personagens com grupo de staff no Canary (data/XML/groups.xml). */
class TeamController extends Controller
{
    /** group_id => [título, é staff (todos os mundos) ou tutor]. */
    public const GROUPS = [
        6 => ['Administradores', 'staff'],
        5 => ['Community Managers', 'staff'],
        4 => ['Gamemasters', 'staff'],
        3 => ['Senior Tutors', 'tutor'],
        2 => ['Tutors', 'tutor'],
    ];

    public function index()
    {
        $rows = DB::connection('canary')->table('players')
            ->where('group_id', '>=', 2)->where('deletion', 0)
            ->whereNotIn('name', config('ot.team.hidden_names', []))
            ->orderBy('name')->get(['id', 'name', 'group_id']);
        $online = PlayerOnline::whereIn('player_id', $rows->pluck('id'))->pluck('player_id')->all();

        $groups = [];
        foreach (self::GROUPS as $id => [$title, $kind]) {
            $members = $rows->filter(fn ($p) => min((int) $p->group_id, 6) === $id)
                ->map(fn ($p) => ['name' => $p->name, 'online' => in_array($p->id, $online, true)])->values()->all();
            $groups[$id] = ['title' => $title, 'kind' => $kind, 'members' => $members];
        }

        return view('pages.team', ['groups' => $groups]);
    }
}
