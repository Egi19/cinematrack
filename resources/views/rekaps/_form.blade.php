@php
    $rekap = $rekap ?? null;
    $selected = $selectedBioskop ?? null;
@endphp

{{-- a. Film --}}
<div>
    <label class="block text-sm font-medium mb-1" for="film_id">1. Film</label>
    <select id="film_id" name="film_id" required class="w-full border rounded px-3 py-2">
        <option value="">-- Pilih Film --</option>
        @foreach($films as $film)
            <option value="{{ $film->id }}" @selected(old('film_id', $rekap?->film_id) == $film->id)>{{ $film->judul_film }}</option>
        @endforeach
    </select>
</div>

{{-- b. Tanggal Tayang --}}
<div>
    <label class="block text-sm font-medium mb-1" for="tanggal_tayang">2. Tanggal Tayang</label>
    <input id="tanggal_tayang" type="date" name="tanggal_tayang" required
           value="{{ old('tanggal_tayang', $rekap?->tanggal_tayang?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
           class="w-full border rounded px-3 py-2">
</div>

{{-- c. Filter Jaringan (tidak ikut disimpan, hanya mempersempit daftar bioskop) --}}
<div>
    <label class="block text-sm font-medium mb-1" for="jaringan_filter">3. Filter Jaringan</label>
    <select id="jaringan_filter" class="w-full border rounded px-3 py-2">
        <option value="">Semua Jaringan</option>
        @foreach($jaringanList as $j)
            <option value="{{ $j }}" @selected($selected?->jaringan === $j)>{{ $j }}</option>
        @endforeach
    </select>
</div>

{{-- d. Bioskop (searchable, terisi lewat AJAX sesuai jaringan) --}}
<div>
    <label class="block text-sm font-medium mb-1" for="bioskop_id">4. Bioskop</label>
    <select id="bioskop_id" name="bioskop_id" required placeholder="Ketik nama bioskop atau kota..."></select>
    <p id="bioskop_info" class="text-xs text-slate-500 mt-1">Memuat daftar bioskop...</p>
</div>

{{-- e. Nomor Studio (opsional/dinamis harian) --}}
<div>
    <label class="block text-sm font-medium mb-1" for="nomor_studio">
        5. Nomor Studio <span class="text-xs font-normal text-slate-400">(opsional)</span>
    </label>
    <input id="nomor_studio" type="text" name="nomor_studio" maxlength="50"
           placeholder="Cth: Studio 1 / Audi 4"
           value="{{ old('nomor_studio', $rekap?->nomor_studio) }}"
           class="w-full border rounded px-3 py-2">
</div>

{{-- f. Total Penonton --}}
<div>
    <label class="block text-sm font-medium mb-1" for="total_penonton">6. Total Penonton (hari itu)</label>
    <input id="total_penonton" type="number" min="0" name="total_penonton" required
           value="{{ old('total_penonton', $rekap?->total_penonton) }}"
           class="w-full border rounded px-3 py-2">
</div>

@push('head')
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.default.min.css" rel="stylesheet">
    <style>
        .ts-control { padding: .5rem .75rem; border-radius: .25rem; }
        .ts-dropdown .option { padding: .4rem .75rem; }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const AJAX_URL = @json(route('ajax.bioskops'));
            const INITIAL_ID = @json($selected ? (string) $selected->id : null); // mode edit / old input

            const jaringanEl = document.getElementById('jaringan_filter');
            const infoEl = document.getElementById('bioskop_info');

            const ts = new TomSelect('#bioskop_id', {
                valueField: 'id',
                labelField: 'nama_bioskop',
                searchField: ['nama_bioskop', 'wilayah'], // bisa cari nama bioskop ATAU kota
                maxOptions: 200,
                placeholder: 'Ketik nama bioskop atau kota...',
                render: {
                    option: (d, esc) => `
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <div>${esc(d.nama_bioskop)}</div>
                                <div class="text-xs text-slate-500">${esc(d.wilayah)}</div>
                            </div>
                            <span class="${esc(d.badge)}">${esc(d.jaringan)}</span>
                        </div>`,
                    item: (d, esc) => `<div>${esc(d.nama_bioskop)} <span class="text-slate-500">— ${esc(d.wilayah)}</span></div>`,
                    no_results: () => '<div class="no-results">Bioskop tidak ditemukan</div>',
                },
            });

            let controller = null;

            async function loadBioskops(jaringan, preferredId = null) {
                controller?.abort();               // batalkan request sebelumnya bila user ganti cepat
                controller = new AbortController();

                const current = preferredId ?? ts.getValue();
                ts.disable();
                infoEl.className = 'text-xs text-slate-500 mt-1';
                infoEl.textContent = 'Memuat daftar bioskop...';

                try {
                    const params = new URLSearchParams(jaringan ? { jaringan } : {});
                    const res = await fetch(`${AJAX_URL}?${params}`, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        signal: controller.signal,
                    });
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    const data = await res.json();

                    ts.clear(true);
                    ts.clearOptions();
                    ts.addOptions(data);

                    // pertahankan pilihan lama hanya bila masih ada di jaringan yang dipilih
                    if (current && data.some(d => String(d.id) === String(current))) {
                        ts.setValue(String(current), true);
                    }

                    ts.enable();
                    infoEl.textContent = `${data.length} bioskop tersedia` + (jaringan ? ` di jaringan ${jaringan}` : '') + '.';
                } catch (err) {
                    if (err.name === 'AbortError') return;
                    ts.enable();
                    infoEl.className = 'text-xs text-red-600 mt-1';
                    infoEl.textContent = 'Gagal memuat daftar bioskop. Muat ulang halaman dan coba lagi.';
                    console.error(err);
                }
            }

            jaringanEl.addEventListener('change', () => loadBioskops(jaringanEl.value));

            loadBioskops(jaringanEl.value, INITIAL_ID);
        });
    </script>
@endpush
