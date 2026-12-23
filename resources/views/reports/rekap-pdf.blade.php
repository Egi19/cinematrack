<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>CinemaTrack — Laporan Pemantauan Penonton Bioskop</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0F172A; }
        h1 { font-size: 17px; margin: 0 0 2px; color: #0F172A; }
        h2 { font-size: 12.5px; margin: 18px 0 6px; color: #1E293B; }
        .muted { color: #64748B; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #CBD5E1; padding: 5px 7px; }
        th { background: #F1F5F9; text-align: left; font-size: 10px; text-transform: uppercase; }
        .r { text-align: right; }
        .kpi-table td { background: #F8FAFC; text-align: center; padding: 8px; }
        .kpi-val { font-size: 14px; font-weight: bold; color: #0F172A; }
        .kpi-lbl { font-size: 9px; color: #64748B; text-transform: uppercase; }
    </style>
</head>
<body>
    <h1>CinemaTrack — Laporan Pemantauan Penonton</h1>
    <div class="muted">
        CinemaTrack Portal &middot;
        Film: <strong>{{ $selectedFilm?->judul_film ?? 'Semua Film' }}</strong> &middot;
        Periode: {{ $dari ?: 'Seluruh Tanggal' }} &middot;
        Dicetak: {{ $dicetakPada }}
    </div>

    @if(isset($kpi))
        <table class="kpi-table" style="margin-top: 12px;">
            <tr>
                <td>
                    <div class="kpi-lbl">Total Penonton</div>
                    <div class="kpi-val">{{ number_format($kpi['total_penonton'], 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="kpi-lbl">Studio Aktif</div>
                    <div class="kpi-val">{{ number_format($kpi['studio_aktif'], 0, ',', '.') }}</div>
                </td>
                <td>
                    <div class="kpi-lbl">Rata-rata Okupansi</div>
                    <div class="kpi-val">{{ number_format($kpi['avg_occupancy'], 1, ',', '.') }}%</div>
                </td>
                <td>
                    <div class="kpi-lbl">Sesi Terlewat</div>
                    <div class="kpi-val">{{ number_format($kpi['sesi_terlewat'], 0, ',', '.') }}</div>
                </td>
            </tr>
        </table>
    @endif

    <h2>Ringkasan 5 Jaringan Aplikasi</h2>
    <table>
        <tr><th>Jaringan</th><th class="r">Total Penonton</th><th class="r">Okupansi</th></tr>
        @foreach($perJaringan as $row)
            <tr>
                <td>{{ $row->label }}</td>
                <td class="r">{{ number_format($row->total, 0, ',', '.') }}</td>
                <td class="r">{{ number_format($row->occupancy ?? 0, 1, ',', '.') }}%</td>
            </tr>
        @endforeach
    </table>

    <h2>Detail Sesi Tayang</h2>
    <table>
        <tr><th>Tanggal</th><th>Film</th><th>Bioskop</th><th>Studio</th><th>Kota</th><th>Jaringan</th><th class="r">Kapasitas</th><th class="r">Penonton</th></tr>
        @foreach($detail as $d)
            <tr>
                <td>{{ $d->tanggal_tayang->format('d/m/Y') }}</td>
                <td>{{ $d->film?->judul_film ?? '-' }}</td>
                <td>{{ $d->bioskop?->nama_bioskop ?? '-' }}</td>
                <td>{{ $d->nomor_studio ?: '-' }}</td>
                <td>{{ $d->bioskop?->wilayah ?? '-' }}</td>
                <td>{{ $d->bioskop?->jaringan_label ?? '-' }}</td>
                <td class="r">{{ $d->capacity_seat ? number_format($d->capacity_seat, 0, ',', '.') : '-' }}</td>
                <td class="r">{{ number_format($d->total_penonton, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
