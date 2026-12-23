<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bioskop extends Model
{
    /**
     * Daftar jaringan resmi. Nilainya HARUS sama persis dengan nama sheet
     * di file Excel master (dipakai oleh BioskopImport & validasi form).
     */
    public const JARINGAN = [
        'XXI',
        'CGV',
        'Cinepolis',
        'NSC',
        'Platinum Cineplex',
        'Sams Studio',
        'Kota Cinema Mall',
        'FLIX Cinema',
        'Dakota Cinema',
        'Movimax',
        'Local Cinema',
        'Independen',
    ];

    public const ZONA_WAKTU = ['WIT', 'WITA', 'WIB'];

    /**
     * 5 Jaringan aplikasi utama untuk analitik & live tracking.
     */
    public const JARINGAN_UTAMA = [
        'XXI',
        'CGV',
        'Cinepolis',
        'Platinum Cineplex',
        'Sams Studio',
    ];

    /**
     * Label tampilan modern untuk jaringan bioskop.
     */
    public const JARINGAN_LABELS = [
        'XXI' => 'XXI (m.tix)',
        'CGV' => 'CGV',
        'Cinepolis' => 'Cinépolis',
        'Platinum Cineplex' => 'Platinum Cineplex',
        'Sams Studio' => "Sam's Studios",
        'NSC' => 'NSC',
        'Kota Cinema Mall' => 'Kota Cinema Mall',
        'FLIX Cinema' => 'FLIX Cinema',
        'Dakota Cinema' => 'Dakota Cinema',
        'Movimax' => 'Movimax',
        'Local Cinema' => 'Local Cinema',
        'Independen' => 'Independen',
    ];

    /**
     * Warna badge (pill) per jaringan. Ditulis sebagai class Tailwind lengkap.
     */
    public const BADGE_CLASSES = [
        'XXI' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'CGV' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'Cinepolis' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'NSC' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'Platinum Cineplex' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'Sams Studio' => 'bg-fuchsia-50 text-fuchsia-700 ring-fuchsia-200',
        'Kota Cinema Mall' => 'bg-orange-50 text-orange-700 ring-orange-200',
        'FLIX Cinema' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
        'Dakota Cinema' => 'bg-teal-50 text-teal-700 ring-teal-200',
        'Movimax' => 'bg-cyan-50 text-cyan-700 ring-cyan-200',
        'Local Cinema' => 'bg-lime-50 text-lime-700 ring-lime-200',
        'Independen' => 'bg-slate-100 text-slate-700 ring-slate-200',
    ];

    public const ZONA_BADGE_CLASSES = [
        'WIT' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'WITA' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'WIB' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
    ];

    protected $fillable = [
        'nama_bioskop',
        'wilayah',
        'provinsi',
        'zona_waktu',
        'jaringan',
        'kapasitas_default',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas_default' => 'integer',
        ];
    }

    public static function labelFor(string $jaringan): string
    {
        return self::JARINGAN_LABELS[$jaringan] ?? $jaringan;
    }

    public static function inferZonaWaktu(?string $provinsi, ?string $wilayah): string
    {
        $prov = strtoupper(trim((string) ($provinsi ?? '')));
        $city = strtoupper(trim((string) ($wilayah ?? '')));

        $witProvinces = [
            'MALUKU', 'MALUKU UTARA', 'PAPUA', 'PAPUA BARAT', 'PAPUA BARAT DAYA',
            'PAPUA TENGAH', 'PAPUA PEGUNUNGAN', 'PAPUA SELATAN',
        ];
        $witCities = [
            'AMBON', 'JAYAPURA', 'MANOKWARI', 'SORONG', 'TERNATE', 'TIMIKA', 'TOBELO', 'MERAUKE', 'NABIRE', 'BIAK',
        ];
        if (in_array($prov, $witProvinces, true) || in_array($city, $witCities, true)) {
            return 'WIT';
        }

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
        if (in_array($prov, $witaProvinces, true) || in_array($city, $witaCities, true)) {
            return 'WITA';
        }

        return 'WIB';
    }

    /** Urutan prioritas pengecekan: WIT (1) -> WITA (2) -> WIB (3) */
    public static function zonaPriority(?string $zona): int
    {
        return match (strtoupper((string) $zona)) {
            'WIT' => 1,
            'WITA' => 2,
            default => 3,
        };
    }

    public function rekaps(): HasMany
    {
        return $this->hasMany(Rekap::class);
    }

    /**
     * Film-film yang menggunakan bioskop ini (pivot: film_bioskop).
     */
    public function films(): BelongsToMany
    {
        return $this->belongsToMany(Film::class, 'film_bioskop')->withTimestamps();
    }

    /** Class Tailwind lengkap untuk pill jaringan: {{ $bioskop->badge_class }} */
    protected function badgeClass(): Attribute
    {
        return Attribute::get(fn () => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset '
            .(self::BADGE_CLASSES[$this->jaringan] ?? self::BADGE_CLASSES['Independen']));
    }

    /** Class Tailwind lengkap untuk pill zona waktu: {{ $bioskop->zona_badge_class }} */
    protected function zonaBadgeClass(): Attribute
    {
        $tz = strtoupper((string) ($this->zona_waktu ?: 'WIB'));

        return Attribute::get(fn () => 'inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold tracking-wide ring-1 ring-inset '
            .(self::ZONA_BADGE_CLASSES[$tz] ?? self::ZONA_BADGE_CLASSES['WIB']));
    }

    /** Label jaringan modern */
    protected function jaringanLabel(): Attribute
    {
        return Attribute::get(fn () => self::labelFor((string) $this->jaringan));
    }
}
