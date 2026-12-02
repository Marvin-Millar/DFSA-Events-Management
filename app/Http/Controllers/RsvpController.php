<?php

namespace App\Http\Controllers;

use App\Enums\AttendeeType;
use App\Enums\DietaryRequirement;
use App\Enums\Province;
use App\Enums\RegistrationStatus;
use App\Http\Requests\RsvpRequest;
use App\Mail\RsvpConfirmationMail;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class RsvpController extends Controller
{
    public function create(Event $event): View|RedirectResponse
    {
        abort_unless($event->isPublished(), 404);

        if (! $event->canAcceptRsvps()) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', $event->rsvpClosedReason());
        }

        $event->load('days');

        return view('events.rsvp', [
            'event' => $event,
            'attendeeTypes' => collect(AttendeeType::cases())
                ->mapWithKeys(fn ($t) => [$t->value => $t->getLabel()])->all(),
            'provinces' => Province::options(),
            'dietaryRequirements' => DietaryRequirement::options(),
        ]);
    }

    public function store(RsvpRequest $request, Event $event): RedirectResponse
    {
        abort_unless($event->isPublished(), 404);

        if (! $event->canAcceptRsvps()) {
            return redirect()
                ->route('events.show', $event)
                ->with('error', $event->rsvpClosedReason());
        }

        $data = $request->validated();

        /** @var Attendee $attendee */
        $attendee = DB::transaction(function () use ($event, $data) {
            // Re-check capacity inside the transaction so two simultaneous
            // submissions cannot overshoot the limit.
            $fresh = Event::query()->lockForUpdate()->find($event->id);
            $fresh->setRelation('days', $event->days);

            abort_if($fresh->isFull(), 409, 'This event has reached full capacity.');

            return $fresh->attendees()->create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'position' => $data['position'] ?? null,
                'company' => $data['company'],
                'attendee_type' => $data['attendee_type'],
                'province' => $data['province'],
                'email' => strtolower($data['email']),
                'mobile' => $data['mobile'],
                'dietary_requirements' => $data['dietary_requirements'] ?? null,
                'registration_status' => RegistrationStatus::Registered,
                'terms_accepted_at' => now(),
                'popia_accepted_at' => now(),
            ]);
        });

        $this->sendConfirmation($attendee);

        return redirect()->route('events.rsvp.confirmation', [
            'event' => $event,
            'reference' => $attendee->qr_token,
        ]);
    }

    public function confirmation(Event $event, string $reference): View
    {
        $attendee = $event->attendees()->where('qr_token', $reference)->firstOrFail();

        $event->load('days');

        return view('events.registered', compact('event', 'attendee'));
    }

    protected function sendConfirmation(Attendee $attendee): void
    {
        try {
            Mail::to($attendee->email)->send(new RsvpConfirmationMail($attendee));

            if ($notify = config('mail.rsvp_notify')) {
                Mail::to($notify)->send(new RsvpConfirmationMail($attendee, internalCopy: true));
            }
        } catch (\Throwable $e) {
            // A mail outage must never lose a registration.
            Log::error('RSVP confirmation email failed', [
                'attendee_id' => $attendee->id,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
