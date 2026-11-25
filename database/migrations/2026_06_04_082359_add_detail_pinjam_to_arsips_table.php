<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('arsips', function (Blueprint $table) {
            // Menambahkan kolom baru setelah kolom peminjam yang sudah ada
            $table->date('tanggal_pinjam')->nullable()->after('peminjam');
            $table->string('durasi_pinjam')->nullable()->after('tanggal_pinjam');
            $table->text('keperluan')->nullable()->after('durasi_pinjam');
        });
    }

    public function down()
    {
        Schema::table('arsips', function (Blueprint $table) {
            $table->dropColumn(['tanggal_pinjam', 'durasi_pinjam', 'keperluan']);
        });
    }
};