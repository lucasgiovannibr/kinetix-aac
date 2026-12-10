<?php

namespace App\Support;

use App\Enums\StaffPermission;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Desempenho do suporte num período: tempo até a 1ª resposta, tickets no prazo, notas dos jogadores e o trabalho
 * de cada pessoa da equipe. Tickets mesclados em outro não contam; mensagens internas e do "Sistema" também não.
 * A 1ª resposta e a nota vão para quem escreveu a mensagem (o autor é o nome da conta); respostas e fechamentos vêm do log de auditoria.
 */
class SupportStats
{
    /** Períodos aceitos (dias). */
    public const PERIODS = [7 => '7 dias', 30 => '30 dias', 90 => '90 dias'];

    /** Nota baixa: a partir desta, o ticket entra em "Avaliações ruins". */
    public const LOW_RATING = 2;

    /**
     * @return array{
     *     opened: int, answered: int, firstResponse: ?int, onTime: ?int, rating: ?float, ratings: int, waiting: int, late: int,
     *     daily: list<array{label: string, value: int}>,
     *     people: list<array{id: int, name: string, role: string, replies: int, tickets: int, closed: int, first: int, firstResponse: ?int, rating: ?float, ratings: int}>,
     *     categories: list<array{label: string, opened: int, firstResponse: ?int, onTime: ?int}>,
     *     lowRatings: list<array{ticket: Ticket, by: ?string}>
     * }
     */
    public static function summary(int $days): array
    {
        $since = now()->subDays($days)->startOfDay();
        $deadlines = Ticket::deadlineHours();

        $tickets = Ticket::whereNull('merged_into_id')->where('created_at', '>=', $since)->get(['id', 'category', 'priority', 'created_at']);
        $firsts = self::firstReplies($tickets->pluck('id')->all());
        $timed = $tickets->filter(fn (Ticket $t) => isset($firsts[$t->id]))->map(fn (Ticket $t) => [
            'ticket' => $t,
            'minutes' => (int) $t->created_at->diffInMinutes($firsts[$t->id]->created_at),
            'author' => $firsts[$t->id]->author,
            'onTime' => $t->created_at->diffInMinutes($firsts[$t->id]->created_at) <= ($deadlines[$t->priority] ?? 24) * 60,
        ]);

        $rated = Ticket::whereNull('merged_into_id')->whereNotNull('rating')->where('rated_at', '>=', $since)
            ->latest('rated_at')->get(['id', 'subject', 'rating', 'rating_comment', 'rated_at', 'character_name']);
        $lastAuthors = self::lastStaffAuthors($rated->pluck('id')->all());

        return [
            'opened' => $tickets->count(),
            'answered' => $timed->count(),
            'firstResponse' => self::median($timed->pluck('minutes')),
            'onTime' => self::percent($timed->where('onTime', true)->count(), $timed->count()),
            'rating' => $rated->isEmpty() ? null : round($rated->avg('rating'), 1),
            'ratings' => $rated->count(),
            'waiting' => Ticket::where('status', 'open')->count(),
            'late' => Ticket::where('status', 'open')->late()->count(),
            'daily' => self::daily($tickets, $days),
            'people' => self::people($since, $timed, $rated, $lastAuthors),
            'categories' => self::categories($tickets, $timed),
            'lowRatings' => $rated->where('rating', '<=', self::LOW_RATING)->take(10)
                ->map(fn (Ticket $t) => ['ticket' => $t, 'by' => $lastAuthors[$t->id] ?? null])->values()->all(),
        ];
    }

    /**
     * 1ª mensagem pública da equipe de cada ticket.
     *
     * @param  list<int>  $ticketIds
     * @return array<int, TicketMessage>
     */
    private static function firstReplies(array $ticketIds): array
    {
        return self::staffMessages($ticketIds)->groupBy('ticket_id')->map(fn (Collection $m) => $m->sortBy('id')->first())->all();
    }

    /**
     * Quem da equipe falou por último em cada ticket (a quem vai a nota).
     *
     * @param  list<int>  $ticketIds
     * @return array<int, string>
     */
    private static function lastStaffAuthors(array $ticketIds): array
    {
        return self::staffMessages($ticketIds)->groupBy('ticket_id')->map(fn (Collection $m) => $m->sortByDesc('id')->first()->author)->all();
    }

    /** @param  list<int>  $ticketIds */
    private static function staffMessages(array $ticketIds): Collection
    {
        return collect(array_chunk($ticketIds, 1000))->flatMap(fn (array $chunk) => TicketMessage::whereIn('ticket_id', $chunk)
            ->where('from_staff', true)->where('internal', false)->where('author', '!=', 'Sistema')
            ->get(['id', 'ticket_id', 'author', 'created_at']));
    }

    /**
     * Todos que atendem tickets, mesmo sem nada no período (aparece zerado).
     *
     * @return list<array{id: int, name: string, role: string, replies: int, tickets: int, closed: int, first: int, firstResponse: ?int, rating: ?float, ratings: int}>
     */
    private static function people(Carbon $since, Collection $timed, Collection $rated, array $lastAuthors): array
    {
        $logs = StaffAuditLog::whereIn('action', ['ticket.reply', 'ticket.close'])->where('created_at', '>=', $since)
            ->get(['account_id', 'action', 'target_id']);
        $members = StaffMember::with('account')->get()
            ->filter(fn (StaffMember $m) => $m->account && $m->role->grants(StaffPermission::TicketsReply));

        return $members->map(function (StaffMember $m) use ($logs, $timed, $rated, $lastAuthors) {
            $name = $m->account->name;
            $replies = $logs->where('account_id', $m->account_id)->where('action', 'ticket.reply');
            $first = $timed->where('author', $name);
            $ratings = $rated->filter(fn (Ticket $t) => ($lastAuthors[$t->id] ?? null) === $name);

            return [
                'id' => (int) $m->account_id, 'name' => $name, 'role' => $m->role->label(),
                'replies' => $replies->count(),
                'tickets' => $replies->pluck('target_id')->unique()->count(),
                'closed' => $logs->where('account_id', $m->account_id)->where('action', 'ticket.close')->count(),
                'first' => $first->count(),
                'firstResponse' => self::median($first->pluck('minutes')),
                'rating' => $ratings->isEmpty() ? null : round($ratings->avg('rating'), 1),
                'ratings' => $ratings->count(),
            ];
        })->sortBy([['replies', 'desc'], ['name', 'asc']])->values()->all();
    }

    /** @return list<array{label: string, opened: int, firstResponse: ?int, onTime: ?int}> */
    private static function categories(Collection $tickets, Collection $timed): array
    {
        return $tickets->groupBy('category')->map(function (Collection $group, string $category) use ($timed) {
            $answered = $timed->filter(fn (array $row) => $row['ticket']->category === $category);

            return [
                'label' => Ticket::CATEGORIES[$category] ?? $category,
                'opened' => $group->count(),
                'firstResponse' => self::median($answered->pluck('minutes')),
                'onTime' => self::percent($answered->where('onTime', true)->count(), $answered->count()),
            ];
        })->sortByDesc('opened')->values()->all();
    }

    /** @return list<array{label: string, value: int}> */
    private static function daily(Collection $tickets, int $days): array
    {
        $byDay = $tickets->countBy(fn (Ticket $t) => $t->created_at->toDateString());
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $out[] = ['label' => $day->format('d/m'), 'value' => (int) ($byDay[$day->toDateString()] ?? 0)];
        }

        return $out;
    }

    private static function median(Collection $values): ?int
    {
        if ($values->isEmpty()) {
            return null;
        }
        $sorted = $values->sort()->values();
        $middle = intdiv($sorted->count(), 2);

        return (int) round($sorted->count() % 2 ? $sorted[$middle] : ($sorted[$middle - 1] + $sorted[$middle]) / 2);
    }

    private static function percent(int $part, int $total): ?int
    {
        return $total > 0 ? (int) round($part * 100 / $total) : null;
    }
}
