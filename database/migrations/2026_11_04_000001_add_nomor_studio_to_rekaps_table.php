<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekaps', function (Blueprint $table) {
            $table->string('nomor_studio', 50)->nullable()->after('bioskop_id');
        });
    }

    public function down(): void
    {
        Schema::table('rekaps', function (Blueprint $table) {
            $table->dropColumn('nomor_studio');
        });
    }
};
