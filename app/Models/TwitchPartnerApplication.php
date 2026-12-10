<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TwitchPartnerApplication extends Model
{
    public const STATUSES = ['pending' => 'Em análise', 'approved' => 'Aprovado', 'rejected' => 'Recusado'];

    /** Mensagens prontas que a equipe pode mandar ao streamer (sugestões do campo Mensagem). */
    public const NOTES = [
        'Bem-vindo ao programa de parceiros! Bora de live.',
        'Aprovado! Lembre de manter a webcam nas lives.',
        'Recusado: as lives precisam ter webcam.',
        'Recusado: as lives precisam ser exclusivamente do servidor.',
        'Recusado: não encontramos lives recentes no canal. Pode se inscrever de novo depois.',
        'Parceria encerrada: as regras do programa não estão sendo seguidas.',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'decided_by');
    }

    public function statusVariant(): string
    {
        return ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$this->status] ?? 'neutral';
    }
}
