<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambahkan kolom provinsi pada tabel bioskops
        if (! Schema::hasColumn('bioskops', 'provinsi')) {
            Schema::table('bioskops', function (Blueprint $table) {
                $table->string('provinsi', 100)->nullable()->after('wilayah');
            });
        }

        // Isi provinsi berdasarkan pemetaan Kota -> Provinsi dari data master user
        $kotaProvinsiMap = [
            'AMBON' => 'Maluku',
            'BALI' => 'Denpasar',
            'BALIKPAPAN' => 'Kalimantan Timur',
            'BANDUNG' => 'Jawa Barat',
            'BANGKA' => 'Kepulauan Bangka Belitung',
            'BANJAR' => 'Jawa Barat',
            'BANJARBARU' => 'Kalimantan Selatan',
            'BANJARMASIN' => 'Kalimantan Selatan',
            'BANJARNEGARA' => 'Jawa Tengah',
            'BANYUWANGI' => 'Jawa Timur',
            'BATAM' => 'Kepulauan Riau',
            'BATANG' => 'Jawa Tengah',
            'BATU' => 'Jawa Timur',
            'BATULICIN' => 'Kalimantan Selatan',
            'BATURAJA' => 'Sumatera Selatan',
            'BAUBAU' => 'Sulawesi Tenggara',
            'BEKASI' => 'Jawa Barat',
            'BELITUNG' => 'Kepulauan Bangka Belitung',
            'BENGKULU' => 'Bengkulu',
            'BERAU' => 'Kalimantan Timur',
            'BINJAI' => 'Sumatera Utara',
            'BITUNG' => 'Sulawesi Utara',
            'BLITAR' => 'Jawa Timur',
            'BLORA' => 'Jawa Tengah',
            'BOGOR' => 'Jawa Barat',
            'BOJONEGORO' => 'Jawa Timur',
            'BONDOWOSO' => 'Jawa Timur',
            'BONE' => 'Sulawesi Selatan',
            'BONTANG' => 'Kalimantan Timur',
            'BREBES' => 'Jawa Tengah',
            'CIAMIS' => 'Jawa Barat',
            'CIANJUR' => 'Jawa Barat',
            'CIKARANG' => 'Jawa Barat',
            'CILACAP' => 'Jawa Tengah',
            'CILEGON' => 'Banten',
            'CIREBON' => 'Jawa Barat',
            'DEMAK' => 'Jawa Tengah',
            'DENPASAR' => 'Bali',
            'DEPOK' => 'Jawa Barat',
            'DUMAI' => 'Riau',
            'DURI' => 'Riau',
            'GARUT' => 'Jawa Barat',
            'GORONTALO' => 'Gorontalo',
            'GRESIK' => 'Jawa Timur',
            'GROBOGAN' => 'Jawa Tengah',
            'GUNUNGKIDUL' => 'D.I. Yogyakarta',
            'INDRAMAYU' => 'Jawa Barat',
            'JAKARTA' => 'DKI Jakarta',
            'JAMBI' => 'Jambi',
            'JAYAPURA' => 'Papua',
            'JEMBER' => 'Jawa Timur',
            'JEPARA' => 'Jawa Tengah',
            'JOMBANG' => 'Jawa Timur',
            'KAMPAR' => 'Riau',
            'KARAWANG' => 'Jawa Barat',
            'KEBUMEN' => 'Jawa Tengah',
            'KEDIRI' => 'Jawa Timur',
            'KENDAL' => 'Jawa Tengah',
            'KENDARI' => 'Sulawesi Tenggara',
            'KETAPANG' => 'Kalimantan Barat',
            'KISARAN' => 'Sumatera Utara',
            'KLATEN' => 'Jawa Tengah',
            'KOLAKA' => 'Sulawesi Tenggara',
            'KOTABARU' => 'Kalimantan Selatan',
            'KOTAWARINGIN BARAT' => 'Kalimantan Tengah',
            'KUALA KAPUAS' => 'Kalimantan Tengah',
            'KUDUS' => 'Jawa Tengah',
            'KULON PROGO' => 'D.I. Yogyakarta',
            'KUPANG' => 'Nusa Tenggara Timur',
            'LABUAN BAJO' => 'Nusa Tenggara Timur',
            'LAHAT' => 'Sumatera Selatan',
            'LAMONGAN' => 'Jawa Timur',
            'LAMPUNG' => 'Lampung',
            'LEBAK' => 'Banten',
            'LUBUKLINGGAU' => 'Sumatera Selatan',
            'LUMAJANG' => 'Jawa Timur',
            'MADIUN' => 'Jawa Timur',
            'MAGELANG' => 'Jawa Tengah',
            'MAKASSAR' => 'Sulawesi Selatan',
            'MALANG' => 'Jawa Timur',
            'MAMUJU' => 'Sulawesi Barat',
            'MANADO' => 'Sulawesi Utara',
            'MANOKWARI' => 'Papua Barat',
            'MAROS' => 'Sulawesi Selatan',
            'MATARAM' => 'Nusa Tenggara Barat',
            'MEDAN' => 'Sumatera Utara',
            'MOJOKERTO' => 'Jawa Timur',
            'NGANJUK' => 'Jawa Timur',
            'NGAWI' => 'Jawa Timur',
            'PADANG' => 'Sumatera Barat',
            'PALANGKA RAYA' => 'Kalimantan Tengah',
            'PALEMBANG' => 'Sumatera Selatan',
            'PALOPO' => 'Sulawesi Selatan',
            'PALU' => 'Sulawesi Tengah',
            'PAMEKASAN' => 'Jawa Timur',
            'PANGKAL PINANG' => 'Kepulauan Bangka Belitung',
            'PASURUAN' => 'Jawa Timur',
            'PATI' => 'Jawa Tengah',
            'PEKALONGAN' => 'Jawa Tengah',
            'PEKANBARU' => 'Riau',
            'PEMALANG' => 'Jawa Tengah',
            'PEMATANG SIANTAR' => 'Sumatera Utara',
            'PONOROGO' => 'Jawa Timur',
            'PONTIANAK' => 'Kalimantan Barat',
            'POSO' => 'Sulawesi Tengah',
            'PRABUMULIH' => 'Sumatera Selatan',
            'PROBOLINGGO' => 'Jawa Timur',
            'PURBALINGGA' => 'Jawa Tengah',
            'PURWAKARTA' => 'Jawa Barat',
            'PURWOKERTO' => 'Jawa Tengah',
            'PURWOREJO' => 'Jawa Tengah',
            'RANTAU PRAPAT' => 'Sumatera Utara',
            'REMBANG' => 'Jawa Tengah',
            'ROKAN HILIR' => 'Riau',
            'SALATIGA' => 'Jawa Tengah',
            'SAMARINDA' => 'Kalimantan Timur',
            'SAMPIT' => 'Kalimantan Tengah',
            'SEMARANG' => 'Jawa Tengah',
            'SERANG' => 'Banten',
            'SIDOARJO' => 'Jawa Timur',
            'SIDRAP' => 'Sulawesi Selatan',
            'SINGKAWANG' => 'Kalimantan Barat',
            'SITUBONDO' => 'Jawa Timur',
            'SOLO' => 'Jawa Tengah',
            'SORONG' => 'Papua Barat Daya',
            'SRAGEN' => 'Jawa Tengah',
            'SUBANG' => 'Jawa Barat',
            'SUKABUMI' => 'Jawa Barat',
            'SUMEDANG' => 'Jawa Barat',
            'SUMENEP' => 'Jawa Timur',
            'SURABAYA' => 'Jawa Timur',
            'TABALONG' => 'Kalimantan Selatan',
            'TANGERANG' => 'Banten',
            'TANJUNG PINANG' => 'Kepulauan Riau',
            'TAPANULI TENGAH' => 'Sumatera Utara',
            'TARAKAN' => 'Kalimantan Utara',
            'TASIKMALAYA' => 'Jawa Barat',
            'TEGAL' => 'Jawa Tengah',
            'TEMANGGUNG' => 'Jawa Tengah',
            'TERNATE' => 'Maluku Utara',
            'TIMIKA' => 'Papua Tengah',
            'TOBELO' => 'Maluku Utara',
            'TRENGGALEK' => 'Jawa Timur',
            'TUBAN' => 'Jawa Timur',
            'TULUNGAGUNG' => 'Jawa Timur',
            'WAJO' => 'Sulawesi Selatan',
            'WONOSOBO' => 'Jawa Tengah',
            'YOGYAKARTA' => 'D.I. Yogyakarta',
        ];

        foreach ($kotaProvinsiMap as $kota => $provinsi) {
            DB::table('bioskops')
                ->whereRaw('UPPER(wilayah) = ?', [$kota])
                ->update(['provinsi' => $provinsi]);
        }

        // 2. Tambahkan kolom show_1 s/d show_5 pada tabel rekaps & izinkan multi-studio per bioskop per hari
        Schema::table('rekaps', function (Blueprint $table) {
            // Buat index biasa terlebih dahulu sebelum menghapus unique index (agar FK film_id tetap punya index)
            $table->index(['film_id', 'bioskop_id', 'tanggal_tayang'], 'rekaps_film_bioskop_tanggal_idx');
            $table->dropUnique(['film_id', 'bioskop_id', 'tanggal_tayang']);

            $table->unsignedInteger('show_1')->nullable()->after('nomor_studio');
            $table->unsignedInteger('show_2')->nullable()->after('show_1');
            $table->unsignedInteger('show_3')->nullable()->after('show_2');
            $table->unsignedInteger('show_4')->nullable()->after('show_3');
            $table->unsignedInteger('show_5')->nullable()->after('show_4');
        });
    }

    public function down(): void
    {
        Schema::table('rekaps', function (Blueprint $table) {
            $table->dropColumn(['show_1', 'show_2', 'show_3', 'show_4', 'show_5']);
            $table->unique(['film_id', 'bioskop_id', 'tanggal_tayang']);
            $table->dropIndex('rekaps_film_bioskop_tanggal_idx');
        });

        if (Schema::hasColumn('bioskops', 'provinsi')) {
            Schema::table('bioskops', function (Blueprint $table) {
                $table->dropColumn('provinsi');
            });
        }
    }
};
