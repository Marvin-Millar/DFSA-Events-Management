<x-filament-panels::page>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

        {{-- ---------------------------------------------------------- left --}}
        <div class="space-y-6 lg:col-span-2">

            <x-filament::section>
                <x-slot name="heading">Which event</x-slot>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="eventId" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Event</label>
                        <select id="eventId" wire:model.live="eventId"
                                class="fi-input block w-full rounded-lg border-gray-300 bg-white py-2 text-base shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm">
                            <option value="">Select an event</option>
                            @foreach ($this->eventOptions as $option)
                                <option value="{{ $option->id }}">{{ $option->name }} — {{ $option->short_date }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="dayId" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">Event day</label>
                        <select id="dayId" wire:model.live="dayId"
                                class="fi-input block w-full rounded-lg border-gray-300 bg-white py-2 text-base shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm">
                            @forelse ($this->event?->days ?? [] as $d)
                                <option value="{{ $d->id }}">{{ $d->label }}</option>
                            @empty
                                <option value="">No days on this event</option>
                            @endforelse
                        </select>
                    </div>
                </div>

                @if ($this->event)
                    <div class="mt-4 flex flex-wrap items-center gap-6 border-t border-gray-100 pt-4 dark:border-white/10">
                        <div>
                            <p class="text-xs uppercase tracking-wide text-gray-500">Registered</p>
                            <p class="text-2xl font-semibold text-gray-950 dark:text-white">{{ $this->stats['registered'] }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-gray-500">Checked in today</p>
                            <p class="text-2xl font-semibold text-primary-600">{{ $this->stats['in'] }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-gray-500">Still to arrive</p>
                            <p class="text-2xl font-semibold text-gray-950 dark:text-white">
                                {{ max(0, $this->stats['registered'] - $this->stats['in']) }}
                            </p>
                        </div>
                    </div>
                @endif
            </x-filament::section>

            {{-- scanner --}}
            <x-filament::section>
                <x-slot name="heading">Scan a QR code</x-slot>
                <x-slot name="description">
                    @if ($this->isOnline())
                        This is an online event — attendance is marked by hand from the chat confirmations, using the search below.
                    @else
                        Point the camera at the QR code in the attendee's confirmation email, or on their badge holder.
                    @endif
                </x-slot>

                @unless ($this->isOnline())
                    <div wire:ignore.self x-data="{
                        scanner: null,
                        running: false,
                        status: 'Camera off',
                        lastCode: null,
                        lastAt: 0,

                        start() {
                            if (typeof Html5Qrcode === 'undefined') {
                                this.status = 'Scanner library did not load.';
                                return;
                            }

                            this.scanner = new Html5Qrcode('dfsa-reader', { verbose: false });
                            this.status = 'Starting camera…';

                            this.scanner.start(
                                { facingMode: 'environment' },
                                { fps: 10, qrbox: { width: 240, height: 240 } },
                                (text) => this.handle(text),
                                () => {}
                            ).then(() => {
                                this.running = true;
                                this.status = 'Ready — hold a QR code in view';
                            }).catch((e) => {
                                this.status = 'Could not start the camera: ' + e;
                            });
                        },

                        handle(text) {
                            const now = Date.now();

                            // The camera fires many times a second; ignore repeats
                            // of the same badge within three seconds.
                            if (text === this.lastCode && now - this.lastAt < 3000) return;

                            this.lastCode = text;
                            this.lastAt = now;

                            if (navigator.vibrate) navigator.vibrate(60);

                            $wire.call('scanned', text);
                        },

                        stop() {
                            if (!this.scanner || !this.running) return;

                            this.scanner.stop().then(() => {
                                this.running = false;
                                this.status = 'Camera off';
                            }).catch(() => {});
                        },
                    }">
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button" x-show="!running" x-on:click="start()"
                                    class="fi-btn fi-btn-size-md relative grid-flow-col items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-500">
                                Start camera
                            </button>
                            <button type="button" x-show="running" x-on:click="stop()"
                                    class="fi-btn fi-btn-size-md relative grid-flow-col items-center justify-center rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-200 dark:bg-white/10 dark:text-white">
                                Stop camera
                            </button>
                            <p class="text-sm text-gray-500" x-text="status"></p>
                        </div>

                        <div id="dfsa-reader" class="mt-4 w-full max-w-md overflow-hidden rounded-xl bg-gray-900"></div>

                        <p class="mt-3 text-xs text-gray-500">
                            The camera needs HTTPS (or localhost) and permission from the browser. If it will not start,
                            use the search below — every attendee can be checked in by hand.
                        </p>
                    </div>
                @endunless
            </x-filament::section>

            {{-- manual --}}
            <x-filament::section>
                <x-slot name="heading">Find someone by name</x-slot>
                <x-slot name="description">For anyone without their QR code, or to mark attendance for an online event.</x-slot>

                <input id="attendee-search" type="text" wire:model.live.debounce.300ms="search"
                       placeholder="Name, email, company or reference"
                       class="fi-input block w-full rounded-lg border-gray-300 bg-white py-2 text-base shadow-sm dark:border-white/10 dark:bg-white/5 dark:text-white sm:text-sm">

                @if ($this->results->isNotEmpty())
                    <ul class="mt-4 divide-y divide-gray-100 dark:divide-white/10">
                        @foreach ($this->results as $person)
                            @php $in = $person->hasCheckedInOn($this->day); @endphp
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    <p class="font-medium text-gray-950 dark:text-white">{{ $person->full_name }}</p>
                                    <p class="text-sm text-gray-500">
                                        {{ $person->company ?: '—' }} · {{ $person->attendee_type->getLabel() }} · {{ $person->email }}
                                    </p>
                                </div>

                                @if ($in)
                                    <span class="rounded-md bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700 dark:bg-success-500/10 dark:text-success-400">
                                        Checked in
                                    </span>
                                @else
                                    <button type="button" wire:click="markAttended({{ $person->id }})"
                                            class="fi-btn rounded-lg bg-primary-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-primary-500">
                                        Mark attended
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @elseif (strlen($search) >= 2)
                    <p class="mt-4 text-sm text-gray-500">Nobody on this event matches “{{ $search }}”.</p>
                @endif
            </x-filament::section>
        </div>

        {{-- --------------------------------------------------------- right --}}
        <div>
            <x-filament::section>
                <x-slot name="heading">This session</x-slot>

                @if ($feed)
                    <ul class="space-y-2">
                        @foreach ($feed as $entry)
                            <li @class([
                                'rounded-lg px-3 py-2 text-sm',
                                'bg-success-50 text-success-800 dark:bg-success-500/10 dark:text-success-400' => $entry['tone'] === 'success',
                                'bg-warning-50 text-warning-800 dark:bg-warning-500/10 dark:text-warning-400' => $entry['tone'] === 'warning',
                                'bg-danger-50 text-danger-800 dark:bg-danger-500/10 dark:text-danger-400' => $entry['tone'] === 'error',
                            ])>
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-semibold">{{ $entry['title'] }}</span>
                                    <span class="font-mono text-xs opacity-70">{{ $entry['time'] }}</span>
                                </div>
                                <p class="text-xs opacity-80">{{ $entry['detail'] }}</p>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-gray-500">Scans and manual check-ins appear here as they happen.</p>
                @endif
            </x-filament::section>
        </div>
    </div>

    @unless ($this->isOnline())
        <script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
    @endunless

</x-filament-panels::page>
