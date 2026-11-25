<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('arsips', function (Blueprint $table) {
            $table->string('status_pinjam')->default('Tersedia')->after('status');
            $table->string('peminjam')->nullable()->after('status_pinjam');
        });
    }

    public function down()
    {
        Schema::table('arsips', function (Blueprint $table) {
            $table->dropColumn(['status_pinjam', 'peminjam']);
        });
    }
};