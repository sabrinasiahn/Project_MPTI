<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nama_lengkap')) { $table->string('nama_lengkap')->nullable(); }
            if (!Schema::hasColumn('users', 'tempat_lahir'))  { $table->string('tempat_lahir', 100)->nullable(); }
            if (!Schema::hasColumn('users', 'tanggal_lahir')) { $table->date('tanggal_lahir')->nullable(); }
            if (!Schema::hasColumn('users', 'jabatan'))       { $table->string('jabatan', 100)->nullable(); }
            if (!Schema::hasColumn('users', 'foto'))          { $table->string('foto')->nullable(); }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nama_lengkap', 'tempat_lahir', 'tanggal_lahir', 'jabatan', 'foto']);
        });
    }
};
