<?php

namespace App\Http\Controllers;

use App\Models\Bioskop;
use App\Models\Film;
use App\Models\Rekap;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $films = Film::withCount('bioskops')->orderBy('judul_film')->get();
        $selectedFilm = $request->filled('film_id')
            ? $films->firstWhere('id', (int) $request->input('film_id'))
            : null;

        $selectedJaringan = (string) $request->input('jaringan', '');
        if (! in_array($selectedJaringan, Bioskop::JARINGAN, true)) {
            $selectedJaringan = '';
        }

        // Resolusi filter Tanggal Tayang / Rentang Tanggal (mendukung ?tanggal=, ?dari=&sampai=, ?range=7d|14d|all)
        [$dari, $sampai, $allDates, $activeRange] = $this->resolveDateFilters($request, $selectedFilm);

        $totalBioskopTerdaftar = $selectedFilm
            ? $selectedFilm->bioskops_count
            : Bioskop::count();

        $analytics = $this->buildExecutiveAnalytics($selectedFilm, $dari, $sampai, $selectedJaringan, $allDates);

        return view('dashboard', $analytics + [
            'films' => $films,
            'selectedFilm' => $selectedFilm,
            'selectedJaringan' => $selectedJaringan,
            'tanggal' => ($dari && $dari === $sampai) ? $dari : $sampai,
            'dari' => $dari,
            'sampai' => $sampai,
            'allDates' => $allDates,
            'activeRange' => $activeRange,
            'jaringanUtama' => Bioskop::JARINGAN_UTAMA,
            'jaringanLabels' => Bioskop::JARINGAN_LABELS,
            'totalFilm' => $films->count(),
            'totalBioskopTerdaftar' => $totalBioskopTerdaftar,
        ]);
    }

    public function exportPdf(Request $request)
    {
        $selectedFilm = $request->filled('film_id')
            ? Film::withCount('bioskops')->find((int) $request->input('film_id'))
            : null;

        $selectedJaringan = (string) $request->input('jaringan', '');
        if (! in_array($selectedJaringan, Bioskop::JARINGAN, true)) {
            $selectedJaringan = '';
        }

        [$dari, $sampai, $allDates] = $this->resolveDateFilters($request, $selectedFilm);

        $analytics = $this->buildExecutiveAnalytics($selectedFilm, $dari, $sampai, $selectedJaringan, $allDates);

        $detail = $this->filteredRekaps($selectedFilm, $dari, $sampai, $selectedJaringan, $allDates)
            ->with(['film', 'bioskop'])
            ->orderBy('tanggal_tayang')
            ->get();

        $data = [
            'selectedFilm' => $selectedFilm,
            'totalBioskop' => $selectedFilm ? $selectedFilm->bioskops_count : Bioskop::count(),
            'totalPenonton' => $analytics['kpi']['total_penonton'],
            'kpi' => $analytics['kpi'],
            'topWilayah' => $analytics['topWilayah'],
            'perJaringan' => $analytics['networkSummary']->map(fn ($n) => (object) [
                'label' => $n['label'],
                'total' => $n['total_tiket'],
                'occupancy' => $n['occupancy_pct'],
            ]),
            'topFilm' => $analytics['topFilm'],
            'detail' => $detail,
            'dari' => $allDates ? null : $dari,
            'sampai' => $allDates ? null : $sampai,
            'dicetakPada' => now()->translatedFormat('d F Y H:i'),
        ];

        return Pdf::loadView('reports.rekap-pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download('cinematrack-laporan-'.now()->format('Ymd-His').'.pdf');
    }

    /**
     * Resolusi filter tanggal global:
     * - Mendukung quick range (?range=7d | 14d | all)
     * - Mendukung rentang tanggal (?dari=...&sampai=...)
     * - Mendukung single tanggal (?tanggal=...) untuk kompatibilitas link Live Tracking & Arsip
     * - Default: tanggal hari ini (atau tanggal data terbaru bila hari ini belum ada data)
     */
    private function resolveDateFilters(Request $request, ?Film $selectedFilm): array
    {
        $range = (string) $request->input('range', '');
        $allDates = $request->boolean('all_dates') || $range === 'all';

        if ($allDates) {
            return [null, null, true, 'all'];
        }

        $latestDate = Rekap::query()
            ->where('is_dropped', false)
            ->when($selectedFilm, fn ($q) => $q->where('film_id', $selectedFilm->id))
            ->orderByDesc('tanggal_tayang')
            ->value(DB::raw('DATE(tanggal_tayang)'));

        $anchorDate = $latestDate ?: now()->toDateString();

        if ($range === '7d') {
            $end = Carbon::parse($anchorDate);
            $start = $end->copy()->subDays(6);

            return [$start->toDateString(), $end->toDateString(), false, '7d'];
        }

        if ($range === '14d') {
            $end = Carbon::parse($anchorDate);
            $start = $end->copy()->subDays(13);

            return [$start->toDateString(), $end->toDateString(), false, '14d'];
        }

        $dari = $request->input('dari');
        $sampai = $request->input('sampai');
        $singleTanggal = $request->input('tanggal');

        if (! empty($dari) || ! empty($sampai)) {
            $startStr = $dari ?: $sampai;
            $endStr = $sampai ?: $dari;
            if ($startStr > $endStr) {
                [$startStr, $endStr] = [$endStr, $startStr];
            }

            return [$startStr, $endStr, false, 'custom'];
        }

        if (! empty($singleTanggal)) {
            return [$singleTanggal, $singleTanggal, false, 'day'];
        }

        // Default awal: cek apakah hari ini ada data; jika tidak, tampilkan tanggal tayang terakhir yang memiliki data
        $today = now()->toDateString();
        $hasToday = Rekap::query()
            ->where('is_dropped', false)
            ->when($selectedFilm, fn ($q) => $q->where('film_id', $selectedFilm->id))
            ->whereDate('tanggal_tayang', $today)
            ->exists();

        $defaultDay = $hasToday ? $today : $anchorDate;

        return [$defaultDay, $defaultDay, false, 'day'];
    }

    /**
     * Menghitung seluruh metrik KPI dan dataset untuk 5 Diagram Analitik Eksekutif secara efisien.
     */
    private function buildExecutiveAnalytics(
        ?Film $selectedFilm,
        ?string $dari,
        ?string $sampai,
        string $selectedJaringan,
        bool $allDates
    ): array {
        // 1. Dataset periode terpilih (untuk KPI, Diagram 2 Top 20, Diagram 4 Boost, Diagram 5 5-Jaringan, Tren Show 1-5)
        $rows = $this->filteredRekaps($selectedFilm, $dari, $sampai, $selectedJaringan, $allDates)
            ->with('bioskop')
            ->get()
            ->filter(fn (Rekap $r) => $r->bioskop !== null);

        $totalPenonton = 0;
        $totalMaxCap = 0;
        $totalStudioAktif = $rows->count();
        $uniqueLocations = $rows->pluck('bioskop_id')->unique()->count();
        $totalMissed = 0;
        $showTotals = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

        // Bucket 5 jaringan utama (selalu lengkap 5 jaringan meski bernilai 0)
        $networkBuckets = [];
        foreach (Bioskop::JARINGAN_UTAMA as $net) {
            $networkBuckets[$net] = [
                'key' => $net,
                'label' => Bioskop::labelFor($net),
                'studios' => 0,
                'total_tiket' => 0,
                'capacity_seat' => 0,
                'max_cap' => 0,
                'total_show' => 0,
                'missed' => 0,
            ];
        }

        // Agregasi per bioskop untuk Diagram 2 (Top 20 Terlaris) & Diagram 4 (Evaluasi Boost < 25%)
        $bioskopAgg = [];
        $wilayahTotals = [];

        foreach ($rows as $rekap) {
            $b = $rekap->bioskop;
            $tiket = (int) $rekap->total_penonton;
            $capSeat = (int) ($rekap->capacity_seat ?? 0);
            $effectiveShows = $this->effectiveShowCount($rekap);
            $maxCap = $capSeat > 0 ? $capSeat * max(1, $effectiveShows) : 0;
            $missed = $rekap->missed_count;

            $totalPenonton += $tiket;
            $totalMaxCap += $maxCap;
            $totalMissed += $missed;

            for ($i = 1; $i <= 5; $i++) {
                if (! $rekap->{"missed_{$i}"} && $rekap->{"show_{$i}"} !== null) {
                    $showTotals[$i] += (int) $rekap->{"show_{$i}"};
                }
            }

            // Agregasi per jaringan (Diagram 5 & Kartu Ringkasan)
            $net = $b->jaringan;
            if (isset($networkBuckets[$net])) {
                $networkBuckets[$net]['studios']++;
                $networkBuckets[$net]['total_tiket'] += $tiket;
                $networkBuckets[$net]['capacity_seat'] += $capSeat;
                $networkBuckets[$net]['max_cap'] += $maxCap;
                $networkBuckets[$net]['total_show'] += $effectiveShows;
                $networkBuckets[$net]['missed'] += $missed;
            }

            // Agregasi per bioskop (menggabungkan multi-studio & rentang hari untuk bioskop yang sama)
            $bid = $b->id;
            if (! isset($bioskopAgg[$bid])) {
                $bioskopAgg[$bid] = [
                    'bioskop_id' => $bid,
                    'nama_bioskop' => $b->nama_bioskop,
                    'wilayah' => $b->wilayah,
                    'jaringan' => $b->jaringan,
                    'jaringan_label' => Bioskop::labelFor($b->jaringan),
                    'short_net' => $this->shortNetworkCode($b->jaringan),
                    'total_ticket' => 0,
                    'total_show' => 0,
                    'max_capacity' => 0,
                    'studios' => 0,
                ];
            }
            $bioskopAgg[$bid]['total_ticket'] += $tiket;
            $bioskopAgg[$bid]['total_show'] += $effectiveShows;
            $bioskopAgg[$bid]['max_capacity'] += $maxCap;
            $bioskopAgg[$bid]['studios']++;

            $city = $b->wilayah;
            $wilayahTotals[$city] = ($wilayahTotals[$city] ?? 0) + $tiket;
        }

        $avgOccupancy = $totalMaxCap > 0 ? round(($totalPenonton / $totalMaxCap) * 100, 1) : 0.0;

        // Format ringkasan 5 jaringan (Diagram 5 + Kartu Pencapaian Target Okupansi)
        $networkSummary = collect($networkBuckets)->map(function (array $item) {
            $occ = $item['max_cap'] > 0 ? round(($item['total_tiket'] / $item['max_cap']) * 100, 1) : 0.0;
            $targetTier = $occ >= 100
                ? '100%'
                : ($occ >= 50 ? '50%' : ($occ >= 25 ? '25%' : ($occ >= 10 ? '10%' : '< 10%')));

            return $item + [
                'occupancy_pct' => $occ,
                'target_tier' => $targetTier,
                'target_10' => (int) round($item['max_cap'] * 0.10),
                'target_25' => (int) round($item['max_cap'] * 0.25),
                'target_50' => (int) round($item['max_cap'] * 0.50),
                'target_100' => (int) round($item['max_cap'] * 1.00),
            ];
        })->values();

        // Format per bioskop dengan occupancy_pct
        $bioskopMetrics = collect($bioskopAgg)->map(function (array $item) {
            $occ = $item['max_capacity'] > 0
                ? round(($item['total_ticket'] / $item['max_capacity']) * 100, 1)
                : 0.0;

            return $item + [
                'occupancy_pct' => $occ,
                'label' => "{$item['nama_bioskop']} • {$item['wilayah']} ({$item['short_net']})",
            ];
        });

        // DIAGRAM 2: Top 20 Bioskop Terlaris (urut dari tertinggi ke terendah)
        $top20Bioskops = $bioskopMetrics
            ->sortByDesc('total_ticket')
            ->take(20)
            ->values();

        // DIAGRAM 4: Evaluasi Bioskop yang Perlu Di-Boost (okupansi < 25%, urut terendah ke tertinggi, 15 prioritas teratas)
        $boostCandidatesAll = $bioskopMetrics
            ->filter(fn (array $b) => $b['max_capacity'] > 0 && $b['occupancy_pct'] < 25.0)
            ->sortBy([
                ['occupancy_pct', 'asc'],
                ['max_capacity', 'desc'],
            ])
            ->values();

        $boostHighCount = $boostCandidatesAll->filter(fn ($b) => $b['occupancy_pct'] < 10.0)->count();
        $boostMediumCount = $boostCandidatesAll->filter(fn ($b) => $b['occupancy_pct'] >= 10.0 && $b['occupancy_pct'] < 25.0)->count();

        $boostBioskops = $boostCandidatesAll->take(15)->map(function (array $item) {
            $priority = $item['occupancy_pct'] < 10.0 ? 'high' : 'medium';

            return $item + [
                'priority' => $priority,
                'priority_label' => $priority === 'high' ? 'Prioritas Boost Tinggi (< 10%)' : 'Perlu Evaluasi / Boost (10% – 24%)',
            ];
        })->values();

        // DIAGRAM 1 & DIAGRAM 3: Seri Harian Kronologis (mengikuti filter film & jaringan, bisa di-slice 7d / 14d / all di UI)
        $dailySeries = $this->buildDailySeries($selectedFilm, $selectedJaringan);

        // Tren Show 1 s/d Show 5
        $cumulativeShow = 0;
        $showTrend = [];
        for ($i = 1; $i <= 5; $i++) {
            $cumulativeShow += $showTotals[$i];
            $showTrend[] = [
                'label' => "Show {$i}",
                'per_show' => $showTotals[$i],
                'cumulative' => $cumulativeShow,
            ];
        }

        arsort($wilayahTotals);
        $topWilayah = collect(array_slice($wilayahTotals, 0, 5, true))
            ->map(fn ($total, $label) => (object) ['label' => $label, 'total' => $total])
            ->values();

        $topFilm = Film::query()
            ->withCount('bioskops')
            ->leftJoin('rekaps', function ($join) use ($dari, $sampai, $allDates) {
                $join->on('films.id', '=', 'rekaps.film_id')
                    ->where('rekaps.is_dropped', false);
                if (! $allDates && ! empty($dari)) {
                    $join->whereDate('rekaps.tanggal_tayang', '>=', $dari);
                }
                if (! $allDates && ! empty($sampai)) {
                    $join->whereDate('rekaps.tanggal_tayang', '<=', $sampai);
                }
            })
            ->when($selectedFilm, fn ($q) => $q->where('films.id', $selectedFilm->id))
            ->select('films.id', 'films.judul_film as label', DB::raw('COALESCE(SUM(rekaps.total_penonton), 0) as total'))
            ->groupBy('films.id', 'films.judul_film')
            ->orderByDesc('total')
            ->get();

        return [
            'kpi' => [
                'total_penonton' => $totalPenonton,
                'total_max_cap' => $totalMaxCap,
                'studio_aktif' => $totalStudioAktif,
                'lokasi_aktif' => $uniqueLocations,
                'avg_occupancy' => $avgOccupancy,
                'sesi_terlewat' => $totalMissed,
            ],
            'dailySeries' => $dailySeries,
            'top20Bioskops' => $top20Bioskops,
            'boostBioskops' => $boostBioskops,
            'boostSummary' => [
                'total' => $boostCandidatesAll->count(),
                'high' => $boostHighCount,
                'medium' => $boostMediumCount,
            ],
            'networkSummary' => $networkSummary,
            'showTrend' => $showTrend,
            'topWilayah' => $topWilayah,
            'topFilm' => $topFilm,
        ];
    }

    /**
     * Agregasi seri harian kronologis untuk Diagram 1 (Tiket Harian + Akumulasi) & Diagram 3 (Kapasitas & Show Harian).
     * Satu query SQL agregasi yang sangat cepat.
     */
    private function buildDailySeries(?Film $selectedFilm, string $selectedJaringan): array
    {
        $trackedExpr = '('
            .'CASE WHEN (rekaps.missed_1 = 0 AND (rekaps.show_1 IS NOT NULL OR rekaps.avail_1 IS NOT NULL)) THEN 1 ELSE 0 END + '
            .'CASE WHEN (rekaps.missed_2 = 0 AND (rekaps.show_2 IS NOT NULL OR rekaps.avail_2 IS NOT NULL)) THEN 1 ELSE 0 END + '
            .'CASE WHEN (rekaps.missed_3 = 0 AND (rekaps.show_3 IS NOT NULL OR rekaps.avail_3 IS NOT NULL)) THEN 1 ELSE 0 END + '
            .'CASE WHEN (rekaps.missed_4 = 0 AND (rekaps.show_4 IS NOT NULL OR rekaps.avail_4 IS NOT NULL)) THEN 1 ELSE 0 END + '
            .'CASE WHEN (rekaps.missed_5 = 0 AND (rekaps.show_5 IS NOT NULL OR rekaps.avail_5 IS NOT NULL)) THEN 1 ELSE 0 END'
            .')';

        $effectiveShowExpr = "CASE WHEN COALESCE(rekaps.total_show, 0) > 0 THEN rekaps.total_show WHEN {$trackedExpr} > 0 THEN {$trackedExpr} ELSE 0 END";
        $capMultiplierExpr = "CASE WHEN COALESCE(rekaps.total_show, 0) > 0 THEN rekaps.total_show WHEN {$trackedExpr} > 0 THEN {$trackedExpr} ELSE 1 END";

        $rows = DB::table('rekaps')
            ->where('rekaps.is_dropped', false)
            ->when($selectedFilm, fn ($q) => $q->where('rekaps.film_id', $selectedFilm->id))
            ->when($selectedJaringan !== '', function ($q) use ($selectedJaringan) {
                $q->join('bioskops', 'bioskops.id', '=', 'rekaps.bioskop_id')
                    ->where('bioskops.jaringan', $selectedJaringan);
            })
            ->select(
                DB::raw('DATE(rekaps.tanggal_tayang) as tanggal'),
                DB::raw('SUM(rekaps.total_penonton) as total_ticket'),
                DB::raw("SUM({$effectiveShowExpr}) as total_show"),
                DB::raw("SUM(COALESCE(rekaps.capacity_seat, 0) * ({$capMultiplierExpr})) as sum_max_capacity"),
                DB::raw('COUNT(rekaps.id) as studio_aktif')
            )
            ->groupBy(DB::raw('DATE(rekaps.tanggal_tayang)'))
            ->orderBy('tanggal')
            ->get();

        $cumulative = 0;
        $series = [];

        foreach ($rows as $row) {
            $ticket = (int) $row->total_ticket;
            $maxCap = (int) $row->sum_max_capacity;
            $totalShow = (int) $row->total_show;
            $cumulative += $ticket;
            $dateObj = Carbon::parse($row->tanggal);

            $series[] = [
                'date' => $row->tanggal,
                'label' => $dateObj->translatedFormat('d M'),
                'full_date' => $dateObj->translatedFormat('d F Y'),
                'total_ticket' => $ticket,
                'cumulative_ticket' => $cumulative,
                'max_capacity' => $maxCap,
                'total_show' => $totalShow,
                'occupancy_pct' => $maxCap > 0 ? round(($ticket / $maxCap) * 100, 1) : 0.0,
                'studio_aktif' => (int) $row->studio_aktif,
            ];
        }

        return $series;
    }

    private function effectiveShowCount(Rekap $rekap): int
    {
        if ($rekap->total_show && $rekap->total_show > 0) {
            return (int) $rekap->total_show;
        }

        return $rekap->tracked_show_count;
    }

    private function shortNetworkCode(string $jaringan): string
    {
        return match ($jaringan) {
            'XXI' => 'XXI',
            'CGV' => 'CGV',
            'Cinepolis' => 'Cinépolis',
            'Platinum Cineplex' => 'Platinum',
            'Sams Studio' => "Sam's",
            default => $jaringan,
        };
    }

    private function filteredRekaps(
        ?Film $selectedFilm,
        ?string $dari,
        ?string $sampai,
        string $selectedJaringan,
        bool $allDates
    ) {
        return Rekap::query()
            ->where('rekaps.is_dropped', false)
            ->when($selectedFilm, fn ($q) => $q->where('rekaps.film_id', $selectedFilm->id))
            ->when(! $allDates && ! empty($dari), fn ($q) => $q->whereDate('rekaps.tanggal_tayang', '>=', $dari))
            ->when(! $allDates && ! empty($sampai), fn ($q) => $q->whereDate('rekaps.tanggal_tayang', '<=', $sampai))
            ->when($selectedJaringan !== '', function ($q) use ($selectedJaringan) {
                $q->whereHas('bioskop', fn ($bq) => $bq->where('jaringan', $selectedJaringan));
            });
    }
}
