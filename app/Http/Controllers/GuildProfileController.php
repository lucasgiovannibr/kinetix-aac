<?php

namespace App\Http\Controllers;

use App\Models\GuildEvent;
use App\Models\GuildProfile;
use App\Support\GuildLogo;
use App\Support\Guilds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/** Perfil da guilda (líder e vice): descrição e logo no banco do site, MOTD em `guilds.motd` do Canary. */
class GuildProfileController extends Controller
{
    public function update(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.profile', $guild);
        $data = $request->validate([
            'motd' => ['nullable', 'string', 'max:'.Guilds::MOTD_MAX],
            'description' => ['nullable', 'string', 'max:'.Guilds::DESCRIPTION_MAX],
        ]);

        Guilds::db()->table('guilds')->where('id', $guild->id)->update(['motd' => trim((string) $data['motd'])]);
        GuildProfile::updateOrCreate(['guild_id' => $guild->id], ['description' => $this->cleanText($data['description'] ?? null)]);

        GuildEvent::record($guild->id, 'profile');

        return back()->with('status', 'Perfil da guilda salvo.');
    }

    public function storeLogo(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.profile', $guild);
        $request->validate([
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,gif', 'mimetypes:image/png,image/jpeg,image/gif', 'max:'.GuildLogo::MAX_KB],
        ]);

        try {
            $path = GuildLogo::store($guild->id, $request->file('logo'));
        } catch (RuntimeException) {
            return back()->withErrors(['logo' => 'Não foi possível ler esta imagem. Envie um PNG, JPG ou GIF.']);
        }
        GuildProfile::updateOrCreate(['guild_id' => $guild->id], ['logo_path' => $path])->touch();

        GuildEvent::record($guild->id, 'logo');

        return back()->with('status', 'Logo da guilda atualizado.');
    }

    public function destroyLogo(string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.profile', $guild);

        GuildLogo::delete($guild->id);
        GuildProfile::where('guild_id', $guild->id)->update(['logo_path' => null]);
        GuildEvent::record($guild->id, 'logo_removed');

        return back()->with('status', 'Logo removido. A guilda volta a usar o escudo padrão.');
    }

    /** Serve o logo (o disco é privado; a URL leva ?v= da última troca, então pode ficar em cache). */
    public function showLogo(string $name): Response
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $path = GuildProfile::where('guild_id', $guild->id)->value('logo_path');
        abort_unless($path && Storage::disk(GuildLogo::DISK)->exists($path), 404);

        return Storage::disk(GuildLogo::DISK)->response($path, null, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    /** Texto puro: normaliza quebras de linha e corta linhas em branco em excesso. */
    private function cleanText(?string $text): ?string
    {
        $text = trim(preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", (string) $text)));

        return $text === '' ? null : $text;
    }
}
