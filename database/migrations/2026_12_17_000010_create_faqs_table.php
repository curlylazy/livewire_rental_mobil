<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faqs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('kategori', ['umum', 'lepas_kunci', 'pembayaran', 'pembatalan'])->default('umum');
            $table->string('pertanyaan_id');
            $table->string('pertanyaan_en')->nullable();
            $table->text('jawaban_id');
            $table->text('jawaban_en')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
    }
};
