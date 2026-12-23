<?php

namespace App\Http\Controllers;

use App\Models\Bioskop;
use App\Models\Film;
use App\Models\Rekap;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RekapController extends Controller
{
    /**
     * 5 Jaringan aplikasi utama untuk Live Tracking & Dashboard Eksekutif.
     */
    public const JARINGAN_UTAMA = Bioskop::JARINGAN_UTAMA;

    /**
     * Label tampilan jaringan modern.
     */
    public const JARINGAN_LABELS = Bioskop::JARINGAN_LABELS;

    /**
     * Halaman 4: Arsip & Salin Jadwal.
     * Menampilkan ringkasan arsip harian (dengan tombol cepat Salin Jadwal ke tanggal berikutnya)
     * serta tabel riwayat detail seluruh rekap yang tersimpan.
     */
    public function index(Request $request): View
    {
        $films = Film::orderBy('judul_film')->get();
        $selectedFilmId = $request->filled('film_id') ? (int) $request->input('film_id') : null;
        $tanggal = $request->input('tanggal');
        $jaringan = $request->input('jaringan');
        $q = trim((string) $request->input('q', ''));

        // Ringkasan arsip per (tanggal_tayang, film_id) untuk fitur Salin Jadwal cepat
        $dailySummaries = Rekap::query()
            ->join('films', 'films.id', '=', 'rekaps.film_id')
            ->where('rekaps.is_dropped', false)
            ->when($selectedFilmId, fn ($query) => $query->where('rekaps.film_id', $selectedFilmId))
            ->when($tanggal, fn ($query) => $query->whereDate('rekaps.tanggal_tayang', $tanggal))
            ->select(
                'rekaps.film_id',
                'films.judul_film',
                DB::raw('DATE(rekaps.tanggal_tayang) as tanggal_str'),
                DB::raw('COUNT(rekaps.id) as studio_aktif'),
                DB::raw('SUM(rekaps.total_penonton) as total_tiket'),
                DB::raw('SUM(COALESCE(rekaps.capacity_seat, 0) * CASE WHEN COALESCE(rekaps.total_show, 0) > 0 THEN rekaps.total_show ELSE 1 END) as total_max_cap'),
                DB::raw('SUM(CASE WHEN rekaps.missed_1 = 1 THEN 1 ELSE 0 END + CASE WHEN rekaps.missed_2 = 1 THEN 1 ELSE 0 END + CASE WHEN rekaps.missed_3 = 1 THEN 1 ELSE 0 END + CASE WHEN rekaps.missed_4 = 1 THEN 1 ELSE 0 END + CASE WHEN rekaps.missed_5 = 1 THEN 1 ELSE 0 END) as total_missed')
            )
            ->groupBy('rekaps.film_id', 'films.judul_film', DB::raw('DATE(rekaps.tanggal_tayang)'))
            ->orderByDesc('tanggal_str')
            ->orderBy('films.judul_film')
            ->limit(12)
            ->get();

        // Daftar detail riwayat rekap
        $rekaps = Rekap::with(['film', 'bioskop'])
            ->where('is_dropped', false)
            ->when($selectedFilmId, fn ($query) => $query->where('film_id', $selectedFilmId))
            ->when($tanggal, fn ($query) => $query->whereDate('tanggal_tayang', $tanggal))
            ->when($jaringan && in_array($jaringan, Bioskop::JARINGAN, true), function ($query) use ($jaringan) {
                $query->whereHas('bioskop', fn ($bq) => $bq->where('jaringan', $jaringan));
            })
            ->when($q !== '', function ($query) use ($q) {
                $like = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);
                $query->whereHas('bioskop', function ($bq) use ($like) {
                    $bq->where('nama_bioskop', 'like', "%{$like}%")
                        ->orWhere('wilayah', 'like', "%{$like}%");
                });
            })
            ->latest('tanggal_tayang')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('rekaps.index', [
            'films' => $films,
            'dailySummaries' => $dailySummaries,
            'rekaps' => $rekaps,
            'jaringanList' => Bioskop::JARINGAN,
            'jaringanLabels' => Bioskop::JARINGAN_LABELS,
            'filters' => [
                'film_id' => $selectedFilmId,
                'tanggal' => $tanggal,
                'jaringan' => $jaringan,
                'q' => $q,
            ],
        ]);
    }

    /**
     * Halaman 2: Live Tracking Harian (Card-List Hybrid + Slide-over Input Drawer).
     * Secara default hanya menampilkan lokasi/studio yang aktif menayangkan film pada tanggal dipilih,
     * diurutkan otomatis berdasarkan zona waktu WIT -> WITA -> WIB.
     */
    public function create(Request $request): View
    {
        $films = Film::withCount('bioskops')->orderBy('judul_film')->get();

        // Film aktif (default: film pertama jika tidak ada parameter)
        $defaultFilm = $films->first();
        $selectedFilmId = (int) $request->query('film_id', $defaultFilm?->id);
        $selectedFilm = $films->firstWhere('id', $selectedFilmId) ?? $defaultFilm;
        $selectedFilmId = $selectedFilm?->id ?? 0;

        $tanggalTayang = $request->query('tanggal_tayang', now()->toDateString());
        $nextDate = Carbon::parse($tanggalTayang)->addDay()->toDateString();

        // Ambil hanya lokasi/studio aktif pada film & tanggal yang dipilih (is_dropped = false)
        $activeRekaps = collect();
        if ($selectedFilmId && $tanggalTayang) {
            $activeRekaps = Rekap::with('bioskop')
                ->where('film_id', $selectedFilmId)
                ->whereDate('tanggal_tayang', $tanggalTayang)
                ->where('is_dropped', false)
                ->get()
                ->filter(fn (Rekap $r) => $r->bioskop !== null)
                ->sort(function (Rekap $a, Rekap $b) {
                    $tzA = Bioskop::zonaPriority($a->bioskop->zona_waktu);
                    $tzB = Bioskop::zonaPriority($b->bioskop->zona_waktu);
                    if ($tzA !== $tzB) {
                        return $tzA <=> $tzB;
                    }
                    $cityCmp = strcasecmp((string) $a->bioskop->wilayah, (string) $b->bioskop->wilayah);
                    if ($cityCmp !== 0) {
                        return $cityCmp;
                    }
                    $nameCmp = strcasecmp((string) $a->bioskop->nama_bioskop, (string) $b->bioskop->nama_bioskop);
                    if ($nameCmp !== 0) {
                        return $nameCmp;
                    }

                    return $a->id <=> $b->id;
                })
                ->values();
        }

        // Serialisasi kartu aktif untuk JS reaktif (filter WIT/WITA/WIB, jaringan, search, slide-over drawer)
        $activeCards = $activeRekaps->map(fn (Rekap $r) => $this->serializeRekapCard($r))->values();

        // Tanggal terbaru lainnya yang memiliki jadwal aktif untuk film ini (untuk tombol "Salin dari Tanggal Terakhir")
        $latestSourceDate = null;
        if ($selectedFilmId) {
            $latestSourceDate = Rekap::query()
                ->where('film_id', $selectedFilmId)
                ->where('is_dropped', false)
                ->whereDate('tanggal_tayang', '!=', $tanggalTayang)
                ->orderByDesc('tanggal_tayang')
                ->value(DB::raw('DATE(tanggal_tayang)'));
        }

        // Daftar direktori bioskop untuk searchable dropdown "+ Tambah Lokasi Tayang"
        $directoryBioskops = Bioskop::query()
            ->orderBy('nama_bioskop')
            ->get(['id', 'nama_bioskop', 'wilayah', 'provinsi', 'zona_waktu', 'jaringan', 'kapasitas_default'])
            ->map(fn (Bioskop $b) => [
                'id' => $b->id,
                'nama_bioskop' => $b->nama_bioskop,
                'wilayah' => $b->wilayah,
                'provinsi' => $b->provinsi ?? '',
                'zona_waktu' => $b->zona_waktu ?: 'WIB',
                'jaringan' => $b->jaringan,
                'jaringan_label' => Bioskop::labelFor($b->jaringan),
                'kapasitas_default' => $b->kapasitas_default,
            ])
            ->values();

        return view('rekaps.create', [
            'films' => $films,
            'selectedFilm' => $selectedFilm,
            'selectedFilmId' => $selectedFilmId,
            'tanggalTayang' => $tanggalTayang,
            'nextDate' => $nextDate,
            'latestSourceDate' => $latestSourceDate,
            'activeCards' => $activeCards,
            'directoryBioskops' => $directoryBioskops,
            'jaringanUtama' => self::JARINGAN_UTAMA,
            'jaringanLabels' => self::JARINGAN_LABELS,
            'allJaringanList' => Bioskop::JARINGAN,
        ]);
    }

    /**
     * Endpoint AJAX untuk menambah Lokasi Tayang baru atau Studio tambahan (+ Studio) pada tanggal aktif.
     * Mencegah duplikasi kombinasi Film + Tanggal + Bioskop + Nomor Studio yang sama persis.
     */
    public function ajaxAddLocation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'film_id' => ['required', 'integer', 'exists:films,id'],
            'bioskop_id' => ['required', 'integer', 'exists:bioskops,id'],
            'tanggal_tayang' => ['required', 'date'],
            'nomor_studio' => ['required', 'string', 'max:50'],
            'capacity_seat' => ['required', 'integer', 'min:1', 'max:2000'],
        ], [
            'bioskop_id.required' => 'Pilih bioskop dari Direktori Bioskop terlebih dahulu.',
            'nomor_studio.required' => 'Nomor studio wajib diisi.',
            'capacity_seat.required' => 'Kapasitas kursi wajib diisi.',
            'capacity_seat.integer' => 'Kapasitas kursi harus berupa angka bulat.',
            'capacity_seat.min' => 'Kapasitas kursi harus lebih dari 0.',
        ]);

        $film = Film::findOrFail($validated['film_id']);
        $bioskop = Bioskop::findOrFail($validated['bioskop_id']);
        $nomorStudio = trim($validated['nomor_studio']);

        // Cegah duplikasi kombinasi Film + Tanggal + Bioskop + Nomor Studio (case-insensitive)
        $duplicateExists = Rekap::query()
            ->where('film_id', $film->id)
            ->where('bioskop_id', $bioskop->id)
            ->whereDate('tanggal_tayang', $validated['tanggal_tayang'])
            ->where('is_dropped', false)
            ->whereRaw('LOWER(TRIM(COALESCE(nomor_studio, ""))) = ?', [mb_strtolower($nomorStudio)])
            ->exists();

        if ($duplicateExists) {
            return response()->json([
                'message' => "Studio \"{$nomorStudio}\" di {$bioskop->nama_bioskop} sudah terdaftar pada tanggal ini. Gunakan nomor studio lain (misal: Studio 2).",
                'errors' => [
                    'nomor_studio' => ["Studio \"{$nomorStudio}\" di {$bioskop->nama_bioskop} sudah ada pada tanggal ini."],
                ],
            ], 422);
        }

        // Pastikan bioskop terhubung ke film ini pada pivot film_bioskop
        $film->bioskops()->syncWithoutDetaching([$bioskop->id]);

        // Jika kapasitas default di master bioskop belum terisi, simpan kapasitas pertama ini sebagai default
        if (! $bioskop->kapasitas_default) {
            $bioskop->update(['kapasitas_default' => (int) $validated['capacity_seat']]);
        }

        // Hapus penanda is_dropped jika sebelumnya sempat dihapus pada tanggal ini
        Rekap::query()
            ->where('film_id', $film->id)
            ->where('bioskop_id', $bioskop->id)
            ->whereDate('tanggal_tayang', $validated['tanggal_tayang'])
            ->where('is_dropped', true)
            ->delete();

        $rekap = Rekap::create([
            'film_id' => $film->id,
            'bioskop_id' => $bioskop->id,
            'tanggal_tayang' => $validated['tanggal_tayang'],
            'nomor_studio' => $nomorStudio,
            'capacity_seat' => (int) $validated['capacity_seat'],
            'total_show' => null,
            'avail_1' => null,
            'avail_2' => null,
            'avail_3' => null,
            'avail_4' => null,
            'avail_5' => null,
            'missed_1' => false,
            'missed_2' => false,
            'missed_3' => false,
            'missed_4' => false,
            'missed_5' => false,
            'show_1' => null,
            'show_2' => null,
            'show_3' => null,
            'show_4' => null,
            'show_5' => null,
            'total_penonton' => 0,
            'is_dropped' => false,
        ]);

        $rekap->load('bioskop');

        return response()->json([
            'status' => 'created',
            'message' => 'Lokasi tayang berhasil ditambahkan.',
            'card' => $this->serializeRekapCard($rekap),
        ]);
    }

    /**
     * Tambahkan satu atau banyak bioskop dari Master Data ke Film tertentu.
     */
    public function attachBioskops(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'film_id' => ['required', 'exists:films,id'],
            'bioskop_ids' => ['required', 'array', 'min:1'],
            'bioskop_ids.*' => ['integer', 'exists:bioskops,id'],
            'tanggal_tayang' => ['nullable', 'date'],
        ]);

        $film = Film::findOrFail($validated['film_id']);
        $film->bioskops()->syncWithoutDetaching($validated['bioskop_ids']);

        $jumlah = count($validated['bioskop_ids']);

        return redirect()->route('rekaps.create', array_filter([
            'film_id' => $film->id,
            'tanggal_tayang' => $validated['tanggal_tayang'] ?? now()->toDateString(),
        ]))->with('success', "{$jumlah} bioskop berhasil dihubungkan ke film \"{$film->judul_film}\".");
    }

    /**
     * Buat bioskop baru (jika belum ada di Master Data) sekaligus hubungkan ke Film aktif.
     */
    public function storeAndAttachBioskop(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'film_id' => ['required', 'exists:films,id'],
            'nama_bioskop' => ['required', 'string', 'max:255'],
            'wilayah' => ['required', 'string', 'max:100'],
            'provinsi' => ['nullable', 'string', 'max:100'],
            'zona_waktu' => ['nullable', Rule::in(Bioskop::ZONA_WAKTU)],
            'jaringan' => ['required', Rule::in(Bioskop::JARINGAN)],
            'kapasitas_default' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'tanggal_tayang' => ['nullable', 'date'],
        ]);

        $film = Film::findOrFail($validated['film_id']);
        $zonaWaktu = $validated['zona_waktu'] ?? Bioskop::inferZonaWaktu($validated['provinsi'] ?? null, $validated['wilayah']);

        $bioskop = Bioskop::firstOrCreate(
            [
                'nama_bioskop' => trim($validated['nama_bioskop']),
                'wilayah' => trim($validated['wilayah']),
                'jaringan' => $validated['jaringan'],
            ],
            [
                'provinsi' => ! empty($validated['provinsi']) ? trim($validated['provinsi']) : null,
                'zona_waktu' => $zonaWaktu,
                'kapasitas_default' => $validated['kapasitas_default'] ?? null,
            ]
        );

        $film->bioskops()->syncWithoutDetaching([$bioskop->id]);

        return redirect()->route('rekaps.create', array_filter([
            'film_id' => $film->id,
            'tanggal_tayang' => $validated['tanggal_tayang'] ?? now()->toDateString(),
        ]))->with('success', "Bioskop \"{$bioskop->nama_bioskop}\" ({$bioskop->wilayah}) berhasil ditambahkan.");
    }

    /**
     * Lepaskan bioskop dari daftar tayang Film tertentu (tanpa menghapus dari Master Data).
     */
    public function detachBioskop(Request $request, Film $film, Bioskop $bioskop): RedirectResponse
    {
        $film->bioskops()->detach($bioskop->id);

        return redirect()->route('rekaps.create', array_filter([
            'film_id' => $film->id,
            'tanggal_tayang' => $request->query('tanggal_tayang', now()->toDateString()),
        ]))->with('success', "Bioskop \"{$bioskop->nama_bioskop}\" dilepas dari film \"{$film->judul_film}\".");
    }

    /**
     * Endpoint AJAX Auto-Save / Simpan Drawer Input Show 1–5.
     * - Validasi ketat: Capacity Seat bulat > 0, Available Seat bulat >= 0 dan <= Capacity Seat.
     * - Mencegah duplikasi kombinasi Film + Tanggal + Bioskop + Nomor Studio.
     * - Bidang hasil perhitungan (show_1..5, total_show, total_penonton) selalu dihitung otomatis di backend (tidak bisa ditimpa manual).
     */
    public function autoSave(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rekap_id' => ['nullable', 'integer', 'exists:rekaps,id'],
            'film_id' => ['required', 'integer', 'exists:films,id'],
            'bioskop_id' => ['required', 'integer', 'exists:bioskops,id'],
            'tanggal_tayang' => ['required', 'date'],
            'nomor_studio' => ['required', 'string', 'max:50'],
            'capacity_seat' => ['required', 'integer', 'min:1', 'max:2000'],
            'avail_1' => ['nullable', 'integer', 'min:0'],
            'avail_2' => ['nullable', 'integer', 'min:0'],
            'avail_3' => ['nullable', 'integer', 'min:0'],
            'avail_4' => ['nullable', 'integer', 'min:0'],
            'avail_5' => ['nullable', 'integer', 'min:0'],
            'missed_1' => ['nullable', 'boolean'],
            'missed_2' => ['nullable', 'boolean'],
            'missed_3' => ['nullable', 'boolean'],
            'missed_4' => ['nullable', 'boolean'],
            'missed_5' => ['nullable', 'boolean'],
        ], [
            'nomor_studio.required' => 'Nomor studio wajib diisi.',
            'capacity_seat.required' => 'Kapasitas kursi wajib diisi.',
            'capacity_seat.integer' => 'Kapasitas kursi harus berupa angka bulat.',
            'capacity_seat.min' => 'Kapasitas kursi harus lebih dari 0.',
            'avail_1.integer' => 'Sesi Show 1: kursi tersedia harus berupa angka bulat.',
            'avail_2.integer' => 'Sesi Show 2: kursi tersedia harus berupa angka bulat.',
            'avail_3.integer' => 'Sesi Show 3: kursi tersedia harus berupa angka bulat.',
            'avail_4.integer' => 'Sesi Show 4: kursi tersedia harus berupa angka bulat.',
            'avail_5.integer' => 'Sesi Show 5: kursi tersedia harus berupa angka bulat.',
            'avail_1.min' => 'Sesi Show 1: kursi tersedia tidak boleh kurang dari 0.',
            'avail_2.min' => 'Sesi Show 2: kursi tersedia tidak boleh kurang dari 0.',
            'avail_3.min' => 'Sesi Show 3: kursi tersedia tidak boleh kurang dari 0.',
            'avail_4.min' => 'Sesi Show 4: kursi tersedia tidak boleh kurang dari 0.',
            'avail_5.min' => 'Sesi Show 5: kursi tersedia tidak boleh kurang dari 0.',
        ]);

        $rekapId = $validated['rekap_id'] ?? null;
        $nomorStudio = trim($validated['nomor_studio']);
        $capacitySeat = (int) $validated['capacity_seat'];

        // Cegah duplikasi kombinasi Film + Tanggal + Bioskop + Nomor Studio (kecuali baris sendiri saat update)
        $duplicateExists = Rekap::query()
            ->where('film_id', $validated['film_id'])
            ->where('bioskop_id', $validated['bioskop_id'])
            ->whereDate('tanggal_tayang', $validated['tanggal_tayang'])
            ->where('is_dropped', false)
            ->when($rekapId, fn ($q) => $q->where('id', '!=', $rekapId))
            ->whereRaw('LOWER(TRIM(COALESCE(nomor_studio, ""))) = ?', [mb_strtolower($nomorStudio)])
            ->exists();

        if ($duplicateExists) {
            return response()->json([
                'message' => "Nomor studio \"{$nomorStudio}\" sudah digunakan di bioskop ini pada tanggal yang sama.",
                'errors' => [
                    'nomor_studio' => ["Nomor studio \"{$nomorStudio}\" sudah ada di bioskop ini pada tanggal yang sama."],
                ],
            ], 422);
        }

        // Validasi ketat Available Seat <= Capacity Seat & kalkulasi otomatis Admission (read-only)
        $errors = [];
        $avails = [];
        $misseds = [];
        $shows = [];

        for ($i = 1; $i <= 5; $i++) {
            $isMissed = (bool) ($validated["missed_{$i}"] ?? false);
            $misseds[$i] = $isMissed;

            if ($isMissed) {
                $avails[$i] = null;
                $shows[$i] = null;
                continue;
            }

            $av = array_key_exists("avail_{$i}", $validated) && $validated["avail_{$i}"] !== null
                ? (int) $validated["avail_{$i}"]
                : null;

            if ($av !== null && $av > $capacitySeat) {
                $errors["avail_{$i}"] = ["Sesi Show {$i}: kursi tersedia ({$av}) tidak boleh melebihi kapasitas studio ({$capacitySeat})."];
            }

            $avails[$i] = $av;
            $shows[$i] = $av !== null ? max(0, $capacitySeat - $av) : null;
        }

        if (! empty($errors)) {
            return response()->json([
                'message' => 'Periksa kembali input kursi tersedia.',
                'errors' => $errors,
            ], 422);
        }

        $filledShowCount = collect($shows)->filter(fn ($v) => $v !== null)->count();
        $totalShow = $filledShowCount > 0 ? $filledShowCount : null;
        $calculatedTotal = array_sum(array_map(fn ($v) => (int) ($v ?? 0), $shows));

        $dataToSave = [
            'film_id' => $validated['film_id'],
            'bioskop_id' => $validated['bioskop_id'],
            'tanggal_tayang' => $validated['tanggal_tayang'],
            'nomor_studio' => $nomorStudio,
            'capacity_seat' => $capacitySeat,
            'total_show' => $totalShow,
            'avail_1' => $avails[1],
            'avail_2' => $avails[2],
            'avail_3' => $avails[3],
            'avail_4' => $avails[4],
            'avail_5' => $avails[5],
            'missed_1' => $misseds[1],
            'missed_2' => $misseds[2],
            'missed_3' => $misseds[3],
            'missed_4' => $misseds[4],
            'missed_5' => $misseds[5],
            'show_1' => $shows[1],
            'show_2' => $shows[2],
            'show_3' => $shows[3],
            'show_4' => $shows[4],
            'show_5' => $shows[5],
            'total_penonton' => (int) $calculatedTotal,
            'is_dropped' => false,
        ];

        if ($rekapId) {
            $rekap = Rekap::findOrFail($rekapId);
            $rekap->update($dataToSave);
        } else {
            Rekap::query()
                ->where('film_id', $validated['film_id'])
                ->where('bioskop_id', $validated['bioskop_id'])
                ->whereDate('tanggal_tayang', $validated['tanggal_tayang'])
                ->where('is_dropped', true)
                ->delete();

            $rekap = Rekap::create($dataToSave);
        }

        $rekap->load('bioskop');

        return response()->json([
            'status' => 'saved',
            'message' => 'Data sesi berhasil disimpan.',
            'data' => $this->serializeRekapCard($rekap),
            'card' => $this->serializeRekapCard($rekap),
        ]);
    }

    /**
     * Endpoint AJAX untuk menghapus kartu lokasi/studio aktif pada tanggal tayang tertentu.
     */
    public function ajaxDeleteRow(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'rekap_id' => ['required', 'integer', 'exists:rekaps,id'],
        ]);

        Rekap::whereKey($validated['rekap_id'])->delete();

        return response()->json([
            'status' => 'deleted',
            'message' => 'Lokasi tayang berhasil dihapus dari jadwal hari ini.',
        ]);
    }

    /**
     * Salin struktur lokasi tayang aktif (bioskop, nomor studio, kapasitas kursi)
     * dari tanggal sumber ke tanggal tujuan dalam keadaan BERSIH (Show 1-5 & status terlewat di-reset).
     */
    public function duplicateWorksheet(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'film_id' => ['required', 'exists:films,id'],
            'source_tanggal' => ['required', 'date'],
            'target_tanggal' => ['required', 'date', 'different:source_tanggal'],
        ], [
            'target_tanggal.different' => 'Tanggal tujuan harus berbeda dengan tanggal sumber.',
        ]);

        $film = Film::findOrFail($validated['film_id']);
        $sourceDate = $validated['source_tanggal'];
        $targetDate = $validated['target_tanggal'];

        $sourceRows = Rekap::query()
            ->where('film_id', $film->id)
            ->whereDate('tanggal_tayang', $sourceDate)
            ->where('is_dropped', false)
            ->orderBy('id')
            ->get();

        if ($sourceRows->isEmpty()) {
            return back()->withErrors([
                'source_tanggal' => 'Tidak ada lokasi tayang aktif pada tanggal sumber untuk disalin.',
            ]);
        }

        $copiedCount = 0;

        DB::transaction(function () use ($film, $targetDate, $sourceRows, &$copiedCount) {
            // Cek studio yang sudah ada pada tanggal tujuan agar tidak duplikat ganda
            $existingKeys = Rekap::query()
                ->where('film_id', $film->id)
                ->whereDate('tanggal_tayang', $targetDate)
                ->where('is_dropped', false)
                ->get(['bioskop_id', 'nomor_studio'])
                ->map(fn ($r) => $r->bioskop_id.'|'.mb_strtolower(trim((string) ($r->nomor_studio ?? ''))))
                ->flip()
                ->all();

            foreach ($sourceRows as $srcRow) {
                $key = $srcRow->bioskop_id.'|'.mb_strtolower(trim((string) ($srcRow->nomor_studio ?? '')));
                if (isset($existingKeys[$key])) {
                    continue;
                }

                Rekap::create([
                    'film_id' => $film->id,
                    'bioskop_id' => $srcRow->bioskop_id,
                    'tanggal_tayang' => $targetDate,
                    'nomor_studio' => $srcRow->nomor_studio,
                    'capacity_seat' => $srcRow->capacity_seat,
                    'total_show' => null,
                    'avail_1' => null,
                    'avail_2' => null,
                    'avail_3' => null,
                    'avail_4' => null,
                    'avail_5' => null,
                    'missed_1' => false,
                    'missed_2' => false,
                    'missed_3' => false,
                    'missed_4' => false,
                    'missed_5' => false,
                    'show_1' => null,
                    'show_2' => null,
                    'show_3' => null,
                    'show_4' => null,
                    'show_5' => null,
                    'total_penonton' => 0,
                    'is_dropped' => false,
                ]);

                $existingKeys[$key] = true;
                $copiedCount++;
            }
        });

        $fmtSource = Carbon::parse($sourceDate)->translatedFormat('d M Y');
        $fmtTarget = Carbon::parse($targetDate)->translatedFormat('d M Y');

        return redirect()->route('rekaps.create', [
            'film_id' => $film->id,
            'tanggal_tayang' => $targetDate,
        ])->with('success', "Berhasil menyalin {$copiedCount} studio aktif dari {$fmtSource} ke {$fmtTarget} (seluruh sesi Show 1–5 dalam keadaan bersih).");
    }

    /**
     * Pulihkan bioskop yang sempat ditandai dropped (kompatibilitas endpoint lama).
     */
    public function restoreDroppedBioskops(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'film_id' => ['required', 'exists:films,id'],
            'tanggal_tayang' => ['required', 'date'],
        ]);

        $deleted = Rekap::query()
            ->where('film_id', $validated['film_id'])
            ->whereDate('tanggal_tayang', $validated['tanggal_tayang'])
            ->where('is_dropped', true)
            ->delete();

        return redirect()->route('rekaps.create', [
            'film_id' => $validated['film_id'],
            'tanggal_tayang' => $validated['tanggal_tayang'],
        ])->with('success', "{$deleted} penanda lokasi terhapus berhasil dibersihkan.");
    }

    public function store(Request $request): RedirectResponse
    {
        Rekap::create($this->validated($request));

        return redirect()->route('rekaps.create')->with('success', 'Data penonton berhasil disimpan.');
    }

    public function edit(Rekap $rekap): RedirectResponse
    {
        return redirect()->route('rekaps.create', [
            'film_id' => $rekap->film_id,
            'tanggal_tayang' => $rekap->tanggal_tayang->toDateString(),
            'open_card' => $rekap->id,
        ]);
    }

    public function update(Request $request, Rekap $rekap): RedirectResponse
    {
        $rekap->update($this->validated($request, $rekap));

        return redirect()->route('rekaps.index')->with('success', 'Data penonton berhasil diperbarui.');
    }

    /** Hanya Admin Data Admission (diatur di routes). */
    public function destroy(Rekap $rekap): RedirectResponse
    {
        $rekap->delete();

        return redirect()->route('rekaps.index')->with('success', 'Data penonton berhasil dihapus.');
    }

    /**
     * Hapus seluruh lokasi/studio aktif pada satu film & satu tanggal tayang sekaligus.
     * Khusus role admin (Admin Data Admission).
     */
    public function destroyByDate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'film_id' => ['required', 'integer', 'exists:films,id'],
            'tanggal_tayang' => ['required', 'date'],
        ]);

        $film = Film::findOrFail($validated['film_id']);
        $tanggal = $validated['tanggal_tayang'];

        $deleted = Rekap::query()
            ->where('film_id', $film->id)
            ->whereDate('tanggal_tayang', $tanggal)
            ->delete();

        $fmtDate = Carbon::parse($tanggal)->translatedFormat('d M Y');

        return redirect()->route('rekaps.index')->with(
            'success',
            "Seluruh jadwal ({$deleted} studio) untuk film \"{$film->judul_film}\" tanggal {$fmtDate} berhasil dihapus."
        );
    }

    /**
     * AJAX untuk dependent dropdown: daftar bioskop, opsional difilter per jaringan.
     */
    public function bioskopOptions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jaringan' => ['nullable', Rule::in(Bioskop::JARINGAN)],
        ]);

        $bioskops = Bioskop::query()
            ->when($data['jaringan'] ?? null, fn ($q, $jaringan) => $q->where('jaringan', $jaringan))
            ->orderBy('wilayah')
            ->orderBy('nama_bioskop')
            ->get(['id', 'nama_bioskop', 'wilayah', 'provinsi', 'zona_waktu', 'jaringan', 'kapasitas_default'])
            ->map(fn (Bioskop $b) => [
                'id' => $b->id,
                'nama_bioskop' => $b->nama_bioskop,
                'wilayah' => $b->wilayah,
                'provinsi' => $b->provinsi,
                'zona_waktu' => $b->zona_waktu ?: 'WIB',
                'jaringan' => $b->jaringan,
                'jaringan_label' => Bioskop::labelFor($b->jaringan),
                'kapasitas_default' => $b->kapasitas_default,
                'badge' => $b->badge_class,
            ]);

        return response()->json($bioskops);
    }

    /**
     * Format data satu kartu lokasi/studio aktif untuk UI Live Tracking Harian.
     */
    private function serializeRekapCard(Rekap $rekap): array
    {
        $b = $rekap->bioskop;
        $tz = strtoupper((string) ($b?->zona_waktu ?: 'WIB'));

        return [
            'id' => $rekap->id,
            'film_id' => $rekap->film_id,
            'bioskop_id' => $rekap->bioskop_id,
            'nama_bioskop' => $b?->nama_bioskop ?? '-',
            'wilayah' => $b?->wilayah ?? '-',
            'provinsi' => $b?->provinsi ?? '',
            'zona_waktu' => $tz,
            'zona_priority' => Bioskop::zonaPriority($tz),
            'jaringan' => $b?->jaringan ?? 'Independen',
            'jaringan_label' => Bioskop::labelFor((string) ($b?->jaringan ?? 'Independen')),
            'nomor_studio' => $rekap->nomor_studio ?? 'Studio 1',
            'capacity_seat' => $rekap->capacity_seat,
            'total_show' => $rekap->total_show,
            'avail_1' => $rekap->avail_1,
            'avail_2' => $rekap->avail_2,
            'avail_3' => $rekap->avail_3,
            'avail_4' => $rekap->avail_4,
            'avail_5' => $rekap->avail_5,
            'missed_1' => (bool) $rekap->missed_1,
            'missed_2' => (bool) $rekap->missed_2,
            'missed_3' => (bool) $rekap->missed_3,
            'missed_4' => (bool) $rekap->missed_4,
            'missed_5' => (bool) $rekap->missed_5,
            'show_1' => $rekap->show_1,
            'show_2' => $rekap->show_2,
            'show_3' => $rekap->show_3,
            'show_4' => $rekap->show_4,
            'show_5' => $rekap->show_5,
            'total_penonton' => (int) $rekap->total_penonton,
        ];
    }

    private function formData(mixed $bioskopId = null): array
    {
        return [
            'films' => Film::orderBy('judul_film')->get(),
            'jaringanList' => Bioskop::JARINGAN,
            'selectedBioskop' => $bioskopId ? Bioskop::find($bioskopId) : null,
        ];
    }

    private function validated(Request $request, ?Rekap $ignore = null): array
    {
        return $request->validate([
            'film_id' => ['required', 'exists:films,id'],
            'bioskop_id' => ['required', 'exists:bioskops,id'],
            'nomor_studio' => ['nullable', 'string', 'max:50'],
            'capacity_seat' => ['nullable', 'integer', 'min:1', 'max:2000'],
            'tanggal_tayang' => ['required', 'date'],
            'total_penonton' => ['required', 'integer', 'min:0'],
        ]);
    }
}
