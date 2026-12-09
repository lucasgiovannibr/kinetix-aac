<?php

namespace App\Http\Controllers;

use App\Models\GuildEvent;
use App\Support\Guilds;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Registro de eventos da guilda (só membros veem). */
class GuildEventController extends Controller
{
    public function index(string $name): View
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.events', $guild);

        return view('guilds.events', [
            'guild' => $guild,
            'events' => GuildEvent::where('guild_id', $guild->id)->latest('id')->paginate(30),
        ]);
    }
}
