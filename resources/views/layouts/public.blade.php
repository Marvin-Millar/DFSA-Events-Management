<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <meta name="description" content="@yield('meta_description', 'Events, training and awareness sessions from the Drinks Federation of South Africa.')">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">

    {{-- ---------------------------------------------------------------- header --}}
    <header class="w-full border-b border-slate-100 bg-white">
        <div class="flex w-full items-center justify-between px-6 py-4 lg:px-12">
            <a href="{{ route('events.index') }}" class="shrink-0">
                <img src="{{ asset('images/dfsa-logo.png') }}" alt="Drinks Federation of South Africa" class="h-10 w-auto lg:h-12">
            </a>
            <div class="flex items-center gap-3 text-2xl leading-none font-light">
                <span class="text-brand-green">+</span>
                <span class="text-brand-red">+</span>
                <span class="text-brand-amber">+</span>
                <span class="text-navy-600">+</span>
            </div>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    {{-- ---------------------------------------------------------------- footer --}}
    <footer class="w-full bg-navy-600 text-white">
        <div class="flex w-full flex-col items-start gap-8 px-6 py-10 lg:flex-row lg:items-center lg:justify-between lg:px-12">
            <img src="{{ asset('images/dfsa-logo-white.png') }}" alt="Drinks Federation of South Africa" class="h-16 w-auto">

            <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:gap-8">
                <p class="text-sm">
                    <a href="https://www.drinksfederationsa.co.za" class="hover:underline">www.drinksfederationsa.co.za</a>
                    <span class="px-2 text-white/50">|</span>
                    <a href="https://www.drinksfederationsa.co.za" class="hover:underline">Privacy Policy</a>
                </p>
                <div class="flex items-center gap-3">
                    <a href="https://www.linkedin.com" aria-label="LinkedIn" class="flex h-8 w-8 items-center justify-center bg-white text-navy-600">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1s2.48 1.12 2.48 2.5zM.24 8h4.52v14H.24zM8.34 8h4.33v1.92h.06c.6-1.14 2.07-2.34 4.26-2.34 4.56 0 5.4 3 5.4 6.9V22h-4.5v-6.6c0-1.58-.03-3.6-2.2-3.6-2.2 0-2.54 1.72-2.54 3.5V22h-4.5z"/></svg>
                    </a>
                    <a href="https://x.com" aria-label="X" class="flex h-8 w-8 items-center justify-center bg-white text-navy-600">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.9 2H22l-7.1 8.1L23 22h-6.6l-5.2-6.8L5.3 22H2.2l7.6-8.7L1.6 2h6.8l4.7 6.2zM17.8 20.2h1.7L7.3 3.7H5.5z"/></svg>
                    </a>
                </div>
            </div>
        </div>

        <div class="grid w-full grid-cols-4">
            <span class="h-3 bg-[#407d41]"></span>
            <span class="h-3 bg-brand-red"></span>
            <span class="h-3 bg-brand-amber"></span>
            <span class="h-3 bg-navy-700"></span>
        </div>
    </footer>

</body>
</html>
