@php
    $film = $film ?? null;
@endphp
<div>
    <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="judul_film">Judul Film</label>
    <input id="judul_film" name="judul_film" required value="{{ old('judul_film', $film?->judul_film) }}"
           placeholder="Masukkan judul film..."
           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
</div>
