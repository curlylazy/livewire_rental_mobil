<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobils', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode_mobil')->unique();
            $table->string('slug')->unique();
            $table->string('tipe_mobil');
            $table->string('merk');
            $table->string('nama_mobil');
            $table->unsignedTinyInteger('kapasitas_penumpang')->default(5);
            $table->string('transmisi')->default('AT');
            $table->string('bahan_bakar')->default('Bensin');
            $table->string('gambar_utama')->nullable();
            $table->json('galeri_gambar')->nullable();
            $table->json('fasilitas')->nullable();
            $table->text('deskripsi_id')->nullable();
            $table->text('deskripsi_en')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobils');
    }
};
