<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengosongkan data dummy: rekaps -> bioskops -> films.
 * Tabel users TIDAK disentuh.
 *
 * Jalankan: php artisan db:seed --class=CleanDummyDataSeeder
 */
class CleanDummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // Matikan FK check agar TRUNCATE tidak ditolak MySQL (tabel induk direferensikan rekaps)
        Schema::disableForeignKeyConstraints();

        foreach (['rekaps', 'bioskops', 'films'] as $table) {
            DB::table($table)->truncate(); // sekaligus me-reset auto increment ke 1
        }

        Schema::enableForeignKeyConstraints();
    }
}
