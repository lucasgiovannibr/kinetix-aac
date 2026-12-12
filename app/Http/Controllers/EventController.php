<?php

namespace App\Http\Controllers;

use App\Models\ScheduledEvent;
use App\Support\EventCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $month = now()->startOfMonth();
        if (preg_match('/^(\d{4})-(\d{2})$/', (string) $request->query('month'), $m) && checkdate((int) $m[2], 1, (int) $m[1])) {
            $month = Carbon::create((int) $m[1], (int) $m[2], 1);
        }

        return view('events.index', [
            'month' => $month,
            'upcoming' => ScheduledEvent::upcoming()->limit(8)->get(),
            'weeks' => EventCalendar::month($month),
            'prev' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
        ]);
    }
}
