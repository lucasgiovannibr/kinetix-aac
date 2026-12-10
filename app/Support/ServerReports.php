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
    /** REPORT_REASON_* do Canary => tipo de violação do formulário do site (o motivo exato vai nos detalhes). */
    private const REASONS = [
        0 => 'name', 1 => 'name', 2 => 'name', 3 => 'name', 4 => 'name',
        5 => 'statement', 6 => 'statement', 7 => 'statement', 8 => 'statement', 9 => 'statement',
        10 => 'statement', 12 => 'bug_abuse', 13 => 'bot', 14 => 'staff', 17 => 'scam', 18 => 'scam',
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
            $violation = match ($report->report_type) {
                ServerReport::TYPE_BOT => 'bot',
                ServerReport::TYPE_NAME, ServerReport::TYPE_HIRELING => 'name',
                default => self::REASONS[$report->reason] ?? 'other',
            };
            $what = [
                ServerReport::TYPE_NAME => 'Nome denunciado', ServerReport::TYPE_STATEMENT => 'Fala denunciada', ServerReport::TYPE_BOT => 'Bot denunciado',
                ServerReport::TYPE_HIRELING => 'Hireling denunciado', ServerReport::TYPE_TEXT => 'Texto denunciado',
            ][$report->report_type] ?? 'Denúncia';

            return $base + [
                'category' => 'report', 'priority' => Ticket::defaultPriority('report'),
                'subject' => Str::limit("{$what} no jogo: {$report->target_name}", 78, ''),
                'reported_name' => Str::limit((string) $report->target_name, 30, ''),
                'details' => array_filter([
                    'game_report' => ServerReport::TYPES[$report->report_type] ?? null,
                    'game_reason' => ServerReport::REASONS[$report->reason] ?? null,
                    'violation' => $violation,
                    'occurred_at' => $when->format('Y-m-d H:i'),
                ]),
            ];
        }

        $category = $report->bug_category === ServerReport::BUG_MAP ? 'map' : 'bug';
        $type = ServerReport::BUG_TYPES[$report->bug_category] ?? 'Outro';
        $title = $category === 'map' && $report->position ? "Erro no mapa ({$report->position})" : $type;

        return $base + [
            'category' => $category, 'priority' => Ticket::defaultPriority($category),
            'subject' => Str::limit("{$title}: ".Str::squish($report->comment), 78),
            'details' => array_filter([
                'bug_type' => $type,
                'location' => $category === 'map' ? $report->position : null,
                'player_position' => $report->player_position,
                'occurred_at' => $when->format('Y-m-d H:i'),
            ]),
        ];
    }

    private static function body(ServerReport $report): string
    {
        $parts = [trim($report->comment) !== '' ? trim($report->comment) : '(sem comentário)'];

        if ($report->kind === 'player') {
            $said = trim((string) $report->statement);
            if ($report->report_type === ServerReport::TYPE_STATEMENT) {
                $parts[] = $said !== '' ? "Fala denunciada: \"{$said}\"" : 'O servidor não encontrou mais a fala denunciada.';
            } elseif ($report->report_type === ServerReport::TYPE_TEXT) {
                $parts[] = $said !== '' ? "Texto denunciado (carta, livro ou placa):\n{$said}" : 'O servidor não encontrou mais o texto denunciado.';
            }
            if (trim((string) $report->translation) !== '') {
                $parts[] = 'Tradução do jogador: '.trim($report->translation);
            }
        }

        return implode("\n\n", $parts);
    }
}
