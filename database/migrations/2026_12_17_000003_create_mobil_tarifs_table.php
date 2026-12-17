<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobil_tarifs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('mobil_id')->constrained('mobils')->cascadeOnDelete();
            $table->string('nama_paket');
            $table->string('jenis_layanan')->default('lepas_kunci'); // lepas_kunci, dengan_sopir, all_in
            $table->unsignedSmallInteger('durasi_jam')->default(24);
            $table->unsignedInteger('harga_per_hari');
            $table->unsignedInteger('biaya_overtime_per_jam')->default(0);
            $table->boolean('is_driver')->default(false);
            $table->boolean('is_fuel')->default(false);
            $table->json('include_items')->nullable();
            $table->json('exclude_items')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobil_tarifs');
    }
};
