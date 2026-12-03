<?php

namespace App\Services;

use App\Models\Fsbs;
use App\Models\Produksi;
use App\Models\UserPegawai;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Arsip Laporan di aplikasi: PDF Produksi dan FSBS yang SUDAH disetujui.
 * Wewenang: Work Unit Head melihat semua, Pengawas hanya yang ditujukan kepadanya.
 */
class ArsipLaporanService
{
    // created_at disimpan UTC; tanggal lapangan memakai WITA (UTC+8).
    private const TANGGAL_WITA = 'DATE(DATE_ADD(created_at, INTERVAL 8 HOUR))';

    public function bolehAkses(mixed $user): bool
    {
        return $user instanceof UserPegawai && in_array($user->jabatan, ['pengawas', 'work_unit_head'], true);
    }

    private function produksiTerlihat(UserPegawai $user): Builder
    {
        return Produksi::query()
            ->where('status_approval', 'disetujui')
            ->when($user->jabatan !== 'work_unit_head', fn($q) => $q->where('user_pegawai_id', $user->id));
    }

    /** @param string $bulan format Y-m */
    public function daftarProduksi(UserPegawai $user, string $bulan): Collection
    {
        $awal = Carbon::createFromFormat('Y-m-d', "$bulan-01");

        return $this->produksiTerlihat($user)
            ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->with('front:id,nama_front,inisial', 'pic1:id,nama')
            ->withSum('details as total_ritase', 'ritase')
            ->orderByDesc('tanggal')
            ->orderBy('shift')
            ->orderBy('id')
            ->get()
            ->map(fn(Produksi $p) => [
                'id' => $p->id,
                'tanggal' => Carbon::parse($p->tanggal)->toDateString(),
                'shift' => (string) $p->shift,
                'front' => $p->front->inisial ?? $p->front->nama_front ?? '-',
                'fleet' => $p->fleet,
                'pic' => $p->pic1->nama ?? '-',
                'total_ritase' => (float) ($p->total_ritase ?? 0),
            ]);
    }

    /** Laporan disetujui yang boleh dilihat user: satu laporan (id) atau semua pada satu tanggal. */
    public function laporanProduksi(UserPegawai $user, ?int $id = null, ?string $tanggal = null): Collection
    {
        return $this->produksiTerlihat($user)
            ->when($id !== null, fn($q) => $q->whereKey($id))
            ->when($tanggal !== null, fn($q) => $q->where('tanggal', $tanggal))
            ->with('details', 'front', 'pic1', 'userPegawai')
            ->orderBy('shift')
            ->orderBy('id')
            ->get();
    }

    /** Grup Front + tanggal yang SEMUA plotnya sudah disetujui (aturan sama dengan ekspor admin). */
    public function daftarFsbs(UserPegawai $user, string $bulan): Collection
    {
        $awal = Carbon::createFromFormat('Y-m-d', "$bulan-01");

        return Fsbs::query()
            ->tanggalWita($awal->toDateString(), $awal->copy()->endOfMonth()->toDateString())
            ->whereNotNull('front')
            ->selectRaw('front, ' . self::TANGGAL_WITA . ' as tanggal, COUNT(*) as jumlah')
            ->groupByRaw('front, ' . self::TANGGAL_WITA)
            ->havingRaw("SUM(status_approval <> 'disetujui') = 0")
            ->when(
                $user->jabatan !== 'work_unit_head',
                fn($q) => $q->havingRaw('SUM(user_pegawai_id <=> ?) > 0', [$user->id])
            )
            ->orderByDesc('tanggal')
            ->orderBy('front')
            ->get()
            ->map(fn($g) => [
                'front' => $g->front,
                'tanggal' => $g->tanggal,
                'jumlah' => (int) $g->jumlah,
            ]);
    }

    /** True bila grup Front + tanggal ada di arsip yang boleh dilihat user. */
    public function bolehFsbs(UserPegawai $user, string $front, string $tanggal): bool
    {
        return $this->daftarFsbs($user, substr($tanggal, 0, 7))
            ->contains(fn($g) => $g['front'] === $front && $g['tanggal'] === $tanggal);
    }

    /** Pengawas yang tercetak di PDF FSBS: yang paling banyak dipilih pada plot grup itu. */
    public function pengawasFsbs(string $front, string $tanggal): ?int
    {
        $id = Fsbs::query()
            ->where('front', $front)
            ->tanggalWita($tanggal)
            ->whereNotNull('user_pegawai_id')
            ->selectRaw('user_pegawai_id, COUNT(*) as jumlah')
            ->groupBy('user_pegawai_id')
            ->orderByDesc('jumlah')
            ->value('user_pegawai_id');

        return $id === null ? null : (int) $id;
    }
}
