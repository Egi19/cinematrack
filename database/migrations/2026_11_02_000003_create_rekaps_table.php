<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
            $table->foreignId('bioskop_id')->constrained('bioskops')->cascadeOnDelete();
            $table->date('tanggal_tayang')->index();
            $table->unsignedInteger('total_penonton');
            $table->timestamps();

            // Satu film di satu bioskop hanya boleh punya 1 rekap per hari
            $table->unique(['film_id', 'bioskop_id', 'tanggal_tayang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekaps');
    }
};
