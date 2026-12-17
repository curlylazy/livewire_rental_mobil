<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zona_antar_jemputs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama_zona');
            $table->unsignedInteger('biaya_antar')->default(0);
            $table->unsignedInteger('biaya_jemput')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zona_antar_jemputs');
    }
};
