<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            // 1. Longgarkan sementara tipe kolom agar konversi data aman
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(30) NOT NULL DEFAULT 'admin'");

            // 2. Konversi seluruh role lama super_admin -> admin
            DB::table('users')
                ->where('role', 'super_admin')
                ->update(['role' => 'admin']);

            // 3. Kunci kembali ke skema 2 role resmi: admin & manajemen
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'manajemen') NOT NULL DEFAULT 'admin'");
        } else {
            DB::table('users')
                ->where('role', 'super_admin')
                ->update(['role' => 'admin']);
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(30) NOT NULL DEFAULT 'admin'");

            DB::table('users')
                ->where('role', 'manajemen')
                ->update(['role' => 'super_admin']);

            DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'super_admin') NOT NULL DEFAULT 'admin'");
        } else {
            DB::table('users')
                ->where('role', 'manajemen')
                ->update(['role' => 'super_admin']);
        }
    }
};
