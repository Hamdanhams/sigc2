<?php

namespace App\Services;

use App\Models\Personil;
use App\Models\PrediksiGc;
use App\Models\UserPegawai;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Persentase kesesuaian prediksi tim GC per bulan.
 * Wewenang: Personil hanya melihat miliknya; Pengawas dan Work Unit Head melihat semua.
 */
class PrediksiGcService
{
    public static function persentase(int $sesuai, int $data): float
    {
        return $data > 0 ? round($sesuai / $data * 100, 1) : 0.0;
    }

    /** "2026-11-01" -> "November 2026" */
    public static function labelBulan(string $tanggal): string
    {
        return Carbon::parse($tanggal)->locale('id')->translatedFormat('F Y');
    }

    /** Pilihan bulan untuk form admin: bulan berjalan mundur 24 bulan. Kunci = 'Y-m-01'. */
    public static function opsiBulan(): array
    {
        $awal = now('Asia/Makassar')->startOfMonth();
        $opsi = [];
        for ($i = 0; $i < 24; $i++) {
            $tanggal = $awal->copy()->subMonthsNoOverflow($i)->toDateString();
            $opsi[$tanggal] = self::labelBulan($tanggal);
        }

        return $opsi;
    }

    public function bolehAkses(mixed $user): bool
    {
        return $user instanceof Personil
            || ($user instanceof UserPegawai && in_array($user->jabatan, ['pengawas', 'work_unit_head'], true));
    }

    /**
     * Data satu bulan yang boleh dilihat user, persentase tertinggi di atas.
     *
     * @param string $bulan format Y-m
     */
    public function daftar(Personil|UserPegawai $user, string $bulan): Collection
    {
        return PrediksiGc::query()
            ->where('bulan', "$bulan-01")
            ->when($user instanceof Personil, fn($q) => $q->where('personil_id', $user->id))
            ->with('personil:id,nama')
            ->get()
            ->sortBy([
                fn($a, $b) => $b->persentase <=> $a->persentase,
                // Persentase sama: data terbanyak dulu, lalu urut nama.
                fn($a, $b) => $b->jumlah_data <=> $a->jumlah_data,
                fn($a, $b) => strcasecmp($a->personil->nama ?? '', $b->personil->nama ?? ''),
            ])
            ->values()
            ->map(fn(PrediksiGc $p) => [
                'personil_id' => $p->personil_id,
                'nama' => $p->personil->nama ?? '-',
                'jumlah_data' => $p->jumlah_data,
                'jumlah_sesuai' => $p->jumlah_sesuai,
                'jumlah_tidak_sesuai' => $p->jumlah_tidak_sesuai,
                'persentase' => $p->persentase,
            ]);
    }
}
