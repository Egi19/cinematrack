<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('film_bioskop', function (Blueprint $table) {
            $table->id();
            $table->foreignId('film_id')->constrained('films')->cascadeOnDelete();
            $table->foreignId('bioskop_id')->constrained('bioskops')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['film_id', 'bioskop_id']);
        });

        // 1. Jika sudah ada film & bioskop eksisting, hubungkan ke film pertama sebagai default
        $defaultFilmId = DB::table('films')->orderBy('id')->value('id');

        if ($defaultFilmId) {
            $now = now();
            $bioskopIds = DB::table('bioskops')->pluck('id');
            $rows = $bioskopIds->map(fn ($bioskopId) => [
                'film_id' => $defaultFilmId,
                'bioskop_id' => $bioskopId,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('film_bioskop')->insertOrIgnore($chunk);
            }
        }

        // 2. Jika ada film lain yang sudah memiliki rekap,
        // pastikan bioskop yang punya rekap tersebut juga masuk ke daftar bioskop filmnya.
        $existingRekapPairs = DB::table('rekaps')
            ->select('film_id', 'bioskop_id')
            ->distinct()
            ->get();

        $now = now();
        $rekapRows = $existingRekapPairs->map(fn ($r) => [
            'film_id' => $r->film_id,
            'bioskop_id' => $r->bioskop_id,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        if (! empty($rekapRows)) {
            DB::table('film_bioskop')->insertOrIgnore($rekapRows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('film_bioskop');
    }
};
