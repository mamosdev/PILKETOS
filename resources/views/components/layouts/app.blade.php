<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="mesh-bg min-h-screen flex flex-col antialiased font-sans text-slate-900">
    <header class="glass-nav sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-xl bg-linear-to-br from-blue-800 to-indigo-700 grid place-items-center text-white font-heading font-extrabold shadow-sm">
                    OS</div>
                <div>
                    <p class="font-heading font-extrabold text-lg leading-tight">{{ config('app.name') }}</p>
                    @isset($subtitle)
                    <p class="text-xs text-slate-600 hidden sm:block">{{ $subtitle }} • Sistem E-Voting</p>
                    @endisset
                </div>
            </a>

            @isset($countdownTarget)
            <div class="md:hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50/90 border border-emerald-200 text-emerald-900 text-xs font-semibold"
                x-data="countdown('{{ $countdownTarget }}')">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                <span class="font-mono" x-text="left"></span>
            </div>
            @endisset
        </div>
        @if (auth('web')->user()?->isCommittee())
        <nav aria-label="Navigasi panitia"
            class="flex items-center p-1 rounded-2xl bg-slate-200/75 border border-white/80 shadow-inner overflow-x-auto">
            @php
            $tab = 'flex-1 md:flex-initial min-h-[40px] px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold
            transition-all
            flex items-center justify-center gap-2 whitespace-nowrap';
            $on = 'bg-white text-blue-900 shadow-sm';
            $off = 'text-slate-700 hover:text-slate-950';
            @endphp

            <a href="{{ url('/') }}"
                class="{{ $tab }} {{ request()->routeIs('committee') || request()->is('admin*') ? $off : $on }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span>Portal Pemilih</span>
            </a>

            <a href="{{ route('committee') }}" class="{{ $tab }} {{ request()->routeIs('committee') ? $on : $off }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                <span>Dashboard Panitia</span>
            </a>

            @if (auth('web')->user()->isAdmin())
            <a href="{{ url('/admin/elections') }}" class="{{ $tab }} {{ $off }}">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Kelola Data</span>
            </a>
            @endif

            <form method="POST" action="{{ route('filament.admin.auth.logout') }}">
                @csrf
                <button type="submit" class="{{ $tab }} text-red-700 hover:text-red-900">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </nav>
        @endif
        </div>
    </header>

    <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
        @if (session('status'))
        <div class="mb-6 glass-card rounded-2xl px-5 py-3 text-sm font-medium text-slate-900 border border-amber-200"
            role="status">
            {{ session('status') }}
        </div>
        @endif
        {{ $slot }}
    </main>

    <footer
        class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 text-xs text-slate-600 border-t border-slate-200/70">
        © {{ now()->year }} {{ $subtitle ?? config('app.name') }} • Sistem E-Voting
    </footer>

    @livewireScripts
</body>

</html>