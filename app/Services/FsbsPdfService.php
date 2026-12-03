<?php

namespace App\Services;

use App\Models\Fsbs;
use App\Models\Front;
use App\Models\UserPegawai;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class FsbsPdfService
{
    /**
     * Ringkasan plot Front + rentang tanggal (WITA) yang belum disetujui, mis. "12 Menunggu Pengawas, 3 Ditolak".
     * Kosong bila semuanya sudah disetujui. PDF hanya boleh dibuat bila hasilnya kosong.
     */
    public function ringkasBelumDisetujui(string $frontInisial, string $tanggalMulai, string $tanggalSelesai): string
    {
        $records = Fsbs::where('front', $frontInisial)
            ->tanggalWita($tanggalMulai, $tanggalSelesai)
            ->where('status_approval', '!=', 'disetujui')
            ->get(['id', 'status_approval']);

        return CapDokumenService::ringkasBelumDisetujui($records);
    }

    public function generate(string $frontInisial, string $tanggalMulai, string $tanggalSelesai, ?int $userPegawaiId)
    {
        $front = Front::where('inisial', $frontInisial)->first();
        $userPegawai = UserPegawai::find($userPegawaiId);
        $userPegawaiTtd = $this->getTtdBase64($userPegawai?->ttd);

        $tanggalList = [];
        $current = Carbon::parse($tanggalMulai);
        $end = Carbon::parse($tanggalSelesai);

        while ($current->lte($end)) {
            $tanggalList[] = $current->format('Y-m-d');
            $current->addDay();
        }

        // Kelompokkan jadi pasangan 2 tanggal per halaman
        $halaman = [];
        foreach (array_chunk($tanggalList, 2) as $pasangan) {
            $sisi = [];
            foreach ($pasangan as $tanggal) {
                $records = Fsbs::where('front', $frontInisial)
                    ->tanggalWita($tanggal)
                    ->with('personil')
                    ->orderBy('created_at')
                    ->get();

                $personilPertama = $records->first()?->personil;

                $sisi[] = [
                    'tanggal' => $tanggal,
                    'hari' => Carbon::parse($tanggal)->locale('id')->translatedFormat('l'),
                    'lokasi' => $front->lokasi ?? '-',
                    'records' => $records,
                    'personilNama' => $personilPertama?->nama,
                    'personilTtd' => $this->getTtdBase64($personilPertama?->ttd),
                ];
            }
            $halaman[] = $sisi;
        }
        // Satu halaman memuat 2 tanggal: yang plotnya terbanyak menentukan kerapatan halaman itu.
        // Keterangan yang melipat (+- 28 huruf per baris) menambah kira-kira 0,6 tinggi baris.
        $padat = array_map(fn(array $sisi) => PdfKepadatan::tingkat(
            max(array_map(fn(array $data) => $data['records']->sum(
                fn($r) => 1 + 0.6 * max(0, (int) ceil(mb_strlen((string) $r->keterangan) / 28) - 1)
            ), $sisi)),
            PdfKepadatan::FSBS
        ), $halaman);

        $logoBase64 = $this->getLogoBase64();
        $pdf = Pdf::loadView('pdf.pengantar-sample-fsbs', [
            'halaman' => $halaman,
            'padat' => $padat,
            'userPegawai' => $userPegawai,
            'userPegawaiTtd' => $userPegawaiTtd,
            'logoBase64' => $logoBase64,
            'capDokumen' => CapDokumenService::teks(),
        ])->setPaper('a4', 'landscape');

        return $pdf;
    }

    protected function getTtdBase64(?string $path): ?string
    {
        if (!$path) return null;

        $fullPath = storage_path('app/private/' . $path);

        if (!file_exists($fullPath)) return null;

        $data = base64_encode(file_get_contents($fullPath));
        $mime = mime_content_type($fullPath);

        return "data:$mime;base64,$data";
    }
    protected function getLogoBase64(): ?string
    {
        $path = public_path('images/logo-antam.png');

        if (!file_exists($path)) return null;

        $data = base64_encode(file_get_contents($path));

        return "data:image/png;base64,$data";
    }
}
