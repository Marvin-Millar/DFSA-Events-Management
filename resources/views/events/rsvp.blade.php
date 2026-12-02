@extends('layouts.public')

@section('title', 'RSVP — '.$event->name)

@section('content')

    <section class="w-full bg-navy-600 px-6 py-14 text-white lg:px-12 lg:py-20">
        <p class="text-sm tracking-[0.2em] uppercase">{{ strtoupper($event->short_date) }}</p>
        <h1 class="mt-4 max-w-5xl text-3xl leading-tight tracking-wide uppercase lg:text-5xl">
            {{ $event->name }}
        </h1>
    </section>

    <section class="w-full px-6 py-12 lg:px-12">
        <h2 class="text-2xl text-slate-800">RSVP for {{ $event->name }}</h2>

        @if ($errors->any())
            <div class="mt-6 border-l-4 border-brand-red bg-red-50 px-5 py-4">
                <p class="font-semibold text-brand-red">Please correct the following:</p>
                <ul class="mt-2 list-inside list-disc text-sm text-brand-red">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('events.rsvp.store', $event) }}" class="mt-8 max-w-6xl">
            @csrf

            <div class="grid grid-cols-1 gap-x-12 gap-y-6 lg:grid-cols-2">
                <div>
                    <label for="first_name" class="dfsa-label">Name:*</label>
                    <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required class="dfsa-input">
                </div>

                <div>
                    <label for="last_name" class="dfsa-label">Surname:*</label>
                    <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required class="dfsa-input">
                </div>

                <div>
                    <label for="position" class="dfsa-label">Position:</label>
                    <input id="position" name="position" type="text" value="{{ old('position') }}" class="dfsa-input">
                </div>

                <div>
                    <label for="company" class="dfsa-label">Company / Organisation:*</label>
                    <input id="company" name="company" type="text" value="{{ old('company') }}" required class="dfsa-input">
                </div>

                <div>
                    <label for="attendee_type" class="dfsa-label">Attendee Type:*</label>
                    <select id="attendee_type" name="attendee_type" required class="dfsa-input">
                        @foreach ($attendeeTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('attendee_type', 'delegate') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="province" class="dfsa-label">Province:*</label>
                    <select id="province" name="province" required class="dfsa-input">
                        <option value="">Please select</option>
                        @foreach ($provinces as $value => $label)
                            <option value="{{ $value }}" @selected(old('province') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="email" class="dfsa-label">Email Address:*</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="dfsa-input">
                </div>

                <div>
                    <label for="mobile" class="dfsa-label">Mobile Number:*</label>
                    <input id="mobile" name="mobile" type="tel" value="{{ old('mobile') }}" required class="dfsa-input">
                </div>

                <div>
                    <label for="dietary_requirements" class="dfsa-label">Dietary Requirements:</label>
                    <select id="dietary_requirements" name="dietary_requirements" class="dfsa-input">
                        @foreach ($dietaryRequirements as $value => $label)
                            <option value="{{ $value }}" @selected(old('dietary_requirements', 'none') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($event->isMultiDay())
                    <div class="lg:col-span-2">
                        <p class="dfsa-label">Event Dates:</p>
                        <div class="border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-600">
                            One registration covers the full programme:
                            @foreach ($event->days as $day)
                                <span class="mr-3 inline-block">{{ $day->date->format('D j M Y') }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="mt-8 space-y-4">
                <label class="flex items-start gap-3 text-sm text-slate-600">
                    <input type="checkbox" name="popia_accepted" value="1" @checked(old('popia_accepted')) required
                           class="mt-1 h-4 w-4 shrink-0 border-slate-300 text-brand-green focus:ring-brand-green">
                    <span>
                        I/We agree to the processing of my personal information by the Drinks Federation of South Africa
                        for the purpose of processing this event registration and contacting me about this event, in
                        accordance with the Protection of Personal Information Act (POPIA). I understand that I can
                        withdraw my consent at any time.
                    </span>
                </label>

                <label class="flex items-start gap-3 text-sm text-slate-600">
                    <input type="checkbox" name="terms_accepted" value="1" @checked(old('terms_accepted')) required
                           class="mt-1 h-4 w-4 shrink-0 border-slate-300 text-brand-green focus:ring-brand-green">
                    <span>I accept the event terms and conditions.</span>
                </label>
            </div>

            <div class="mt-10 flex items-center gap-8">
                <button type="submit" class="dfsa-btn w-44">Submit</button>
                <a href="{{ route('events.show', $event) }}" class="text-sm text-brand-green underline underline-offset-4">&lt;&lt; Go Back</a>
            </div>
        </form>
    </section>

@endsection
