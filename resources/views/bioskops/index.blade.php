@extends('layouts.app')

@section('title', 'Direktori Bioskop')
@section('page_title', 'Direktori Bioskop')
@section('page_subtitle', 'Pengelolaan data master bioskop, kota, zona waktu (WIT/WITA/WIB), dan kapasitas studio')

@push('head')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.default.min.css" rel="stylesheet">
<style>
    .ts-wrapper.single .ts-control {
        border-radius: 0.75rem;
        border: 1px solid #E2E8F0;
        padding: 0.56rem 0.85rem;
        font-size: 0.875rem;
        background-color: #F8FAFC;
        box-shadow: none;
    }
    .ts-wrapper.single.focus .ts-control {
        border-color: #4F46E5;
        background-color: #FFFFFF;
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14);
    }
</style>
@endpush

@section('topbar_actions')
    @if(auth()->user()->isAdmin())
        <a href="{{ route('bioskops.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            <span>Tambah Bioskop</span>
        </a>
    @endif
@endsection

@section('content')
<div class="space-y-5">

    {{-- Ringkasan Distribusi Zona Waktu --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs">
            <div class="text-xs font-semibold text-slate-500">Total Direktori</div>
            <div class="mt-1.5 text-2xl font-extrabold text-slate-900 tabular-nums">{{ number_format($totalMaster, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Lokasi terdaftar</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Zona WIT</span>
                <span class="rounded-md bg-violet-50 px-2 py-0.5 text-[10px] font-bold text-violet-700 ring-1 ring-inset ring-violet-200">UTC+9</span>
            </div>
            <div class="mt-1.5 text-2xl font-extrabold text-violet-700 tabular-nums">{{ number_format($zonaCounts['WIT'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Prioritas cek pertama</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Zona WITA</span>
                <span class="rounded-md bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700 ring-1 ring-inset ring-sky-200">UTC+8</span>
            </div>
            <div class="mt-1.5 text-2xl font-extrabold text-sky-700 tabular-nums">{{ number_format($zonaCounts['WITA'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Prioritas cek kedua</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Zona WIB</span>
                <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 ring-1 ring-inset ring-indigo-200">UTC+7</span>
            </div>
            <div class="mt-1.5 text-2xl font-extrabold text-indigo-700 tabular-nums">{{ number_format($zonaCounts['WIB'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Prioritas cek ketiga</div>
        </div>
    </div>

    {{-- Card Utama Direktori --}}
    <div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xs overflow-hidden">
        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('bioskops.index') }}"
              class="grid grid-cols-1 md:grid-cols-12 gap-3 p-5 border-b border-slate-100 bg-slate-50/50">
            <div class="md:col-span-3">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="q">Cari Bioskop / Kota</label>
                <input id="q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama bioskop, kota..."
                       class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
            </div>

            <div class="md:col-span-3">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="wilayah">Kota</label>
                <select id="wilayah" name="wilayah" placeholder="Semua Kota">
                    <option value="">Semua Kota</option>
                    @foreach($wilayahList as $w)
                        <option value="{{ $w }}" @selected($filters['wilayah'] === $w)>{{ $w }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="zona_waktu">Zona Waktu</label>
                <select id="zona_waktu" name="zona_waktu"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-800 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">Semua Zona</option>
                    <option value="WIT" @selected($filters['zona_waktu'] === 'WIT')>WIT</option>
                    <option value="WITA" @selected($filters['zona_waktu'] === 'WITA')>WITA</option>
                    <option value="WIB" @selected($filters['zona_waktu'] === 'WIB')>WIB</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="jaringan">Jaringan</label>
                <select id="jaringan" name="jaringan"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-800 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                    <option value="">Semua Jaringan</option>
                    @foreach($jaringanList as $j)
                        <option value="{{ $j }}" @selected($filters['jaringan'] === $j)>{{ $jaringanLabels[$j] ?? $j }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2 flex items-end gap-2">
                <button class="flex-1 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-4 py-2 transition">
                    Filter
                </button>
                @if(array_filter($filters))
                    <a href="{{ route('bioskops.index') }}"
                       class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold px-3 py-2.5">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <div class="px-5 py-3 text-xs text-slate-500 flex items-center justify-between border-b border-slate-100">
            <div>
                @if($bioskops->total() > 0)
                    Menampilkan <strong class="text-slate-800 tabular-nums">{{ $bioskops->firstItem() }}–{{ $bioskops->lastItem() }}</strong>
                    dari <strong class="text-slate-800 tabular-nums">{{ number_format($bioskops->total(), 0, ',', '.') }}</strong> lokasi bioskop
                @else
                    Tidak ada lokasi ditemukan.
                @endif
            </div>
            <span class="hidden sm:inline text-slate-400">Urutan prioritas: WIT → WITA → WIB</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-5 py-3">Zona</th>
                        <th class="px-5 py-3">Nama Bioskop</th>
                        <th class="px-5 py-3">Kota / Provinsi</th>
                        <th class="px-5 py-3">Jaringan</th>
                        <th class="px-5 py-3 text-right">Kapasitas Default</th>
                        <th class="px-5 py-3 text-right">Riwayat Sesi</th>
                        @if(auth()->user()->isAdmin())
                            <th class="px-5 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($bioskops as $b)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-5 py-3.5 text-slate-400 text-xs tabular-nums">{{ $bioskops->firstItem() + $loop->index }}</td>
                            <td class="px-5 py-3.5">
                                <span class="{{ $b->zona_badge_class }}">{{ $b->zona_waktu ?: 'WIB' }}</span>
                            </td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $b->nama_bioskop }}</td>
                            <td class="px-5 py-3.5">
                                <div class="text-slate-800 font-medium">{{ $b->wilayah }}</div>
                                @if($b->provinsi)
                                    <div class="text-[11px] text-slate-400">{{ $b->provinsi }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5"><span class="{{ $b->badge_class }}">{{ $b->jaringan_label }}</span></td>
                            <td class="px-5 py-3.5 text-right tabular-nums text-slate-700 font-medium">
                                {{ $b->kapasitas_default ? number_format($b->kapasitas_default, 0, ',', '.') . ' kursi' : '—' }}
                            </td>
                            <td class="px-5 py-3.5 text-right tabular-nums text-slate-500">{{ number_format($b->rekaps_count, 0, ',', '.') }}</td>
                            @if(auth()->user()->isAdmin())
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('bioskops.edit', $b) }}"
                                       class="inline-flex items-center rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3 py-1.5 transition">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('bioskops.destroy', $b) }}" class="inline"
                                          onsubmit="return confirm('Hapus bioskop ini beserta seluruh riwayat rekaps terkait?')">
                                        @csrf @method('DELETE')
                                        <button class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50/60 hover:bg-rose-100 text-rose-700 text-xs font-semibold px-3 py-1.5 ml-1 transition">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isAdmin() ? 8 : 7 }}" class="px-5 py-12 text-center text-slate-500">
                                <p class="font-semibold text-slate-700">Bioskop tidak ditemukan</p>
                                <p class="text-xs text-slate-400 mt-1">Ubah kata kunci pencarian atau reset filter untuk melihat seluruh direktori.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-slate-100">{{ $bioskops->links() }}</div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    new TomSelect('#wilayah', { allowEmptyOption: true, maxOptions: 200, placeholder: 'Semua Kota' });
</script>
@endpush
