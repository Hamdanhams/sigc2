<?php

namespace App\Services;

use App\Models\Fsbs;
use App\Models\Produksi;
use App\Models\Tamu;
use App\Models\UserPegawai;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Arsip Laporan di aplikasi. Daftarnya memuat semua laporan beserta statusnya, tetapi PDF
 * hanya bisa dibuka untuk yang SUDAH disetujui.
 * Wewenang: Work Unit Head, semua Pengawas, dan Tamu melihat SEMUA laporan (tidak disaring per pengawas).
 */
class ArsipLaporanService
{
    // created_at disimpan UTC; tanggal lapangan memakai WITA (UTC+8).
    private const TANGGAL_WITA = 'DATE(DATE_ADD(created_at, INTERVAL 8 HOUR))';

    public function bolehAkses(mixed $user): bool
    {
        return $user instanceof Tamu
            || ($user instanceof UserPegawai && in_array($user->jabatan, ['pengawas', 'work_unit_head'], true));
    }

    /** @param string $bulan format Y-m */
    public function daftarProduksi(string $bulan): Collection
    {
        $awal = Carbon::createFromFormat('Y-m-d', "$bulan-01");

        return Produksi::query()
            ->whereBetween('tanggal', [$awal->toDateString(), $awal->copy()->endOfMonth()->toDateString()])
            ->with('front:id,nama_front,inisial', 'pic1:id,nama', 'userPegawai:id,nama')
            ->withSum('details as total_ritase', 'ritase')
            ->orderByDesc('tanggal')
            ->orderBy('shift')
            ->orderBy('id')
            ->get()
            ->map(fn(Produksi $p) => [
                'id' => $p->id,
                'status' => $p->status_approval,
                'tanggal' => Carbon::parse($p->tanggal)->toDateString(),
                'shift' => (string) $p->shift,
                'front' => $p->front->inisial ?? $p->front->nama_front ?? '-',
                'fleet' => $p->fleet,
                'pic' => $p->pic1->nama ?? '-',
                'pengawas' => $p->userPegawai->nama ?? null,
                'total_ritase' => (float) ($p->total_ritase ?? 0),
            ]);
    }

    /** Laporan disetujui: satu laporan (id) atau semua pada satu tanggal. */
    public function laporanProduksi(?int $id = null, ?string $tanggal = null): Collection
    {
        return Produksi::query()
            ->where('status_approval', 'disetujui')
            ->when($id !== null, fn($q) => $q->whereKey($id))
            ->when($tanggal !== null, fn($q) => $q->where('tanggal', $tanggal))
            ->with('details', 'front', 'pic1', 'userPegawai')
            ->orderBy('shift')
            ->orderBy('id')
            ->get();
    }

    /**
     * Grup Front + tanggal. `disetujui` hanya true bila SEMUA plotnya disetujui (aturan sama
     * dengan ekspor admin); selain itu `keterangan` merinci plot yang belum selesai.
     */
    public function daftarFsbs(string $bulan): Collection
    {
        $awal = Carbon::createFromFormat('Y-m-d', "$bulan-01");

        $grup = Fsbs::query()
            ->tanggalWita($awal->toDateString(), $awal->copy()->endOfMonth()->toDateString())
            ->whereNotNull('front')
            ->selectRaw('front, ' . self::TANGGAL_WITA . ' as tanggal, COUNT(*) as jumlah')
            ->selectRaw("SUM(status_approval = 'menunggu') as n_menunggu")
            ->selectRaw("SUM(status_approval = 'menunggu_wuh') as n_menunggu_wuh")
            ->selectRaw("SUM(status_approval = 'ditolak') as n_ditolak")
            ->selectRaw("GROUP_CONCAT(DISTINCT IF(status_approval = 'menunggu', user_pegawai_id, NULL)) as id_ditunggu")
            ->groupByRaw('front, ' . self::TANGGAL_WITA)
            ->orderByDesc('tanggal')
            ->orderBy('front')
            ->get();

        $namaPengawas = UserPegawai::pluck('nama', 'id');

        return $grup->map(function ($g) use ($namaPengawas) {
                // Bisa lebih dari satu pengawas bila plot satu Front + tanggal ditujukan ke orang berbeda.
                $ditunggu = collect(explode(',', (string) $g->id_ditunggu))
                    ->map(fn($id) => $namaPengawas[(int) $id] ?? null)
                    ->filter()
                    ->implode(', ');

                $belum = array_filter([
                    'Menunggu Pengawas' . ($ditunggu !== '' ? " ($ditunggu)" : '') => (int) $g->n_menunggu,
                    'Menunggu WUH' => (int) $g->n_menunggu_wuh,
                    'Ditolak' => (int) $g->n_ditolak,
                ]);

                return [
                    'front' => $g->front,
                    'tanggal' => $g->tanggal,
                    'jumlah' => (int) $g->jumlah,
                    'disetujui' => $belum === [],
                    'keterangan' => implode(', ', array_map(fn($k, $n) => "$n $k", array_keys($belum), $belum)),
                ];
            });
    }

    /** True bila grup Front + tanggal ada dan seluruh plotnya sudah disetujui. */
    public function fsbsSiap(string $front, string $tanggal): bool
    {
        return $this->daftarFsbs(substr($tanggal, 0, 7))
            ->contains(fn($g) => $g['front'] === $front && $g['tanggal'] === $tanggal && $g['disetujui']);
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
