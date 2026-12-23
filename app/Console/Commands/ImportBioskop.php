<?php

namespace App\Console\Commands;

use App\Imports\BioskopImport;
use App\Models\Bioskop;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ImportBioskop extends Command
{
    protected $signature = 'bioskop:import
                            {file? : Path file Excel (default: storage/app/private/imports/master-bioskop.xlsx)}
                            {--fresh : Kosongkan tabel bioskops & rekaps sebelum import}
                            {--force : Lewati konfirmasi untuk --fresh}';

    protected $description = 'Import master data bioskop dari file Excel (satu sheet = satu jaringan)';

    public function handle(): int
    {
        $path = $this->argument('file')
            ?? storage_path('app/private/imports/master-bioskop.xlsx');

        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        // Import memakai create() per baris Excel, jadi jalankan hanya pada tabel kosong
        // (atau dengan --fresh) agar data tidak terduplikasi bila command dijalankan dua kali.
        if (! $this->option('fresh') && Bioskop::query()->exists()) {
            $this->error('Tabel bioskops sudah berisi data. Gunakan --fresh untuk mengganti seluruh isinya.');

            return self::FAILURE;
        }

        if ($this->option('fresh')
            && ! $this->option('force')
            && ! $this->confirm('--fresh akan MENGHAPUS semua data bioskops dan rekaps. Lanjutkan?')) {
            return self::FAILURE;
        }

        $import = new BioskopImport();

        if ($this->option('fresh')) {
            // Urutan penting karena FK: rekaps (anak) dulu, baru bioskops (induk)
            DB::table('rekaps')->delete();
            DB::table('bioskops')->delete();
            DB::statement('ALTER TABLE bioskops AUTO_INCREMENT = 1'); // DDL: di luar transaksi
        }

        // Semua sheet masuk sekaligus; jika ada error, tidak ada data setengah jadi
        DB::transaction(fn () => Excel::import($import, $path));

        // Hubungkan seluruh bioskop hasil import ke film pertama jika sudah tersedia
        $defaultFilmId = DB::table('films')->orderBy('id')->value('id');
        if ($defaultFilmId) {
            $now = now();
            $pivotRows = Bioskop::pluck('id')->map(fn ($id) => [
                'film_id' => $defaultFilmId,
                'bioskop_id' => $id,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();
            foreach (array_chunk($pivotRows, 200) as $chunk) {
                DB::table('film_bioskop')->insertOrIgnore($chunk);
            }
        }

        $rows = [];
        $total = 0;
        foreach ($import->results() as $jaringan => $r) {
            $rows[] = [$jaringan, $r->created, $r->duplicates, $r->skipped];
            $total += $r->created;
        }

        $this->table(['Jaringan (sheet)', 'Masuk', 'Baris kembar', 'Dilewati'], $rows);

        foreach ($import->missingSheets as $sheet) {
            $this->warn("Sheet tidak ditemukan di file: {$sheet}");
        }
        foreach ($import->results() as $r) {
            foreach ($r->warnings as $w) {
                $this->line("  - {$w}");
            }
        }

        $this->info("Selesai. {$total} bioskop baru masuk ke database.");

        return self::SUCCESS;
    }
}
