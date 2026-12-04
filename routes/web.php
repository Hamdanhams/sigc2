<?php

use App\Http\Controllers\LoopWebController;
use Illuminate\Support\Facades\Route;

// Halaman utama langsung ke panel admin.
Route::redirect('/', '/admin');

// GeoLens (dulu "Loop"), versi web: tanpa login, tetapi hanya lewat link berkode (diatur di admin
// "Link GeoLens"). Pencocokan foto jalan di browser.
// Endpoint DATA tetap /api/loop/sampel (dipakai aplikasi Flutter; jangan diganti).
// Alamat tanpa kode ditutup permanen (termasuk alamat lama /loop).
Route::get('/geolens', [LoopWebController::class, 'nonaktif'])->name('geolens');
Route::get('/loop', [LoopWebController::class, 'nonaktif']);
Route::get('/geolens/foto/{code}', [LoopWebController::class, 'foto'])
    ->where('code', '[A-Za-z0-9._-]+')->middleware('throttle:60,1');
Route::get('/geolens/model/{versi}.onnx', [LoopWebController::class, 'model'])
    ->where('versi', '[A-Za-z0-9._-]+');
Route::get('/geolens/{kode}', [LoopWebController::class, 'halaman'])
    ->where('kode', '[A-Za-z0-9-]+')->middleware('throttle:60,1');
