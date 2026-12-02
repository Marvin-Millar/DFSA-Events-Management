<?php

namespace App\Http\Controllers;

use App\Enums\CheckInMethod;
use App\Models\Attendee;
use App\Models\EventDay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckInController extends Controller
{
    public function show(string $token): View
    {
        $attendee = $this->attendee($token);
        $day = $this->resolveDay($attendee, request('day'));

        return view('check-in', [
            'attendee' => $attendee,
            'day' => $day,
            'alreadyIn' => $attendee->hasCheckedInOn($day),
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $attendee = $this->attendee($token);
        $day = $this->resolveDay($attendee, $request->input('day'));

        $already = $attendee->hasCheckedInOn($day);
        $attendee->checkIn($day, CheckInMethod::Qr, $request->user()?->id);

        return redirect()
            ->route('check-in.show', ['token' => $token, 'day' => $day?->id])
            ->with('checked_in', $already ? 'again' : 'yes');
    }

    protected function attendee(string $token): Attendee
    {
        return Attendee::query()
            ->with(['event.days'])
            ->where('qr_token', $token)
            ->firstOrFail();
    }

    protected function resolveDay(Attendee $attendee, mixed $dayId): ?EventDay
    {
        if ($dayId) {
            $day = $attendee->event->days->firstWhere('id', (int) $dayId);

            if ($day) {
                return $day;
            }
        }

        return $attendee->event->currentDay();
    }
}
