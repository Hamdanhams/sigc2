<?php

namespace App\Services;

/**
 * Tingkat kepadatan baris tabel PDF (0 = normal, 3 = paling rapat) agar satu laporan tetap 1 lembar.
 * Batas = jumlah baris terbanyak untuk tingkat 0, 1, dan 2; di atasnya tingkat 3. Angkanya hasil
 * pengukuran template A4 landscape, dikurangi cadangan untuk gambar tanda tangan. Ukur ulang bila
 * tata letak templatenya berubah.
 */
class PdfKepadatan
{
    /** Produksi: tingkat 3 masih muat sekitar 55 baris detail. */
    public const PRODUKSI = [13, 18, 33];

    /** Pengantar Sample FSBS: tingkat 3 masih muat sekitar 70 plot per tanggal. */
    public const FSBS = [23, 31, 49];

    public static function tingkat(float $baris, array $batas): int
    {
        foreach ($batas as $tingkat => $maks) {
            if ($baris <= $maks) {
                return $tingkat;
            }
        }

        return count($batas);
    }
}
