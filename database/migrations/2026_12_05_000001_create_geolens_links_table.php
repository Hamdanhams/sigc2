<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('geolens_links', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['tim', 'sebar']);
            $table->string('kode', 40)->unique();
            $table->string('keterangan')->nullable();
            $table->timestamp('berlaku_sampai')->nullable(); // null = tanpa batas (link tim)
            $table->timestamp('dimatikan_pada')->nullable();
            $table->unsignedInteger('jumlah_dibuka')->default(0);
            $table->timestamp('terakhir_dibuka')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geolens_links');
    }
};
