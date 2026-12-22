<?php

namespace App\Models;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Models\Canary\Account;
use App\Support\World;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Uma ação da equipe (quem, o quê, em quem, por quê, de onde). Registro permanente: não pode ser alterado nem
 * apagado pelo site. Crie sempre com StaffAuditLog::record().
 */
class StaffAuditLog extends Model
{
    public const UPDATED_AT = null;

    /** Nome das ações para exibir. Ação nova = uma linha aqui (sem ela, aparece o código da ação). */
    public const ACTIONS = [
        'staff.grant' => 'Cargo na equipe dado',
        'staff.revoke' => 'Cargo na equipe retirado',
        'staff.update' => 'Cargo na equipe alterado',
        'staff.permissions' => 'Permissões de um membro da equipe alteradas',
        'account.view' => 'Ficha da conta aberta',
        'account.freeze' => 'Conta congelada para análise',
        'account.unfreeze' => 'Conta liberada da análise',
        'alerts.test' => 'Mensagem de teste dos alertas no Discord',
        'note.create' => 'Nota interna escrita na conta',
        'note.delete' => 'Nota interna apagada',
        'account.sessions_end' => 'Sessões da conta encerradas',
        'account.password_reset' => 'Link de troca de senha enviado pela equipe',
        'account.2fa_disable' => 'Verificação em duas etapas desligada pela equipe',
        'account.email_change' => 'E-mail da conta trocado pela equipe',
        'account.deletion_cancel' => 'Exclusão da conta cancelada pela equipe',
        'players.rename' => 'Personagem renomeado pela equipe',
        'players.temple' => 'Personagem levado ao templo',
        'players.deletion_cancel' => 'Exclusão de personagem cancelada pela equipe',
        'items.restore' => 'Itens devolvidos a personagem',
        'items.undo' => 'Devolução de itens desfeita',
        'players.ban' => 'Conta banida',
        'players.unban' => 'Banimento retirado',
        'players.ipban' => 'IP banido',
        'players.ipunban' => 'Banimento de IP retirado',
        'players.namelock' => 'Nome de personagem bloqueado',
        'players.unnamelock' => 'Bloqueio de nome retirado',
        'requirement.create' => 'Pendência criada na conta',
        'requirement.cancel' => 'Pendência cancelada',
        'fraud.resolved' => 'Alerta de fraude resolvido',
        'fraud.dismissed' => 'Alerta de fraude marcado como falso positivo',
        'news.create' => 'Notícia criada',
        'news.update' => 'Notícia editada',
        'news.delete' => 'Notícia excluída',
        'changelog.create' => 'Versão do changelog criada',
        'changelog.update' => 'Versão do changelog editada',
        'changelog.delete' => 'Versão do changelog excluída',
        'poll.create' => 'Enquete criada',
        'poll.update' => 'Enquete editada',
        'poll.close' => 'Enquete encerrada',
        'poll.delete' => 'Enquete excluída',
        'ticket.reply' => 'Ticket respondido',
        'ticket.close' => 'Ticket fechado',
        'ticket.reopen' => 'Ticket reaberto',
        'ticket.note' => 'Nota interna no ticket',
        'ticket.assign' => 'Ticket atribuído',
        'ticket.category' => 'Categoria do ticket alterada',
        'ticket.priority' => 'Prioridade do ticket alterada',
        'ticket.unassign' => 'Ticket largado',
        'ticket.merge' => 'Tickets mesclados',
        'ticket.issue' => 'Ticket ligado a problema conhecido',
        'report.resolve' => 'Caso de denúncias encerrado',
        'issue.create' => 'Problema conhecido publicado',
        'issue.update' => 'Problema conhecido editado',
        'issue.resolve' => 'Problema conhecido resolvido',
        'issue.delete' => 'Problema conhecido excluído',
        'crash.delete' => 'Relatório de erro do client excluído',
        'reply.create' => 'Mensagem pronta criada',
        'reply.update' => 'Mensagem pronta editada',
        'reply.delete' => 'Mensagem pronta excluída',
        'schedule.create' => 'Evento marcado na agenda',
        'schedule.update' => 'Evento da agenda editado',
        'schedule.end' => 'Evento da agenda encerrado',
        'schedule.delete' => 'Evento da agenda excluído',
        'notice.create' => 'Aviso do site publicado',
        'notice.update' => 'Aviso do site editado',
        'notice.end' => 'Aviso do site encerrado',
        'notice.delete' => 'Aviso do site excluído',
        'names.add' => 'Nome proibido adicionado',
        'names.remove' => 'Nome proibido retirado',
        'house.evict' => 'Despejo de casa marcado',
        'house.transfer' => 'Transferência de casa marcada',
        'house.cancel' => 'Mudança de casa desmarcada',
        'guild.clear_description' => 'Descrição de guilda apagada',
        'guild.clear_motd' => 'Mensagem do dia de guilda apagada',
        'guild.remove_logo' => 'Logo de guilda removido',
        'guild.lock' => 'Perfil de guilda travado',
        'guild.unlock' => 'Perfil de guilda liberado',
        'guild.rename' => 'Guilda renomeada',
        'guild.dissolve' => 'Guilda dissolvida',
        'business.export' => 'Relatório do negócio exportado',
        'coins.adjust' => 'Coins ajustadas',
        'coins.export' => 'Extrato de coins exportado (CSV)',
        'coins.request' => 'Ajuste de coins pedido (aguarda aprovação)',
        'coins.approve' => 'Ajuste de coins aprovado',
        'coins.reject' => 'Ajuste de coins recusado',
        'coins.cancel' => 'Pedido de ajuste de coins cancelado',
        'order.credit' => 'Pedido creditado pela equipe',
        'order.export' => 'Pedidos exportados (CSV)',
        'code.create' => 'Código de resgate criado',
        'code.disable' => 'Código de resgate desativado',
        'code.update' => 'Código de resgate editado',
        'code.export' => 'Códigos exportados (CSV)',
        'partner.approve' => 'Parceiro da Twitch aprovado',
        'partner.reject' => 'Parceiro da Twitch recusado',
        'tutor.approve' => 'Tutor aprovado',
        'tutor.reject' => 'Candidatura a tutor recusada',
        'audit.export' => 'Log de auditoria exportado (CSV)',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('O log de auditoria não pode ser alterado.'));
        static::deleting(fn () => throw new LogicException('O log de auditoria não pode ser apagado.'));
    }

    /**
     * Registra uma ação. Sem `$actor`, usa a conta logada (ou nenhuma, quando roda pelo console).
     *
     * @param  array{type?: string, id?: int|null, label?: string|null}  $target
     * @param  array<string, mixed>  $data
     */
    public static function record(string $action, array $target = [], ?string $reason = null, array $data = [], ?World $world = null, ?Account $actor = null): self
    {
        $actor ??= auth()->user();
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return self::create([
            'account_id' => $actor?->id,
            'action' => $action,
            'world' => $world?->slug,
            'target_type' => $target['type'] ?? null,
            'target_id' => $target['id'] ?? null,
            'target_label' => $target['label'] ?? null,
            'reason' => $reason,
            'data' => $data ?: null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }

    /** Grupos de ações (prefixo do código da ação → nome), para os filtros rápidos do log. */
    public const GROUPS = [
        'staff' => 'Equipe', 'account' => 'Contas', 'players' => 'Jogadores', 'items' => 'Itens', 'coins' => 'Coins', 'order' => 'Pagamentos', 'audit' => 'Auditoria',
        'code' => 'Códigos', 'ticket' => 'Tickets', 'news' => 'Notícias', 'changelog' => 'Changelog', 'poll' => 'Enquetes',
        'partner' => 'Parceiros', 'requirement' => 'Pendências', 'fraud' => 'Antifraude', 'report' => 'Denúncias', 'crash' => 'Erros do client', 'note' => 'Notas internas', 'notice' => 'Avisos do site', 'schedule' => 'Agenda', 'reply' => 'Mensagens prontas', 'names' => 'Nomes proibidos', 'house' => 'Casas', 'guild' => 'Guildas', 'business' => 'Relatórios do negócio',
    ];

    /** Ações que mexem em dinheiro, acesso ou punição: aparecem destacadas no log. */
    public const SENSITIVE = ['items.restore', 'staff.permissions', 'staff.grant', 'staff.revoke', 'staff.update', 'coins.adjust', 'coins.approve', 'order.credit', 'players.ban', 'players.unban', 'players.ipban', 'players.ipunban', 'players.namelock', 'players.unnamelock', 'account.freeze', 'account.unfreeze', 'account.2fa_disable', 'account.email_change', 'account.password_reset', 'house.evict', 'house.transfer', 'guild.rename', 'guild.dissolve'];

    /** Páginas do painel de cada tipo de alvo: [rota, parâmetro, permissão]. */
    private const TARGET_PAGES = [
        'account' => ['admin.players.show', 'account', 'players.view'],
        'ticket' => ['admin.tickets.show', 'ticket', 'tickets.reply'],
        'order' => ['admin.payments.show', 'order', 'payments.view'],
        'game_code' => ['admin.codes.show', 'code', 'codes.manage'],
        'poll' => ['admin.polls.show', 'poll', 'polls.manage'],
        'news' => ['admin.news.edit', 'news', 'news.manage'],
        'changelog' => ['admin.changelog.edit', 'changelog', 'news.manage'],
        'house' => ['admin.houses.show', 'house', 'players.view'],
        'guild' => ['admin.guilds.show', 'guild', 'players.view'],
    ];

    public function isSensitive(): bool
    {
        return in_array($this->action, self::SENSITIVE, true);
    }

    /**
     * Link para a página do alvo no painel, se existir e se a conta puder abrir.
     * Ações de exclusão não têm link: o alvo não existe mais.
     */
    public function targetUrl(?Account $viewer): ?string
    {
        $page = self::TARGET_PAGES[$this->target_type] ?? null;
        if (! $page || ! $this->target_id || (str_ends_with($this->action, '.delete') || $this->action === 'guild.dissolve') || ! $viewer?->can($page[2])) {
            return null;
        }

        return route($page[0], [$page[1] => $this->target_id]);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    /**
     * O campo `data` em linhas legíveis para a tabela do log (ex.: "Cargo" => "Suporte → Gamemaster").
     *
     * @return array<string, string>
     */
    public function details(): array
    {
        // Números internos (ex.: id da mensagem do ticket) não ajudam quem lê o log.
        $data = array_diff_key((array) $this->data, ['message_id' => true]);

        // Antes/depois do mesmo formato viram uma linha por campo ("Cargo: Suporte → Gamemaster").
        if (isset($data['from'], $data['to']) && is_array($data['from']) && is_array($data['to'])) {
            foreach (array_unique([...array_keys($data['from']), ...array_keys($data['to'])]) as $key) {
                $before = self::formatValue($key, $data['from'][$key] ?? null);
                $after = self::formatValue($key, $data['to'][$key] ?? null);
                $data["{$key}_change"] = $before === $after ? $after : "{$before} → {$after}";
            }
            unset($data['from'], $data['to']);
        } elseif (array_key_exists('from', $data) && array_key_exists('to', $data)) {
            // Número é saldo de coins; texto é o valor trocado (e-mail, nome de personagem).
            $data[is_string($data['to']) ? 'value_change' : 'balance'] = self::formatValue('from', $data['from']).' → '.self::formatValue('to', $data['to']);
            unset($data['from'], $data['to']);
        }

        return collect($data)
            ->mapWithKeys(fn ($value, string $key) => [
                self::DATA_LABELS[str_replace('_change', '', $key)] ?? $key => str_ends_with($key, '_change') || $key === 'balance' ? $value : self::formatValue($key, $value),
            ])
            ->all();
    }

    /** Nome dos campos de `data` para exibir. */
    private const DATA_LABELS = [
        'changed' => 'Campos alterados', 'role' => 'Cargo', 'extra' => 'Liberadas além do cargo', 'removed' => 'Tiradas do cargo', 'worlds' => 'Mundos', 'via' => 'Feito por',
        'options' => 'Opções', 'votes' => 'Votos', 'results' => 'Resultado',
        'status' => 'Situação', 'type' => 'Tipo', 'published_at' => 'Publicada em', 'amount' => 'Quantidade',
        'coin_type' => 'Tipo de coin', 'balance' => 'Saldo', 'count' => 'Códigos criados', 'max_uses' => 'Usos por código',
        'codes' => 'Códigos', 'coins' => 'Coins creditadas', 'vip' => 'VIP creditado', 'filters' => 'Filtros',
        'value' => 'Mudança', 'character' => 'Personagem', 'items' => 'Itens', 'copy' => 'Cópia usada', 'town' => 'Cidade', 'method' => 'Método', 'sessions' => 'Sessões encerradas',
        'duration' => 'Duração', 'ips' => 'IPs', 'level' => 'Nível', 'review_at' => 'Revisar até', 'frozen_at' => 'Congelada em', 'due_at' => 'Prazo', 'starts_at' => 'Início', 'ends_at' => 'Fim',
        'ticket_id' => 'Ticket', 'reason' => 'Motivo original', 'body' => 'Nota apagada', 'requested_by' => 'Pedido por', 'approval' => 'Nº do pedido',
        'owner' => 'Dono', 'previous_owner' => 'Dono anterior', 'new_owner' => 'Novo dono', 'cancelled' => 'Desmarcado', 'old_name' => 'Nome anterior', 'new_name' => 'Nome novo', 'text' => 'Texto apagado', 'previous_text' => 'Texto anterior', 'members' => 'Membros', 'leader' => 'Líder', 'days' => 'Período (dias)',
    ];

    private static function formatValue(string $key, mixed $value): string
    {
        return match (true) {
            $key === 'worlds' && $value === null => 'Todos',
            $key === 'role' && is_string($value) => StaffRole::tryFrom($value)?->label() ?? $value,
            in_array($key, ['extra', 'removed'], true) && is_string($value) => StaffPermission::tryFrom($value)?->label() ?? $value,
            $key === 'via' && $value === 'console' => 'Terminal',
            $key === 'status' && is_string($value) && isset(Ticket::STATUSES[$value]) => Ticket::STATUSES[$value],
            $value === null || $value === '' || $value === [] => '—',
            is_bool($value) => $value ? 'Sim' : 'Não',
            is_int($value) || is_float($value) => number_format($value, 0, ',', '.'),
            is_array($value) && array_is_list($value) => implode(', ', array_map(fn ($v) => self::formatValue($key, $v), $value)),
            is_array($value) => collect($value)->map(fn ($v, $k) => "{$k}: ".self::formatValue((string) $k, $v))->implode('; '),
            default => (string) $value,
        };
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
