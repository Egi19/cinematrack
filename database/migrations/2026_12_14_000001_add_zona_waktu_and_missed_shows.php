<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bioskops', function (Blueprint $table) {
            if (! Schema::hasColumn('bioskops', 'zona_waktu')) {
                $table->string('zona_waktu', 10)->default('WIB')->after('provinsi');
            }
            if (! Schema::hasColumn('bioskops', 'kapasitas_default')) {
                $table->unsignedInteger('kapasitas_default')->nullable()->after('jaringan');
            }
        });

        Schema::table('rekaps', function (Blueprint $table) {
            if (! Schema::hasColumn('rekaps', 'missed_1')) {
                $table->boolean('missed_1')->default(false)->after('avail_5');
                $table->boolean('missed_2')->default(false)->after('missed_1');
                $table->boolean('missed_3')->default(false)->after('missed_2');
                $table->boolean('missed_4')->default(false)->after('missed_3');
                $table->boolean('missed_5')->default(false)->after('missed_4');
            }
        });

        // Isi zona_waktu otomatis (WIT / WITA / WIB) untuk seluruh master bioskop berdasarkan provinsi & wilayah
        $witProvinces = [
            'MALUKU', 'MALUKU UTARA', 'PAPUA', 'PAPUA BARAT', 'PAPUA BARAT DAYA',
            'PAPUA TENGAH', 'PAPUA PEGUNUNGAN', 'PAPUA SELATAN',
        ];
        $witCities = [
            'AMBON', 'JAYAPURA', 'MANOKWARI', 'SORONG', 'TERNATE', 'TIMIKA', 'TOBELO', 'MERAUKE', 'NABIRE', 'BIAK',
        ];

        $witaProvinces = [
            'BALI', 'DENPASAR', 'NUSA TENGGARA BARAT', 'NUSA TENGGARA TIMUR',
            'KALIMANTAN SELATAN', 'KALIMANTAN TIMUR', 'KALIMANTAN UTARA',
            'SULAWESI SELATAN', 'SULAWESI TENGAH', 'SULAWESI TENGGARA', 'SULAWESI UTARA',
            'SULAWESI BARAT', 'GORONTALO',
        ];
        $witaCities = [
            'BALI', 'DENPASAR', 'BADUNG', 'GIANYAR', 'MATARAM', 'KUPANG', 'LABUAN BAJO',
            'BALIKPAPAN', 'BANJARBARU', 'BANJARMASIN', 'BATULICIN', 'BERAU', 'BONTANG',
            'KOTABARU', 'SAMARINDA', 'TABALONG', 'TARAKAN', 'BAUBAU', 'BITUNG', 'BONE',
            'GORONTALO', 'KENDARI', 'KOLAKA', 'MAKASSAR', 'MAMUJU', 'MANADO', 'MAROS',
            'PALOPO', 'PALU', 'POSO', 'SIDRAP', 'WAJO', 'PAREPARE', 'SINGARAJA',
        ];

        $bioskops = DB::table('bioskops')->select('id', 'wilayah', 'provinsi')->get();
        foreach ($bioskops as $b) {
            $prov = strtoupper(trim((string) ($b->provinsi ?? '')));
            $city = strtoupper(trim((string) ($b->wilayah ?? '')));

            $tz = 'WIB';
            if (in_array($prov, $witProvinces, true) || in_array($city, $witCities, true)) {
                $tz = 'WIT';
            } elseif (in_array($prov, $witaProvinces, true) || in_array($city, $witaCities, true)) {
                $tz = 'WITA';
            }

            DB::table('bioskops')->where('id', $b->id)->update(['zona_waktu' => $tz]);
        }
    }

    public function down(): void
    {
        Schema::table('rekaps', function (Blueprint $table) {
            $cols = array_filter(['missed_1', 'missed_2', 'missed_3', 'missed_4', 'missed_5'], fn ($c) => Schema::hasColumn('rekaps', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('bioskops', function (Blueprint $table) {
            $cols = array_filter(['zona_waktu', 'kapasitas_default'], fn ($c) => Schema::hasColumn('bioskops', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
