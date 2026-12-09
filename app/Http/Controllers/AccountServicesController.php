<?php

namespace App\Http\Controllers;

use App\Models\GameCode;
use App\Models\ShopOrder;
use App\Models\ShopSubscription;
use App\Support\RecoveryKey;
use App\Support\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Serviços da conta: assinaturas, Game Code e Recovery Key. */
class AccountServicesController extends Controller
{
    public function subscriptions(Request $request)
    {
        $account = $request->user();
        $endsAt = (int) $account->lastday > time() ? now()->setTimestamp((int) $account->lastday) : null;

        return view('account.subscriptions', [
            'subscription' => ShopSubscription::where('account_id', $account->id)->whereIn('status', ['active', 'past_due', 'trialing'])->latest()->first(),
            'vipEndsAt' => $endsAt,
            'freePremium' => (bool) config('ot.client.free_premium'),
        ]);
    }

    public function gameCode(Request $request)
    {
        return view('account.game-code', [
            'history' => DB::table('game_code_redemptions')
                ->join('game_codes', 'game_codes.id', '=', 'game_code_redemptions.game_code_id')
                ->where('game_code_redemptions.account_id', $request->user()->id)
                ->orderByDesc('game_code_redemptions.id')
                ->get(['game_codes.code', 'game_codes.coins', 'game_codes.vip_days', 'game_code_redemptions.created_at', 'game_code_redemptions.shop_order_id']),
        ]);
    }

    public function redeem(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:40']], ['code.required' => 'Digite o código.']);
        $account = $request->user();
        $code = GameCode::normalize($request->input('code'));

        $result = DB::transaction(function () use ($code, $account) {
            $game = GameCode::where('code', $code)->lockForUpdate()->first();
            if (! $game) {
                return 'Código inválido.';
            }
            if ($game->expires_at?->isPast()) {
                return 'Este código expirou.';
            }
            if ($game->uses >= $game->max_uses) {
                return 'Este código já foi usado.';
            }
            if (DB::table('game_code_redemptions')->where('game_code_id', $game->id)->where('account_id', $account->id)->exists()) {
                return 'Você já usou este código.';
            }

            // Vira um pedido pago de valor zero: o crédito usa o mesmo caminho da Loja (VIP espera sair do jogo).
            $order = ShopOrder::create([
                'account_id' => $account->id, 'product_type' => 'gamecode', 'product_id' => 'gamecode-'.$game->id,
                'product_name' => 'Game Code: '.$game->describe(), 'coins' => $game->coins, 'vip_days' => $game->vip_days,
                'amount' => 0, 'currency' => strtolower(config('ot.shop.currency')), 'status' => 'paid', 'paid_at' => now(),
            ]);
            $game->increment('uses');
            DB::table('game_code_redemptions')->insert(['game_code_id' => $game->id, 'account_id' => $account->id, 'shop_order_id' => $order->id, 'created_at' => now(), 'updated_at' => now()]);

            return $order;
        });

        if (is_string($result)) {
            return back()->withInput()->withErrors(['code' => $result]);
        }

        Shop::credit($result);
        $result->refresh();
        $msg = 'Código resgatado: '.str_replace('Game Code: ', '', $result->product_name).'.';
        if ($result->vip_days && ! $result->vip_credited_at) {
            $msg .= ' O VIP será creditado assim que todos os personagens da conta saírem do jogo.';
        }

        return redirect()->route('account.game-code')->with('status', $msg);
    }

    public function recoveryKey(Request $request)
    {
        $row = DB::table('account_recovery_keys')->where('account_id', $request->user()->id)->first();
        $pending = ShopOrder::where('account_id', $request->user()->id)->where('product_type', 'recovery_key')->where('status', 'pending')->latest()->first();

        return view('account.recovery-key', [
            'product' => Shop::product((string) (config('ot.shop.recovery_key.id') ?? '')),
            'row' => $row,
            'key' => $row?->reveal ? Crypt::decryptString($row->reveal) : null,
            'pending' => $pending,
        ]);
    }

    /** O dono confirma que anotou: a chave em texto é apagada e não aparece mais. */
    public function confirmRecoveryKey(Request $request)
    {
        DB::table('account_recovery_keys')->where('account_id', $request->user()->id)->update(['reveal' => null, 'updated_at' => now()]);

        return redirect()->route('account.manage')->with('status', 'Recovery Key guardada. Ela não será mostrada de novo.');
    }
}
