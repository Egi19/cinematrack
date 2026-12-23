@extends('layouts.app')

@section('title', 'Daftar Film')
@section('page_title', 'Daftar Film')
@section('page_subtitle', 'Kelola katalog film yang dipantau pada CinemaTrack')

@section('topbar_actions')
    <a href="{{ route('films.create') }}"
       class="inline-flex items-center gap-2 rounded-xl bg-[#4F46E5] hover:bg-indigo-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm shadow-indigo-600/25 transition">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        <span>Tambah Film</span>
    </a>
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-[#E2E8F0] shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-6 py-3.5 w-14">#</th>
                    <th class="px-6 py-3.5">Judul Film</th>
                    <th class="px-6 py-3.5 text-right">Lokasi Terdaftar</th>
                    <th class="px-6 py-3.5 text-right">Catatan Sesi</th>
                    <th class="px-6 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($films as $film)
                    <tr class="hover:bg-slate-50/70 transition">
                        <td class="px-6 py-4 text-slate-400 tabular-nums">{{ $films->firstItem() + $loop->index }}</td>
                        <td class="px-6 py-4 font-bold text-slate-900">{{ $film->judul_film }}</td>
                        <td class="px-6 py-4 text-right font-semibold text-indigo-700 tabular-nums">
                            {{ number_format($film->bioskops_count, 0, ',', '.') }} Lokasi
                        </td>
                        <td class="px-6 py-4 text-right text-slate-600 tabular-nums">
                            {{ number_format($film->rekaps_count, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <a href="{{ route('films.edit', $film) }}"
                               class="inline-flex items-center rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold px-3 py-1.5">
                                Edit
                            </a>
                            <form method="POST" action="{{ route('films.destroy', $film) }}" class="inline"
                                  onsubmit="return confirm('Hapus film ini beserta seluruh riwayat rekapnya?')">
                                @csrf @method('DELETE')
                                <button class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50/60 hover:bg-rose-100 text-rose-700 text-xs font-semibold px-3 py-1.5 ml-1">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-slate-400">Belum ada film terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-slate-100">{{ $films->links() }}</div>
</div>
@endsection
