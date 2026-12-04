<?php

namespace App\Services;

use App\Models\Produksi;
use Carbon\Carbon;

/**
 * Serah terima antar shift: laporan Produksi hari ini dan kemarin (tanggal WITA), semua Front,
 * tampil begitu terkirim tanpa menunggu persetujuan. Khusus Personil, hanya baca.
 */
class SerahTerimaService
{
    public function data(): array
    {
        $hariIni = Carbon::now('Asia/Makassar')->toDateString();
        $kemarin = Carbon::now('Asia/Makassar')->subDay()->toDateString();

        $laporan = Produksi::query()
            ->whereIn('tanggal', [$hariIni, $kemarin])
            ->with(['front:id,nama_front,inisial', 'pic1:id,nama', 'pic2:id,nama', 'details' => fn($q) => $q->orderBy('id')])
            ->orderByDesc('tanggal')
            ->orderByDesc('shift')
            ->orderByDesc('id')
            ->get()
            ->map(fn(Produksi $p) => [
                'id' => $p->id,
                'tanggal' => Carbon::parse($p->tanggal)->toDateString(),
                'shift' => (string) $p->shift,
                'jam_mulai' => $p->jam_mulai ? substr($p->jam_mulai, 0, 5) : null,
                'jam_selesai' => $p->jam_selesai ? substr($p->jam_selesai, 0, 5) : null,
                'front' => $p->front->inisial ?? $p->front->nama_front ?? '-',
                'fleet' => $p->fleet,
                'pic' => array_values(array_filter([$p->pic1->nama ?? null, $p->pic2->nama ?? null])),
                // Laporan baru belum punya nilai di memori; kolomnya default 'menunggu'.
                'status' => $p->status_approval ?? 'menunggu',
                'keterangan' => $p->keterangan,
                'rencana' => $p->rencana_produksi_besok,
                'foto_produksi' => array_values((array) $p->dokumentasi_produksi),
                'foto_kendala' => array_values((array) $p->dokumentasi_kendala),
                'detail' => $p->details->map(fn($d) => [
                    'titik' => $d->titik_produksi,
                    'elevasi' => $d->elevasi_atas === null ? null : (string) (float) $d->elevasi_atas,
                    'running_number' => $d->running_number,
                    'tujuan' => $d->tujuan_dumping,
                    'ritase' => $d->ritase === null ? null : (float) $d->ritase,
                ])->values(),
            ]);

        return ['hari_ini' => $hariIni, 'kemarin' => $kemarin, 'laporan' => $laporan];
    }
}
