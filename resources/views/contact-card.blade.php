<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $attendee->full_name }} — {{ config('app.name') }}</title>
    <meta name="robots" content="noindex, nofollow">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-slate-100">

    <main class="flex flex-1 items-center justify-center px-4 py-10">
        <div class="w-full max-w-md bg-white shadow-lg">

            <div class="flex items-center justify-center bg-white px-6 pt-8 pb-2">
                <img src="{{ asset('images/dfsa-logo.png') }}" alt="Drinks Federation of South Africa" class="h-12 w-auto">
            </div>

            <div class="px-8 pt-6 pb-8 text-center">
                <p class="text-xs font-semibold tracking-[0.18em] text-brand-green uppercase">
                    {{ $attendee->attendee_type->getLabel() }}
                </p>

                <h1 class="mt-3 text-3xl leading-tight text-navy-600 uppercase">
                    {{ $attendee->full_name }}
                </h1>

                @if ($attendee->position)
                    <p class="mt-1 text-sm font-semibold tracking-wide text-slate-600 uppercase">
                        {{ $attendee->position }}
                    </p>
                @endif

                @if ($attendee->company)
                    <p class="mt-4 text-lg text-slate-800">{{ $attendee->company }}</p>
                @endif

                <div class="mt-6 border-t border-slate-200 pt-6">
                    <p class="text-xs font-semibold tracking-[0.15em] text-slate-400 uppercase">Email</p>
                    <a href="mailto:{{ $attendee->email }}"
                       class="mt-1 block text-lg break-all text-brand-green underline underline-offset-4">
                        {{ $attendee->email }}
                    </a>
                </div>

                <div class="mt-8 flex flex-col gap-3">
                    <a href="{{ route('contact-card.vcard', $attendee->contact_token) }}" class="dfsa-btn w-full">
                        Save to contacts
                    </a>
                    <a href="mailto:{{ $attendee->email }}"
                       class="w-full border border-slate-200 px-8 py-3 text-sm font-semibold text-slate-600 transition hover:border-slate-300">
                        Send an email
                    </a>
                </div>
            </div>

            <div class="bg-slate-50 px-8 py-5 text-center">
                <p class="text-xs tracking-widest text-slate-400 uppercase">Met at</p>
                <p class="mt-1 text-sm font-semibold text-slate-700">{{ $attendee->event->name }}</p>
                <p class="text-xs text-slate-500">{{ $attendee->event->date_range }}</p>
            </div>

            <div class="grid grid-cols-4">
                <span class="h-2 bg-[#1d7f36]"></span>
                <span class="h-2 bg-[#c62530]"></span>
                <span class="h-2 bg-[#de9d42]"></span>
                <span class="h-2 bg-[#10496a]"></span>
            </div>
        </div>
    </main>

</body>
</html>
