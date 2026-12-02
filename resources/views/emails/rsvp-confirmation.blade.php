@php
    $navy = '#214867';
    $green = '#397d32';
    $darkGreen = '#14361d';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $event->name }}</title>
</head>
<body style="margin:0;padding:0;background:#eef1f4;font-family:'Segoe UI',Helvetica,Arial,sans-serif;color:#4a5568;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef1f4;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="640" cellpadding="0" cellspacing="0" style="width:640px;max-width:100%;background:#ffffff;">

                <tr>
                    <td align="center" style="padding:28px 24px 8px;">
                        <img src="{{ url('images/dfsa-logo.png') }}" alt="Drinks Federation of South Africa" width="300" style="display:block;width:300px;max-width:80%;height:auto;">
                    </td>
                </tr>

                @if ($event->banner_url)
                    <tr>
                        <td style="padding:16px 24px 0;">
                            <img src="{{ $event->banner_url }}" alt="{{ $event->name }}" width="592" style="display:block;width:100%;height:auto;">
                        </td>
                    </tr>
                @endif

                <tr>
                    <td align="center" style="padding:26px 32px 6px;">
                        <h1 style="margin:0;font-size:19px;line-height:1.35;letter-spacing:.5px;text-transform:uppercase;color:{{ $green }};">
                            {{ $event->name }}
                        </h1>
                    </td>
                </tr>

                <tr>
                    <td style="padding:22px 32px 0;font-size:15px;line-height:1.6;">
                        @if ($internalCopy)
                            <p style="margin:0 0 12px;">A new RSVP has been received.</p>
                            <p style="margin:0 0 6px;"><strong>{{ $attendee->full_name }}</strong> — {{ $attendee->position ?: 'n/a' }}, {{ $attendee->company }}</p>
                            <p style="margin:0 0 6px;">{{ $attendee->email }} · {{ $attendee->mobile }}</p>
                            <p style="margin:0 0 6px;">{{ $attendee->attendee_type->getLabel() }} · {{ $attendee->province?->getLabel() }}</p>
                            <p style="margin:0 0 18px;">Dietary: {{ $attendee->dietary_requirements ?: 'none' }}</p>
                        @else
                            <p style="margin:0 0 14px;">Dear {{ $attendee->first_name }},</p>
                            <p style="margin:0 0 4px;">Thank you for registering for this event.</p>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td style="padding:22px 32px 0;">
                        <table role="presentation" cellpadding="0" cellspacing="0" width="100%">
                            <tr>
                                <td width="34" valign="top" style="padding-top:4px;">
                                    <div style="width:26px;height:26px;border-radius:50%;background:{{ $green }};"></div>
                                </td>
                                <td>
                                    <div style="font-size:19px;color:#2d3748;">Event Summary</div>
                                    <div style="font-size:14px;font-weight:bold;color:{{ $green }};">{{ $event->tagline ?: 'Protect Your Business' }}</div>
                                </td>
                            </tr>
                        </table>
                        <p style="margin:14px 0 0 34px;font-size:14px;line-height:1.6;color:#718096;">{{ $event->summary }}</p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:20px 32px 0;">
                        <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin-left:34px;width:calc(100% - 34px);background:#f4f6f8;font-size:14px;">
                            @if ($event->duration_label)
                                <tr>
                                    <td style="padding:14px 18px;font-weight:bold;color:#2d3748;width:150px;">Event Duration:</td>
                                    <td style="padding:14px 18px;color:#4a5568;">{{ $event->duration_label }}</td>
                                </tr>
                            @endif
                            <tr style="background:#eef1f4;">
                                <td style="padding:14px 18px;font-weight:bold;color:#2d3748;">Event Date{{ $event->isMultiDay() ? 's' : '' }}:</td>
                                <td style="padding:14px 18px;color:#4a5568;">{{ $event->date_range }}</td>
                            </tr>
                            @if ($event->venue)
                                <tr>
                                    <td style="padding:14px 18px;font-weight:bold;color:#2d3748;">Event Venue:</td>
                                    <td style="padding:14px 18px;color:#4a5568;">{{ collect([$event->venue, $event->address])->filter()->implode(', ') }}</td>
                                </tr>
                            @endif
                            <tr style="background:#eef1f4;">
                                <td style="padding:14px 18px;font-weight:bold;color:#2d3748;">Reference:</td>
                                <td style="padding:14px 18px;color:#4a5568;font-family:monospace;">{{ strtoupper(substr($attendee->qr_token, 0, 8)) }}</td>
                            </tr>
                            @if ($event->agenda_url)
                                <tr>
                                    <td style="padding:14px 18px;font-weight:bold;color:#2d3748;">Downloads:</td>
                                    <td style="padding:14px 18px;">
                                        <a href="{{ $event->agenda_url }}" style="color:{{ $green }};font-weight:bold;">Download Agenda</a>
                                    </td>
                                </tr>
                            @endif
                        </table>
                    </td>
                </tr>

                @if ($event->directions_url)
                    <tr>
                        <td style="padding:22px 32px 0 66px;">
                            <a href="{{ $event->directions_url }}"
                               style="display:inline-block;background:{{ $darkGreen }};color:#ffffff;text-decoration:none;padding:14px 28px;font-size:14px;font-weight:bold;">
                                Get Directions
                            </a>
                        </td>
                    </tr>
                @endif

                @unless ($internalCopy)
                    <tr>
                        <td style="padding:26px 32px 0 66px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background:#f4f6f8;">
                                <tr>
                                    <td style="padding:22px 24px;font-size:14px;line-height:1.6;" valign="middle">
                                        <div style="font-size:17px;color:#2d3748;">Scan this QR code at the event.</div>
                                        <div style="color:#718096;">Show it on your phone or bring a printout — both are accepted.</div>
                                        <div style="margin-top:12px;font-family:monospace;font-size:18px;letter-spacing:3px;color:{{ $navy }};">
                                            {{ strtoupper(substr($attendee->qr_token, 0, 8)) }}
                                        </div>
                                    </td>
                                    <td width="150" style="padding:18px 24px 18px 0;" valign="middle" align="right">
                                        <img src="{{ $message->embedData($checkInQr, 'check-in-qr.png', 'image/png') }}"
                                             alt="Check-in QR code" width="140"
                                             style="display:block;width:140px;height:140px;">
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                @endunless

                <tr>
                    <td style="padding:28px 32px 30px;font-size:13px;color:#a0aec0;">
                        You are receiving this email because you registered for a Drinks Federation of South Africa event.
                    </td>
                </tr>

                <tr>
                    <td style="padding:0;">
                        <table role="presentation" cellpadding="0" cellspacing="0" width="100%">
                            <tr>
                                <td width="25%" height="18" style="background:#407d41;">&nbsp;</td>
                                <td width="25%" height="18" style="background:#b63637;">&nbsp;</td>
                                <td width="25%" height="18" style="background:#d4a054;">&nbsp;</td>
                                <td width="25%" height="18" style="background:{{ $navy }};">&nbsp;</td>
                            </tr>
                        </table>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
</body>
</html>
