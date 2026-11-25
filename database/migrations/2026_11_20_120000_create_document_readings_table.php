<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('document_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arsip_id')->unique()->constrained('arsips')->cascadeOnDelete();
            $table->char('source_sha256',64);
            $table->longText('text');
            $table->string('model')->nullable();
            $table->timestamp('read_at');
        });
    }
    public function down(): void { Schema::dropIfExists('document_readings'); }
};
