@props(['title', 'eyebrow' => null])

<div class="flex items-start gap-4">
    <span class="mt-1 block h-8 w-8 shrink-0 rounded-full bg-brand-green"></span>
    <div>
        <h2 class="text-2xl text-slate-800">{{ $title }}</h2>
        @if ($eyebrow)
            <p class="font-semibold text-brand-green">{{ $eyebrow }}</p>
        @endif
    </div>
</div>
