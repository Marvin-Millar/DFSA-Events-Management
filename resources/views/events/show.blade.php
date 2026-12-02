@extends('layouts.public')

@section('title', $event->name.' — '.config('app.name'))
@section('meta_description', $event->summary ?? $event->name)

@section('content')

    {{-- ------------------------------------------------------------ banner --}}
    <h1 class="sr-only">{{ $event->name }}</h1>

    <section class="w-full bg-brand-green-light px-4 pt-4 pb-4 lg:px-8">
        <div class="relative w-full overflow-hidden bg-navy-800">
            @if ($event->banner_url)
                <img src="{{ $event->banner_url }}" alt="{{ $event->name }}" class="h-auto w-full object-cover">
            @else
                <div class="flex aspect-[21/9] w-full items-center justify-center px-8">
                    <p class="text-center text-3xl text-white uppercase lg:text-5xl">{{ $event->name }}</p>
                </div>
            @endif
        </div>
    </section>

    {{-- ------------------------------------------------------- two columns --}}
    <section class="grid w-full grid-cols-1 gap-12 px-6 py-14 lg:grid-cols-2 lg:gap-16 lg:px-12">

        {{-- summary ------------------------------------------------------ --}}
        <div>
            <x-section-heading title="Event Summary" :eyebrow="$event->tagline ?? 'Protect Your Business'" />

            <div class="mt-6 pl-12 text-slate-500">
                <p class="leading-relaxed">{{ $event->summary }}</p>
            </div>

            <dl class="mt-8 ml-12 divide-y divide-white bg-brand-green-light text-sm">
                @if ($event->duration_label)
                    <div class="flex flex-col gap-1 px-6 py-4 sm:flex-row sm:gap-6">
                        <dt class="w-40 shrink-0 font-bold text-slate-800">Event Duration:</dt>
                        <dd class="text-slate-600">{{ $event->duration_label }}</dd>
                    </div>
                @endif

                <div class="flex flex-col gap-1 px-6 py-4 sm:flex-row sm:gap-6">
                    <dt class="w-40 shrink-0 font-bold text-slate-800">Event Date{{ $event->isMultiDay() ? 's' : '' }}:</dt>
                    <dd class="text-slate-600">{{ $event->date_range }}</dd>
                </div>

                @if ($event->rsvp_closing_date)
                    <div class="flex flex-col gap-1 px-6 py-4 sm:flex-row sm:gap-6">
                        <dt class="w-40 shrink-0 font-bold text-slate-800">RSVP by:</dt>
                        <dd class="text-slate-600">{{ $event->rsvp_closing_date->format('F j, Y') }}</dd>
                    </div>
                @endif

                <div class="flex flex-col gap-1 px-6 py-4 sm:flex-row sm:gap-6">
                    <dt class="w-40 shrink-0 font-bold text-slate-800">Event Format:</dt>
                    <dd class="text-slate-600">{{ $event->format->getLabel() }}</dd>
                </div>

                @if ($event->venue)
                    <div class="flex flex-col gap-1 px-6 py-4 sm:flex-row sm:gap-6">
                        <dt class="w-40 shrink-0 font-bold text-slate-800">Event Venue:</dt>
                        <dd class="text-slate-600">{{ collect([$event->venue, $event->address])->filter()->implode(', ') }}</dd>
                    </div>
                @endif

                @if ($event->enforcesCapacity())
                    <div class="flex flex-col gap-1 px-6 py-4 sm:flex-row sm:gap-6">
                        <dt class="w-40 shrink-0 font-bold text-slate-800">Seats remaining:</dt>
                        <dd class="text-slate-600">{{ $event->seatsRemaining() }} of {{ $event->capacity }}</dd>
                    </div>
                @endif

                @if ($event->agenda_url)
                    <div class="flex flex-col gap-1 px-6 py-4 sm:flex-row sm:gap-6">
                        <dt class="w-40 shrink-0 font-bold text-slate-800">Downloads:</dt>
                        <dd>
                            <a href="{{ $event->agenda_url }}" target="_blank" rel="noopener"
                               class="font-semibold text-brand-green underline underline-offset-4">Download Agenda</a>
                        </dd>
                    </div>
                @endif
            </dl>

            @if ($event->isMultiDay())
                <div class="mt-6 ml-12">
                    <h3 class="text-sm font-bold tracking-wide text-slate-800 uppercase">Programme</h3>
                    <ul class="mt-3 space-y-2 text-sm text-slate-600">
                        @foreach ($event->days as $day)
                            <li class="flex flex-wrap gap-x-3">
                                <span class="font-semibold text-slate-800">{{ $day->date->format('D, j M Y') }}</span>
                                <span>{{ $day->time_range }}</span>
                                @if ($day->title)<span class="text-slate-400">— {{ $day->title }}</span>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-8 ml-12">
                @if ($event->canAcceptRsvps())
                    <a href="{{ route('events.rsvp', $event) }}" class="dfsa-btn">RSVP Now</a>
                @else
                    <p class="inline-block border border-slate-200 bg-slate-50 px-6 py-3 text-sm text-slate-500">
                        {{ $event->rsvpClosedReason() }}
                    </p>
                @endif
            </div>
        </div>

        {{-- venue -------------------------------------------------------- --}}
        <div>
            <x-section-heading
                :title="$event->format->needsVenue() ? 'Event Venue & Directions' : 'Joining the session'"
                :eyebrow="$event->tagline ?? 'Protect Your Business'" />

            <div class="mt-6 pl-12">
                @if ($event->description)
                    <div class="space-y-4 leading-relaxed text-slate-500">
                        @foreach (preg_split('/\R{2,}/', trim($event->description)) as $paragraph)
                            <p>{!! nl2br(e($paragraph)) !!}</p>
                        @endforeach
                    </div>
                @endif

                @if ($event->format->needsVenue())
                    <div class="mt-6 border border-slate-200 p-6">
                        <p class="font-bold text-slate-800">{{ $event->venue }}</p>
                        <p class="mt-1 text-slate-500">{{ $event->address }}</p>

                        @if ($event->directions_url)
                            <a href="{{ $event->directions_url }}" target="_blank" rel="noopener" class="dfsa-btn mt-5">
                                Get Directions
                            </a>
                        @endif
                    </div>
                @elseif ($event->online_url)
                    <div class="mt-6 border border-slate-200 p-6">
                        <p class="font-bold text-slate-800">Online session</p>
                        <p class="mt-1 text-slate-500">The joining link is sent with your registration confirmation.</p>
                    </div>
                @endif

                @if ($event->partner_logo_url)
                    <div class="mt-8">
                        <p class="text-xs font-bold tracking-widest text-slate-400 uppercase">In partnership with</p>
                        <img src="{{ $event->partner_logo_url }}" alt="Partner" class="mt-3 h-14 w-auto">
                    </div>
                @endif
            </div>
        </div>
    </section>

@endsection
