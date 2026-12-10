<?php

namespace App\Support;

use App\Models\Canary\ServerReport;
use App\Models\Ticket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Transforma as denúncias e os relatórios de bug feitos no jogo (tabela server_reports, gravada pelo servidor)
 * em tickets da conta de quem reportou. O jogador acompanha a resposta pelo site como qualquer ticket.
 */
class ServerReports
{
    /** REPORT_REASON_* do Canary => tipo de violação do formulário do site. */
    private const REASONS = [
        0 => 'name', 1 => 'name', 2 => 'name', 3 => 'name', 4 => 'name',
        5 => 'statement', 6 => 'statement', 7 => 'statement', 8 => 'statement', 9 => 'statement',
        12 => 'bug_abuse', 13 => 'bot', 14 => 'staff', 17 => 'scam', 18 => 'scam',
    ];

    /** Importa o que ainda não virou ticket. Devolve quantos tickets foram criados. */
    public static function import(int $limit = 200): int
    {
        $created = 0;
        ServerReport::whereNull('ticket_id')->orderBy('id')->limit($limit)->get()->each(function (ServerReport $report) use (&$created) {
            $accountId = DB::connection('canary')->table('players')->where('id', $report->player_id)->value('account_id');
            if (! $accountId) {
                $report->update(['ticket_id' => 0]);

                return;
            }

            $ticket = DB::transaction(function () use ($report, $accountId) {
                $ticket = Ticket::create(self::ticketData($report, (int) $accountId));
                $ticket->messages()->create(['from_staff' => false, 'author' => $report->player_name, 'body' => self::body($report)]);

                return $ticket;
            });
            $report->update(['ticket_id' => $ticket->id]);
            $created++;
        });

        return $created;
    }

    /** @return array<string, mixed> */
    private static function ticketData(ServerReport $report, int $accountId): array
    {
        $when = Carbon::createFromTimestamp($report->created_at);
        $base = [
            'account_id' => $accountId, 'character_name' => $report->player_name, 'status' => 'open',
            'last_reply_at' => now(), 'source' => 'game',
        ];

        if ($report->kind === 'player') {
            $violation = $report->report_type === ServerReport::TYPE_BOT ? 'bot' : (self::REASONS[$report->reason] ?? 'other');

            return $base + [
                'category' => 'report', 'priority' => Ticket::defaultPriority('report'),
                'subject' => Str::limit("Denúncia no jogo: {$report->target_name}", 78, ''),
                'reported_name' => Str::limit((string) $report->target_name, 30, ''),
                'details' => ['violation' => $violation, 'occurred_at' => $when->format('Y-m-d H:i')],
            ];
        }

        $category = $report->bug_category === ServerReport::BUG_MAP ? 'map' : 'bug';

        return $base + [
            'category' => $category, 'priority' => Ticket::defaultPriority($category),
            'subject' => Str::limit(($category === 'map' ? 'Erro no mapa' : 'Bug').' reportado no jogo: '.Str::squish($report->comment), 78),
            'details' => array_filter(['location' => $report->position ?: $report->player_position]),
        ];
    }

    private static function body(ServerReport $report): string
    {
        $comment = trim($report->comment) !== '' ? trim($report->comment) : '(sem comentário)';
        if ($report->kind === 'player' && $report->statement) {
            return "{$comment}\n\nFala denunciada: \"{$report->statement}\"";
        }
        if ($report->kind === 'bug' && $report->player_position && $report->position !== $report->player_position) {
            return "{$comment}\n\nPosição do personagem: {$report->player_position}";
        }

        return $comment;
    }
}
