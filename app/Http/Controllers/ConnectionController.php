<?php

namespace App\Http\Controllers;

use App\Models\AccountConnection;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Contas conectadas (Google / Discord / Twitch) via OAuth2, sem pacote extra.
 * Logado: vincula a conta social. Visitante: entra na conta já vinculada.
 * Credenciais em config/services.php (GOOGLE_CLIENT_ID/SECRET, DISCORD_CLIENT_ID/SECRET).
 */
class ConnectionController extends Controller
{
    private const PROVIDERS = [
        'google' => [
            'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token' => 'https://oauth2.googleapis.com/token',
            'user' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'scope' => 'openid email profile',
        ],
        'discord' => [
            'authorize' => 'https://discord.com/oauth2/authorize',
            'token' => 'https://discord.com/api/oauth2/token',
            'user' => 'https://discord.com/api/users/@me',
            'scope' => 'identify',
        ],
        'twitch' => [
            'authorize' => 'https://id.twitch.tv/oauth2/authorize',
            'token' => 'https://id.twitch.tv/oauth2/token',
            'user' => 'https://api.twitch.tv/helix/users',
            'scope' => '',
        ],
    ];

    public function index(Request $request)
    {
        return view('account.security.connections', [
            'connections' => AccountConnection::where('account_id', $request->user()->id)->get()->keyBy('provider'),
        ]);
    }

    public function redirect(Request $request, string $provider)
    {
        $cfg = $this->provider($provider);
        $state = Str::random(40);
        $request->session()->put("oauth_state.{$provider}", $state);

        if ($request->filled('back') && in_array($request->query('back'), ['twitch'], true)) {
            $request->session()->put("oauth_back.{$provider}", route('account.twitch'));
        }

        return redirect()->away($cfg['authorize'].'?'.http_build_query(array_filter([
            'client_id' => config("services.{$provider}.client_id"),
            'redirect_uri' => $this->callbackUrl($provider),
            'response_type' => 'code',
            'scope' => $cfg['scope'],
            'state' => $state,
            'prompt' => match ($provider) {
                'google' => 'select_account', 'discord' => 'none', default => null
            },
            'force_verify' => $provider === 'twitch' ? 'true' : null,
        ], fn ($v) => $v !== null && $v !== '')));
    }

    public function callback(Request $request, string $provider)
    {
        $cfg = $this->provider($provider);
        $back = Auth::check() ? $request->session()->pull("oauth_back.{$provider}", route('account.connections')) : route('login');

        $expected = $request->session()->pull("oauth_state.{$provider}");
        if (! $expected || ! hash_equals($expected, (string) $request->query('state')) || ! $request->filled('code')) {
            return redirect($back)->withErrors(['connection' => 'Não foi possível confirmar a conta. Tente novamente.']);
        }

        $token = Http::asForm()->acceptJson()->post($cfg['token'], [
            'client_id' => config("services.{$provider}.client_id"),
            'client_secret' => config("services.{$provider}.client_secret"),
            'grant_type' => 'authorization_code',
            'code' => $request->query('code'),
            'redirect_uri' => $this->callbackUrl($provider),
        ])->json('access_token');
        $user = $token ? Http::withToken($token)->acceptJson()
            ->withHeaders($provider === 'twitch' ? ['Client-Id' => config('services.twitch.client_id')] : [])
            ->get($cfg['user'])->json() : null;
        if ($provider === 'twitch') {
            $user = $user['data'][0] ?? null; // Helix devolve {data: [{id, login, display_name}]}
        }
        $id = (string) ($user['sub'] ?? $user['id'] ?? '');
        if ($id === '') {
            return redirect($back)->withErrors(['connection' => 'O serviço não respondeu. Tente novamente.']);
        }
        $name = $user['email'] ?? $user['global_name'] ?? $user['display_name'] ?? $user['username'] ?? $user['login'] ?? null;
        if ($provider === 'twitch' && ! empty($user['login'])) {
            $name = $user['login'];
        }

        $existing = AccountConnection::where('provider', $provider)->where('provider_id', $id)->first();

        // Visitante: entrar pela conta social vinculada.
        if (! Auth::check()) {
            if (! $existing || ! ($account = Account::find($existing->account_id))) {
                return redirect()->route('login')->withErrors(['login' => 'Esta conta '.ucfirst($provider).' não está vinculada a nenhuma conta do jogo.']);
            }
            Auth::login($account);
            $request->session()->regenerate();

            return redirect()->intended(route('account'));
        }

        $accountId = $request->user()->id;
        if ($existing && $existing->account_id !== $accountId) {
            return redirect($back)->withErrors(['connection' => 'Esta conta '.ucfirst($provider).' já está vinculada a outra conta do jogo.']);
        }
        AccountConnection::updateOrCreate(['account_id' => $accountId, 'provider' => $provider], ['provider_id' => $id, 'provider_name' => $name]);
        AccountEvent::record($accountId, 'connection_add', AccountConnection::PROVIDERS[$provider].($name ? ": {$name}" : ''));

        return redirect($back)->with('status', AccountConnection::PROVIDERS[$provider].' vinculada.');
    }

    public function destroy(Request $request, string $provider)
    {
        $this->provider($provider, requireConfig: false);
        if (AccountConnection::where('account_id', $request->user()->id)->where('provider', $provider)->delete()) {
            AccountEvent::record($request->user()->id, 'connection_remove', AccountConnection::PROVIDERS[$provider]);
        }

        return back()->with('status', AccountConnection::PROVIDERS[$provider].' desvinculada.');
    }

    private function provider(string $provider, bool $requireConfig = true): array
    {
        abort_unless(isset(self::PROVIDERS[$provider]), 404);
        abort_if($requireConfig && ! AccountConnection::configured($provider), 404);

        return self::PROVIDERS[$provider];
    }

    private function callbackUrl(string $provider): string
    {
        return route('connections.callback', $provider);
    }
}
