@extends('layouts.public')

@section('title', 'Registration confirmed — '.$event->name)

@section('content')

    <section class="w-full bg-navy-600 px-6 py-14 text-white lg:px-12 lg:py-20">
        <p class="text-sm tracking-[0.2em] uppercase">{{ strtoupper($event->short_date) }}</p>
        <h1 class="mt-4 max-w-5xl text-3xl leading-tight tracking-wide uppercase lg:text-5xl">{{ $event->name }}</h1>
    </section>

    <section class="w-full px-6 py-14 lg:px-12">
        <div class="max-w-3xl">
            <p class="text-lg text-slate-700">Dear {{ $attendee->first_name }},</p>
            <p class="mt-3 text-lg text-slate-700">Thank you for registering for this event.</p>

            <div class="mt-10">
                <x-section-heading title="Event Summary" :eyebrow="$event->tagline ?? 'Protect Your Business'" />
                <p class="mt-5 pl-12 leading-relaxed text-slate-500">{{ $event->summary }}</p>
            </div>

            <dl class="mt-8 ml-12 divide-y divide-white bg-slate-50 text-sm">
                @if ($event->duration_label)
                    <div class="flex gap-6 px-6 py-4">
                        <dt class="w-40 shrink-0 font-bold text-slate-800">Event Duration:</dt>
                        <dd class="text-slate-600">{{ $event->duration_label }}</dd>
                    </div>
                @endif
                <div class="flex gap-6 px-6 py-4">
                    <dt class="w-40 shrink-0 font-bold text-slate-800">Event Date{{ $event->isMultiDay() ? 's' : '' }}:</dt>
                    <dd class="text-slate-600">{{ $event->date_range }}</dd>
                </div>
                @if ($event->venue)
                    <div class="flex gap-6 px-6 py-4">
                        <dt class="w-40 shrink-0 font-bold text-slate-800">Event Venue:</dt>
                        <dd class="text-slate-600">{{ collect([$event->venue, $event->address])->filter()->implode(', ') }}</dd>
                    </div>
                @endif
                <div class="flex gap-6 px-6 py-4">
                    <dt class="w-40 shrink-0 font-bold text-slate-800">Reference:</dt>
                    <dd class="font-mono text-slate-600">{{ $attendee->reference }}</dd>
                </div>
                @if ($event->agenda_url)
                    <div class="flex gap-6 px-6 py-4">
                        <dt class="w-40 shrink-0 font-bold text-slate-800">Downloads:</dt>
                        <dd><a href="{{ $event->agenda_url }}" class="font-semibold text-brand-green underline underline-offset-4">Download Agenda</a></dd>
                    </div>
                @endif
            </dl>

            <div class="mt-8 ml-12 flex flex-col gap-6 border border-slate-200 bg-slate-50 p-6 sm:flex-row sm:items-center">
                <img src="{{ \App\Support\QrCode::dataUri(route('check-in.show', $attendee->qr_token), 480, 6) }}"
                     alt="Your check-in QR code" class="h-40 w-40 shrink-0 bg-white p-2">
                <div>
                    <p class="text-lg text-slate-800">Scan this QR code at the event.</p>
                    <p class="mt-1 text-sm text-slate-500">
                        Show it on your phone or bring a printout — both are accepted. The same code
                        is in your confirmation email.
                    </p>
                    <p class="mt-3 font-mono text-xl tracking-[0.2em] text-navy-600">{{ $attendee->reference }}</p>
                </div>
            </div>

            <div class="mt-8 ml-12 flex flex-wrap items-center gap-6">
                @if ($event->directions_url)
                    <a href="{{ $event->directions_url }}" target="_blank" rel="noopener" class="dfsa-btn">Get Directions</a>
                @endif
                <a href="{{ route('events.index') }}" class="text-sm text-brand-green underline underline-offset-4">Back to all events</a>
            </div>

            <p class="mt-10 text-sm text-slate-500">
                A confirmation email has been sent to <span class="font-semibold text-slate-700">{{ $attendee->email }}</span>.
            </p>
        </div>
    </section>

@endsection
