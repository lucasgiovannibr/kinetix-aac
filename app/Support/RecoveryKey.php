<?php

namespace App\Support;

use App\Models\ShopOrder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** Recovery Key: chave comprada na Loja que permite trocar a senha sem acesso ao e-mail. */
class RecoveryKey
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sem 0/O e 1/I para não confundir

    public static function generate(): string
    {
        $chars = '';
        for ($i = 0; $i < 20; $i++) {
            $chars .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return implode('-', str_split($chars, 5));
    }

    public static function normalize(string $key): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $key));
    }

    public static function hash(string $key): string
    {
        return hash_hmac('sha256', self::normalize($key), (string) config('app.key'));
    }

    /** Cria a chave de um pedido pago (uma vez só por pedido). Substitui a chave anterior da conta. */
    public static function issueForOrder(ShopOrder $order): void
    {
        if (DB::table('account_recovery_keys')->where('shop_order_id', $order->id)->exists()) {
            return;
        }
        $key = self::generate();
        DB::table('account_recovery_keys')->updateOrInsert(
            ['account_id' => $order->account_id],
            ['key_hash' => self::hash($key), 'shop_order_id' => $order->id, 'reveal' => Crypt::encryptString($key), 'used_at' => null, 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public static function matches(int $accountId, string $key): bool
    {
        $hash = DB::table('account_recovery_keys')->where('account_id', $accountId)->whereNull('used_at')->value('key_hash');

        return $hash && hash_equals($hash, self::hash($key));
    }
}
