<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prediksi_gcs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personil_id')->constrained('personils')->cascadeOnDelete();
            $table->date('bulan'); // selalu tanggal 1
            $table->unsignedInteger('jumlah_data');
            $table->unsignedInteger('jumlah_sesuai');
            $table->timestamps();

            $table->unique(['personil_id', 'bulan']);
            $table->index('bulan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prediksi_gcs');
    }
};
