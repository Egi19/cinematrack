@php
    $bioskop = $bioskop ?? null;
    $jaringanLabels = $jaringanLabels ?? \App\Models\Bioskop::JARINGAN_LABELS;
    $zonaList = $zonaList ?? \App\Models\Bioskop::ZONA_WAKTU;
@endphp
<div class="space-y-4">
    <div>
        <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="nama_bioskop">Nama Bioskop</label>
        <input id="nama_bioskop" name="nama_bioskop" required value="{{ old('nama_bioskop', $bioskop?->nama_bioskop) }}"
               placeholder="Contoh: Grand Indonesia CGV"
               class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="wilayah">Kota / Wilayah</label>
            <input id="wilayah" name="wilayah" required placeholder="Contoh: JAKARTA, DENPASAR" value="{{ old('wilayah', $bioskop?->wilayah) }}"
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="provinsi">Provinsi</label>
            <input id="provinsi" name="provinsi" placeholder="Contoh: DKI Jakarta" value="{{ old('provinsi', $bioskop?->provinsi) }}"
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="zona_waktu">Zona Waktu</label>
            <select id="zona_waktu" name="zona_waktu"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                @foreach($zonaList as $tz)
                    <option value="{{ $tz }}" @selected(old('zona_waktu', $bioskop?->zona_waktu ?? 'WIB') === $tz)>{{ $tz }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="jaringan">Jaringan</label>
            <select id="jaringan" name="jaringan" required
                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                <option value="">-- Pilih Jaringan --</option>
                @foreach($jaringanList as $j)
                    <option value="{{ $j }}" @selected(old('jaringan', $bioskop?->jaringan) === $j)>{{ $jaringanLabels[$j] ?? $j }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5" for="kapasitas_default">Kapasitas Studio Default</label>
            <input id="kapasitas_default" type="number" name="kapasitas_default" min="1" max="2000"
                   placeholder="Contoh: 145"
                   value="{{ old('kapasitas_default', $bioskop?->kapasitas_default) }}"
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-900 tabular-nums focus:border-[#4F46E5] focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>
    </div>
</div>
