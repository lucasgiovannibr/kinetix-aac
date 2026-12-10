<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\WorldHealth;
use App\Support\Worlds;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Histórico de online e saúde de cada mundo (pico, média, tempo no ar, quedas). Toda a equipe vê. */
class WorldHealthController extends Controller
{
    public function index(Request $request): View
    {
        $world = Worlds::find((string) $request->query('world', '')) ?? Worlds::default();

        return view('admin.worlds.health', [
            'world' => $world,
            'worlds' => Worlds::all(),
            'summary' => WorldHealth::summary($world),
            'hourly' => WorldHealth::hourly($world),
            'daily' => WorldHealth::daily($world),
            'outages' => WorldHealth::outages($world),
        ]);
    }
}
