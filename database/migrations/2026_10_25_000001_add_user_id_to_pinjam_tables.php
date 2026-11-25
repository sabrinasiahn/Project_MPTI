<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Mengikat pinjaman ke AKUN peminjam (bukan hanya nama seksi),
// supaya hanya peminjam yang bisa mengembalikan dan melihat riwayatnya.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_pinjams', function (Blueprint $table) {
            if (!Schema::hasColumn('riwayat_pinjams', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->index()->after('arsip_id');
            }
        });
        Schema::table('arsips', function (Blueprint $table) {
            if (!Schema::hasColumn('arsips', 'peminjam_user_id')) {
                $table->unsignedBigInteger('peminjam_user_id')->nullable()->after('peminjam');
            }
        });

        // Isi data lama: cocokkan nama peminjam dengan nama lengkap akun di seksi yang sama.
        // Hanya dipakai jika cocoknya tepat satu akun; sisanya dibiarkan kosong (tetap bisa diurus seksinya).
        $users = DB::table('users')->where('role', 'pegawai')->get();
        foreach (DB::table('riwayat_pinjams')->whereNull('user_id')->get() as $r) {
            $cocok = $users->filter(fn ($u) => $u->nama_seksi === $r->seksi
                && $u->nama_lengkap
                && mb_strtolower(trim($u->nama_lengkap)) === mb_strtolower(trim($r->peminjam)));
            if ($cocok->count() === 1) {
                DB::table('riwayat_pinjams')->where('id', $r->id)->update(['user_id' => $cocok->first()->id]);
            }
        }
        foreach (DB::table('arsips')->whereIn('status_pinjam', ['Menunggu', 'Dipinjam'])->get() as $a) {
            $r = DB::table('riwayat_pinjams')->where('arsip_id', $a->id)
                ->whereIn('status', ['Menunggu', 'Dipinjam'])->orderByDesc('id')->first();
            if ($r && $r->user_id) {
                DB::table('arsips')->where('id', $a->id)->update(['peminjam_user_id' => $r->user_id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('riwayat_pinjams', function (Blueprint $table) { $table->dropColumn('user_id'); });
        Schema::table('arsips', function (Blueprint $table) { $table->dropColumn('peminjam_user_id'); });
    }
};
