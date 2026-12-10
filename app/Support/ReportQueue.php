<?php

namespace App\Support;

use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\Ticket;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fila de denúncias: junta os tickets de denúncia em aberto (do jogo e do site) pelo personagem denunciado,
 * para a equipe ver "Fulano: 7 denúncias de bot de 5 pessoas" e decidir uma vez só. Resolver o caso responde e fecha
 * o ticket de cada pessoa que denunciou.
 */
class ReportQueue
{
    /** Desfecho => [rótulo, resposta padrão para quem denunciou (:name = denunciado)]. */
    public const OUTCOMES = [
        'punished' => ['Houve violação', 'Obrigado pela denúncia! A equipe analisou o caso de :name e tomou as medidas cabíveis. Por privacidade, não informamos qual foi a punição.'],
        'no_violation' => ['Não houve violação', 'Obrigado pela denúncia! A equipe analisou o caso de :name e não encontrou violação das regras desta vez. Se voltar a acontecer, denuncie de novo.'],
    ];

    /**
     * Um item por personagem denunciado com denúncia em aberto, mais denunciados (por pessoas diferentes) primeiro.
     *
     * @return Collection<int, object>
     */
    public static function groups(?string $violation = null): Collection
    {
        $groups = self::openReports()->get(['id', 'account_id', 'reported_name', 'details', 'created_at'])
            ->groupBy(fn (Ticket $t) => mb_strtolower(trim($t->reported_name)))
            ->map(fn (Collection $tickets) => (object) [
                'name' => $tickets->countBy('reported_name')->sortDesc()->keys()->first(),
                'reports' => $tickets->count(),
                'reporters' => $tickets->pluck('account_id')->unique()->count(),
                'violations' => $tickets->countBy(fn (Ticket $t) => data_get($t->details, 'violation', 'other'))->sortDesc()->all(),
                'first' => $tickets->min('created_at'),
                'last' => $tickets->max('created_at'),
            ])
            ->when($violation, fn ($c) => $c->filter(fn ($g) => isset($g->violations[$violation])))
            ->sortBy([['reporters', 'desc'], ['last', 'desc']])->values();

        $players = self::players($groups->pluck('name')->all());
        $accounts = $players->pluck('account_id')->unique()->all();
        $now = time();
        $banned = DB::connection('canary')->table('account_bans')->whereIn('account_id', $accounts)
            ->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', $now))->pluck('account_id')->all();
        $pastBans = DB::connection('canary')->table('account_ban_history')->whereIn('account_id', $accounts)
            ->selectRaw('account_id, count(*) as total')->groupBy('account_id')->pluck('total', 'account_id');
        $pastReports = Ticket::where('category', 'report')->where('status', 'closed')->whereIn('reported_name', $groups->pluck('name'))
            ->selectRaw('reported_name, count(*) as total')->groupBy('reported_name')->pluck('total', 'reported_name')
            ->mapWithKeys(fn ($total, $name) => [mb_strtolower($name) => $total]);

        return $groups->each(function ($group) use ($players, $banned, $pastBans, $pastReports) {
            $player = $players[mb_strtolower($group->name)] ?? null;
            $group->player = $player;
            $group->banned = $player && in_array($player->account_id, $banned);
            $group->pastBans = $player ? (int) ($pastBans[$player->account_id] ?? 0) : 0;
            $group->pastReports = (int) ($pastReports[mb_strtolower($group->name)] ?? 0);
        });
    }

    /** Quantos personagens têm pelo menos `$min` denúncias em aberto (menu e dashboard). */
    public static function hotCount(int $min = 1): int
    {
        return self::openReports()->selectRaw('lower(reported_name) as name')->groupByRaw('lower(reported_name)')
            ->havingRaw('count(*) >= ?', [$min])->get()->count();
    }

    /** Denúncias em aberto contra o personagem (todas as pessoas). */
    public static function openCount(string $name): int
    {
        return self::openReports()->whereRaw('lower(reported_name) = ?', [mb_strtolower($name)])->count();
    }

    /**
     * O caso de um denunciado: as denúncias em aberto (com a primeira mensagem de cada) e a ficha dele.
     *
     * @return array{tickets: Collection<int, Ticket>, player: ?object, punishments: ?array, characters: Collection, closed: Collection<int, Ticket>}
     */
    public static function case(string $name): array
    {
        $tickets = self::openReports()->whereRaw('lower(reported_name) = ?', [mb_strtolower($name)])
            ->with(['messages' => fn ($q) => $q->where('internal', false)->orderBy('id')])->oldest('id')->get();
        $player = self::players([$name])->first();

        return [
            'tickets' => $tickets,
            'reporters' => Account::whereIn('id', $tickets->pluck('account_id')->unique())->pluck('name', 'id'),
            'player' => $player,
            'punishments' => $player ? AccountLookup::punishments($player->account_id) : null,
            'context' => $player ? AccountHistory::context($player->account_id) : null,
            'namelocked' => $player && DB::connection('canary')->table('player_namelocks')->where('player_id', $player->id)->exists(),
            'characters' => $player ? DB::connection('canary')->table('players')->where('account_id', $player->account_id)
                ->where('deletion', 0)->orderByDesc('level')->get(['id', 'name', 'level']) : collect(),
            'closed' => Ticket::where('category', 'report')->where('status', 'closed')->whereRaw('lower(reported_name) = ?', [mb_strtolower($name)])
                ->latest('id')->limit(10)->get(['id', 'subject', 'details', 'created_at', 'updated_at']),
        ];
    }

    /**
     * Encerra o caso: responde cada denúncia em aberto com a mensagem do desfecho e fecha o ticket.
     * Devolve quantas denúncias foram respondidas.
     */
    public static function resolve(string $name, string $outcome, ?string $message, Account $staff): int
    {
        $tickets = self::openReports()->whereRaw('lower(reported_name) = ?', [mb_strtolower($name)])->get();
        $body = trim((string) $message) !== '' ? trim($message) : str_replace(':name', $name, self::OUTCOMES[$outcome][1]);

        foreach ($tickets as $ticket) {
            DB::transaction(function () use ($ticket, $staff, $body) {
                $ticket->messages()->create(['from_staff' => true, 'author' => $staff->name, 'body' => $body]);
                $ticket->update(['status' => 'closed', 'last_reply_at' => now(), 'assigned_to' => $ticket->assigned_to ?? $staff->id]);
            });
            TicketMail::replied($ticket);
        }

        if ($tickets->isNotEmpty()) {
            $player = self::players([$name])->first();
            StaffAuditLog::record('report.resolve', ['type' => 'account', 'id' => $player?->account_id, 'label' => $name],
                self::OUTCOMES[$outcome][0], ['reports' => $tickets->count(), 'tickets' => $tickets->pluck('id')->implode(', ')], null, $staff);
        }

        return $tickets->count();
    }

    private static function openReports()
    {
        return Ticket::where('category', 'report')->whereNotNull('reported_name')->where('reported_name', '!=', '')
            ->where('status', '!=', 'closed');
    }

    /**
     * Personagens (não excluídos) com esses nomes, pela chave em minúsculas, com a informação de online.
     *
     * @param  list<string>  $names
     * @return Collection<string, object>
     */
    private static function players(array $names): Collection
    {
        if (! $names) {
            return collect();
        }

        return DB::connection('canary')->table('players')
            ->leftJoin('players_online', 'players_online.player_id', '=', 'players.id')
            ->whereIn('players.name', $names)->where('players.deletion', 0)
            ->get(['players.id', 'players.name', 'players.account_id', 'players.level', 'players_online.player_id as online'])
            ->keyBy(fn ($p) => mb_strtolower($p->name));
    }
}
