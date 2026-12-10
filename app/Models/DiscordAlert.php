<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Alerta já enviado ao canal da equipe no Discord. Crie por App\Support\DiscordAlerts. */
class DiscordAlert extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    public const KINDS = [
        'world_down' => 'Mundo fora do ar',
        'uncredited' => 'Pedido pago sem crédito',
        'late_ticket' => 'Ticket fora do prazo',
        'fraud' => 'Alerta grave de fraude',
        'coin_approval' => 'Ajuste de coins esperando aprovação',
        'reports' => 'Denúncias acumuladas',
        'test' => 'Mensagem de teste',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? $this->kind;
    }
}
