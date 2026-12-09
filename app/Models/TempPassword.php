<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TempPassword extends Model
{
    protected $table = 'account_temp_passwords';

    protected $primaryKey = 'account_id';

    public $incrementing = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'last_used_at' => 'datetime'];
    }

    public function isActive(): bool
    {
        return $this->expires_at->isFuture();
    }

    /** Gera (ou troca) a senha temporária da conta e devolve o texto, mostrado uma única vez. */
    public static function issue(int $accountId, int $hours): string
    {
        $plain = Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4));
        $plain = strtr($plain, ['O' => '8', '0' => '9', 'I' => '7', 'L' => '4', '1' => '3']);

        static::updateOrCreate(['account_id' => $accountId], [
            'password_hash' => Hash::make($plain),
            'expires_at' => now()->addHours($hours),
            'last_used_at' => null,
        ]);

        return $plain;
    }

    /** Usada pelo login do client quando a senha normal não confere. */
    public static function check(int $accountId, string $plain): bool
    {
        $temp = static::find($accountId);
        if (! $temp || ! $temp->isActive() || $plain === '' || ! Hash::check($plain, $temp->password_hash)) {
            return false;
        }
        $temp->forceFill(['last_used_at' => now()])->save();

        return true;
    }
}
