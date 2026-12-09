<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountConnection extends Model
{
    public const PROVIDERS = ['google' => 'Conta Google', 'discord' => 'Conta Discord', 'twitch' => 'Conta Twitch'];

    protected $guarded = [];

    public static function configured(string $provider): bool
    {
        return filled(config("services.{$provider}.client_id")) && filled(config("services.{$provider}.client_secret"));
    }
}
