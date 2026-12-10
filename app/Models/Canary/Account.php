<?php

namespace App\Models\Canary;

use App\Models\StaffMember;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Conta do jogo (tabela `accounts` do Canary) usada também como usuário do site.
 *
 * A senha segue o `passwordType` do config.lua do servidor (hoje "sha1"),
 * por isso NÃO usamos o Hash do Laravel: o servidor precisa validar o mesmo valor.
 */
class Account extends Authenticatable
{
    use Notifiable;

    protected $connection = 'canary';

    protected $table = 'accounts';

    public $timestamps = false;

    protected $fillable = ['name', 'email', 'password', 'creation'];

    protected $hidden = ['password'];

    public static function hashPassword(string $plain): string
    {
        return sha1($plain);
    }

    public function checkPassword(string $plain): bool
    {
        return hash_equals(strtolower((string) $this->password), self::hashPassword($plain));
    }

    /** A tabela do Canary não tem remember_token: desativamos "lembrar-me". */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function players(): HasMany
    {
        return $this->hasMany(Player::class, 'account_id');
    }

    /** Cargo da conta na equipe do site (null = não é da equipe). Fica no banco do site, não no do jogo. */
    public function staffMember(): HasOne
    {
        return $this->hasOne(StaffMember::class, 'account_id');
    }

    /** Dias de VIP restantes (premdays do Canary). */
    public function getVipDaysAttribute(): int
    {
        return (int) $this->premdays;
    }

    /** Saldo total de Coins: não transferíveis (coins) + transferíveis (coins_transferable). */
    public function totalCoins(): int
    {
        return (int) $this->coins + (int) $this->coins_transferable;
    }
}
