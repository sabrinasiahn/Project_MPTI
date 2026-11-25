<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('arsips', function (Blueprint $table) {
            $table->id();
            $table->string('nomor');
            $table->string('tahun');
            $table->string('kecamatan'); // Kolom Baru
            $table->string('kelurahan'); // Kolom Baru
            $table->string('nama_file');
            $table->string('pengunggah');
            $table->string('status')->default('Tersimpan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arsips');
    }
};
