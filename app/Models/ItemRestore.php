<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Devolução de itens feita pela equipe. Crie com App\Support\ItemBackup::restore(). */
class ItemRestore extends Model
{
    /** Situação: chave => [nome, cor do selo, explicação]. */
    public const STATUSES = [
        'waiting' => ['Esperando o jogador entrar', 'info', 'Os itens estão na caixa de entrada e aparecem no próximo login.'],
        'delivered' => ['Entregue', 'success', 'O jogo já carregou os itens.'],
        'lost' => ['Não chegou', 'danger', 'O personagem estava no jogo e o save passou por cima. Pode devolver de novo.'],
        'undone' => ['Desfeita', 'neutral', 'A equipe tirou os itens antes de o jogador entrar.'],
    ];

    /** Situações em que os itens contam como devolvidos. */
    public const GIVEN = ['waiting', 'delivered'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['items' => 'array', 'snapshot_taken_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    /** "2x boots of haste, 100x gold coin" */
    public function itemsText(): string
    {
        return implode(', ', array_map(fn (array $i) => "{$i['count']}x {$i['name']}", $this->items));
    }
}
