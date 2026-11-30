<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SebaranFsbsService
{
    /**
     * Untuk setiap Front + Titik Produksi, sisakan hanya 2 LEVEL elevasi terendah
     * (semua baris pada level itu tetap), hapus sisanya.
     *
     * Elevasi dibaca setelah dirapikan: spasi dibuang dan awalan "M" dianggap minus ("M02" = -2).
     * Baris yang elevasinya tetap bukan angka TIDAK ikut diurutkan maupun dihapus (dilaporkan saja).
     * Dulu satu DELETE ber-CAST langsung: satu nilai seperti "M02" membuat MySQL strict menolak
     * seluruh perintah (error 1366) sehingga tombol admin selalu 500.
     *
     * @return array{dihapus: int, dilewati: int}
     */
    public function sisakanDuaElevasiTerendah(string $tabel = 'sebaran_fsbs'): array
    {
        $angka = "REGEXP_REPLACE(TRIM(elevasi), '^[Mm]', '-')";
        $polaAngka = "'^-?[0-9]+(\\\\.[0-9]+)?$'";

        $ids = DB::table(DB::raw("(
                SELECT id, DENSE_RANK() OVER (
                    PARTITION BY inisial_front, titik_produksi
                    ORDER BY CAST(nilai AS DECIMAL(10,2)) ASC
                ) AS rnk
                FROM (SELECT id, inisial_front, titik_produksi, {$angka} AS nilai FROM {$tabel}) n
                WHERE nilai REGEXP {$polaAngka}
            ) r"))
            ->where('rnk', '>', 2)
            ->pluck('id');

        $dihapus = 0;
        foreach ($ids->chunk(1000) as $potongan) {
            $dihapus += DB::table($tabel)->whereIn('id', $potongan->all())->delete();
        }

        $dilewati = DB::table($tabel)
            ->where(function ($q) use ($angka, $polaAngka) {
                $q->whereNull('elevasi')->orWhereRaw("NOT ({$angka} REGEXP {$polaAngka})");
            })
            ->count();

        return ['dihapus' => $dihapus, 'dilewati' => $dilewati];
    }
}
