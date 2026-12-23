<?php

namespace App\Imports;

use App\Models\Bioskop;
use Maatwebsite\Excel\Concerns\SkipsUnknownSheets;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Import master bioskop dari file Excel "Rekap Penonton ...xlsx".
 *
 * - Hanya sheet yang namanya ada di Bioskop::JARINGAN yang dibaca
 *   (sheet lain seperti "ALL Cinema", "Ref_Wilayah", "Rekap_Wilayah" diabaikan).
 * - Nama sheet menjadi nilai kolom `jaringan`.
 */
class BioskopImport implements WithMultipleSheets, SkipsUnknownSheets
{
    /** @var array<string, BioskopSheetImport> */
    private array $sheetImports = [];

    /** @var list<string> sheet yang diharapkan tetapi tidak ada di file */
    public array $missingSheets = [];

    public function sheets(): array
    {
        foreach (Bioskop::JARINGAN as $jaringan) {
            $this->sheetImports[$jaringan] = new BioskopSheetImport($jaringan);
        }

        return $this->sheetImports;
    }

    public function onUnknownSheet($sheetName): void
    {
        $this->missingSheets[] = (string) $sheetName;
    }

    /** @return array<string, BioskopSheetImport> */
    public function results(): array
    {
        return $this->sheetImports;
    }
}
