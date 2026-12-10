<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveSiteNoticeRequest;
use App\Models\SiteNotice;
use App\Models\StaffAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Avisos no topo do site: criar, agendar, editar, encerrar e excluir. A rota exige news.manage. */
class SiteNoticeController extends Controller
{
    public function index(Request $request): View
    {
        $notices = SiteNotice::with('author')->orderByDesc('starts_at')->limit(60)->get();

        return view('admin.notices.index', [
            'current' => $notices->filter(fn (SiteNotice $n) => $n->state() !== 'ended')->sortBy('starts_at')->values(),
            'ended' => $notices->filter(fn (SiteNotice $n) => $n->state() === 'ended')->take(20)->values(),
            'editing' => $request->integer('edit') ? SiteNotice::find($request->integer('edit')) : null,
            'types' => array_map(fn (array $type) => $type[0], SiteNotice::TYPES),
        ]);
    }

    public function store(SaveSiteNoticeRequest $request): RedirectResponse
    {
        $notice = SiteNotice::create($request->noticeData() + ['created_by' => $request->user()->id]);
        $this->audit('notice.create', $notice);

        return redirect()->route('admin.notices')->with('status', $notice->state() === 'scheduled'
            ? 'Aviso agendado. Ele aparece no site no horário de início.'
            : 'Aviso publicado no topo do site.');
    }

    public function update(SaveSiteNoticeRequest $request, SiteNotice $notice): RedirectResponse
    {
        $notice->update($request->noticeData());
        $this->audit('notice.update', $notice);

        return redirect()->route('admin.notices')->with('status', 'Aviso atualizado. Quem tinha fechado vai ver de novo.');
    }

    /** Tira do ar agora (fica no histórico). */
    public function end(SiteNotice $notice): RedirectResponse
    {
        abort_if($notice->state() === 'ended', 403);
        $notice->update(['ends_at' => now()]);
        $this->audit('notice.end', $notice);

        return redirect()->route('admin.notices')->with('status', 'Aviso encerrado. Ele saiu do site.');
    }

    public function destroy(SiteNotice $notice): RedirectResponse
    {
        $this->audit('notice.delete', $notice);
        $notice->delete();

        return redirect()->route('admin.notices')->with('status', 'Aviso excluído.');
    }

    private function audit(string $action, SiteNotice $notice): void
    {
        StaffAuditLog::record($action, ['type' => 'site_notice', 'id' => $notice->id, 'label' => mb_strimwidth($notice->message, 0, 80, '…')]);
    }
}
