@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')
@section('page_title', 'Dashboard Eksekutif')
@section('page_subtitle', 'Analitik performa film, okupansi 5 jaringan, tren harian, dan evaluasi prioritas promosi')

@push('head')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
@endpush

@section('topbar_actions')
    <a href="{{ route('rekaps.create', array_filter(['film_id' => $selectedFilm?->id, 'tanggal_tayang' => $sampai ?: now()->toDateString()])) }}"
       class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-xs transition">
        <svg class="h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
        </svg>
        <span class="hidden sm:inline">Live Tracking</span>
    </a>

    <a href="{{ route('dashboard.export-pdf', array_filter(['film_id' => $selectedFilm?->id, 'dari' => $dari, 'sampai' => $sampai, 'jaringan' => $selectedJaringan, 'all_dates' => $allDates ? 1 : null])) }}"
       class="inline-flex items-center gap-2 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
        </svg>
        <span>Unduh Laporan PDF</span>
    </a>
@endsection

@section('content')
@php
    $avgOcc = $kpi['avg_occupancy'];
    $occBarColor = $avgOcc >= 50 ? 'bg-emerald-500' : ($avgOcc >= 25 ? 'bg-indigo-500' : ($avgOcc >= 10 ? 'bg-amber-500' : 'bg-rose-500'));
    $occTextColor = $avgOcc >= 50 ? 'text-emerald-600' : ($avgOcc >= 25 ? 'text-indigo-600' : ($avgOcc >= 10 ? 'text-amber-600' : 'text-rose-600'));

    if ($allDates) {
        $periodeLabel = 'Seluruh Hari Tayang';
    } elseif ($dari && $sampai && $dari !== $sampai) {
        $periodeLabel = \Carbon\Carbon::parse($dari)->translatedFormat('d M Y') . ' – ' . \Carbon\Carbon::parse($sampai)->translatedFormat('d M Y');
    } else {
        $periodeLabel = \Carbon\Carbon::parse($sampai ?: now()->toDateString())->translatedFormat('d F Y');
    }

    $top20Count = $top20Bioskops->count();
    $top20Height = max(320, ($top20Count * 36) + 56);

    $boostCount = $boostBioskops->count();
    $boostHeight = max(280, ($boostCount * 34) + 52);
@endphp

<div class="space-y-6">

    {{-- =================================================================== --}}
    {{-- TOP BAR FILTER GLOBAL: FILM, RENTANG TANGGAL, & JARINGAN            --}}
    {{-- =================================================================== --}}
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 sm:p-5 shadow-xs space-y-3.5">
        <form id="execFilterForm" method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-3">
                <label for="dash_film_id" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Pilih Film
                </label>
                <select id="dash_film_id" name="film_id"
                        onchange="document.getElementById('execFilterForm').submit()"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">Semua Film ({{ $totalFilm }} Judul)</option>
                    @foreach($films as $film)
                        <option value="{{ $film->id }}" @selected($selectedFilm?->id === $film->id)>
                            {{ $film->judul_film }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="dash_dari" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Dari Tanggal
                </label>
                <input type="date" id="dash_dari" name="dari"
                       value="{{ $dari }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm font-semibold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <div class="md:col-span-2">
                <label for="dash_sampai" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Sampai Tanggal
                </label>
                <input type="date" id="dash_sampai" name="sampai"
                       value="{{ $sampai }}"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm font-semibold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <div class="md:col-span-3">
                <label for="dash_jaringan" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Filter Jaringan
                </label>
                <select id="dash_jaringan" name="jaringan"
                        onchange="document.getElementById('execFilterForm').submit()"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#4F46E5] focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">Semua Jaringan (5 Aplikasi)</option>
                    @foreach($jaringanUtama as $jar)
                        <option value="{{ $jar }}" @selected($selectedJaringan === $jar)>
                            {{ $jaringanLabels[$jar] ?? $jar }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex items-center gap-2">
                <button type="submit"
                        class="flex-1 rounded-xl bg-slate-900 hover:bg-slate-800 px-3.5 py-2.5 text-xs font-semibold text-white transition">
                    Terapkan
                </button>
                <a href="{{ route('dashboard', array_filter(['film_id' => $selectedFilm?->id])) }}"
                   class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-600 transition">
                    Reset
                </a>
            </div>
        </form>

        {{-- Baris Pintasan Rentang Waktu & Info Konteks --}}
        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-slate-500 font-semibold mr-1">Rentang Cepat:</span>
                @php
                    $baseParams = array_filter(['film_id' => $selectedFilm?->id, 'jaringan' => $selectedJaringan]);
                @endphp
                <a href="{{ route('dashboard', $baseParams) }}"
                   class="rounded-lg px-2.5 py-1 font-semibold transition {{ $activeRange === 'day' ? 'bg-[#4F46E5] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Hari Terakhir
                </a>
                <a href="{{ route('dashboard', $baseParams + ['range' => '7d']) }}"
                   class="rounded-lg px-2.5 py-1 font-semibold transition {{ $activeRange === '7d' ? 'bg-[#4F46E5] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    7 Hari Terakhir
                </a>
                <a href="{{ route('dashboard', $baseParams + ['range' => '14d']) }}"
                   class="rounded-lg px-2.5 py-1 font-semibold transition {{ $activeRange === '14d' ? 'bg-[#4F46E5] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    14 Hari Terakhir
                </a>
                <a href="{{ route('dashboard', $baseParams + ['range' => 'all']) }}"
                   class="rounded-lg px-2.5 py-1 font-semibold transition {{ $activeRange === 'all' ? 'bg-[#4F46E5] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    Semua Hari Tayang
                </a>
            </div>

            <div class="text-slate-500 tabular-nums">
                <strong class="text-slate-800">{{ $selectedFilm?->judul_film ?? 'Seluruh Film' }}</strong>
                &bull; {{ $periodeLabel }}
                &bull; Master: <strong class="text-slate-700">{{ number_format($totalBioskopTerdaftar, 0, ',', '.') }} Lokasi</strong>
            </div>
        </div>
    </div>

    {{-- =================================================================== --}}
    {{-- 4 KARTU KPI UTAMA                                                   --}}
    {{-- =================================================================== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">
                    {{ $activeRange === 'day' ? 'Total Penonton Hari Ini' : 'Total Penonton Periode Ini' }}
                </span>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums">
                {{ number_format($kpi['total_penonton'], 0, ',', '.') }}
            </div>
            <p class="mt-1.5 text-xs text-slate-500 tabular-nums">
                Kapasitas tersedia: <strong class="text-slate-700">{{ number_format($kpi['total_max_cap'], 0, ',', '.') }}</strong> kursi
            </p>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Studio Aktif Tayang</span>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 tabular-nums">
                {{ number_format($kpi['studio_aktif'], 0, ',', '.') }}
            </div>
            <p class="mt-1.5 text-xs text-slate-500 tabular-nums">
                Tersebar di <strong class="text-slate-700">{{ number_format($kpi['lokasi_aktif'], 0, ',', '.') }}</strong> lokasi bioskop
            </p>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Rata-rata Okupansi</span>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold tracking-tight tabular-nums {{ $occTextColor }}">
                    {{ number_format($avgOcc, 1, '.', ',') }}%
                </span>
            </div>
            <div class="mt-2.5 w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                <div class="h-full rounded-full {{ $occBarColor }} transition-all duration-500" style="width: {{ min(100, $avgOcc) }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Sesi Terlewat</span>
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <div class="mt-3 text-3xl font-extrabold tracking-tight tabular-nums {{ $kpi['sesi_terlewat'] > 0 ? 'text-amber-600' : 'text-slate-900' }}">
                {{ number_format($kpi['sesi_terlewat'], 0, ',', '.') }}
            </div>
            <p class="mt-1.5 text-xs text-slate-500">
                Sesi show yang belum sempat terpantau
            </p>
        </div>
    </div>

    {{-- =================================================================== --}}
    {{-- BARIS ANALITIK 1: DIAGRAM 1 & DIAGRAM 3 (2 KOLOM BERDAMPINGAN)      --}}
    {{-- =================================================================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- DIAGRAM 1: Rekapitulasi Penjualan Tiket (Penonton) Harian --}}
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 sm:p-6 shadow-xs flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Rekapitulasi Penjualan Tiket Harian</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Tren tiket terjual harian &amp; akumulasi penonton kronologis</p>
                </div>

                @if(count($dailySeries) > 0)
                    <div class="inline-flex items-center rounded-xl bg-slate-100 p-0.5 text-[11px] font-semibold">
                        <button type="button" data-daily-range="7" onclick="setDailyChartRange('7')"
                                class="daily-range-btn rounded-lg px-2.5 py-1 transition text-slate-600">7 Hari</button>
                        <button type="button" data-daily-range="14" onclick="setDailyChartRange('14')"
                                class="daily-range-btn rounded-lg px-2.5 py-1 transition text-slate-600">14 Hari</button>
                        <button type="button" data-daily-range="all" onclick="setDailyChartRange('all')"
                                class="daily-range-btn rounded-lg px-2.5 py-1 transition bg-white text-slate-900 shadow-xs">Semua</button>
                    </div>
                @endif
            </div>

            @if(count($dailySeries) === 0)
                <div class="flex-1 flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 py-12 px-4 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data penjualan tiket harian</p>
                    <p class="text-xs text-slate-400 mt-1">Grafik tren harian akan tampil otomatis setelah data sesi tayang diinput.</p>
                </div>
            @else
                <div class="relative h-72">
                    <canvas id="dailyTicketsChart"></canvas>
                </div>
            @endif
        </div>

        {{-- DIAGRAM 3: Kapasitas & Show Harian (Combo Bar + Line Dual Y-Axis) --}}
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 sm:p-6 shadow-xs flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Kapasitas &amp; Show Harian</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Perbandingan Max Capacity vs Total Ticket terhadap tren Total Show</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-slate-300"></span>Max Capacity</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-[#4F46E5]"></span>Total Ticket</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Total Show</span>
                </div>
            </div>

            @if(count($dailySeries) === 0)
                <div class="flex-1 flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 py-12 px-4 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data kapasitas &amp; show harian</p>
                    <p class="text-xs text-slate-400 mt-1">Data kapasitas studio dan jumlah show harian akan tampil otomatis di sini.</p>
                </div>
            @else
                <div class="relative h-72">
                    <canvas id="dailyCapacityShowChart"></canvas>
                </div>
            @endif
        </div>
    </div>

    {{-- =================================================================== --}}
    {{-- BARIS ANALITIK 2: DIAGRAM 5 & DIAGRAM 4 (2 KOLOM BERDAMPINGAN)      --}}
    {{-- =================================================================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        {{-- DIAGRAM 5: Kapasitas Kursi & Total Show per Jaringan (5 Jaringan Aplikasi) --}}
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 sm:p-6 shadow-xs flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Kapasitas Kursi &amp; Total Show per Jaringan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Distribusi alokasi kapasitas kursi (Max Capacity) dan total show pada 5 jaringan aplikasi</p>
                </div>
                <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-[#4F46E5]"></span>Kapasitas Kursi</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-amber-500"></span>Total Show</span>
                </div>
            </div>
            <div class="relative h-80 flex-1">
                <canvas id="networkCapShowChart"></canvas>
            </div>
        </div>

        {{-- DIAGRAM 4: Evaluasi Bioskop yang Perlu Di-Boost (Okupansi < 25%) --}}
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 sm:p-6 shadow-xs flex flex-col">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Evaluasi Bioskop yang Perlu Di-Boost</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Lokasi aktif dengan okupansi di bawah target 25% (urut terendah ke tertinggi)</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-0.5 text-rose-700 ring-1 ring-inset ring-rose-200 tabular-nums">
                        <span class="h-2 w-2 rounded-full bg-rose-600"></span>
                        &lt; 10%: {{ number_format($boostSummary['high'], 0, ',', '.') }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-amber-700 ring-1 ring-inset ring-amber-200 tabular-nums">
                        <span class="h-2 w-2 rounded-full bg-amber-500"></span>
                        10%–24%: {{ number_format($boostSummary['medium'], 0, ',', '.') }}
                    </span>
                </div>
            </div>

            @if($boostCount === 0)
                @if($kpi['studio_aktif'] > 0)
                    <div class="flex-1 flex flex-col items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50/60 py-12 px-5 text-center">
                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 mb-3">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <p class="text-sm font-bold text-emerald-900">Seluruh lokasi aktif mencapai okupansi ≥ 25%</p>
                        <p class="text-xs text-emerald-700 mt-1">Tidak ada lokasi yang masuk daftar prioritas boost pada periode terpilih.</p>
                    </div>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 py-12 px-5 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada data evaluasi okupansi</p>
                        <p class="text-xs text-slate-400 mt-1">Pilih tanggal lain atau tunggu input sesi dari Admin Data Admission.</p>
                    </div>
                @endif
            @else
                <div class="relative overflow-y-auto pr-1" style="height: {{ min($boostHeight, 440) }}px;">
                    <div style="height: {{ $boostHeight }}px; position: relative;">
                        <canvas id="boostEvaluationChart"></canvas>
                    </div>
                </div>
                <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                    <span>Menampilkan {{ $boostCount }} prioritas terbawah dari {{ $boostSummary['total'] }} lokasi (&lt; 25%)</span>
                    <span class="font-semibold text-rose-600">Merah = Boost Tinggi &bull; <span class="text-amber-600">Oranye = Evaluasi</span></span>
                </div>
            @endif
        </div>
    </div>

    {{-- =================================================================== --}}
    {{-- BARIS ANALITIK 3: DIAGRAM 2 — TOP 20 BIOSKOP TERLARIS (LEBAR PENUH) --}}
    {{-- =================================================================== --}}
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-5">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Top 20 Bioskop Terlaris</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Peringkat lokasi tayang dengan perolehan tiket terjual (admission) tertinggi pada {{ $periodeLabel }}
                </p>
            </div>
            @if($top20Count > 0)
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-bold text-indigo-700 ring-1 ring-inset ring-indigo-200 tabular-nums">
                    Menampilkan {{ $top20Count }} Bioskop Teratas
                </span>
            @endif
        </div>

        @if($top20Count === 0)
            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 py-14 px-6 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada data peringkat bioskop pada periode terpilih</p>
                <p class="text-xs text-slate-400 mt-1">Pilih rentang waktu "Semua Hari Tayang" atau input data sesi pada Live Tracking Harian.</p>
            </div>
        @else
            <div style="height: {{ $top20Height }}px; position: relative;">
                <canvas id="top20BioskopsChart"></canvas>
            </div>
        @endif
    </div>

    {{-- =================================================================== --}}
    {{-- RINGKASAN PENCAPAIAN OKUPANSI 5 JARINGAN (TARGET 10/25/50/100%)     --}}
    {{-- =================================================================== --}}
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Pencapaian Target Okupansi per Jaringan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Progres keterisian kursi 5 jaringan terhadap acuan target 10%, 25%, 50%, dan 100%</p>
            </div>
            <div class="flex items-center gap-2 text-[11px] font-semibold text-slate-500">
                <span class="px-2 py-0.5 rounded bg-slate-100">10%</span>
                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700">25%</span>
                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700">50%</span>
                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">100%</span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4">
            @foreach($networkSummary as $net)
                @php
                    $p = $net['occupancy_pct'];
                    $barCls = $p >= 50 ? 'bg-emerald-500' : ($p >= 25 ? 'bg-indigo-500' : ($p >= 10 ? 'bg-amber-500' : 'bg-rose-500'));
                    $tierBadgeCls = $p >= 50
                        ? 'bg-emerald-50 text-emerald-700 ring-emerald-200'
                        : ($p >= 25 ? 'bg-indigo-50 text-indigo-700 ring-indigo-200' : ($p >= 10 ? 'bg-amber-50 text-amber-700 ring-amber-200' : 'bg-slate-100 text-slate-600 ring-slate-200'));
                @endphp
                <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900 truncate">{{ $net['label'] }}</span>
                            <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $tierBadgeCls }} tabular-nums">
                                {{ $net['target_tier'] }}
                            </span>
                        </div>
                        <div class="mt-2.5 flex items-baseline justify-between">
                            <span class="text-xl font-extrabold text-slate-900 tabular-nums">
                                {{ number_format($net['total_tiket'], 0, ',', '.') }}
                            </span>
                            <span class="text-xs font-bold text-slate-600 tabular-nums">
                                {{ number_format($p, 1) }}%
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-500 tabular-nums mt-0.5">
                            {{ number_format($net['total_show'], 0, ',', '.') }} show &bull; Max {{ number_format($net['max_cap'], 0, ',', '.') }}
                        </div>

                        <div class="relative mt-3 h-2.5 w-full rounded-full bg-slate-200/80 overflow-hidden">
                            <div class="h-full rounded-full {{ $barCls }} transition-all duration-500" style="width: {{ min(100, $p) }}%"></div>
                            <span class="absolute top-0 bottom-0 left-[10%] w-px bg-white/80"></span>
                            <span class="absolute top-0 bottom-0 left-[25%] w-px bg-white/80"></span>
                            <span class="absolute top-0 bottom-0 left-[50%] w-px bg-white/80"></span>
                        </div>
                    </div>

                    <div class="mt-3 pt-2.5 border-t border-slate-200/70 grid grid-cols-4 gap-1 text-center text-[10px] tabular-nums">
                        <div class="{{ $p >= 10 && $net['total_tiket'] > 0 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">
                            <div>10%</div>
                            <div>{{ number_format($net['target_10'], 0, ',', '.') }}</div>
                        </div>
                        <div class="{{ $p >= 25 && $net['total_tiket'] > 0 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">
                            <div>25%</div>
                            <div>{{ number_format($net['target_25'], 0, ',', '.') }}</div>
                        </div>
                        <div class="{{ $p >= 50 && $net['total_tiket'] > 0 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">
                            <div>50%</div>
                            <div>{{ number_format($net['target_50'], 0, ',', '.') }}</div>
                        </div>
                        <div class="{{ $p >= 100 && $net['total_tiket'] > 0 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">
                            <div>100%</div>
                            <div>{{ number_format($net['target_100'], 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- =================================================================== --}}
    {{-- TREN SESI SHOW 1–5 & RINGKASAN KATALOG FILM                         --}}
    {{-- =================================================================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5 bg-white rounded-2xl border border-[#E2E8F0] p-5 sm:p-6 shadow-xs">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900">Tren Akumulasi Sesi Show 1–5</h2>
                <p class="text-xs text-slate-500 mt-0.5">Pertumbuhan penonton dari Sesi Show 1 hingga Show 5</p>
            </div>
            <div class="relative h-56">
                <canvas id="showTrendChart"></canvas>
            </div>
        </div>

        <div class="lg:col-span-7 bg-white rounded-2xl border border-[#E2E8F0] shadow-xs overflow-hidden flex flex-col">
            <div class="px-5 sm:px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Ringkasan Katalog Film</h2>
                <p class="text-xs text-slate-500 mt-0.5">Jumlah lokasi direktori dan perolehan penonton pada periode terpilih</p>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-3">Judul Film</th>
                            <th class="px-6 py-3 text-right">Lokasi Terdaftar</th>
                            <th class="px-6 py-3 text-right">Total Penonton</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($topFilm as $f)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="px-6 py-3.5 font-semibold text-slate-900">
                                    <a href="{{ route('dashboard', array_filter(['film_id' => $f->id, 'dari' => $dari, 'sampai' => $sampai, 'all_dates' => $allDates ? 1 : null])) }}"
                                       class="hover:text-[#4F46E5] transition">
                                        {{ $f->label }}
                                    </a>
                                </td>
                                <td class="px-6 py-3.5 text-right text-slate-600 tabular-nums font-medium">
                                    {{ number_format($f->bioskops_count, 0, ',', '.') }} Lokasi
                                </td>
                                <td class="px-6 py-3.5 text-right font-bold text-slate-900 tabular-nums">
                                    {{ number_format($f->total, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-6 py-8 text-center text-slate-400">Belum ada data film.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const dailySeriesFull = @json($dailySeries);
const top20Data = @json($top20Bioskops);
const boostData = @json($boostBioskops);
const networkData = @json($networkSummary);
const showTrendData = @json($showTrend);

Chart.defaults.font.family = "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#64748B';

// Plugin kustom ringan untuk menggambar label angka/persentase di ujung Horizontal Bar Chart
const horizontalBarValuePlugin = {
    id: 'horizontalBarValuePlugin',
    afterDatasetsDraw(chart, args, pluginOptions) {
        if (!pluginOptions || !pluginOptions.enabled) return;
        const { ctx } = chart;
        const dataset = chart.data.datasets[0];
        const meta = chart.getDatasetMeta(0);
        if (!meta || !meta.data) return;

        ctx.save();
        ctx.font = '700 11px "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif';
        ctx.fillStyle = pluginOptions.color || '#334155';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';

        meta.data.forEach((bar, index) => {
            const val = dataset.data[index];
            if (val === null || val === undefined) return;
            const text = pluginOptions.formatter
                ? pluginOptions.formatter(val, index)
                : Number(val).toLocaleString('id-ID');
            ctx.fillText(text, bar.x + 8, bar.y);
        });
        ctx.restore();
    }
};
Chart.register(horizontalBarValuePlugin);

// =========================================================================
// DIAGRAM 1 (Tiket Harian) & DIAGRAM 3 (Kapasitas & Show Harian)
// =========================================================================
let dailyTicketsChartInstance = null;
let dailyCapShowChartInstance = null;

function sliceDailySeries(rangeKey) {
    if (rangeKey === '7') return dailySeriesFull.slice(-7);
    if (rangeKey === '14') return dailySeriesFull.slice(-14);
    return dailySeriesFull;
}

function setDailyChartRange(rangeKey) {
    document.querySelectorAll('.daily-range-btn').forEach(btn => {
        const active = btn.dataset.dailyRange === rangeKey;
        btn.className = active
            ? 'daily-range-btn rounded-lg px-2.5 py-1 transition bg-white text-slate-900 shadow-xs'
            : 'daily-range-btn rounded-lg px-2.5 py-1 transition text-slate-600 hover:text-slate-900';
    });

    const sliced = sliceDailySeries(rangeKey);

    if (dailyTicketsChartInstance) {
        dailyTicketsChartInstance.data.labels = sliced.map(d => d.label);
        dailyTicketsChartInstance.data.datasets[0].data = sliced.map(d => d.total_ticket);
        dailyTicketsChartInstance._seriesRef = sliced;
        dailyTicketsChartInstance.update();
    }

    if (dailyCapShowChartInstance) {
        dailyCapShowChartInstance.data.labels = sliced.map(d => d.label);
        dailyCapShowChartInstance.data.datasets[0].data = sliced.map(d => d.max_capacity);
        dailyCapShowChartInstance.data.datasets[1].data = sliced.map(d => d.total_ticket);
        dailyCapShowChartInstance.data.datasets[2].data = sliced.map(d => d.total_show);
        dailyCapShowChartInstance._seriesRef = sliced;
        dailyCapShowChartInstance.update();
    }
}

if (dailySeriesFull.length > 0) {
    // --- DIAGRAM 1: Area / Line Chart Penjualan Tiket Harian ---
    const d1El = document.getElementById('dailyTicketsChart');
    if (d1El) {
        const d1Ctx = d1El.getContext('2d');
        const d1Grad = d1Ctx.createLinearGradient(0, 0, 0, 260);
        d1Grad.addColorStop(0, 'rgba(79, 70, 229, 0.28)');
        d1Grad.addColorStop(1, 'rgba(79, 70, 229, 0.01)');

        dailyTicketsChartInstance = new Chart(d1Ctx, {
            type: 'line',
            data: {
                labels: dailySeriesFull.map(d => d.label),
                datasets: [{
                    label: 'Tiket Harian',
                    data: dailySeriesFull.map(d => d.total_ticket),
                    borderColor: '#4F46E5',
                    backgroundColor: d1Grad,
                    fill: true,
                    borderWidth: 2.8,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: '#4F46E5',
                    pointBorderWidth: 2.5,
                    pointRadius: 4.5,
                    pointHoverRadius: 6.5,
                    tension: 0.32,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: {
                            title: (items) => {
                                const ref = dailyTicketsChartInstance._seriesRef || dailySeriesFull;
                                const row = ref[items[0].dataIndex];
                                return row ? row.full_date : items[0].label;
                            },
                            label: (ctx) => ` Total Tiket Harian: ${Number(ctx.parsed.y).toLocaleString('id-ID')} tiket`,
                            afterLabel: (ctx) => {
                                const ref = dailyTicketsChartInstance._seriesRef || dailySeriesFull;
                                const row = ref[ctx.dataIndex];
                                return row
                                    ? ` Akumulasi s/d Tanggal Ini: ${Number(row.cumulative_ticket).toLocaleString('id-ID')} tiket`
                                    : '';
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F1F5F9' },
                        border: { display: false },
                        ticks: { callback: (v) => Number(v).toLocaleString('id-ID') }
                    }
                }
            }
        });
        dailyTicketsChartInstance._seriesRef = dailySeriesFull;
    }

    // --- DIAGRAM 3: Combo Chart (Bar + Line Dual Y-Axis) Kapasitas & Show Harian ---
    const d3El = document.getElementById('dailyCapacityShowChart');
    if (d3El) {
        dailyCapShowChartInstance = new Chart(d3El, {
            type: 'bar',
            data: {
                labels: dailySeriesFull.map(d => d.label),
                datasets: [
                    {
                        type: 'bar',
                        label: 'Max Capacity',
                        data: dailySeriesFull.map(d => d.max_capacity),
                        backgroundColor: '#CBD5E1',
                        hoverBackgroundColor: '#94A3B8',
                        borderRadius: 6,
                        categoryPercentage: 0.42,
                        barPercentage: 0.88,
                        maxBarThickness: 34,
                        order: 2,
                        yAxisID: 'y',
                    },
                    {
                        type: 'bar',
                        label: 'Total Ticket',
                        data: dailySeriesFull.map(d => d.total_ticket),
                        backgroundColor: '#4F46E5',
                        hoverBackgroundColor: '#4338CA',
                        borderRadius: 6,
                        categoryPercentage: 0.42,
                        barPercentage: 0.88,
                        maxBarThickness: 34,
                        order: 2,
                        yAxisID: 'y',
                    },
                    {
                        type: 'line',
                        label: 'Total Show',
                        data: dailySeriesFull.map(d => d.total_show),
                        borderColor: '#10B981',
                        backgroundColor: '#10B981',
                        borderWidth: 2.5,
                        pointBackgroundColor: '#FFFFFF',
                        pointBorderColor: '#10B981',
                        pointBorderWidth: 2.5,
                        pointRadius: 4.5,
                        pointHoverRadius: 6.5,
                        tension: 0.25,
                        order: 1,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 8 } },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: {
                            title: (items) => {
                                const ref = dailyCapShowChartInstance._seriesRef || dailySeriesFull;
                                const row = ref[items[0].dataIndex];
                                return row ? row.full_date : items[0].label;
                            },
                            label: (ctx) => {
                                const unit = ctx.dataset.yAxisID === 'y1' ? ' show' : (ctx.dataset.label === 'Max Capacity' ? ' kursi' : ' tiket');
                                return ` ${ctx.dataset.label}: ${Number(ctx.parsed.y).toLocaleString('id-ID')}${unit}`;
                            },
                            afterBody: (items) => {
                                const ref = dailyCapShowChartInstance._seriesRef || dailySeriesFull;
                                const row = ref[items[0].dataIndex];
                                return row ? [` Okupansi Harian: ${Number(row.occupancy_pct).toFixed(1)}%`] : [];
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: {
                        beginAtZero: true,
                        grace: '10%',
                        grid: { color: '#F1F5F9' },
                        border: { display: false },
                        ticks: { callback: (v) => Number(v).toLocaleString('id-ID') }
                    },
                    y1: {
                        position: 'right',
                        beginAtZero: true,
                        grace: '15%',
                        grid: { drawOnChartArea: false },
                        border: { display: false },
                        ticks: {
                            precision: 0,
                            callback: (v) => `${Number(v).toLocaleString('id-ID')} sh`
                        }
                    }
                }
            }
        });
        dailyCapShowChartInstance._seriesRef = dailySeriesFull;
    }
}

// =========================================================================
// DIAGRAM 5: Kapasitas Kursi & Total Show per Jaringan (5 Jaringan Aplikasi)
// =========================================================================
const d5El = document.getElementById('networkCapShowChart');
if (d5El) {
    new Chart(d5El, {
        type: 'bar',
        data: {
            labels: networkData.map(n => n.label),
            datasets: [
                {
                    label: 'Total Kapasitas Kursi (Max Capacity)',
                    data: networkData.map(n => Number(n.max_cap)),
                    backgroundColor: '#4F46E5',
                    hoverBackgroundColor: '#4338CA',
                    borderRadius: 7,
                    categoryPercentage: 0.56,
                    barPercentage: 0.88,
                    maxBarThickness: 32,
                    yAxisID: 'y',
                },
                {
                    label: 'Total Show',
                    data: networkData.map(n => Number(n.total_show)),
                    backgroundColor: '#F59E0B',
                    hoverBackgroundColor: '#D97706',
                    borderRadius: 7,
                    categoryPercentage: 0.56,
                    barPercentage: 0.88,
                    maxBarThickness: 32,
                    yAxisID: 'y1',
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0F172A',
                    padding: 12,
                    cornerRadius: 10,
                    callbacks: {
                        label: (ctx) => {
                            if (ctx.dataset.yAxisID === 'y1') {
                                return ` Total Show: ${Number(ctx.parsed.y).toLocaleString('id-ID')} show`;
                            }
                            return ` Max Capacity: ${Number(ctx.parsed.y).toLocaleString('id-ID')} kursi`;
                        },
                        afterBody: (items) => {
                            const row = networkData[items[0].dataIndex];
                            if (!row) return [];
                            return [
                                ` Kapasitas Studio: ${Number(row.capacity_seat).toLocaleString('id-ID')} kursi`,
                                ` Total Ticket: ${Number(row.total_tiket).toLocaleString('id-ID')} tiket (${Number(row.occupancy_pct).toFixed(1)}%)`
                            ];
                        }
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#F1F5F9' },
                    border: { display: false },
                    ticks: { callback: (v) => Number(v).toLocaleString('id-ID') }
                },
                y1: {
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false },
                    border: { display: false },
                    ticks: {
                        precision: 0,
                        callback: (v) => `${Number(v).toLocaleString('id-ID')} sh`
                    }
                }
            }
        }
    });
}

// =========================================================================
// DIAGRAM 4: Evaluasi Bioskop yang Perlu Di-Boost (< 25%)
// =========================================================================
const d4El = document.getElementById('boostEvaluationChart');
if (d4El && boostData.length > 0) {
    new Chart(d4El, {
        type: 'bar',
        data: {
            labels: boostData.map(b => b.label),
            datasets: [{
                label: 'Okupansi (%)',
                data: boostData.map(b => Number(b.occupancy_pct)),
                backgroundColor: boostData.map(b => b.priority === 'high' ? '#E11D48' : '#F59E0B'),
                hoverBackgroundColor: boostData.map(b => b.priority === 'high' ? '#BE123C' : '#D97706'),
                borderRadius: 6,
                barThickness: 20,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { right: 48 } },
            plugins: {
                legend: { display: false },
                horizontalBarValuePlugin: {
                    enabled: true,
                    color: '#334155',
                    formatter: (val) => `${Number(val).toFixed(1)}%`
                },
                tooltip: {
                    backgroundColor: '#0F172A',
                    padding: 12,
                    cornerRadius: 10,
                    callbacks: {
                        title: (items) => {
                            const row = boostData[items[0].dataIndex];
                            return row ? `${row.nama_bioskop} — ${row.wilayah}` : '';
                        },
                        label: (ctx) => {
                            const row = boostData[ctx.dataIndex];
                            return [
                                ` Status: ${row.priority_label}`,
                                ` Jaringan: ${row.jaringan_label}`,
                                ` Total Show: ${Number(row.total_show).toLocaleString('id-ID')} show`,
                                ` Total Ticket: ${Number(row.total_ticket).toLocaleString('id-ID')} tiket`,
                                ` Max Capacity: ${Number(row.max_capacity).toLocaleString('id-ID')} kursi`,
                                ` Kapasitas %: ${Number(row.occupancy_pct).toFixed(1)}%`
                            ];
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    suggestedMax: 25,
                    grid: { color: '#F1F5F9' },
                    border: { display: false },
                    ticks: { callback: (v) => `${v}%` }
                },
                y: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { font: { size: 11, weight: '600' }, color: '#334155' }
                }
            }
        }
    });
}

// =========================================================================
// DIAGRAM 2: Top 20 Bioskop Terlaris (Horizontal Bar Lebar Penuh)
// =========================================================================
const d2El = document.getElementById('top20BioskopsChart');
if (d2El && top20Data.length > 0) {
    new Chart(d2El, {
        type: 'bar',
        data: {
            labels: top20Data.map(b => b.label),
            datasets: [{
                label: 'Total Ticket',
                data: top20Data.map(b => Number(b.total_ticket)),
                backgroundColor: top20Data.map((_, idx) => idx < 3 ? '#4F46E5' : '#6366F1'),
                hoverBackgroundColor: '#4338CA',
                borderRadius: 6,
                barThickness: 22,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            layout: { padding: { right: 64 } },
            plugins: {
                legend: { display: false },
                horizontalBarValuePlugin: {
                    enabled: true,
                    color: '#0F172A',
                    formatter: (val) => `${Number(val).toLocaleString('id-ID')}`
                },
                tooltip: {
                    backgroundColor: '#0F172A',
                    padding: 12,
                    cornerRadius: 10,
                    callbacks: {
                        title: (items) => {
                            const row = top20Data[items[0].dataIndex];
                            return row ? `#${items[0].dataIndex + 1} ${row.nama_bioskop}` : '';
                        },
                        label: (ctx) => {
                            const row = top20Data[ctx.dataIndex];
                            return [
                                ` Kota & Jaringan: ${row.wilayah} (${row.jaringan_label})`,
                                ` Total Ticket: ${Number(row.total_ticket).toLocaleString('id-ID')} tiket`,
                                ` Total Show: ${Number(row.total_show).toLocaleString('id-ID')} show`,
                                ` Kapasitas %: ${Number(row.occupancy_pct).toFixed(1)}%`
                            ];
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: '#F1F5F9' },
                    border: { display: false },
                    ticks: { callback: (v) => Number(v).toLocaleString('id-ID') }
                },
                y: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { font: { size: 11.5, weight: '600' }, color: '#1E293B', autoSkip: false }
                }
            }
        }
    });
}

// =========================================================================
// TREN AKUMULASI SESI SHOW 1–5
// =========================================================================
const showTrendEl = document.getElementById('showTrendChart');
if (showTrendEl) {
    const trendCtx = showTrendEl.getContext('2d');
    const areaGrad = trendCtx.createLinearGradient(0, 0, 0, 210);
    areaGrad.addColorStop(0, 'rgba(16, 185, 129, 0.24)');
    areaGrad.addColorStop(1, 'rgba(16, 185, 129, 0.01)');

    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: showTrendData.map(s => s.label),
            datasets: [
                {
                    label: 'Akumulasi Penonton',
                    data: showTrendData.map(s => Number(s.cumulative)),
                    borderColor: '#10B981',
                    backgroundColor: areaGrad,
                    fill: true,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#FFFFFF',
                    pointBorderColor: '#10B981',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    tension: 0.35,
                },
                {
                    label: 'Penonton per Sesi',
                    data: showTrendData.map(s => Number(s.per_show)),
                    borderColor: '#94A3B8',
                    borderDash: [5, 5],
                    borderWidth: 2,
                    pointRadius: 3,
                    fill: false,
                    tension: 0.35,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 10, usePointStyle: true, padding: 12, font: { size: 11, weight: '600' } }
                },
                tooltip: {
                    backgroundColor: '#0F172A',
                    padding: 10,
                    cornerRadius: 10,
                    callbacks: {
                        label: (ctx) => ` ${ctx.dataset.label}: ${Number(ctx.parsed.y).toLocaleString('id-ID')} tiket`
                    }
                }
            },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#F1F5F9' },
                    border: { display: false },
                    ticks: { callback: (v) => Number(v).toLocaleString('id-ID') }
                }
            }
        }
    });
}
</script>
@endpush
