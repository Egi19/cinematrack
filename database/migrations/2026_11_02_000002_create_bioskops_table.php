<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bioskops', function (Blueprint $table) {
            $table->id();
            $table->string('nama_bioskop');
            $table->string('wilayah')->index();   // contoh: Jakarta, Bandung
            $table->string('jaringan')->index();  // contoh: XXI, CGV, Cinepolis, Independen
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bioskops');
    }
};
