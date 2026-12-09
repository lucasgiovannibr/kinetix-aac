<?php

namespace App\Providers;

use App\Models\Canary\BoostedBoss;
use App\Models\Canary\BoostedCreature;
use App\Models\Canary\PlayerOnline;
use App\Policies\GuildPolicy;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    private function boosted(?object $row): ?array
    {
        return $row ? ['boostname' => $row->boostname] : null;
    }

    public function boot(): void
    {
        foreach (GuildPolicy::ABILITIES as $ability => $method) {
            Gate::define($ability, [GuildPolicy::class, $method]);
        }

        // Dados do servidor para o layout (barra superior e widgets laterais).
        // Cache curto e tolerante a falha: se o banco do jogo estiver fora, o site continua no ar.
        View::composer('layouts.app', function ($view) {
            $view->with('server', Cache::remember('server.widgets', 30, function () {
                try {
                    return [
                        'online' => PlayerOnline::count(),
                        // Só dados simples: o cache não deserializa models Eloquent.
                        'creature' => $this->boosted(BoostedCreature::orderByDesc('date')->first()),
                        'boss' => $this->boosted(BoostedBoss::orderByDesc('date')->first()),
                        'db_ok' => true,
                    ];
                } catch (Throwable) {
                    return ['online' => null, 'creature' => null, 'boss' => null, 'db_ok' => false];
                }
            }));
        });
    }
}
