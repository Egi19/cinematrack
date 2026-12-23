@extends('layouts.app')

@section('title', auth()->user()->isAdmin() ? 'Arsip & Salin Jadwal' : 'Arsip Laporan Rekap')
@section('page_title', auth()->user()->isAdmin() ? 'Arsip & Salin Jadwal' : 'Arsip Laporan Rekap')
@section('page_subtitle', auth()->user()->isAdmin() ? 'Riwayat rekap harian dan penyalinan cepat daftar lokasi aktif ke tanggal tayang berikutnya' : 'Riwayat laporan pemantauan penonton harian dan ekspor PDF')

@section('topbar_actions')
    <a href="{{ route('rekaps.create') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
        </svg>
        <span>Buka Live Tracking</span>
    </a>
@endsection

@section('content')
<div class="space-y-6">

    {{-- BAGIAN 1: KARTU ARSIP HARIAN & SALIN JADWAL CEPAT --}}
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-5 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">
                    {{ auth()->user()->isAdmin() ? 'Ringkasan Jadwal Harian & Salin Cepat' : 'Ringkasan Laporan Harian' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if(auth()->user()->isAdmin())
                        Klik "Salin Jadwal" untuk menggandakan daftar lokasi &amp; studio aktif dalam keadaan bersih ke hari berikutnya
                    @else
                        Pilih tanggal tayang untuk meninjau rincian Live Tracking atau mengunduh laporan PDF
                    @endif
                </p>
            </div>
        </div>

        @if($dailySummaries->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-6 py-10 text-center">
                <p class="text-sm font-semibold text-slate-700">Belum ada arsip jadwal tayang harian</p>
                <p class="text-xs text-slate-500 mt-1">Tambahkan lokasi tayang pertama Anda melalui menu Live Tracking Harian.</p>
                <a href="{{ route('rekaps.create') }}"
                   class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2 text-xs font-semibold text-white">
                    Mulai Live Tracking
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($dailySummaries as $sum)
                    @php
                        $occ = $sum->total_max_cap > 0 ? round(($sum->total_tiket / $sum->total_max_cap) * 100, 1) : 0;
                        $nextTarget = \Carbon\Carbon::parse($sum->tanggal_str)->addDay()->toDateString();
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 flex flex-col justify-between hover:border-indigo-300 transition">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <span class="inline-flex items-center rounded-md bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 ring-1 ring-inset ring-indigo-200 tabular-nums">
                                        {{ \Carbon\Carbon::parse($sum->tanggal_str)->translatedFormat('d M Y') }}
                                    </span>
                                    <h3 class="text-sm font-bold text-slate-900 mt-1.5">{{ $sum->judul_film }}</h3>
                                </div>
                                <span class="text-xs font-bold tabular-nums {{ $occ >= 50 ? 'text-emerald-600' : ($occ >= 25 ? 'text-indigo-600' : 'text-slate-600') }}">
                                    {{ number_format($occ, 1) }}%
                                </span>
                            </div>

                            <div class="grid grid-cols-3 gap-2 mt-3.5 text-center">
                                <div class="rounded-xl bg-white border border-slate-200/80 py-2 px-1">
                                    <div class="text-[10px] font-semibold text-slate-400">Penonton</div>
                                    <div class="text-sm font-extrabold text-slate-900 tabular-nums">{{ number_format($sum->total_tiket, 0, ',', '.') }}</div>
                                </div>
                                <div class="rounded-xl bg-white border border-slate-200/80 py-2 px-1">
                                    <div class="text-[10px] font-semibold text-slate-400">Studio Aktif</div>
                                    <div class="text-sm font-extrabold text-indigo-600 tabular-nums">{{ number_format($sum->studio_aktif, 0, ',', '.') }}</div>
                                </div>
                                <div class="rounded-xl bg-white border border-slate-200/80 py-2 px-1">
                                    <div class="text-[10px] font-semibold text-slate-400">Terlewat</div>
                                    <div class="text-sm font-extrabold tabular-nums {{ $sum->total_missed > 0 ? 'text-amber-600' : 'text-slate-600' }}">{{ number_format($sum->total_missed, 0, ',', '.') }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-200/70 flex items-center gap-2">
                            <a href="{{ route('rekaps.create', ['film_id' => $sum->film_id, 'tanggal_tayang' => $sum->tanggal_str]) }}"
                               class="flex-1 text-center rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 transition">
                                {{ auth()->user()->isAdmin() ? 'Buka Sesi' : 'Lihat Rincian' }}
                            </a>
                            @if(auth()->user()->isAdmin())
                                <button type="button"
                                        onclick="openArchiveCopyModal({{ $sum->film_id }}, @js($sum->judul_film), '{{ $sum->tanggal_str }}', '{{ $nextTarget }}')"
                                        class="flex-1 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-3 py-2 text-xs font-semibold text-white transition">
                                    Salin Jadwal
                                </button>
                                <form method="POST" action="{{ route('rekaps.destroy-by-date') }}" class="inline shrink-0"
                                      onsubmit="return confirm('Hapus SEMUA {{ $sum->studio_aktif }} studio untuk film {{ addslashes($sum->judul_film) }} pada tanggal {{ \Carbon\Carbon::parse($sum->tanggal_str)->translatedFormat('d M Y') }}? Tindakan ini tidak dapat dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="film_id" value="{{ $sum->film_id }}">
                                    <input type="hidden" name="tanggal_tayang" value="{{ $sum->tanggal_str }}">
                                    <button type="submit"
                                            title="Hapus semua lokasi pada tanggal ini"
                                            class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-600 hover:border-rose-600 text-rose-600 hover:text-white p-2 transition">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                        </svg>
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('dashboard.export-pdf', ['film_id' => $sum->film_id, 'tanggal' => $sum->tanggal_str]) }}"
                                   class="flex-1 text-center rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-3 py-2 text-xs font-semibold text-white transition">
                                    Unduh PDF
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- BAGIAN 2: TABEL DETAIL RIWAYAT REKAP --}}
    <div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100">
            <h2 class="text-sm font-bold text-slate-900 mb-3.5">Detail Riwayat Pemantauan Sesi</h2>
            <form method="GET" action="{{ route('rekaps.index') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3">
                <div class="md:col-span-3">
                    <select name="film_id" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm font-semibold text-slate-800 focus:border-[#4F46E5] focus:bg-white focus:outline-none">
                        <option value="">Semua Film</option>
                        @foreach($films as $f)
                            <option value="{{ $f->id }}" @selected($filters['film_id'] === $f->id)>{{ $f->judul_film }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <input type="date" name="tanggal" value="{{ $filters['tanggal'] }}"
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm text-slate-800 tabular-nums focus:border-[#4F46E5] focus:bg-white focus:outline-none">
                </div>
                <div class="md:col-span-2">
                    <select name="jaringan" class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm font-semibold text-slate-800 focus:border-[#4F46E5] focus:bg-white focus:outline-none">
                        <option value="">Semua Jaringan</option>
                        @foreach($jaringanList as $j)
                            <option value="{{ $j }}" @selected($filters['jaringan'] === $j)>{{ $jaringanLabels[$j] ?? $j }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3">
                    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Cari nama bioskop atau kota..."
                           class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-800 focus:border-[#4F46E5] focus:bg-white focus:outline-none">
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button class="flex-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-3 py-2 transition">Terapkan</button>
                    @if(array_filter($filters))
                        <a href="{{ route('rekaps.index') }}" class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Film</th>
                        <th class="px-5 py-3">Lokasi &amp; Studio</th>
                        <th class="px-5 py-3">Jaringan</th>
                        <th class="px-5 py-3 text-right">Kapasitas</th>
                        <th class="px-5 py-3 text-right">Penonton</th>
                        <th class="px-5 py-3 text-right">Okupansi</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rekaps as $r)
                        @php
                            $occ = $r->occupancy_percent;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 text-slate-700 font-medium tabular-nums whitespace-nowrap">
                                {{ $r->tanggal_tayang->format('d/m/Y') }}
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $r->film?->judul_film ?? '—' }}</td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $r->bioskop?->nama_bioskop ?? '—' }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $r->bioskop?->wilayah }} &bull; {{ $r->nomor_studio ?: 'Studio 1' }}
                                    @if($r->missed_count > 0)
                                        <span class="ml-1 inline-flex items-center rounded bg-amber-50 px-1.5 py-0.2 text-[10px] font-bold text-amber-700">
                                            {{ $r->missed_count }} terlewat
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($r->bioskop)
                                    <span class="{{ $r->bioskop->badge_class }}">{{ $r->bioskop->jaringan_label }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-600 tabular-nums">
                                {{ $r->capacity_seat ? number_format($r->capacity_seat, 0, ',', '.') : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-slate-900 tabular-nums">
                                {{ number_format($r->total_penonton, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold tabular-nums {{ $occ >= 50 ? 'text-emerald-600' : ($occ >= 25 ? 'text-indigo-600' : 'text-slate-600') }}">
                                {{ number_format($occ, 1) }}%
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('rekaps.create', ['film_id' => $r->film_id, 'tanggal_tayang' => $r->tanggal_tayang->toDateString()]) }}"
                                   class="inline-flex items-center rounded-lg border border-slate-200 bg-white hover:bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                    Tracking
                                </a>
                                @if(auth()->user()->isAdmin())
                                    <form method="POST" action="{{ route('rekaps.destroy', $r) }}" class="inline"
                                          onsubmit="return confirm('Hapus catatan rekap ini?')">
                                        @csrf @method('DELETE')
                                        <button class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50/70 hover:bg-rose-100 px-2.5 py-1 text-xs font-semibold text-rose-700 ml-1">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-slate-400">Belum ada data riwayat pemantauan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-slate-100">{{ $rekaps->links() }}</div>
    </div>
</div>

@if(auth()->user()->isAdmin())
{{-- Modal Salin Jadwal dari Arsip --}}
<div id="archiveCopyModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/55 backdrop-blur-[2px] p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4 bg-slate-50/70">
            <div>
                <h2 class="text-base font-bold text-slate-900">Salin Jadwal Lokasi Aktif</h2>
                <p id="archiveCopyFilmLabel" class="text-xs text-slate-500 mt-0.5">Film</p>
            </div>
            <button type="button" onclick="closeArchiveCopyModal()" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-200/70">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('rekaps.duplicate-worksheet') }}" class="p-6 space-y-4">
            @csrf
            <input type="hidden" name="film_id" id="archiveCopyFilmId">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Tanggal Sumber</label>
                    <input type="date" name="source_tanggal" id="archiveCopySource" required readonly
                           class="w-full rounded-xl border border-slate-200 bg-slate-100 px-3 py-2 text-sm font-semibold text-slate-600 tabular-nums">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-indigo-600 mb-1">Tanggal Tujuan</label>
                    <input type="date" name="target_tanggal" id="archiveCopyTarget" required
                           class="w-full rounded-xl border border-indigo-300 bg-white px-3 py-2 text-sm font-bold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
            </div>
            <p class="text-xs text-slate-500">
                Daftar lokasi, nomor studio, dan kapasitas kursi akan disalin dengan sesi Show 1–5 dalam keadaan bersih.
            </p>
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="closeArchiveCopyModal()" class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-5 py-2 text-sm font-semibold text-white">Salin &amp; Buka Jadwal</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
function openArchiveCopyModal(filmId, filmName, sourceDate, targetDate) {
    document.getElementById('archiveCopyFilmId').value = filmId;
    document.getElementById('archiveCopyFilmLabel').textContent = `Film: ${filmName}`;
    document.getElementById('archiveCopySource').value = sourceDate;
    document.getElementById('archiveCopyTarget').value = targetDate;
    const modal = document.getElementById('archiveCopyModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeArchiveCopyModal() {
    const modal = document.getElementById('archiveCopyModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>
@endpush
