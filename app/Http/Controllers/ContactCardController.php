<?php

namespace App\Http\Controllers;

use App\Models\Attendee;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ContactCardController extends Controller
{
    /**
     * The page a badge QR opens when another attendee scans it.
     * Deliberately shows name, role, company and email — never the mobile number.
     */
    public function show(string $token): View
    {
        $attendee = Attendee::query()
            ->with('event')
            ->where('contact_token', $token)
            ->firstOrFail();

        return view('contact-card', compact('attendee'));
    }

    /** "Save to contacts" — same fields as the card, no mobile number. */
    public function vcard(string $token): Response
    {
        $attendee = Attendee::query()
            ->with('event')
            ->where('contact_token', $token)
            ->firstOrFail();

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:'.$this->esc($attendee->last_name).';'.$this->esc($attendee->first_name).';;;',
            'FN:'.$this->esc($attendee->full_name),
            'EMAIL;TYPE=INTERNET,WORK:'.$attendee->email,
        ];

        if (filled($attendee->company)) {
            $lines[] = 'ORG:'.$this->esc($attendee->company);
        }

        if (filled($attendee->position)) {
            $lines[] = 'TITLE:'.$this->esc($attendee->position);
        }

        $lines[] = 'NOTE:'.$this->esc('Met at '.$attendee->event->name);
        $lines[] = 'END:VCARD';

        $filename = str($attendee->full_name)->slug()->value().'.vcf';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/vcard; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    protected function esc(string $value): string
    {
        return str_replace([';', ',', "\n"], ['\;', '\,', '\n'], $value);
    }
}
