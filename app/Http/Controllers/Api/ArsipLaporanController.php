<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ArsipLaporanService;
use App\Services\FsbsPdfService;
use App\Services\ProduksiPdfService;
use Illuminate\Http\Request;

class ArsipLaporanController extends Controller
{
    public function __construct(private ArsipLaporanService $arsip)
    {
    }

    private function user(Request $request)
    {
        $user = $request->user();
        abort_unless($this->arsip->bolehAkses($user), 403, 'Arsip Laporan hanya untuk Pengawas dan Work Unit Head');

        return $user;
    }

    public function produksi(Request $request)
    {
        $user = $this->user($request);
        $data = $request->validate(['bulan' => 'required|date_format:Y-m']);

        return response()->json($this->arsip->daftarProduksi($user, $data['bulan']));
    }

    public function fsbs(Request $request)
    {
        $user = $this->user($request);
        $data = $request->validate(['bulan' => 'required|date_format:Y-m']);

        return response()->json($this->arsip->daftarFsbs($user, $data['bulan']));
    }

    public function pdfProduksi(Request $request, int $id)
    {
        $laporan = $this->arsip->laporanProduksi($this->user($request), id: $id);

        return $this->kirimProduksi($laporan, "produksi_$id.pdf");
    }

    public function pdfProduksiHarian(Request $request, string $tanggal)
    {
        $laporan = $this->arsip->laporanProduksi($this->user($request), tanggal: $tanggal);

        return $this->kirimProduksi($laporan, "produksi_$tanggal.pdf");
    }

    public function pdfFsbs(Request $request)
    {
        $user = $this->user($request);
        $data = $request->validate([
            'front' => 'required|string|max:20',
            'tanggal' => 'required|date_format:Y-m-d',
        ]);

        abort_unless(
            $this->arsip->bolehFsbs($user, $data['front'], $data['tanggal']),
            404,
            'Laporan tidak ditemukan atau belum disetujui seluruhnya'
        );

        $pdf = app(FsbsPdfService::class)->generate(
            $data['front'],
            $data['tanggal'],
            $data['tanggal'],
            $this->arsip->pengawasFsbs($data['front'], $data['tanggal'])
        );

        return $this->kirim($pdf->output(), "fsbs_{$data['tanggal']}.pdf");
    }

    private function kirimProduksi($laporan, string $nama)
    {
        abort_if($laporan->isEmpty(), 404, 'Laporan tidak ditemukan atau belum disetujui');

        // null: penanda tangan diambil dari Work Unit Head yang menyetujui tiap laporan.
        return $this->kirim(app(ProduksiPdfService::class)->generate($laporan, null)->output(), $nama);
    }

    private function kirim(string $isi, string $nama)
    {
        return response($isi, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"$nama\"",
        ]);
    }
}
