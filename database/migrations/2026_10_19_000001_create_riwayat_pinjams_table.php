<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_pinjams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('arsip_id')->nullable()->index();
            // Salinan data berkas, supaya riwayat tetap utuh walau arsip dihapus
            $table->string('nomor');
            $table->string('tahun')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('peminjam');
            $table->string('seksi')->nullable();
            $table->string('no_wa', 20)->nullable();
            $table->date('tanggal_pinjam')->nullable();
            $table->string('durasi_pinjam')->nullable();
            $table->date('jatuh_tempo')->nullable();
            $table->text('keperluan')->nullable();
            $table->string('status')->default('Menunggu'); // Menunggu, Dipinjam, Dikembalikan, Ditolak
            $table->timestamp('disetujui_at')->nullable();
            $table->timestamp('dikembalikan_at')->nullable();
            $table->timestamps();
        });

        // Masukkan pinjaman yang sedang berjalan saat ini agar langsung terpantau
        $hari = ['1 Hari' => 1, '2 Hari' => 2, '3 Hari' => 3, '1 Minggu' => 7];
        foreach (DB::table('arsips')->whereIn('status_pinjam', ['Menunggu', 'Dipinjam'])->get() as $a) {
            $nama = $a->peminjam ?? '-';
            $seksi = null;
            if (preg_match('/^(.*) \((.*)\)$/', $nama, $m)) { $nama = $m[1]; $seksi = $m[2]; }
            $jt = $a->tanggal_pinjam
                ? date('Y-m-d', strtotime($a->tanggal_pinjam . ' +' . ($hari[$a->durasi_pinjam] ?? 7) . ' days'))
                : null;
            DB::table('riwayat_pinjams')->insert([
                'arsip_id' => $a->id, 'nomor' => $a->nomor, 'tahun' => $a->tahun, 'kecamatan' => $a->kecamatan,
                'peminjam' => $nama, 'seksi' => $seksi, 'tanggal_pinjam' => $a->tanggal_pinjam,
                'durasi_pinjam' => $a->durasi_pinjam, 'jatuh_tempo' => $jt, 'keperluan' => $a->keperluan,
                'status' => $a->status_pinjam, 'disetujui_at' => $a->status_pinjam === 'Dipinjam' ? now() : null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pinjams');
    }
};
