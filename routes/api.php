<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\ProduksiController;
use App\Http\Controllers\Api\FsbsController;
use App\Http\Controllers\Api\PetaLayerController;
use App\Http\Controllers\Api\MasterDataController;
use App\Http\Controllers\Api\SebaranFsbsController;
use App\Http\Controllers\Api\PetaSebaranController;
use App\Http\Controllers\Api\PetaBlockModelController;
use App\Http\Controllers\Api\SectionDokumenController;
use App\Http\Controllers\Api\ApprovalController;
use App\Http\Controllers\Api\ArsipLaporanController;
use App\Http\Controllers\Api\PrediksiGcController;
use App\Http\Controllers\Api\SerahTerimaController;
use App\Http\Controllers\Api\FsbsApprovalController;
use App\Http\Controllers\Api\MyFsbsController;
use App\Http\Controllers\Api\RekonsiliasiController;
use App\Http\Controllers\Api\SafetyMeetingController;
use App\Http\Controllers\Api\AkunController;
use App\Http\Controllers\Api\LoginSlideController;
use App\Http\Controllers\Api\CutiController;
use App\Http\Controllers\Api\CutiApprovalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PermintaanController;

// ================= PUBLIC (tanpa login) =================
Route::post('/login', [AuthController::class, 'login']);
Route::post('/login-pengawas', [AuthController::class, 'loginPengawas']);
Route::post('/login-tamu', [AuthController::class, 'loginTamu'])->middleware('throttle:20,1');
Route::get('/login-slides', [LoginSlideController::class, 'index'])->middleware('throttle:60,1');
// Loop: sampel referensi (publik, supaya bisa dipakai dari layar login tanpa akun)
Route::get('/loop/sampel', [\App\Http\Controllers\Api\LoopController::class, 'sampel'])->middleware('throttle:30,1');

// ================= PROTECTED (wajib login) =================
// BatasiTamu: akun Tamu hanya boleh membaca daftar di TamuService.
Route::middleware(['auth:sanctum', \App\Http\Middleware\BatasiTamu::class])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', function (Request $request) {
        return $request->user();
    });

    Route::post('/upload-foto', [UploadController::class, 'uploadFoto']);
    Route::post('/upload-signature', [UploadController::class, 'signature'])->middleware('throttle:api-akun');

    // Produksi
    Route::post('/produksi', [ProduksiController::class, 'store']);
    Route::get('/produksi', [ProduksiController::class, 'index']);
    Route::get('/produksi/{id}', [ProduksiController::class, 'show']);
    Route::put('/produksi/{id}', [ProduksiController::class, 'update']);
    Route::get('/my-produksi', [ProduksiController::class, 'myReports']);

    // FSBS
    Route::post('/fsbs', [FsbsController::class, 'store']);
    Route::get('/fsbs', [FsbsController::class, 'index']);
    Route::get('/fsbs/peta', [FsbsController::class, 'peta']);
    Route::patch('/fsbs/ni', [FsbsController::class, 'updateNi'])->middleware('throttle:api-akun');

    // Status & revisi FSBS milik Personil (per grup Front + Tanggal)
    Route::get('/my-fsbs', [MyFsbsController::class, 'index']);
    Route::get('/my-fsbs/plots', [MyFsbsController::class, 'plots']);
    Route::put('/my-fsbs/revisi', [MyFsbsController::class, 'revise']);

    // Serah terima shift: laporan Produksi hari ini & kemarin (khusus Personil)
    Route::get('/serah-terima', [SerahTerimaController::class, 'index'])->middleware('throttle:api-akun');

    // Kesesuaian prediksi GC per bulan (Personil: miliknya; Pengawas & WUH: semua)
    Route::get('/prediksi-gc', [PrediksiGcController::class, 'index']);

    // Rekonsiliasi (BM vs Real per minggu)
    Route::get('/rekonsiliasi', [RekonsiliasiController::class, 'index']);
    Route::get('/rekonsiliasi/{id}/download', [RekonsiliasiController::class, 'download'])->name('api.rekonsiliasi.download');

    // Akun: ganti password sendiri (Personil & User Pegawai). Dibatasi agar password lama tidak bisa ditebak berulang.
    Route::put('/akun/password', [AkunController::class, 'gantiPassword'])->middleware('throttle:akun-password');

    // Cuti: pengajuan (Personil) dan approval (Pengawas Senior -> Work Unit Head)
    Route::get('/cuti', [CutiController::class, 'index']);
    Route::get('/cuti/hitung', [CutiController::class, 'hitung']);
    Route::post('/cuti', [CutiController::class, 'store']);
    Route::get('/cuti/{id}', [CutiController::class, 'show']);
    Route::get('/approval/cuti', [CutiApprovalController::class, 'index']);
    Route::patch('/approval/cuti/{id}/approve', [CutiApprovalController::class, 'approve']);
    Route::patch('/approval/cuti/{id}/reject', [CutiApprovalController::class, 'reject']);

    // Arsip Safety Meeting (hanya User Pegawai; tanpa endpoint hapus/edit keterangan)
    Route::get('/safety-meeting', [SafetyMeetingController::class, 'index']);
    Route::post('/safety-meeting', [SafetyMeetingController::class, 'store']);
    Route::get('/safety-meeting/{id}', [SafetyMeetingController::class, 'show']);
    Route::put('/safety-meeting/{id}/foto', [SafetyMeetingController::class, 'updateFoto']);

    // Peta Layer
    Route::get('/peta',[PetaLayerController::class, 'index']);
    Route::get('/peta/{id}/download', [PetaLayerController::class, 'download'])->name('api.peta.download');

    // Master Data
    Route::get('/master/fronts', [MasterDataController::class, 'fronts']);
    Route::get('/master/personils', [MasterDataController::class, 'personils']);
    Route::get('/master/user-pegawais', [MasterDataController::class, 'userPegawais']);

    // Peta Block Model (+ titik sebaran FSBS per peta)
    Route::get('/peta-block-model', [PetaBlockModelController::class, 'index']);
    Route::get('/peta-block-model/{id}/download', [PetaBlockModelController::class, 'download'])->name('api.peta-block-model.download');
    Route::get('/peta-block-model/{id}/sebaran', [PetaBlockModelController::class, 'sebaran']);

    // Section: dokumen PDF per Front
    Route::get('/section', [SectionDokumenController::class, 'index']);
    Route::get('/section/{id}/download', [SectionDokumenController::class, 'download'])->name('api.section.download');

    // Sebaran FSBS + Peta Sebaran: HANYA untuk APK lama. Peta Sebaran sudah dihapus
    // (digantikan Peta Block Model), endpoint-nya mengembalikan daftar kosong.
    Route::get('/sebaran-fsbs/{front}', [SebaranFsbsController::class, 'byFront']);
    Route::get('/peta-sebaran', [PetaSebaranController::class, 'index']);
    Route::get('/peta-sebaran/{id}/download', [PetaSebaranController::class, 'download'])->name('api.peta-sebaran.download');

    // Approval Produksi
    Route::get('/approval/produksi', [ApprovalController::class, 'index']);
    Route::patch('/approval/produksi/{id}/approve', [ApprovalController::class, 'approve']);
    Route::patch('/approval/produksi/{id}/reject', [ApprovalController::class, 'reject']);

    // Approval FSBS (per grup Front + Tanggal)
    Route::get('/approval/fsbs', [FsbsApprovalController::class, 'index']);
    Route::get('/approval/fsbs/plots', [FsbsApprovalController::class, 'show']);
    Route::patch('/approval/fsbs/approve', [FsbsApprovalController::class, 'approve']);
    Route::patch('/approval/fsbs/reject', [FsbsApprovalController::class, 'reject']);

    // Arsip Laporan: PDF Produksi & FSBS yang sudah disetujui (Pengawas & Work Unit Head)
    Route::get('/arsip/produksi', [ArsipLaporanController::class, 'produksi']);
    Route::get('/arsip/fsbs', [ArsipLaporanController::class, 'fsbs']);
    Route::middleware('throttle:api-akun')->group(function () {
        Route::get('/arsip/produksi/{id}/pdf', [ArsipLaporanController::class, 'pdfProduksi'])->whereNumber('id');
        Route::get('/arsip/produksi/tanggal/{tanggal}/pdf', [ArsipLaporanController::class, 'pdfProduksiHarian'])
            ->where('tanggal', '\d{4}-\d{2}-\d{2}');
        Route::get('/arsip/fsbs/pdf', [ArsipLaporanController::class, 'pdfFsbs']);
    });

    Route::post('/permintaan', [PermintaanController::class, 'store']);
    Route::get('/permintaan', [PermintaanController::class, 'index']);
    Route::get('/permintaan/{id}', [PermintaanController::class, 'show']);
    Route::get('/permintaan/{id}/download-hasil', [PermintaanController::class, 'downloadHasil'])->name('api.permintaan.download');
});
