<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Check in — {{ $attendee->full_name }}</title>
    <meta name="robots" content="noindex, nofollow">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100">

    <main class="flex flex-1 items-start justify-center px-4 py-8">
        <div class="w-full max-w-md">

            @if (session('checked_in') === 'yes')
                <div class="mb-4 bg-brand-green px-6 py-5 text-center text-white">
                    <p class="text-2xl tracking-wide uppercase">Checked in</p>
                    <p class="mt-1 text-sm text-white/85">{{ now()->format('H:i') }} · {{ $day?->label ?? 'Event' }}</p>
                </div>
            @elseif (session('checked_in') === 'again')
                <div class="mb-4 bg-brand-amber px-6 py-5 text-center text-white">
                    <p class="text-2xl tracking-wide uppercase">Already checked in</p>
                    <p class="mt-1 text-sm text-white/85">No second entry was recorded.</p>
                </div>
            @endif

            <div class="bg-white shadow-lg">
                <div class="bg-navy-600 px-6 py-4 text-white">
                    <p class="text-xs tracking-[0.2em] uppercase">Event day check-in</p>
                    <p class="mt-1 text-sm font-semibold">{{ $attendee->event->name }}</p>
                </div>

                <div class="px-6 py-6">
                    <p class="text-xs font-semibold tracking-[0.18em] text-brand-green uppercase">
                        {{ $attendee->attendee_type->getLabel() }}
                    </p>
                    <h1 class="mt-2 text-3xl leading-tight text-navy-600 uppercase">{{ $attendee->full_name }}</h1>

                    @if ($attendee->position)
                        <p class="mt-1 text-sm font-semibold tracking-wide text-slate-600 uppercase">{{ $attendee->position }}</p>
                    @endif
                    @if ($attendee->company)
                        <p class="mt-2 text-lg text-slate-800">{{ $attendee->company }}</p>
                    @endif

                    <dl class="mt-5 divide-y divide-slate-100 border-y border-slate-100 text-sm">
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-slate-500">Reference</dt>
                            <dd class="font-mono text-slate-800">{{ $attendee->reference }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-slate-500">Email</dt>
                            <dd class="break-all text-slate-800">{{ $attendee->email }}</dd>
                        </div>
                        @if ($attendee->dietary_requirements && $attendee->dietary_requirements !== 'none')
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-slate-500">Dietary</dt>
                                <dd class="font-semibold text-brand-red">{{ ucfirst(str_replace('_', ' ', $attendee->dietary_requirements)) }}</dd>
                            </div>
                        @endif
                    </dl>

                    <form method="POST" action="{{ route('check-in.store', $attendee->qr_token) }}" class="mt-6">
                        @csrf

                        @if ($attendee->event->isMultiDay())
                            <label for="day" class="dfsa-label">Event day</label>
                            <select id="day" name="day" class="dfsa-input mb-4">
                                @foreach ($attendee->event->days as $d)
                                    <option value="{{ $d->id }}" @selected($day && $day->id === $d->id)>
                                        {{ $d->label }}{{ $attendee->hasCheckedInOn($d) ? ' — already in' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input type="hidden" name="day" value="{{ $day?->id }}">
                        @endif

                        @if ($alreadyIn)
                            <p class="mb-4 border-l-4 border-brand-amber bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                Already checked in for {{ $day?->label ?? 'this event' }}.
                            </p>
                        @endif

                        <button type="submit" class="dfsa-btn w-full py-4 text-base">
                            {{ $alreadyIn ? 'Check in again' : 'Confirm check-in' }}
                        </button>
                    </form>

                    <a href="/admin/check-in" class="mt-4 block text-center text-sm text-brand-green underline underline-offset-4">
                        Back to the scanner
                    </a>
                </div>

                <div class="grid grid-cols-4">
                    <span class="h-2 bg-[#1d7f36]"></span>
                    <span class="h-2 bg-[#c62530]"></span>
                    <span class="h-2 bg-[#de9d42]"></span>
                    <span class="h-2 bg-[#10496a]"></span>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
