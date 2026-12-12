<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveScheduledEventRequest;
use App\Models\ScheduledEvent;
use App\Models\StaffAuditLog;
use App\Support\EventCalendar;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Agenda: eventos e manutenções que aparecem no calendário do site. A rota exige news.manage. */
class ScheduledEventController extends Controller
{
    public function index(Request $request): View
    {
        $editing = $request->integer('edit') ? ScheduledEvent::find($request->integer('edit')) : null;

        return view('admin.schedule.index', [
            'upcoming' => ScheduledEvent::with('author')->upcoming()->get(),
            'ended' => ScheduledEvent::with('author')->where('ends_at', '<=', now())->latest('ends_at')->limit(20)->get(),
            // "Repetir" abre o formulário preenchido, mas cria um novo e sem as datas antigas.
            'editing' => $editing,
            'source' => $editing ?? ($request->integer('copy') ? ScheduledEvent::find($request->integer('copy'))?->fill(['starts_at' => null, 'ends_at' => null]) : null),
            'types' => EventCalendar::TYPES,
            'worlds' => Worlds::isMultiWorld() ? Worlds::all()->pluck('name', 'id')->all() : [],
            'noticeHours' => ScheduledEvent::NOTICE_HOURS,
        ]);
    }

    public function store(SaveScheduledEventRequest $request): RedirectResponse
    {
        $event = ScheduledEvent::create($request->eventData() + ['created_by' => $request->user()->id]);
        $this->audit('schedule.create', $event);

        return redirect()->route('admin.schedule')->with('status', 'Marcado na agenda. Já aparece no calendário do site.');
    }

    public function update(SaveScheduledEventRequest $request, ScheduledEvent $event): RedirectResponse
    {
        $event->update($request->eventData());
        $this->audit('schedule.update', $event);

        return redirect()->route('admin.schedule')->with('status', 'Agenda atualizada.');
    }

    /** Termina agora um evento em andamento (a manutenção acabou antes do previsto). */
    public function end(ScheduledEvent $event): RedirectResponse
    {
        abort_unless($event->state() === 'active', 403);
        $event->update(['ends_at' => now()]);
        $this->audit('schedule.end', $event);

        return redirect()->route('admin.schedule')->with('status', 'Encerrado. O aviso saiu do site.');
    }

    public function destroy(ScheduledEvent $event): RedirectResponse
    {
        $this->audit('schedule.delete', $event);
        $event->delete();

        return redirect()->route('admin.schedule')->with('status', 'Excluído da agenda.');
    }

    private function audit(string $action, ScheduledEvent $event): void
    {
        StaffAuditLog::record($action, ['type' => 'scheduled_event', 'id' => $event->id, 'label' => $event->title], data: [
            'type' => $event->typeLabel(), 'starts_at' => $event->starts_at->format('d/m/Y H:i'), 'ends_at' => $event->ends_at->format('d/m/Y H:i'),
        ]);
    }
}
