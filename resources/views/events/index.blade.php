@extends('layouts.public')

@section('title', 'Events — '.config('app.name'))

@section('content')

    <section class="w-full bg-navy-600 px-6 py-16 text-white lg:px-12 lg:py-20">
        <p class="text-sm tracking-[0.25em] uppercase">Drinks Federation of South Africa</p>
        <h1 class="mt-4 max-w-4xl text-4xl leading-tight tracking-wide uppercase lg:text-6xl">
            Events, Training &amp; Awareness
        </h1>
        <p class="mt-6 max-w-2xl text-white/80">
            Building knowledge. Strengthening partnerships. Protecting communities.
        </p>
    </section>

    <section class="w-full px-6 py-14 lg:px-12">
        <h2 class="text-2xl text-slate-800">Upcoming events</h2>

        @if ($events->isEmpty())
            <p class="mt-6 max-w-xl text-slate-500">
                There are no published events at the moment. Please check back soon.
            </p>
        @else
            <div class="mt-8 grid grid-cols-1 gap-8 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                @foreach ($events as $event)
                    <article class="flex flex-col border border-slate-200 bg-white transition hover:shadow-lg">
                        <a href="{{ route('events.show', $event) }}" class="block aspect-[16/8] w-full overflow-hidden bg-navy-700">
                            @if ($event->banner_url)
                                <img src="{{ $event->banner_url }}" alt="{{ $event->name }}" class="h-full w-full object-cover">
                            @else
                                <span class="flex h-full w-full items-center justify-center">
                                    <img src="{{ asset('images/dfsa-logo-white.png') }}" alt="" class="h-12 w-auto opacity-90">
                                </span>
                            @endif
                        </a>

                        <div class="flex flex-1 flex-col p-6">
                            <span class="self-start bg-brand-green px-3 py-1 text-xs font-semibold tracking-widest text-white uppercase">
                                {{ $event->short_date }}
                            </span>

                            <h3 class="mt-4 text-xl leading-snug text-slate-800 uppercase">
                                <a href="{{ route('events.show', $event) }}" class="hover:text-brand-green">{{ $event->name }}</a>
                            </h3>

                            @if ($event->summary)
                                <p class="mt-3 line-clamp-3 text-sm text-slate-500">{{ $event->summary }}</p>
                            @endif

                            <dl class="mt-4 space-y-1 text-sm text-slate-600">
                                <div class="flex gap-2">
                                    <dt class="font-semibold">Format:</dt>
                                    <dd>{{ $event->format->getLabel() }}</dd>
                                </div>
                                @if ($event->venue)
                                    <div class="flex gap-2">
                                        <dt class="font-semibold">Venue:</dt>
                                        <dd>{{ $event->venue }}</dd>
                                    </div>
                                @endif
                            </dl>

                            <div class="mt-6 flex items-center gap-4 pt-2">
                                <a href="{{ route('events.show', $event) }}" class="dfsa-btn">View event</a>
                                @if ($event->canAcceptRsvps())
                                    <a href="{{ route('events.rsvp', $event) }}" class="text-sm font-semibold text-brand-green underline underline-offset-4">RSVP</a>
                                @else
                                    <span class="text-sm text-slate-400">RSVPs closed</span>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-10">{{ $events->links() }}</div>
        @endif
    </section>

@endsection
