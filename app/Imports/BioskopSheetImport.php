<?php

namespace App\Imports;

use App\Models\Bioskop;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

/**
 * Membaca satu sheet (= satu jaringan).
 *
 * Struktur sheet: baris 1-6 judul/ringkasan, baris 7 header ("Kota" | "Bioskop"),
 * data mulai baris 8. Kolom B = Kota (wilayah), kolom C = Bioskop (nama_bioskop).
 */
class BioskopSheetImport implements ToCollection, WithStartRow
{
    public int $created = 0;
    public int $duplicates = 0;
    public int $skipped = 0;

    /** @var array<string, int> kunci "wilayah|nama" => nomor baris pertama */
    private array $seen = [];

    /** @var list<string> */
    public array $warnings = [];

    public function __construct(private readonly string $jaringan)
    {
    }

    public function startRow(): int
    {
        return 8; // baris 1-7 dilewati (judul + header kolom)
    }

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $this->startRow() + $index;

            $wilayah = $this->clean($row[1] ?? null); // kolom B
            $nama = $this->clean($row[2] ?? null);    // kolom C

            // Baris kosong / baris "TOTAL ..." (kolom Bioskop kosong) diabaikan
            if ($nama === null) {
                $this->skipped++;
                continue;
            }

            // Pengaman bila header ikut terbaca
            if (strcasecmp($nama, 'Bioskop') === 0) {
                $this->skipped++;
                continue;
            }

            if ($wilayah === null) {
                $this->skipped++;
                $this->warnings[] = "{$this->jaringan} baris {$rowNumber}: kota kosong untuk \"{$nama}\" (dilewati)";
                continue;
            }

            // Setiap baris Excel = 1 bioskop. Baris kembar TETAP diimport (supaya jumlahnya
            // sama dengan Excel), tapi diberi peringatan agar bisa dirapikan di Master Bioskop.
            $key = mb_strtolower("{$wilayah}|{$nama}");
            if (isset($this->seen[$key])) {
                $this->duplicates++;
                $this->warnings[] = "{$this->jaringan} baris {$rowNumber}: \"{$nama}\" ({$wilayah}) kembar dengan baris {$this->seen[$key]} (tetap diimport)";
            } else {
                $this->seen[$key] = $rowNumber;
            }

            Bioskop::create([
                'nama_bioskop' => $nama,
                'wilayah' => $wilayah,
                'jaringan' => $this->jaringan,
            ]);

            $this->created++;
        }
    }

    /** Trim + rapikan spasi ganda; kosong => null. */
    private function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', (string) $value));

        return $value === '' ? null : $value;
    }
}
