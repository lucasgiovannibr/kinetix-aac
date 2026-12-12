<?php

namespace App\Support;

use App\Models\CoinApproval;
use App\Models\DiscordAlert;
use App\Models\FraudAlert;
use App\Models\ScheduledEvent;
use App\Models\ShopOrder;
use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Alertas da equipe num canal do Discord, por webhook (ot.alerts). Cada problema é avisado uma vez: a chave dele
 * fica em discord_alerts. Vários problemas novos do mesmo tipo vão juntos numa mensagem só.
 *
 * Avisa: mundo fora do ar (e quando volta), pedido pago sem crédito, ticket urgente/alta fora do prazo,
 * alerta grave de fraude e personagem com denúncias acumuladas.
 */
class DiscordAlerts
{
    /** Itens listados por mensagem; o resto vira "e mais N". */
    public const MAX_LINES = 10;

    /** Alertas resolvidos ou antigos somem da tabela depois disso (a chave pode voltar a avisar). */
    public const KEEP_DAYS = 60;

    private const COLORS = ['danger' => 0xC0392B, 'warning' => 0xE67E22, 'success' => 0x27AE60, 'info' => 0x3498DB];

    public static function enabled(): bool
    {
        return filled(config('ot.alerts.discord_webhook'));
    }

    /**
     * Confere todas as regras e envia o que for novo. Sem webhook, não faz nada.
     *
     * @return int mensagens enviadas
     */
    public static function check(): int
    {
        if (! self::enabled()) {
            return 0;
        }

        $sent = self::worlds()
            + self::batch('uncredited', self::uncreditedOrders(), 'Pedidos pagos sem crédito', 'danger', route('admin.payments', ['status' => 'uncredited']),
                'O jogador pagou e não recebeu. Confira se a tarefa ot:shop-credit está rodando.')
            + self::batch('late_ticket', self::lateTickets(), 'Tickets fora do prazo', 'warning', route('admin.tickets'))
            + self::batch('fraud', self::fraudAlerts(), 'Alertas graves de fraude', 'danger', route('admin.fraud'))
            + self::batch('coin_approval', self::coinApprovals(), 'Ajustes de coins esperando aprovação', 'warning', route('admin.coins.approvals'),
                'Outra pessoa com permissão de dar coins precisa aprovar ou recusar.')
            + self::batch('reports', self::hotReports(), 'Denúncias acumuladas', 'warning', route('admin.reports'));

        DiscordAlert::where('sent_at', '<', now()->subDays(self::KEEP_DAYS))
            ->where(fn ($q) => $q->where('kind', '!=', 'world_down')->orWhereNotNull('resolved_at'))->delete();

        return $sent;
    }

    /** Mensagem de teste pedida no painel. */
    public static function test(string $staffName): bool
    {
        $ok = self::send('Teste de alertas', "Mensagem de teste enviada por {$staffName} pelo painel. Se você está lendo isto, os alertas chegam neste canal.", 'info', route('admin.alerts'));
        if ($ok) {
            DiscordAlert::create(['key' => 'test:'.now()->format('YmdHisv'), 'kind' => 'test', 'title' => "Teste enviado por {$staffName}", 'sent_at' => now()]);
        }

        return $ok;
    }

    /** Mundo caiu (marca o cargo configurado) e, depois, quando voltou. */
    private static function worlds(): int
    {
        $sent = 0;

        foreach (Worlds::all() as $world) {
            $since = WorldHealth::downSince($world);
            $open = DiscordAlert::where('kind', 'world_down')->where('key', 'like', "world_down:{$world->id}:%")->whereNull('resolved_at')->first();

            // Em manutenção marcada na agenda a queda é esperada; se passar do horário previsto, avisa.
            if ($since && ! $open && ! ScheduledEvent::maintenanceNow($world->id)) {
                $role = config('ot.alerts.discord_role');
                $ok = self::send("{$world->name} está fora do ar",
                    'A porta do jogo ('.$world->host.':'.$world->port.') não responde desde '.$since->format('d/m H:i').'.',
                    'danger', route('admin.worlds', ['world' => $world->slug]), $role ? "<@&{$role}>" : null);
                if ($ok) {
                    DiscordAlert::create(['key' => "world_down:{$world->id}:{$since->timestamp}", 'kind' => 'world_down', 'title' => "{$world->name} fora do ar", 'sent_at' => now()]);
                    $sent++;
                }
            } elseif (! $since && $open && WorldHealth::summary($world)['latest']?->up) {
                $minutes = (int) $open->sent_at->diffInMinutes(now());
                if (self::send("{$world->name} voltou ao ar", "O mundo respondeu de novo. Fora do ar por cerca de {$minutes} min desde o aviso.", 'success',
                    route('admin.worlds', ['world' => $world->slug]))) {
                    $open->update(['resolved_at' => now()]);
                    $sent++;
                }
            }
        }

        return $sent;
    }

    /**
     * Envia numa mensagem só os itens ainda não avisados e grava as chaves deles.
     *
     * @param  Collection<string, string>  $items  chave => linha
     */
    private static function batch(string $kind, Collection $items, string $title, string $variant, string $url, ?string $footer = null): int
    {
        $new = $items->diffKeys(DiscordAlert::whereIn('key', $items->keys())->pluck('key')->flip());
        if ($new->isEmpty()) {
            return 0;
        }

        $lines = $new->take(self::MAX_LINES)->map(fn (string $line) => "• {$line}")->implode("\n");
        if ($new->count() > self::MAX_LINES) {
            $lines .= "\n… e mais ".($new->count() - self::MAX_LINES).'.';
        }
        if ($footer) {
            $lines .= "\n\n{$footer}";
        }

        if (! self::send("{$title} ({$new->count()})", $lines, $variant, $url)) {
            return 0;
        }
        foreach ($new as $key => $line) {
            DiscordAlert::create(['key' => $key, 'kind' => $kind, 'title' => mb_substr($line, 0, 255), 'sent_at' => now()]);
        }

        return 1;
    }

    /** @return Collection<string, string> */
    private static function uncreditedOrders(): Collection
    {
        return ShopOrder::uncredited()->where('paid_at', '<', now()->subMinutes((int) config('ot.alerts.uncredited_minutes')))->oldest('paid_at')->get()
            ->mapWithKeys(fn (ShopOrder $o) => ["uncredited:{$o->id}" => "Pedido #{$o->id} · ".Shop::money((int) $o->amount).' · pago em '.$o->paid_at->format('d/m H:i')]);
    }

    /** @return Collection<string, string> */
    private static function lateTickets(): Collection
    {
        return Ticket::where('status', 'open')->whereIn('priority', (array) config('ot.alerts.late_ticket_priorities'))->late()->oldest('last_reply_at')->get()
            ->mapWithKeys(fn (Ticket $t) => ["late_ticket:{$t->id}:{$t->last_reply_at?->timestamp}" => "[#{$t->id} {$t->subject}](".route('admin.tickets.show', $t).") · {$t->priorityLabel()} · esperando desde ".$t->last_reply_at?->format('d/m H:i')]);
    }

    /** @return Collection<string, string> */
    private static function fraudAlerts(): Collection
    {
        return FraudAlert::open()->where('severity', 'danger')->oldest('id')->get()
            ->mapWithKeys(fn (FraudAlert $a) => ["fraud:{$a->id}" => "{$a->title} ({$a->ruleLabel()})"]);
    }

    /** @return Collection<string, string> */
    private static function coinApprovals(): Collection
    {
        return CoinApproval::with('requester')->pending()->oldest('id')->get()
            ->mapWithKeys(fn (CoinApproval $a) => ["coin_approval:{$a->id}" => ($a->amount > 0 ? 'Dar ' : 'Tirar ').number_format(abs($a->amount), 0, ',', '.')
                ." coins · {$a->account_name} · pedido por ".($a->requester?->name ?? 'equipe')]);
    }

    /** @return Collection<string, string> */
    private static function hotReports(): Collection
    {
        return ReportQueue::groups()->where('reports', '>=', (int) config('ot.tickets.report_hot'))
            ->mapWithKeys(fn (object $g) => ['reports:'.mb_strtolower($g->name).':'.$g->first->timestamp => "[{$g->name}](".route('admin.reports.show', ['name' => $g->name]).") · {$g->reports} denúncias de {$g->reporters} pessoa(s)"]);
    }

    private static function send(string $title, string $description, string $variant, ?string $url = null, ?string $mention = null): bool
    {
        $payload = [
            'username' => config('app.name').' · Equipe',
            'content' => $mention,
            'allowed_mentions' => ['parse' => [], 'roles' => $mention ? [(string) config('ot.alerts.discord_role')] : []],
            'embeds' => [[
                'title' => mb_substr($title, 0, 256),
                'description' => mb_substr($description, 0, 4000),
                'url' => $url,
                'color' => self::COLORS[$variant] ?? self::COLORS['info'],
                'timestamp' => now()->toIso8601String(),
            ]],
        ];

        try {
            $response = Http::timeout(10)->post((string) config('ot.alerts.discord_webhook'), $payload);
            if ($response->successful()) {
                return true;
            }
            Log::warning('Alerta do Discord recusado', ['status' => $response->status(), 'body' => mb_substr($response->body(), 0, 500)]);
        } catch (Throwable $e) {
            Log::warning('Alerta do Discord falhou', ['error' => $e->getMessage()]);
        }

        return false;
    }
}
