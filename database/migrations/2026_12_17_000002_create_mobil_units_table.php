<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mobil_units', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('mobil_id')->constrained('mobils')->cascadeOnDelete();
            $table->string('plat_nomor')->unique();
            $table->string('warna')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('status')->default('ready'); // ready, maintenance, nonaktif
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobil_units');
    }
};
