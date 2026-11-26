<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rekonsiliasi berubah dari input angka + grafik menjadi arsip PDF (seperti Section):
 * admin mengunggah PDF per periode (mingguan/bulanan/triwulan), aplikasi hanya menampilkan.
 * Data angka lama sengaja dihapus (keputusan user, 26 Nov 2026).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('rekonsiliasis');

        Schema::create('rekonsiliasi_dokumens', function (Blueprint $table) {
            $table->id();
            $table->string('periode', 20); // mingguan | bulanan | triwulan
            $table->string('judul');       // nama file yang tampil di aplikasi
            $table->string('file_pdf');
            $table->unsignedBigInteger('ukuran')->nullable();
            $table->timestamps();

            $table->index('periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekonsiliasi_dokumens');
    }
};
