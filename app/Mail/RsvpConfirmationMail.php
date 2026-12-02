<?php

namespace App\Mail;

use App\Models\Attendee;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use App\Support\QrCode;
use Illuminate\Queue\SerializesModels;

class RsvpConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Attendee $attendee,
        public bool $internalCopy = false,
    ) {}

    public function envelope(): Envelope
    {
        $event = $this->attendee->event;

        return new Envelope(
            subject: $this->internalCopy
                ? "New RSVP: {$this->attendee->full_name} — {$event->name}"
                : "You're registered: {$event->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rsvp-confirmation',
            with: [
                'attendee' => $this->attendee,
                'event' => $this->attendee->event,
                'internalCopy' => $this->internalCopy,
                // Embedded as an attachment rather than a remote image, so it
                // renders in every mail client and before the site is public.
                'checkInQr' => QrCode::png(
                    route('check-in.show', $this->attendee->qr_token), 500, 6
                ),
            ],
        );
    }
}
