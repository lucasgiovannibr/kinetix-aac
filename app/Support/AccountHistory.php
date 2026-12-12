<?php

namespace App\Support;

use App\Models\AccountFreeze;
use App\Models\AccountNote;
use App\Models\AccountRequirement;
use App\Models\StaffAuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Histórico disciplinar de uma conta (advertências, banimentos, congelamentos, bloqueios de nome e denúncias
 * confirmadas) e o resumo de contexto que aparece nos tickets: notas fixadas e contagens.
 */
class AccountHistory
{
    /**
     * Tudo em ordem do mais novo para o mais antigo.
     *
     * @return Collection<int, object{kind: string, date: ?Carbon, icon: string, variant: string, title: string, detail: ?string, by: ?string}>
     */
    public static function timeline(int $accountId): Collection
    {
        $items = collect();
        $add = fn (string $kind, ?Carbon $date, string $icon, string $variant, string $title, ?string $detail = null, ?string $by = null) => $items->push((object) compact('kind', 'date', 'icon', 'variant', 'title', 'detail', 'by'));

        AccountRequirement::with('creator')->where('account_id', $accountId)->where('type', 'acknowledge_warning')->where('status', '!=', 'cancelled')
            ->get()->each(fn (AccountRequirement $r) => $add('warning', $r->created_at, 'triangle-alert', 'warning',
                'Advertência · '.($r->status === 'done' ? 'lida pelo jogador' : $r->statusLabel()), $r->message, $r->creator?->name));

        $punishments = AccountLookup::punishments($accountId);
        if ($ban = $punishments['ban']) {
            $add('ban', $ban->banned_at, 'gavel', 'danger', 'Banimento em vigor · '.($ban->until ? 'até '.$ban->until->format('d/m/Y') : 'permanente'), $ban->reason, $ban->by);
        }
        $punishments['history']->each(fn ($b) => $add('ban', $b->banned_at, 'gavel', 'danger',
            'Banimento · '.($b->until ? 'até '.$b->until->format('d/m/Y') : 'permanente'), $b->reason, $b->by));

        AccountFreeze::with('frozenBy')->where('account_id', $accountId)->get()
            ->each(fn (AccountFreeze $f) => $add('freeze', $f->created_at, 'snowflake', 'info',
                'Conta congelada ('.$f->levelLabel().')'.($f->lifted_at ? ' · liberada em '.$f->lifted_at->format('d/m/Y') : ' · em análise'), $f->reason, $f->frozenBy?->name));

        DB::connection('canary')->table('player_namelocks')->join('players', 'players.id', '=', 'player_namelocks.player_id')
            ->where('players.account_id', $accountId)->get(['players.name', 'player_namelocks.reason', 'player_namelocks.namelocked_at'])
            ->each(fn ($n) => $add('namelock', Carbon::createFromTimestamp((int) $n->namelocked_at)->setTimezone(config('app.timezone')), 'pencil-off', 'warning',
                "Nome bloqueado: {$n->name}", $n->reason));

        StaffAuditLog::with('actor')->where('action', 'report.resolve')->where('target_type', 'account')->where('target_id', $accountId)
            ->where('reason', ReportQueue::OUTCOMES['punished'][0])->get()
            ->each(fn (StaffAuditLog $log) => $add('report', $log->created_at, 'flag', 'neutral',
                'Denúncias confirmadas contra '.$log->target_label, ($log->data['reports'] ?? '?').' denúncia(s) encerradas com violação.', $log->actor?->name));

        return $items->sortByDesc(fn ($i) => $i->date?->timestamp ?? 0)->values();
    }

    /**
     * Resumo para quem atende a conta em outra tela (ticket, denúncia): notas fixadas e quantas punições já teve.
     *
     * @return array{notes: Collection<int, AccountNote>, warnings: int, bans: int, freezes: int, notesTotal: int}
     */
    public static function context(int $accountId): array
    {
        $db = DB::connection('canary');

        return [
            'notes' => AccountNote::with('author')->where('account_id', $accountId)->where('pinned', true)->latest('id')->limit(3)->get(),
            'notesTotal' => AccountNote::where('account_id', $accountId)->count(),
            'warnings' => AccountRequirement::where('account_id', $accountId)->where('type', 'acknowledge_warning')->where('status', '!=', 'cancelled')->count(),
            'bans' => $db->table('account_ban_history')->where('account_id', $accountId)->count() + $db->table('account_bans')->where('account_id', $accountId)->count(),
            'freezes' => AccountFreeze::where('account_id', $accountId)->count(),
        ];
    }
}
