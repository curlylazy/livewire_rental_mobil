<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama_promo');
            $table->enum('tipe', ['long_stay', 'voucher'])->default('long_stay');
            $table->string('kode_promo')->nullable()->unique();
            $table->unsignedInteger('min_hari')->default(1);
            $table->enum('diskon_tipe', ['percentage', 'fixed'])->default('percentage');
            $table->unsignedInteger('diskon_nilai')->default(0);
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_selesai')->nullable();
            $table->unsignedInteger('kuota')->nullable();
            $table->unsignedInteger('terpakai')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promos');
    }
};
