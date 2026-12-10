<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Log de auditoria da equipe, do mais novo para o mais antigo, com filtro por ação, grupo, alvo, membro e período. */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $f = $this->filters($request);
        $tz = config('app.timezone');
        $today = now()->setTimezone($tz)->startOfDay();

        $logs = $this->filtered($f)->with('actor')->latest('id')->paginate(30)->withQueryString();

        return view('admin.audit', [
            'logs' => $logs,
            ...$f,
            'filtered' => $f['actor'] !== '' || $f['action'] !== '' || $f['group'] !== '' || $f['from'] || $f['to'] || $f['search'] !== '' || $f['target'] || ! $f['views'],
            'targetLabel' => $f['target'] ? StaffAuditLog::where('target_type', $f['target'][0])->where('target_id', $f['target'][1])->latest('id')->value('target_label') : null,
            'stats' => [
                'today' => StaffAuditLog::where('created_at', '>=', $today)->count(),
                'week' => StaffAuditLog::where('created_at', '>=', now()->subDays(7))->count(),
                'activeMembers' => StaffAuditLog::where('created_at', '>=', now()->subDays(7))->whereNotNull('account_id')->distinct()->count('account_id'),
                'sensitiveWeek' => StaffAuditLog::where('created_at', '>=', now()->subDays(7))->whereIn('action', StaffAuditLog::SENSITIVE)->count(),
            ],
            'daily' => $this->daily($f),
        ]);
    }

    /** Planilha (CSV) do log com os mesmos filtros da página. Fica registrada no próprio log. */
    public function export(Request $request): StreamedResponse
    {
        $f = $this->filters($request);
        $query = $this->filtered($f)->with('actor:id,name')->latest('id');
        $tz = config('app.timezone');
        $applied = array_filter([
            'ação' => $f['action'] ? $f['actions'][$f['action']] : null, 'grupo' => $f['group'] ? $f['groups'][$f['group']] : null,
            'quem' => $f['actor'] !== '' ? $f['actors'][$f['actor']] : null, 'alvo' => $f['target'] ? implode(':', $f['target']) : null,
            'busca' => $f['search'] ?: null, 'de' => $f['from'], 'até' => $f['to'],
        ]);
        StaffAuditLog::record('audit.export', [], null, $applied ? ['filters' => collect($applied)->map(fn ($v, $k) => "{$k}: {$v}")->implode(', ')] : []);

        return response()->streamDownload(function () use ($query, $tz) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Data', 'Quem', 'Ação', 'Mundo', 'Alvo', 'Motivo', 'Detalhes', 'IP'], ';');
            $query->chunk(500, function ($logs) use ($out, $tz) {
                foreach ($logs as $log) {
                    fputcsv($out, [
                        $log->created_at->setTimezone($tz)->format('d/m/Y H:i:s'), $log->actor?->name ?? 'Terminal', $log->actionLabel(),
                        $log->world, $log->target_label, $log->reason,
                        collect($log->details())->map(fn ($v, $k) => "{$k}: {$v}")->implode(' | '), $log->ip,
                    ], ';');
                }
            });
            fclose($out);
        }, 'auditoria-'.now()->setTimezone($tz)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Filtros vindos da URL. `target` = "tipo:id" (ex.: account:5) mostra tudo o que a equipe fez com um alvo;
     * `views=0` esconde as aberturas de ficha (account.view), que são a maior parte do log.
     *
     * @return array{action: string, actions: array<string, string>, group: string, groups: array<string, string>, search: string, actor: string, actors: array<int|string, string>, from: ?string, to: ?string, target: ?array{0: string, 1: int}, views: bool}
     */
    private function filters(Request $request): array
    {
        $actions = StaffAuditLog::query()->distinct()->orderBy('action')->pluck('action')
            ->mapWithKeys(fn (string $a) => [$a => StaffAuditLog::ACTIONS[$a] ?? $a])->all();
        // Quem já fez alguma ação; "console" = comandos rodados no terminal (sem conta).
        $actors = ['console' => 'Terminal'] + Account::whereIn('id', StaffAuditLog::query()->whereNotNull('account_id')->distinct()->pluck('account_id'))
            ->orderBy('name')->pluck('name', 'id')->all();
        $target = preg_match('/^([a-z_]{1,32}):(\d{1,18})$/', (string) $request->query('target'), $m) ? [$m[1], (int) $m[2]] : null;
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        return [
            'action' => array_key_exists($a = (string) $request->query('action'), $actions) ? $a : '',
            'actions' => $actions,
            'group' => array_key_exists($g = (string) $request->query('group'), StaffAuditLog::GROUPS) ? $g : '',
            'groups' => StaffAuditLog::GROUPS,
            'search' => mb_substr(trim((string) $request->query('search')), 0, 60),
            'actor' => array_key_exists($m = (string) $request->query('actor'), $actors) ? $m : '',
            'actors' => $actors,
            'from' => $from?->format('Y-m-d'),
            'to' => $to?->format('Y-m-d'),
            'target' => $target,
            'views' => $request->query('views') !== '0',
        ];
    }

    /** @param  array<string, mixed>  $f */
    private function filtered(array $f): Builder
    {
        $tz = config('app.timezone');

        return StaffAuditLog::query()
            ->when($f['action'] !== '', fn ($q) => $q->where('action', $f['action']))
            ->when($f['group'] !== '', fn ($q) => $q->where('action', 'like', $f['group'].'.%'))
            ->when(! $f['views'], fn ($q) => $q->where('action', '!=', 'account.view'))
            ->when($f['search'] !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('target_label', 'like', '%'.addcslashes($f['search'], '%_\\').'%')
                ->orWhere('reason', 'like', '%'.addcslashes($f['search'], '%_\\').'%')
                ->orWhere('ip', $f['search'])))
            ->when($f['target'], fn ($q) => $q->where('target_type', $f['target'][0])->where('target_id', $f['target'][1]))
            ->when($f['actor'] === 'console', fn ($q) => $q->whereNull('account_id'))
            ->when($f['actor'] !== '' && $f['actor'] !== 'console', fn ($q) => $q->where('account_id', (int) $f['actor']))
            ->when($f['from'], fn ($q) => $q->where('created_at', '>=', Carbon::parse($f['from'], $tz)->startOfDay()))
            ->when($f['to'], fn ($q) => $q->where('created_at', '<=', Carbon::parse($f['to'], $tz)->endOfDay()));
    }

    /**
     * Ações por dia nos últimos 30 dias, com os filtros de quem/ação/grupo/alvo (o período do gráfico é fixo).
     *
     * @param  array<string, mixed>  $f
     * @return list<array{date: Carbon, total: int}>
     */
    private function daily(array $f): array
    {
        $tz = config('app.timezone');
        $start = now()->setTimezone($tz)->subDays(29)->startOfDay();
        $days = $this->filtered(['from' => null, 'to' => null] + $f)
            ->where('created_at', '>=', $start)
            ->pluck('created_at')
            ->countBy(fn (Carbon $at) => $at->setTimezone($tz)->format('Y-m-d'));

        return collect(range(0, 29))->map(function (int $i) use ($start, $days) {
            $date = $start->copy()->addDays($i);

            return ['date' => $date, 'total' => (int) ($days[$date->format('Y-m-d')] ?? 0)];
        })->all();
    }

    /** Data do filtro (Y-m-d, no fuso do site); valor inválido é ignorado. */
    private function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return rescue(fn () => Carbon::createFromFormat('Y-m-d', $value, config('app.timezone')), null, false);
    }
}
