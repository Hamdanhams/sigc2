<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produksis', function (Blueprint $table) {
            // Work Unit Head yang menyetujui (dipakai untuk tanda tangan PDF di Arsip Laporan).
            $table->foreignId('disetujui_wuh_oleh')->nullable()->after('ditolak_oleh_jabatan')
                ->constrained('user_pegawais')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('produksis', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disetujui_wuh_oleh');
        });
    }
};
