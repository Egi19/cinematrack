@extends('layouts.app')

@section('title', 'Live Tracking Harian')
@section('page_title', 'Live Tracking Harian')
@section('page_subtitle', 'Pemantauan sesi tayang Show 1–5 berdasarkan prioritas zona waktu WIT → WITA → WIB')

@push('head')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.default.min.css" rel="stylesheet">
<style>
    /* Styling Tom Select agar menyatu dengan tema CinemaTrack */
    .ts-wrapper.single .ts-control {
        border-radius: 0.75rem;
        border: 1px solid #CBD5E1;
        padding: 0.625rem 0.875rem;
        font-size: 0.875rem;
        background-color: #FFFFFF;
        box-shadow: none;
    }
    .ts-wrapper.single.focus .ts-control {
        border-color: #4F46E5;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14);
    }
    .ts-dropdown {
        border-radius: 0.75rem;
        border: 1px solid #E2E8F0;
        box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.14);
        margin-top: 4px;
        overflow: hidden;
    }
    .ts-dropdown .option {
        padding: 0.55rem 0.875rem;
        font-size: 0.84rem;
    }
    .ts-dropdown .active {
        background-color: #EEF2FF;
        color: #3730A3;
    }
</style>
@endpush

@section('topbar_actions')
    @if(auth()->user()->isAdmin())
        <div id="liveSaveIndicator" class="hidden sm:inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600">
            <span id="liveSaveDot" class="h-2 w-2 rounded-full bg-emerald-500"></span>
            <span id="liveSaveText">Tersinkron</span>
        </div>

        <button type="button"
                onclick="openCopyScheduleModal('forward')"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 shadow-xs transition">
            <svg class="h-4 w-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/>
            </svg>
            <span class="hidden md:inline">Salin Jadwal</span>
        </button>

        <button type="button"
                onclick="openAddLocationModal()"
                class="inline-flex items-center gap-2 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            <span>Tambah Lokasi Tayang</span>
        </button>
    @else
        <a href="{{ route('dashboard.export-pdf', ['film_id' => $selectedFilmId, 'tanggal' => $tanggalTayang]) }}"
           class="inline-flex items-center gap-2 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
            </svg>
            <span>Unduh Laporan PDF</span>
        </a>
    @endif
@endsection

@section('content')
<div class="space-y-5">

    {{-- BARIS 1: KONTROL GLOBAL FILM & TANGGAL + RINGKASAN KPI HARIAN --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 items-stretch">
        {{-- Pemilih Film & Tanggal Tayang --}}
        <form id="liveContextForm" method="GET" action="{{ route('rekaps.create') }}"
              class="xl:col-span-5 bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
            <div>
                <label for="film_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Judul Film
                </label>
                <select id="film_id" name="film_id"
                        onchange="document.getElementById('liveContextForm').submit()"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    @foreach($films as $film)
                        <option value="{{ $film->id }}" @selected($film->id === $selectedFilmId)>
                            {{ $film->judul_film }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal_tayang" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Tanggal Tayang
                </label>
                <input type="date" id="tanggal_tayang" name="tanggal_tayang"
                       value="{{ $tanggalTayang }}"
                       onchange="document.getElementById('liveContextForm').submit()"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
        </form>

        {{-- 4 Mini KPI Real-Time Harian --}}
        <div class="xl:col-span-7 grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs flex flex-col justify-between">
                <span class="text-[11px] font-semibold text-slate-500">Total Penonton</span>
                <div class="mt-1">
                    <div id="kpiTotalTiket" class="text-2xl font-extrabold text-slate-900 tabular-nums leading-none">0</div>
                    <div id="kpiTotalMaxCap" class="text-[11px] text-slate-400 tabular-nums mt-1.5">dari 0 kursi</div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs flex flex-col justify-between">
                <span class="text-[11px] font-semibold text-slate-500">Studio Aktif</span>
                <div class="mt-1">
                    <div id="kpiStudioAktif" class="text-2xl font-extrabold text-indigo-600 tabular-nums leading-none">0</div>
                    <div id="kpiLokasiCount" class="text-[11px] text-slate-400 tabular-nums mt-1.5">0 lokasi tayang</div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs flex flex-col justify-between">
                <span class="text-[11px] font-semibold text-slate-500">Rata-rata Okupansi</span>
                <div class="mt-1">
                    <div id="kpiAvgOccupancy" class="text-2xl font-extrabold text-emerald-600 tabular-nums leading-none">0.0%</div>
                    <div class="w-full h-1.5 rounded-full bg-slate-100 mt-2 overflow-hidden">
                        <div id="kpiAvgOccupancyBar" class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs flex flex-col justify-between">
                <span class="text-[11px] font-semibold text-slate-500">Sesi Terlewat</span>
                <div class="mt-1">
                    <div id="kpiMissedCount" class="text-2xl font-extrabold text-amber-600 tabular-nums leading-none">0</div>
                    <div class="text-[11px] text-slate-400 mt-1.5">sesi belum terpantau</div>
                </div>
            </div>
        </div>
    </div>

    {{-- BARIS 2: FILTER ZONA WAKTU (WIT -> WITA -> WIB), TAB PILL 5 JARINGAN, & PENCARIAN CEPAT --}}
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs space-y-3.5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            {{-- Segmented Pill Zona Waktu --}}
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-slate-500 mr-1">Zona Waktu:</span>
                <div id="timezonePillGroup" class="inline-flex items-center rounded-xl bg-slate-100 p-1 gap-0.5">
                    <button type="button" data-tz="ALL" onclick="setTimezoneFilter('ALL')"
                            class="tz-pill rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                        Semua <span class="tz-count ml-1 text-[11px] opacity-75 tabular-nums">0</span>
                    </button>
                    <button type="button" data-tz="WIT" onclick="setTimezoneFilter('WIT')"
                            class="tz-pill rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                        WIT <span class="tz-count ml-1 text-[11px] opacity-75 tabular-nums">0</span>
                    </button>
                    <button type="button" data-tz="WITA" onclick="setTimezoneFilter('WITA')"
                            class="tz-pill rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                        WITA <span class="tz-count ml-1 text-[11px] opacity-75 tabular-nums">0</span>
                    </button>
                    <button type="button" data-tz="WIB" onclick="setTimezoneFilter('WIB')"
                            class="tz-pill rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                        WIB <span class="tz-count ml-1 text-[11px] opacity-75 tabular-nums">0</span>
                    </button>
                </div>
                <span class="hidden xl:inline-flex items-center gap-1.5 text-[11px] font-medium text-slate-400 ml-2">
                    <svg class="h-3.5 w-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    Prioritas urutan otomatis: WIT → WITA → WIB
                </span>
            </div>

            {{-- Kotak Pencarian Cepat --}}
            <div class="relative w-full lg:w-80">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input type="search" id="liveSearchInput"
                       oninput="renderActiveCards()"
                       placeholder="Cari bioskop, kota, atau studio..."
                       autocomplete="off"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 pl-10 pr-4 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>
        </div>

        {{-- Tab Pill 5 Jaringan Aplikasi --}}
        <div class="flex flex-wrap items-center gap-2 pt-2.5 border-t border-slate-100" id="networkPillGroup">
            <button type="button" data-net="ALL" onclick="setNetworkFilter('ALL')"
                    class="net-pill inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold border transition">
                <span>Semua Jaringan</span>
                <span class="net-count tabular-nums text-[11px] opacity-80">0</span>
            </button>
            @foreach($jaringanUtama as $jar)
                <button type="button" data-net="{{ $jar }}" onclick="setNetworkFilter('{{ $jar }}')"
                        class="net-pill inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold border transition">
                    <span>{{ $jaringanLabels[$jar] ?? $jar }}</span>
                    <span class="net-count tabular-nums text-[11px] opacity-80">0</span>
                </button>
            @endforeach
            <button type="button" id="otherNetworkPill" data-net="OTHER" onclick="setNetworkFilter('OTHER')"
                    class="net-pill hidden inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold border transition">
                <span>Jaringan Lainnya</span>
                <span class="net-count tabular-nums text-[11px] opacity-80">0</span>
            </button>
        </div>
    </div>

    {{-- BARIS 3: DAFTAR LOKASI TAYANG AKTIF (CARD-LIST) --}}
    <div id="activeCardsContainer" class="space-y-3">
        {{-- Diisi secara reaktif oleh JavaScript --}}
    </div>

    {{-- EMPTY STATE: BELUM ADA LOKASI AKTIF PADA TANGGAL INI --}}
    <div id="emptyStateBox" class="hidden bg-white rounded-2xl border border-dashed border-slate-300 px-6 py-14 text-center shadow-xs">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 mb-4">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
            </svg>
        </div>
        <h3 id="emptyStateTitle" class="text-base font-bold text-slate-900">
            Belum ada lokasi tayang aktif pada tanggal ini
        </h3>
        <p id="emptyStateDesc" class="mt-1.5 text-sm text-slate-500 max-w-md mx-auto">
            @if(auth()->user()->isAdmin())
                Tambahkan lokasi tayang dari Direktori Bioskop atau salin daftar studio aktif dari hari tayang sebelumnya untuk memulai pemantauan Show 1–5.
            @else
                Belum ada data sesi tayang yang diinput oleh Admin Data Admission untuk film dan tanggal ini.
            @endif
        </p>
        @if(auth()->user()->isAdmin())
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <button type="button"
                        onclick="openAddLocationModal()"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    <span>Tambah Lokasi Tayang</span>
                </button>

                @if($latestSourceDate)
                    <form method="POST" action="{{ route('rekaps.duplicate-worksheet') }}" class="inline">
                        @csrf
                        <input type="hidden" name="film_id" value="{{ $selectedFilmId }}">
                        <input type="hidden" name="source_tanggal" value="{{ $latestSourceDate }}">
                        <input type="hidden" name="target_tanggal" value="{{ $tanggalTayang }}">
                        <button type="submit"
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-xs transition">
                            <svg class="h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2"/>
                            </svg>
                            <span>Salin Jadwal dari {{ \Carbon\Carbon::parse($latestSourceDate)->translatedFormat('d M Y') }}</span>
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>

@if(auth()->user()->isAdmin())
{{-- ======================================================================= --}}
{{-- SLIDE-OVER INPUT DRAWER (SISI KANAN) UNTUK INPUT SHOW 1 s/d SHOW 5      --}}
{{-- ======================================================================= --}}
<div id="showDrawerBackdrop"
     onclick="closeShowDrawer()"
     class="fixed inset-0 z-40 bg-slate-900/45 backdrop-blur-[2px] hidden transition-opacity"></div>

<aside id="showDrawer"
       class="fixed inset-y-0 right-0 z-50 flex w-full max-w-lg flex-col bg-white shadow-2xl border-l border-slate-200 transform translate-x-full transition-transform duration-200 ease-out">

    {{-- Header Drawer --}}
    <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-5 bg-slate-50/70">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                <span id="drawerTzBadge" class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold tracking-wide ring-1 ring-inset bg-indigo-50 text-indigo-700 ring-indigo-200">WIB</span>
                <span id="drawerNetBadge" class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset bg-amber-50 text-amber-800 ring-amber-200">XXI</span>
            </div>
            <h2 id="drawerBioskopName" class="text-lg font-bold text-slate-900 leading-snug truncate">Nama Bioskop</h2>
            <p id="drawerKota" class="text-xs text-slate-500 mt-0.5">Kota</p>
        </div>

        <button type="button" onclick="closeShowDrawer()"
                class="rounded-xl p-2 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    {{-- Body Drawer (Scrollable) --}}
    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
        {{-- Identitas Studio & Kapasitas Kursi --}}
        <div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
            <div>
                <label for="drawerStudioInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                    Nomor Studio
                </label>
                <input type="text" id="drawerStudioInput" maxlength="50"
                       oninput="recalcDrawerSummary()"
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                <p id="drawerStudioError" class="hidden text-[11px] font-medium text-rose-600 mt-1"></p>
            </div>
            <div>
                <label for="drawerCapacityInput" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">
                    Kapasitas Kursi (Capacity Seat)
                </label>
                <input type="number" id="drawerCapacityInput" min="1" max="2000" step="1"
                       oninput="recalcDrawerSummary()"
                       class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-bold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                <p id="drawerCapacityError" class="hidden text-[11px] font-medium text-rose-600 mt-1"></p>
            </div>
        </div>

        {{-- 5 Blok Input Sesi Show 1 s/d Show 5 --}}
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                    Input Sesi Show 1 – Show 5
                </h3>
                <span class="text-[11px] text-slate-400">Masukkan sisa kursi tersedia (Available Seat)</span>
            </div>

            @for($s = 1; $s <= 5; $s++)
                <div id="drawerShowBlock{{ $s }}" class="rounded-xl border border-slate-200 bg-white p-3.5 transition">
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-700 tabular-nums">
                                S{{ $s }}
                            </span>
                            <span class="text-sm font-semibold text-slate-800">Sesi Show {{ $s }}</span>
                        </div>

                        {{-- Toggle Tandai Terlewat --}}
                        <button type="button"
                                id="drawerMissedBtn{{ $s }}"
                                onclick="toggleDrawerMissed({{ $s }})"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-amber-50 hover:border-amber-300 hover:text-amber-700 transition">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span id="drawerMissedText{{ $s }}">Tandai Terlewat</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-12 gap-3 items-center">
                        <div class="col-span-7">
                            <label for="drawerAvail{{ $s }}" class="block text-[11px] font-medium text-slate-500 mb-1">
                                Available Seat (Sisa Kursi)
                            </label>
                            <input type="number"
                                   id="drawerAvail{{ $s }}"
                                   min="0"
                                   step="1"
                                   placeholder="Belum diinput"
                                   oninput="recalcDrawerSummary()"
                                   class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm font-semibold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 disabled:bg-amber-50/70 disabled:text-amber-600 disabled:border-amber-200">
                        </div>
                        <div class="col-span-5">
                            <span class="block text-[11px] font-medium text-slate-500 mb-1">Admission (Terjual)</span>
                            <div id="drawerAdmissionBox{{ $s }}"
                                 class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                <span id="drawerAdmissionVal{{ $s }}" class="text-sm font-extrabold text-slate-400 tabular-nums">—</span>
                                <span class="text-[11px] text-slate-400">tiket</span>
                            </div>
                        </div>
                    </div>

                    <p id="drawerError{{ $s }}" class="hidden mt-2 text-xs font-medium text-rose-600 flex items-center gap-1"></p>
                </div>
            @endfor
        </div>

        <div id="drawerServerError" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700"></div>
    </div>

    {{-- Footer Ringkasan Kapasitas, Target Okupansi & Aksi Simpan --}}
    <div class="border-t border-slate-200 bg-slate-50 px-6 py-4 space-y-3.5">
        <div class="grid grid-cols-3 gap-2.5">
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Max Capacity</div>
                <div id="drawerMaxCap" class="text-base font-extrabold text-slate-800 tabular-nums mt-0.5">0</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Ticket</div>
                <div id="drawerTotalTicket" class="text-base font-extrabold text-indigo-600 tabular-nums mt-0.5">0</div>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-3 py-2">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Kapasitas %</div>
                <div id="drawerOccupancyPct" class="text-base font-extrabold text-emerald-600 tabular-nums mt-0.5">0.0%</div>
            </div>
        </div>

        {{-- Acuan Target Okupansi (10%, 25%, 50%, 100%) --}}
        <div>
            <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500 mb-1.5">
                <span>Acuan Target Okupansi (dari Max Capacity)</span>
                <span id="drawerTargetTierBadge" class="text-slate-600 font-bold">—</span>
            </div>
            <div class="grid grid-cols-4 gap-2">
                <div id="drawerTier10" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-center transition">
                    <div class="text-[10px] font-bold text-slate-400">10%</div>
                    <div id="drawerTierVal10" class="text-xs font-bold text-slate-700 tabular-nums">0</div>
                </div>
                <div id="drawerTier25" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-center transition">
                    <div class="text-[10px] font-bold text-slate-400">25%</div>
                    <div id="drawerTierVal25" class="text-xs font-bold text-slate-700 tabular-nums">0</div>
                </div>
                <div id="drawerTier50" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-center transition">
                    <div class="text-[10px] font-bold text-slate-400">50%</div>
                    <div id="drawerTierVal50" class="text-xs font-bold text-slate-700 tabular-nums">0</div>
                </div>
                <div id="drawerTier100" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-center transition">
                    <div class="text-[10px] font-bold text-slate-400">100%</div>
                    <div id="drawerTierVal100" class="text-xs font-bold text-slate-700 tabular-nums">0</div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-1">
            <button type="button" onclick="closeShowDrawer()"
                    class="rounded-xl border border-slate-200 bg-white hover:bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-700 transition">
                Batal
            </button>
            <button type="button" id="drawerSaveBtn" onclick="saveDrawerChanges()"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
                <span id="drawerSaveBtnText">Simpan Perubahan</span>
            </button>
        </div>
    </div>
</aside>

{{-- ======================================================================= --}}
{{-- MODAL: + TAMBAH LOKASI TAYANG / + STUDIO                                --}}
{{-- ======================================================================= --}}
<div id="addLocationModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 bg-slate-50/70">
            <div>
                <h2 id="addModalTitle" class="text-base font-bold text-slate-900">Tambah Lokasi Tayang</h2>
                <p id="addModalSubtitle" class="text-xs text-slate-500 mt-0.5">
                    Pilih bioskop dari Direktori Bioskop, lalu isi Nomor Studio dan kapasitas kursi.
                </p>
            </div>
            <button type="button" onclick="closeAddLocationModal()"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form id="addLocationForm" onsubmit="submitAddLocation(event)" class="p-6 space-y-4">
            <div>
                <label for="addBioskopSelect" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Pilih Bioskop (Direktori Bioskop)
                </label>
                <select id="addBioskopSelect" placeholder="Ketik nama bioskop atau kota...">
                    <option value="">— Cari dan pilih bioskop —</option>
                    @foreach($directoryBioskops as $b)
                        <option value="{{ $b['id'] }}">
                            {{ $b['nama_bioskop'] }} — {{ $b['wilayah'] }} ({{ $b['jaringan_label'] }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Info Otomatis: Kota, Zona Waktu, Jaringan --}}
            <div id="addBioskopAutoInfo" class="hidden grid grid-cols-3 gap-2.5 rounded-xl border border-indigo-100 bg-indigo-50/60 p-3">
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-400">Kota</div>
                    <div id="addAutoKota" class="text-xs font-bold text-slate-800 mt-0.5 truncate">—</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-400">Zona Waktu</div>
                    <div id="addAutoZona" class="text-xs font-bold text-indigo-700 mt-0.5">—</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-400">Jaringan</div>
                    <div id="addAutoJaringan" class="text-xs font-bold text-slate-800 mt-0.5 truncate">—</div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="addStudioInput" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Nomor Studio
                    </label>
                    <input type="text" id="addStudioInput" required maxlength="50" placeholder="Contoh: Studio 1"
                           oninput="validateAddLocationForm()"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <p id="addStudioError" class="hidden text-[11px] font-medium text-rose-600 mt-1"></p>
                </div>
                <div>
                    <label for="addCapacityInput" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                        Capacity Seat (Kursi)
                    </label>
                    <input type="number" id="addCapacityInput" required min="1" max="2000" step="1" placeholder="Contoh: 145"
                           oninput="validateAddLocationForm()"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-bold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <p id="addCapacityError" class="hidden text-[11px] font-medium text-rose-600 mt-1"></p>
                </div>
            </div>

            <div id="addLocationError" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700"></div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeAddLocationModal()"
                        class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700">
                    Batal
                </button>
                <button type="submit" id="addLocationSubmitBtn"
                        class="rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
                    Tambahkan ke Jadwal
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ======================================================================= --}}
{{-- MODAL: SALIN JADWAL LOKASI AKTIF KE TANGGAL BERIKUTNYA                  --}}
{{-- ======================================================================= --}}
<div id="copyScheduleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 bg-slate-50/70">
            <div>
                <h2 class="text-base font-bold text-slate-900">Salin Jadwal Lokasi Aktif</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Salin bioskop, nomor studio, dan kapasitas kursi ke hari berikutnya dalam keadaan bersih.
                </p>
            </div>
            <button type="button" onclick="closeCopyScheduleModal()"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('rekaps.duplicate-worksheet') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="film_id" value="{{ $selectedFilmId }}">

            <div class="rounded-xl border border-indigo-100 bg-indigo-50/60 p-3.5 text-xs text-indigo-900 space-y-1">
                <div class="font-bold">Apa yang ikut disalin?</div>
                <p>Seluruh daftar <strong>Lokasi Tayang</strong>, <strong>Nomor Studio</strong>, dan <strong>Kapasitas Kursi</strong> tetap tersalin, sementara sesi <strong>Show 1–5</strong> dan status terlewat di-reset bersih.</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Tanggal Sumber</label>
                    <input type="date" name="source_tanggal" value="{{ $tanggalTayang }}" required
                           class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-700 tabular-nums">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-indigo-600 mb-1">Tanggal Tujuan</label>
                    <input type="date" name="target_tanggal" value="{{ $nextDate }}" required
                           class="w-full rounded-xl border border-indigo-300 bg-white px-3 py-2 text-sm font-bold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeCopyScheduleModal()"
                        class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-700">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-5 py-2 text-sm font-semibold text-white shadow-sm shadow-indigo-600/25">
                    Salin &amp; Buka Jadwal
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
const isReadOnly = @json(auth()->user()->isManajemen());
const selectedFilmId = @json($selectedFilmId);
const selectedDate = @json($tanggalTayang);
const addLocationUrl = @json(route('ajax.rekaps.add-location'));
const autoSaveUrl = @json(route('ajax.rekaps.autosave'));
const deleteRowUrl = @json(route('ajax.rekaps.delete-row'));
const mainNetworks = @json($jaringanUtama);

let activeCards = @json($activeCards);
const directoryBioskops = @json($directoryBioskops);
const directoryMap = new Map(directoryBioskops.map(b => [String(b.id), b]));

let currentTzFilter = 'ALL';
let currentNetFilter = 'ALL';
let activeDrawerCardId = null;
let drawerMissedState = { 1: false, 2: false, 3: false, 4: false, 5: false };
let addBioskopTomSelect = null;

// =========================================================================
// HELPER KALKULASI & FORMAT
// =========================================================================
function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function fmtNum(n) {
    return Number(n || 0).toLocaleString('id-ID');
}

function getCardMetrics(card) {
    const cap = Number(card.capacity_seat || 0);
    let totalTickets = 0;
    let trackedShows = 0;
    let missedShows = 0;

    for (let i = 1; i <= 5; i++) {
        if (card[`missed_${i}`]) {
            missedShows++;
        } else if (card[`show_${i}`] !== null && card[`show_${i}`] !== undefined && card[`show_${i}`] !== '') {
            trackedShows++;
            totalTickets += Number(card[`show_${i}`]);
        }
    }

    const totalShowForCap = trackedShows > 0 ? trackedShows : (card.total_show ? Number(card.total_show) : 1);
    const maxCap = cap > 0 ? cap * totalShowForCap : 0;
    const occPct = maxCap > 0 ? (totalTickets / maxCap) * 100 : 0;

    return { cap, totalTickets, trackedShows, missedShows, maxCap, occPct };
}

function getOccupancyBarColor(pct) {
    if (pct >= 50) return 'bg-emerald-500';
    if (pct >= 25) return 'bg-indigo-500';
    if (pct >= 10) return 'bg-amber-500';
    return 'bg-slate-400';
}

function getOccupancyTextColor(pct) {
    if (pct >= 50) return 'text-emerald-700';
    if (pct >= 25) return 'text-indigo-700';
    if (pct >= 10) return 'text-amber-700';
    return 'text-slate-600';
}

function getTzBadgeClasses(tz) {
    if (tz === 'WIT') return 'bg-violet-50 text-violet-700 ring-violet-200';
    if (tz === 'WITA') return 'bg-sky-50 text-sky-700 ring-sky-200';
    return 'bg-indigo-50 text-indigo-700 ring-indigo-200';
}

function getNetBadgeClasses(net) {
    const map = {
        'XXI': 'bg-amber-50 text-amber-800 ring-amber-200',
        'CGV': 'bg-rose-50 text-rose-700 ring-rose-200',
        'Cinepolis': 'bg-sky-50 text-sky-700 ring-sky-200',
        'Platinum Cineplex': 'bg-violet-50 text-violet-700 ring-violet-200',
        'Sams Studio': 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
    };
    return map[net] || 'bg-slate-100 text-slate-700 ring-slate-200';
}

function sortCardsByPriority() {
    activeCards.sort((a, b) => {
        if ((a.zona_priority || 3) !== (b.zona_priority || 3)) {
            return (a.zona_priority || 3) - (b.zona_priority || 3);
        }
        const cityCmp = (a.wilayah || '').localeCompare(b.wilayah || '', 'id', { sensitivity: 'base' });
        if (cityCmp !== 0) return cityCmp;
        const nameCmp = (a.nama_bioskop || '').localeCompare(b.nama_bioskop || '', 'id', { sensitivity: 'base' });
        if (nameCmp !== 0) return nameCmp;
        return Number(a.id) - Number(b.id);
    });
}

function setSaveStatus(state, text) {
    const dot = document.getElementById('liveSaveDot');
    const lbl = document.getElementById('liveSaveText');
    if (!dot || !lbl) return;
    if (state === 'saving') {
        dot.className = 'h-2 w-2 rounded-full bg-amber-500 animate-ping';
        lbl.textContent = text || 'Menyimpan...';
    } else if (state === 'error') {
        dot.className = 'h-2 w-2 rounded-full bg-rose-500';
        lbl.textContent = text || 'Gagal menyimpan';
    } else {
        dot.className = 'h-2 w-2 rounded-full bg-emerald-500';
        lbl.textContent = text || 'Tersinkron';
    }
}

// =========================================================================
// FILTER ZONA WAKTU & JARINGAN
// =========================================================================
function setTimezoneFilter(tz) {
    currentTzFilter = tz;
    renderActiveCards();
}

function setNetworkFilter(net) {
    currentNetFilter = net;
    renderActiveCards();
}

function updateFilterPillVisuals() {
    const tzCounts = { ALL: activeCards.length, WIT: 0, WITA: 0, WIB: 0 };
    const netCounts = { ALL: activeCards.length, OTHER: 0 };
    mainNetworks.forEach(n => { netCounts[n] = 0; });

    activeCards.forEach(c => {
        const tz = c.zona_waktu || 'WIB';
        if (tzCounts[tz] !== undefined) tzCounts[tz]++;
        if (mainNetworks.includes(c.jaringan)) {
            netCounts[c.jaringan]++;
        } else {
            netCounts.OTHER++;
        }
    });

    document.querySelectorAll('.tz-pill').forEach(btn => {
        const key = btn.dataset.tz;
        const isActive = key === currentTzFilter;
        const countEl = btn.querySelector('.tz-count');
        if (countEl) countEl.textContent = tzCounts[key] ?? 0;

        if (isActive) {
            btn.className = 'tz-pill rounded-lg px-3 py-1.5 text-xs font-semibold transition bg-white text-slate-900 shadow-xs';
        } else {
            btn.className = 'tz-pill rounded-lg px-3 py-1.5 text-xs font-semibold transition text-slate-600 hover:text-slate-900';
        }
    });

    const otherPill = document.getElementById('otherNetworkPill');
    if (otherPill) {
        otherPill.classList.toggle('hidden', netCounts.OTHER === 0);
    }

    document.querySelectorAll('.net-pill').forEach(btn => {
        const key = btn.dataset.net;
        const isActive = key === currentNetFilter;
        const countEl = btn.querySelector('.net-count');
        if (countEl) countEl.textContent = netCounts[key] ?? 0;

        if (isActive) {
            btn.className = 'net-pill inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold border transition bg-[#4F46E5] text-white border-[#4F46E5] shadow-xs';
        } else {
            btn.className = 'net-pill inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold border transition bg-white text-slate-600 border-slate-200 hover:bg-slate-50 hover:border-slate-300';
        }
        if (key === 'OTHER' && netCounts.OTHER === 0) {
            btn.classList.add('hidden');
        }
    });
}

function updateTopKpis() {
    let totalTiket = 0;
    let totalMaxCap = 0;
    let totalMissed = 0;
    const uniqueBioskops = new Set();

    activeCards.forEach(c => {
        const m = getCardMetrics(c);
        totalTiket += m.totalTickets;
        totalMaxCap += m.maxCap;
        totalMissed += m.missedShows;
        uniqueBioskops.add(c.bioskop_id);
    });

    const avgOcc = totalMaxCap > 0 ? (totalTiket / totalMaxCap) * 100 : 0;

    document.getElementById('kpiTotalTiket').textContent = fmtNum(totalTiket);
    document.getElementById('kpiTotalMaxCap').textContent = `dari ${fmtNum(totalMaxCap)} kapasitas`;
    document.getElementById('kpiStudioAktif').textContent = fmtNum(activeCards.length);
    document.getElementById('kpiLokasiCount').textContent = `${fmtNum(uniqueBioskops.size)} lokasi bioskop`;
    document.getElementById('kpiAvgOccupancy').textContent = `${avgOcc.toFixed(1)}%`;
    document.getElementById('kpiAvgOccupancyBar').style.width = `${Math.min(100, avgOcc)}%`;
    document.getElementById('kpiMissedCount').textContent = fmtNum(totalMissed);
}

// =========================================================================
// RENDER KARTU LOKASI AKTIF (CARD-LIST)
// =========================================================================
function renderShowtimePillsHtml(card) {
    let html = '';
    for (let i = 1; i <= 5; i++) {
        const isMissed = Boolean(card[`missed_${i}`]);
        const val = card[`show_${i}`];
        const hasVal = val !== null && val !== undefined && val !== '';
        const avVal = card[`avail_${i}`];
        const openTag = isReadOnly
            ? `<div`
            : `<button type="button" onclick="openShowDrawer(${card.id}, ${i})"`;
        const closeTag = isReadOnly ? `</div>` : `</button>`;

        if (isMissed) {
            html += `
                ${openTag}
                        title="Sesi Show ${i} ditandai Terlewat"
                        class="flex flex-col items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-2.5 py-2 min-w-[68px] ${isReadOnly ? '' : 'hover:border-amber-400 transition'}">
                    <span class="text-[10px] font-bold uppercase text-amber-600">S${i}</span>
                    <span class="inline-flex items-center gap-0.5 text-[11px] font-bold text-amber-700 mt-0.5">
                        <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Terlewat
                    </span>
                ${closeTag}`;
        } else if (hasVal) {
            const availInfo = (avVal !== null && avVal !== undefined) ? ` (Sisa ${fmtNum(avVal)} kursi)` : '';
            html += `
                ${openTag}
                        title="Sesi Show ${i}: ${fmtNum(val)} tiket terjual${availInfo}"
                        class="flex flex-col items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50/80 px-2.5 py-2 min-w-[68px] ${isReadOnly ? '' : 'hover:border-emerald-400 transition'}">
                    <span class="text-[10px] font-bold uppercase text-emerald-600">S${i}</span>
                    <span class="text-sm font-extrabold text-emerald-800 tabular-nums mt-0.5">${fmtNum(val)}</span>
                ${closeTag}`;
        } else {
            html += `
                ${openTag}
                        title="${isReadOnly ? `Sesi Show ${i} belum diinput` : `Input Sesi Show ${i}`}"
                        class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-slate-50/80 px-2.5 py-2 min-w-[68px] ${isReadOnly ? '' : 'hover:border-indigo-300 hover:bg-indigo-50/50 transition'}">
                    <span class="text-[10px] font-bold uppercase text-slate-400">S${i}</span>
                    <span class="text-sm font-semibold text-slate-400 tabular-nums mt-0.5">—</span>
                ${closeTag}`;
        }
    }
    return html;
}

function renderActiveCards() {
    sortCardsByPriority();
    updateFilterPillVisuals();
    updateTopKpis();

    const keyword = (document.getElementById('liveSearchInput')?.value || '').trim().toLowerCase();
    const container = document.getElementById('activeCardsContainer');
    const emptyBox = document.getElementById('emptyStateBox');

    const filtered = activeCards.filter(c => {
        const tz = c.zona_waktu || 'WIB';
        const matchTz = currentTzFilter === 'ALL' || tz === currentTzFilter;
        const matchNet = currentNetFilter === 'ALL'
            || (currentNetFilter === 'OTHER' ? !mainNetworks.includes(c.jaringan) : c.jaringan === currentNetFilter);
        const searchStr = `${c.nama_bioskop} ${c.wilayah} ${c.provinsi} ${c.jaringan_label} ${c.nomor_studio} ${tz}`.toLowerCase();
        const matchKw = keyword === '' || searchStr.includes(keyword);
        return matchTz && matchNet && matchKw;
    });

    if (filtered.length === 0) {
        container.innerHTML = '';
        emptyBox.classList.remove('hidden');
        const titleEl = document.getElementById('emptyStateTitle');
        const descEl = document.getElementById('emptyStateDesc');
        if (activeCards.length > 0) {
            titleEl.textContent = 'Tidak ada lokasi yang cocok dengan filter saat ini';
            descEl.textContent = 'Ubah filter zona waktu, jaringan, atau kata kunci pencarian untuk melihat lokasi aktif lainnya.';
        } else {
            titleEl.textContent = 'Belum ada lokasi tayang aktif pada tanggal ini';
            descEl.textContent = 'Tambahkan lokasi tayang dari Direktori Bioskop atau salin daftar studio aktif dari hari tayang sebelumnya untuk memulai pemantauan Show 1–5.';
        }
        return;
    }

    emptyBox.classList.add('hidden');

    container.innerHTML = filtered.map(card => {
        const m = getCardMetrics(card);
        const tzClasses = getTzBadgeClasses(card.zona_waktu);
        const netClasses = getNetBadgeClasses(card.jaringan);
        const barColor = getOccupancyBarColor(m.occPct);
        const textColor = getOccupancyTextColor(m.occPct);
        const capLabel = m.cap > 0 ? `${fmtNum(m.cap)} Kursi` : 'Kapasitas belum diisi';

        return `
        <article class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xs hover:border-indigo-300 hover:shadow-md transition p-4 sm:p-5">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">

                {{-- BAGIAN KIRI: Identitas Lokasi & Studio --}}
                <div class="min-w-0 xl:w-[320px] shrink-0">
                    <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold tracking-wide ring-1 ring-inset ${tzClasses}">
                            ${escapeHtml(card.zona_waktu)}
                        </span>
                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset ${netClasses}">
                            ${escapeHtml(card.jaringan_label)}
                        </span>
                    </div>
                    <h3 class="text-[15px] font-bold text-slate-900 truncate" title="${escapeHtml(card.nama_bioskop)}">
                        ${escapeHtml(card.nama_bioskop)}
                    </h3>
                    <div class="flex flex-wrap items-center gap-2 mt-1.5">
                        <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-500">
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                            </svg>
                            ${escapeHtml(card.wilayah)}
                        </span>
                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 tabular-nums">
                            ${escapeHtml(card.nomor_studio || 'Studio 1')} • ${capLabel}
                        </span>
                    </div>
                </div>

                {{-- BAGIAN TENGAH: 5 Showtime Pill (S1–S5) --}}
                <div class="flex items-center gap-2 overflow-x-auto pb-1 xl:pb-0">
                    ${renderShowtimePillsHtml(card)}
                </div>

                {{-- BAGIAN KANAN: Total Tiket, Progress Bar Okupansi, & Tombol Aksi --}}
                <div class="flex flex-wrap sm:flex-nowrap items-center justify-between xl:justify-end gap-4 pt-3 xl:pt-0 border-t xl:border-t-0 border-slate-100">
                    <div class="min-w-[130px]">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-lg font-extrabold text-slate-900 tabular-nums">${fmtNum(m.totalTickets)}</span>
                            <span class="text-xs font-bold tabular-nums ${textColor}">${m.occPct.toFixed(1)}%</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 mt-1 overflow-hidden">
                            <div class="h-full rounded-full ${barColor} transition-all duration-300" style="width: ${Math.min(100, m.occPct)}%"></div>
                        </div>
                        <div class="text-[11px] text-slate-400 tabular-nums mt-1">
                            Max ${fmtNum(m.maxCap)} kursi
                        </div>
                    </div>

                    ${isReadOnly ? '' : `
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="openShowDrawer(${card.id})"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-3.5 py-2 text-xs font-semibold text-white shadow-xs transition">
                            Input Show
                        </button>
                        <button type="button" onclick="openAddStudioForBioskop(${card.bioskop_id})"
                                title="Tambah studio lain di bioskop yang sama dengan kapasitas berbeda"
                                class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 hover:border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 transition">
                            + Studio
                        </button>
                        <button type="button" onclick="deleteLocationCard(${card.id})"
                                title="Hapus studio ini dari jadwal hari ini"
                                class="inline-flex items-center justify-center rounded-xl border border-transparent hover:border-rose-200 hover:bg-rose-50 p-2 text-slate-400 hover:text-rose-600 transition">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                            </svg>
                        </button>
                    </div>`}
                </div>

            </div>
        </article>`;
    }).join('');
}

// =========================================================================
// SLIDE-OVER INPUT DRAWER (SHOW 1–5 + VALIDASI REAL-TIME + TERLEWAT)
// =========================================================================
function openShowDrawer(cardId, focusShowNumber = null) {
    const card = activeCards.find(c => Number(c.id) === Number(cardId));
    if (!card) return;

    activeDrawerCardId = card.id;
    document.getElementById('drawerServerError').classList.add('hidden');

    const tzBadge = document.getElementById('drawerTzBadge');
    tzBadge.textContent = card.zona_waktu || 'WIB';
    tzBadge.className = `inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold tracking-wide ring-1 ring-inset ${getTzBadgeClasses(card.zona_waktu)}`;

    const netBadge = document.getElementById('drawerNetBadge');
    netBadge.textContent = card.jaringan_label;
    netBadge.className = `inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset ${getNetBadgeClasses(card.jaringan)}`;

    document.getElementById('drawerBioskopName').textContent = card.nama_bioskop;
    document.getElementById('drawerKota').textContent = card.provinsi ? `${card.wilayah}, ${card.provinsi}` : card.wilayah;

    document.getElementById('drawerStudioInput').value = card.nomor_studio || 'Studio 1';
    document.getElementById('drawerCapacityInput').value = card.capacity_seat || '';

    for (let i = 1; i <= 5; i++) {
        drawerMissedState[i] = Boolean(card[`missed_${i}`]);
        const avInput = document.getElementById(`drawerAvail${i}`);
        avInput.value = (!drawerMissedState[i] && card[`avail_${i}`] !== null && card[`avail_${i}`] !== undefined)
            ? String(card[`avail_${i}`])
            : '';
        applyMissedBlockVisual(i);
    }

    recalcDrawerSummary();

    document.getElementById('showDrawerBackdrop').classList.remove('hidden');
    document.getElementById('showDrawer').classList.remove('translate-x-full');

    if (focusShowNumber && !drawerMissedState[focusShowNumber]) {
        setTimeout(() => {
            const target = document.getElementById(`drawerAvail${focusShowNumber}`);
            if (target) {
                target.focus();
                target.select();
            }
        }, 180);
    }
}

function closeShowDrawer() {
    document.getElementById('showDrawerBackdrop').classList.add('hidden');
    document.getElementById('showDrawer').classList.add('translate-x-full');
    activeDrawerCardId = null;
}

function toggleDrawerMissed(showNum) {
    drawerMissedState[showNum] = !drawerMissedState[showNum];
    if (drawerMissedState[showNum]) {
        document.getElementById(`drawerAvail${showNum}`).value = '';
    }
    applyMissedBlockVisual(showNum);
    recalcDrawerSummary();
}

function applyMissedBlockVisual(showNum) {
    const isMissed = drawerMissedState[showNum];
    const block = document.getElementById(`drawerShowBlock${showNum}`);
    const btn = document.getElementById(`drawerMissedBtn${showNum}`);
    const btnText = document.getElementById(`drawerMissedText${showNum}`);
    const input = document.getElementById(`drawerAvail${showNum}`);

    if (isMissed) {
        block.className = 'rounded-xl border border-amber-300 bg-amber-50/40 p-3.5 transition';
        btn.className = 'inline-flex items-center gap-1.5 rounded-lg border border-amber-300 bg-amber-100 px-2.5 py-1 text-[11px] font-bold text-amber-800 transition';
        btnText.textContent = 'Sesi Terlewat ✓';
        input.disabled = true;
        input.placeholder = 'Ditandai terlewat';
    } else {
        block.className = 'rounded-xl border border-slate-200 bg-white p-3.5 transition';
        btn.className = 'inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-amber-50 hover:border-amber-300 hover:text-amber-700 transition';
        btnText.textContent = 'Tandai Terlewat';
        input.disabled = false;
        input.placeholder = 'Belum diinput';
    }
}

function isWholeNumberStr(str) {
    return /^\d+$/.test(String(str).trim());
}

function getNextAvailableStudioName(bioskopId) {
    const existingNames = new Set(
        activeCards
            .filter(c => Number(c.bioskop_id) === Number(bioskopId))
            .map(c => String(c.nomor_studio || '').trim().toLowerCase())
    );
    let num = 1;
    while (existingNames.has(`studio ${num}`)) {
        num++;
    }
    return `Studio ${num}`;
}

function isDuplicateStudio(bioskopId, studioName, ignoreCardId = null) {
    const norm = String(studioName || '').trim().toLowerCase();
    if (!norm || !bioskopId) return false;
    return activeCards.some(c =>
        Number(c.bioskop_id) === Number(bioskopId)
        && (ignoreCardId === null || Number(c.id) !== Number(ignoreCardId))
        && String(c.nomor_studio || '').trim().toLowerCase() === norm
    );
}

function recalcDrawerSummary() {
    const card = activeCards.find(c => Number(c.id) === Number(activeDrawerCardId));
    const studioInput = document.getElementById('drawerStudioInput');
    const studioErrEl = document.getElementById('drawerStudioError');
    const studioVal = (studioInput?.value || '').trim();

    const capInput = document.getElementById('drawerCapacityInput');
    const capRaw = (capInput?.value || '').trim();
    const capErrEl = document.getElementById('drawerCapacityError');

    let hasError = false;

    // 1. Validasi Nomor Studio (wajib & anti duplikat pada bioskop & tanggal yang sama)
    if (studioVal === '') {
        studioErrEl.textContent = 'Nomor studio wajib diisi.';
        studioErrEl.classList.remove('hidden');
        studioInput.classList.add('border-rose-400', 'ring-2', 'ring-rose-200');
        hasError = true;
    } else if (card && isDuplicateStudio(card.bioskop_id, studioVal, card.id)) {
        studioErrEl.textContent = `Nomor studio "${studioVal}" sudah dipakai di bioskop ini hari ini.`;
        studioErrEl.classList.remove('hidden');
        studioInput.classList.add('border-rose-400', 'ring-2', 'ring-rose-200');
        hasError = true;
    } else {
        studioErrEl.classList.add('hidden');
        studioInput.classList.remove('border-rose-400', 'ring-2', 'ring-rose-200');
    }

    // 2. Validasi Capacity Seat (harus bilangan bulat > 0)
    let cap = 0;
    if (capRaw === '' || !isWholeNumberStr(capRaw) || parseInt(capRaw, 10) < 1) {
        capErrEl.textContent = 'Kapasitas kursi harus berupa angka bulat lebih dari 0.';
        capErrEl.classList.remove('hidden');
        capInput.classList.add('border-rose-400', 'ring-2', 'ring-rose-200');
        hasError = true;
    } else {
        cap = parseInt(capRaw, 10);
        if (cap > 2000) {
            capErrEl.textContent = 'Kapasitas kursi maksimal 2.000.';
            capErrEl.classList.remove('hidden');
            capInput.classList.add('border-rose-400', 'ring-2', 'ring-rose-200');
            hasError = true;
        } else {
            capErrEl.classList.add('hidden');
            capInput.classList.remove('border-rose-400', 'ring-2', 'ring-rose-200');
        }
    }

    let totalTickets = 0;
    let trackedShows = 0;

    for (let i = 1; i <= 5; i++) {
        const input = document.getElementById(`drawerAvail${i}`);
        const errEl = document.getElementById(`drawerError${i}`);
        const admBox = document.getElementById(`drawerAdmissionBox${i}`);
        const admVal = document.getElementById(`drawerAdmissionVal${i}`);

        if (drawerMissedState[i]) {
            errEl.classList.add('hidden');
            input.classList.remove('border-rose-400', 'ring-2', 'ring-rose-200');
            admBox.className = 'flex items-center justify-between rounded-lg border border-amber-200 bg-amber-50 px-3 py-2';
            admVal.className = 'text-xs font-bold text-amber-700';
            admVal.textContent = 'Terlewat';
            continue;
        }

        const raw = input.value.trim();
        if (raw === '') {
            errEl.classList.add('hidden');
            input.classList.remove('border-rose-400', 'ring-2', 'ring-rose-200');
            admBox.className = 'flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2';
            admVal.className = 'text-sm font-extrabold text-slate-400 tabular-nums';
            admVal.textContent = '—';
            continue;
        }

        if (!isWholeNumberStr(raw)) {
            errEl.textContent = 'Kursi tersedia harus berupa angka bulat ≥ 0 (tanpa desimal atau tanda minus).';
            errEl.classList.remove('hidden');
            input.classList.add('border-rose-400', 'ring-2', 'ring-rose-200');
            admBox.className = 'flex items-center justify-between rounded-lg border border-rose-200 bg-rose-50 px-3 py-2';
            admVal.className = 'text-sm font-extrabold text-rose-600 tabular-nums';
            admVal.textContent = '!';
            hasError = true;
            continue;
        }

        const av = parseInt(raw, 10);
        if (cap > 0 && av > cap) {
            errEl.textContent = `Kursi tersedia (${fmtNum(av)}) tidak boleh melebihi kapasitas studio (${fmtNum(cap)} kursi).`;
            errEl.classList.remove('hidden');
            input.classList.add('border-rose-400', 'ring-2', 'ring-rose-200');
            admBox.className = 'flex items-center justify-between rounded-lg border border-rose-200 bg-rose-50 px-3 py-2';
            admVal.className = 'text-sm font-extrabold text-rose-600 tabular-nums';
            admVal.textContent = '!';
            hasError = true;
        } else {
            errEl.classList.add('hidden');
            input.classList.remove('border-rose-400', 'ring-2', 'ring-rose-200');
            const sold = cap > 0 ? Math.max(0, cap - av) : 0;
            trackedShows++;
            totalTickets += sold;
            admBox.className = 'flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2';
            admVal.className = 'text-sm font-extrabold text-emerald-700 tabular-nums';
            admVal.textContent = fmtNum(sold);
        }
    }

    const showMultiplier = trackedShows > 0 ? trackedShows : 1;
    const maxCap = cap > 0 ? cap * showMultiplier : 0;
    const occPct = maxCap > 0 ? (totalTickets / maxCap) * 100 : 0;

    document.getElementById('drawerMaxCap').textContent = fmtNum(maxCap);
    document.getElementById('drawerTotalTicket').textContent = fmtNum(totalTickets);
    document.getElementById('drawerOccupancyPct').textContent = `${occPct.toFixed(1)}%`;

    const tiers = [
        { pct: 10, val: Math.round(maxCap * 0.10) },
        { pct: 25, val: Math.round(maxCap * 0.25) },
        { pct: 50, val: Math.round(maxCap * 0.50) },
        { pct: 100, val: Math.round(maxCap * 1.00) },
    ];

    let reachedLabel = 'Di bawah 10%';
    tiers.forEach(t => {
        document.getElementById(`drawerTierVal${t.pct}`).textContent = fmtNum(t.val);
        const box = document.getElementById(`drawerTier${t.pct}`);
        const reached = maxCap > 0 && totalTickets >= t.val && totalTickets > 0;
        if (reached) {
            reachedLabel = `Target ${t.pct}% Tercapai`;
            box.className = 'rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-center transition';
        } else {
            box.className = 'rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-center transition';
        }
    });

    document.getElementById('drawerTargetTierBadge').textContent = totalTickets > 0 ? reachedLabel : 'Belum ada data';
    document.getElementById('drawerSaveBtn').disabled = hasError;
}

async function saveDrawerChanges() {
    const card = activeCards.find(c => Number(c.id) === Number(activeDrawerCardId));
    if (!card) return;

    const saveBtn = document.getElementById('drawerSaveBtn');
    const saveBtnText = document.getElementById('drawerSaveBtnText');
    const serverErr = document.getElementById('drawerServerError');
    serverErr.classList.add('hidden');

    const studioVal = document.getElementById('drawerStudioInput').value.trim();
    const capVal = parseInt(document.getElementById('drawerCapacityInput').value, 10);

    const payload = {
        rekap_id: card.id,
        film_id: selectedFilmId,
        bioskop_id: card.bioskop_id,
        tanggal_tayang: selectedDate,
        nomor_studio: studioVal || 'Studio 1',
        capacity_seat: capVal,
    };

    for (let i = 1; i <= 5; i++) {
        payload[`missed_${i}`] = Boolean(drawerMissedState[i]);
        const raw = document.getElementById(`drawerAvail${i}`).value.trim();
        payload[`avail_${i}`] = (!drawerMissedState[i] && raw !== '') ? parseInt(raw, 10) : null;
    }

    saveBtn.disabled = true;
    saveBtnText.textContent = 'Menyimpan...';
    setSaveStatus('saving', 'Menyimpan sesi...');

    try {
        const res = await fetch(autoSaveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        });

        const data = await res.json();

        if (!res.ok) {
            const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : (data?.message || 'Gagal menyimpan data.');
            serverErr.textContent = firstErr;
            serverErr.classList.remove('hidden');
            setSaveStatus('error', 'Periksa input');
            return;
        }

        const idx = activeCards.findIndex(c => Number(c.id) === Number(card.id));
        if (idx !== -1 && data.card) {
            activeCards[idx] = data.card;
        }

        renderActiveCards();
        setSaveStatus('saved', 'Tersimpan');
        closeShowDrawer();
    } catch (e) {
        serverErr.textContent = 'Terjadi gangguan koneksi saat menyimpan.';
        serverErr.classList.remove('hidden');
        setSaveStatus('error', 'Gagal menyimpan');
    } finally {
        saveBtn.disabled = false;
        saveBtnText.textContent = 'Simpan Perubahan';
    }
}

// =========================================================================
// MODAL + TAMBAH LOKASI TAYANG & + STUDIO
// =========================================================================
function validateAddLocationForm() {
    const bioskopId = addBioskopTomSelect ? addBioskopTomSelect.getValue() : document.getElementById('addBioskopSelect')?.value;
    const studioInput = document.getElementById('addStudioInput');
    const studioErr = document.getElementById('addStudioError');
    const capInput = document.getElementById('addCapacityInput');
    const capErr = document.getElementById('addCapacityError');
    const submitBtn = document.getElementById('addLocationSubmitBtn');

    let invalid = false;
    const studioVal = (studioInput?.value || '').trim();
    const capRaw = (capInput?.value || '').trim();

    if (studioVal === '') {
        studioErr.textContent = 'Nomor studio wajib diisi.';
        studioErr.classList.remove('hidden');
        invalid = true;
    } else if (bioskopId && isDuplicateStudio(bioskopId, studioVal)) {
        studioErr.textContent = `Studio "${studioVal}" sudah terdaftar di bioskop ini pada tanggal ini.`;
        studioErr.classList.remove('hidden');
        invalid = true;
    } else {
        studioErr.classList.add('hidden');
    }

    if (capRaw !== '' && (!isWholeNumberStr(capRaw) || parseInt(capRaw, 10) < 1 || parseInt(capRaw, 10) > 2000)) {
        capErr.textContent = 'Kapasitas kursi harus berupa angka bulat antara 1 – 2.000.';
        capErr.classList.remove('hidden');
        invalid = true;
    } else {
        capErr.classList.add('hidden');
    }

    if (submitBtn) {
        submitBtn.disabled = invalid;
    }
    return !invalid;
}

function openAddLocationModal(prefillBioskopId = null) {
    const modal = document.getElementById('addLocationModal');
    const errEl = document.getElementById('addLocationError');
    errEl.classList.add('hidden');
    document.getElementById('addStudioError')?.classList.add('hidden');
    document.getElementById('addCapacityError')?.classList.add('hidden');

    if (prefillBioskopId) {
        const b = directoryMap.get(String(prefillBioskopId));
        document.getElementById('addModalTitle').textContent = 'Tambah Studio Baru';
        document.getElementById('addModalSubtitle').textContent = b
            ? `Menambahkan studio tambahan di ${b.nama_bioskop} (${b.wilayah}) tanpa perlu memilih ulang lokasi.`
            : 'Tambahkan studio baru dengan kapasitas berbeda.';
        if (addBioskopTomSelect) {
            addBioskopTomSelect.setValue(String(prefillBioskopId), true);
            addBioskopTomSelect.lock();
        }
        onSelectDirectoryBioskop(String(prefillBioskopId));
        document.getElementById('addStudioInput').value = getNextAvailableStudioName(prefillBioskopId);
        document.getElementById('addCapacityInput').value = '';
    } else {
        document.getElementById('addModalTitle').textContent = 'Tambah Lokasi Tayang';
        document.getElementById('addModalSubtitle').textContent = 'Pilih bioskop dari Direktori Bioskop, lalu isi Nomor Studio dan kapasitas kursi.';
        if (addBioskopTomSelect) {
            addBioskopTomSelect.unlock();
            addBioskopTomSelect.clear(true);
        }
        document.getElementById('addBioskopAutoInfo').classList.add('hidden');
        document.getElementById('addStudioInput').value = 'Studio 1';
        document.getElementById('addCapacityInput').value = '';
    }

    validateAddLocationForm();
    modal.classList.remove('hidden');
    modal.classList.add('flex');

    if (prefillBioskopId) {
        setTimeout(() => document.getElementById('addCapacityInput').focus(), 120);
    } else if (addBioskopTomSelect) {
        setTimeout(() => addBioskopTomSelect.focus(), 120);
    }
}

function openAddStudioForBioskop(bioskopId) {
    openAddLocationModal(bioskopId);
}

function closeAddLocationModal() {
    if (addBioskopTomSelect) {
        addBioskopTomSelect.unlock();
    }
    const modal = document.getElementById('addLocationModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function onSelectDirectoryBioskop(bioskopId) {
    const infoBox = document.getElementById('addBioskopAutoInfo');
    const b = directoryMap.get(String(bioskopId));
    if (!b) {
        infoBox.classList.add('hidden');
        validateAddLocationForm();
        return;
    }

    document.getElementById('addAutoKota').textContent = b.wilayah;
    document.getElementById('addAutoZona').textContent = b.zona_waktu || 'WIB';
    document.getElementById('addAutoJaringan').textContent = b.jaringan_label;
    infoBox.classList.remove('hidden');

    const capInput = document.getElementById('addCapacityInput');
    if (b.kapasitas_default && !capInput.value) {
        capInput.value = String(b.kapasitas_default);
    }

    document.getElementById('addStudioInput').value = getNextAvailableStudioName(b.id);
    validateAddLocationForm();
}

async function submitAddLocation(e) {
    e.preventDefault();
    const errEl = document.getElementById('addLocationError');
    const submitBtn = document.getElementById('addLocationSubmitBtn');
    errEl.classList.add('hidden');

    const bioskopId = addBioskopTomSelect ? addBioskopTomSelect.getValue() : document.getElementById('addBioskopSelect').value;
    const nomorStudio = document.getElementById('addStudioInput').value.trim();
    const capRaw = document.getElementById('addCapacityInput').value.trim();

    if (!bioskopId) {
        errEl.textContent = 'Silakan pilih bioskop dari Direktori Bioskop terlebih dahulu.';
        errEl.classList.remove('hidden');
        return;
    }

    if (!validateAddLocationForm() || !isWholeNumberStr(capRaw) || parseInt(capRaw, 10) < 1) {
        errEl.textContent = 'Periksa kembali Nomor Studio (tidak boleh duplikat) dan Kapasitas Kursi (harus angka bulat > 0).';
        errEl.classList.remove('hidden');
        return;
    }

    const capacitySeat = parseInt(capRaw, 10);

    submitBtn.disabled = true;
    submitBtn.textContent = 'Menambahkan...';
    setSaveStatus('saving', 'Menambahkan lokasi...');

    try {
        const res = await fetch(addLocationUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                film_id: selectedFilmId,
                bioskop_id: parseInt(bioskopId, 10),
                tanggal_tayang: selectedDate,
                nomor_studio: nomorStudio,
                capacity_seat: capacitySeat,
            }),
        });

        const data = await res.json();
        if (!res.ok) {
            const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : (data?.message || 'Gagal menambah lokasi.');
            errEl.textContent = firstErr;
            errEl.classList.remove('hidden');
            setSaveStatus('error', 'Gagal menambah');
            return;
        }

        if (data.card) {
            activeCards.push(data.card);
            renderActiveCards();
            setSaveStatus('saved', 'Lokasi ditambahkan');
            closeAddLocationModal();
        }
    } catch (err) {
        errEl.textContent = 'Gagal terhubung ke server.';
        errEl.classList.remove('hidden');
        setSaveStatus('error', 'Gagal menambah');
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Tambahkan ke Jadwal';
    }
}

async function deleteLocationCard(cardId) {
    const card = activeCards.find(c => Number(c.id) === Number(cardId));
    if (!card) return;

    const ok = confirm(`Hapus "${card.nama_bioskop} (${card.nomor_studio})" dari jadwal tayang tanggal ini?`);
    if (!ok) return;

    setSaveStatus('saving', 'Menghapus lokasi...');
    try {
        const res = await fetch(deleteRowUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ rekap_id: card.id }),
        });

        if (!res.ok) throw new Error('Delete failed');

        activeCards = activeCards.filter(c => Number(c.id) !== Number(card.id));
        renderActiveCards();
        setSaveStatus('saved', 'Lokasi dihapus');
    } catch (e) {
        setSaveStatus('error', 'Gagal menghapus');
    }
}

function openCopyScheduleModal() {
    const modal = document.getElementById('copyScheduleModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeCopyScheduleModal() {
    const modal = document.getElementById('copyScheduleModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// =========================================================================
// INISIALISASI
// =========================================================================
document.addEventListener('DOMContentLoaded', () => {
    if (!isReadOnly && document.getElementById('addBioskopSelect')) {
        addBioskopTomSelect = new TomSelect('#addBioskopSelect', {
            maxOptions: 200,
            placeholder: 'Ketik nama bioskop atau kota...',
            onChange: (val) => onSelectDirectoryBioskop(val),
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeShowDrawer();
                closeAddLocationModal();
                closeCopyScheduleModal();
            }
        });
    }

    renderActiveCards();

    // Jika dibuka dari tautan edit (?open_card=ID), langsung buka Slide-over Drawer (khusus admin)
    if (!isReadOnly) {
        const openCardId = new URLSearchParams(window.location.search).get('open_card');
        if (openCardId) {
            openShowDrawer(Number(openCardId));
        }
    }
});
</script>
@endpush
