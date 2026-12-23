<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('bioskops')
            ->whereRaw('UPPER(wilayah) = ?', ['BALI'])
            ->update(['provinsi' => 'Denpasar']);
    }

    public function down(): void
    {
        DB::table('bioskops')
            ->whereRaw('UPPER(wilayah) = ?', ['BALI'])
            ->update(['provinsi' => null]);
    }
};
