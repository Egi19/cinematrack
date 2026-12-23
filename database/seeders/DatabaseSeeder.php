<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed awal bersih untuk portofolio: hanya membuat 2 akun login demo
     * (Admin Data Admission & Manajemen) dengan seluruh data film, bioskop,
     * dan rekap dalam keadaan kosong.
     */
    public function run(): void
    {
        $this->call([
            UserRoleSeeder::class,
        ]);
    }
}
