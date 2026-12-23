<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F8FAFC]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — @endif CinemaTrack — Cinema Admission Portal</title>

    {{-- Google Font: Plus Jakarta Sans --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#EEF2FF',
                            100: '#E0E7FF',
                            500: '#6366F1',
                            600: '#4F46E5',
                            700: '#4338CA',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        /* Scrollbar halus */
        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94A3B8; }
    </style>
    @stack('head')
</head>
<body class="h-full bg-[#F8FAFC] text-slate-900">
@php
    $user = auth()->user();
    $isAdmin = $user && $user->isAdmin();
    $isManajemen = $user && $user->isManajemen();
@endphp

{{-- Backdrop Mobile Sidebar --}}
<div id="mobileSidebarBackdrop"
     onclick="toggleMobileSidebar(false)"
     class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs hidden lg:hidden transition-opacity"></div>

{{-- DARK SIDEBAR KIRI --}}
<aside id="appSidebar"
       class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-[#0F172A] text-slate-300 border-r border-slate-800/80 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out">

    {{-- Brand / Logo --}}
    <div class="flex items-center justify-between px-5 py-5 border-b border-slate-800/80">
        <a href="{{ $isManajemen ? route('dashboard') : route('rekaps.create') }}" class="flex items-center gap-3 group">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-indigo-700 text-white shadow-lg shadow-indigo-950/60 ring-1 ring-white/15">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h4m10 0h4M3 12h18M3 16h4m10 0h4M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"/>
                </svg>
            </div>
            <div class="min-w-0">
                <div class="text-[15px] font-extrabold tracking-tight text-white leading-tight group-hover:text-indigo-200 transition">
                    CinemaTrack
                </div>
                <div class="text-[11px] font-medium text-slate-400 truncate mt-0.5">
                    Cinema Admission Portal
                </div>
            </div>
        </a>

        <button type="button" onclick="toggleMobileSidebar(false)"
                class="lg:hidden rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Navigasi Utama --}}
    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
        <div>
            <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                Cinema Admission Portal
            </p>
            <div class="space-y-1">
                @php
                    $activeDash = request()->routeIs('dashboard');
                @endphp
                <a href="{{ route('dashboard') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $activeDash ? 'bg-[#4F46E5] text-white shadow-md shadow-indigo-950/50' : 'text-slate-300 hover:bg-slate-800/75 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0 {{ $activeDash ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
                    </svg>
                    <span>Dashboard Eksekutif</span>
                </a>

                @php
                    $activeLive = request()->routeIs('rekaps.create');
                @endphp
                <a href="{{ route('rekaps.create') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $activeLive ? 'bg-[#4F46E5] text-white shadow-md shadow-indigo-950/50' : 'text-slate-300 hover:bg-slate-800/75 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0 {{ $activeLive ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
                    </svg>
                    <span>Live Tracking Harian</span>
                </a>

                @if($isAdmin)
                    @php
                        $activeDir = request()->routeIs('bioskops.*');
                    @endphp
                    <a href="{{ route('bioskops.index') }}"
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $activeDir ? 'bg-[#4F46E5] text-white shadow-md shadow-indigo-950/50' : 'text-slate-300 hover:bg-slate-800/75 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0 {{ $activeDir ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 3.75h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008zm0 3h.008v.008h-.008v-.008z"/>
                        </svg>
                        <span>Direktori Bioskop</span>
                    </a>
                @endif

                @php
                    $activeArchive = request()->routeIs('rekaps.index', 'rekaps.edit');
                @endphp
                <a href="{{ route('rekaps.index') }}"
                   class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $activeArchive ? 'bg-[#4F46E5] text-white shadow-md shadow-indigo-950/50' : 'text-slate-300 hover:bg-slate-800/75 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0 {{ $activeArchive ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                    </svg>
                    <span>{{ $isAdmin ? 'Arsip & Salin Jadwal' : 'Arsip Laporan Rekap' }}</span>
                </a>
            </div>
        </div>

        @if($isAdmin)
            <div>
                <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-500">
                    Katalog Tayang
                </p>
                <div class="space-y-1">
                    @php
                        $activeFilms = request()->routeIs('films.*');
                    @endphp
                    <a href="{{ route('films.index') }}"
                       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition {{ $activeFilms ? 'bg-[#4F46E5] text-white shadow-md shadow-indigo-950/50' : 'text-slate-300 hover:bg-slate-800/75 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0 {{ $activeFilms ? 'text-white' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h1.5C5.496 19.5 6 18.996 6 18.375m-3.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-1.5A1.125 1.125 0 0118 18.375M20.625 4.5H3.375m17.25 0c.621 0 1.125.504 1.125 1.125M20.625 4.5h-1.5C18.504 4.5 18 5.004 18 5.625m3.75 0v1.5c0 .621-.504 1.125-1.125 1.125M3.375 4.5c-.621 0-1.125.504-1.125 1.125M3.375 4.5h1.5C5.496 4.5 6 5.004 6 5.625m-3.75 0v1.5c0 .621.504 1.125 1.125 1.125m0 0h1.5m-1.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m1.5-3.75C5.496 8.25 6 7.746 6 7.125v-1.5M4.875 8.25C5.496 8.25 6 8.754 6 9.375v1.5m0-5.25v5.25m0-5.25C6 5.004 6.504 4.5 7.125 4.5h9.75c.621 0 1.125.504 1.125 1.125m1.125 2.625h1.5m-1.5 0A1.125 1.125 0 0118 7.125v-1.5m1.125 2.625c-.621 0-1.125.504-1.125 1.125v1.5m2.625-2.625c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125M18 5.625v5.25M7.125 12h9.75m-9.75 0A1.125 1.125 0 016 10.875M7.125 12C6.504 12 6 12.504 6 13.125m0-2.25C6 11.496 5.496 12 4.875 12M18 10.875c0 .621-.504 1.125-1.125 1.125M18 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0c.621 0 1.125.504 1.125 1.125m-12 5.25v-5.25m0 5.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125m-12 0v-1.5c0-.621-.504-1.125-1.125-1.125M18 18.375v-5.25m0 5.25v-1.5c0-.621.504-1.125 1.125-1.125M18 13.125v1.5c0 .621.504 1.125 1.125 1.125M18 13.125c0-.621.504-1.125 1.125-1.125M6 13.125v1.5c0 .621-.504 1.125-1.125 1.125M6 13.125C6 12.504 5.496 12 4.875 12m-1.5 0h1.5m-1.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M19.125 12h1.5m0 0c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h1.5m14.25 0h1.5"/>
                        </svg>
                        <span>Daftar Film</span>
                    </a>
                </div>
            </div>
        @endif
    </nav>

    {{-- Profil Pengguna & Badge Role --}}
    @if($user)
        <div class="border-t border-slate-800/80 p-4 bg-slate-950/35">
            <div class="flex items-center gap-3 mb-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full font-bold text-sm ring-1 {{ $isAdmin ? 'bg-indigo-500/20 text-indigo-300 ring-indigo-500/40' : 'bg-amber-500/20 text-amber-300 ring-amber-500/40' }}">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-semibold text-white truncate">{{ $user->name }}</div>
                    <span class="mt-1 inline-flex items-center rounded-md px-2 py-0.5 text-[10px] font-bold tracking-wide ring-1 ring-inset {{ $isAdmin ? 'bg-indigo-500/15 text-indigo-300 ring-indigo-400/30' : 'bg-amber-500/15 text-amber-300 ring-amber-400/30' }}">
                        {{ $user->role_label }}
                    </span>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg border border-slate-700/80 bg-slate-800/70 px-3 py-2 text-xs font-semibold text-slate-200 hover:bg-rose-600 hover:border-rose-600 hover:text-white transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                    </svg>
                    <span>Keluar Sesi</span>
                </button>
            </form>
        </div>
    @endif
</aside>

{{-- AREA WORKSPACE UTAMA (LIGHT) --}}
<div class="lg:pl-64 min-h-screen flex flex-col">
    {{-- Top Bar Mobile / Header Kontekstual --}}
    <header class="sticky top-0 z-30 flex items-center justify-between gap-4 border-b border-[#E2E8F0] bg-white/90 backdrop-blur-md px-4 sm:px-6 lg:px-8 h-16">
        <div class="flex items-center gap-3 min-w-0">
            <button type="button" onclick="toggleMobileSidebar(true)"
                    class="lg:hidden rounded-lg p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                </svg>
            </button>
            <div class="min-w-0">
                <div class="flex items-center gap-2.5">
                    <h1 class="text-base sm:text-lg font-bold tracking-tight text-slate-900 truncate">
                        @yield('page_title', 'CinemaTrack')
                    </h1>
                    @if($isManajemen)
                        <span class="hidden md:inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800 shrink-0">
                            <svg class="h-3.5 w-3.5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            Mode Pemantauan (Read-Only)
                        </span>
                    @endif
                </div>
                @hasSection('page_subtitle')
                    <p class="text-xs text-slate-500 truncate hidden sm:block">@yield('page_subtitle')</p>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            @yield('topbar_actions')
            @if($user)
                <span class="hidden xl:inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[11px] font-bold {{ $isAdmin ? 'border-indigo-200 bg-indigo-50 text-indigo-700' : 'border-slate-200 bg-slate-100 text-slate-700' }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $isAdmin ? 'bg-indigo-600' : 'bg-amber-500' }}"></span>
                    {{ $user->role_label }}
                </span>
            @endif
        </div>
    </header>

    {{-- Main Workspace --}}
    <main class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if(session('success'))
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-emerald-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-rose-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                </svg>
                <ul class="list-disc ml-4 space-y-0.5 font-medium">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script>
function toggleMobileSidebar(open) {
    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('mobileSidebarBackdrop');
    if (!sidebar || !backdrop) return;
    if (open) {
        sidebar.classList.remove('-translate-x-full');
        backdrop.classList.remove('hidden');
    } else {
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.add('hidden');
    }
}
</script>
@stack('scripts')
</body>
</html>
