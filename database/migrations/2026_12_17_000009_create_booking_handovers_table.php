<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_handovers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->boolean('ktp_terverifikasi')->default(false);
            $table->boolean('sim_terverifikasi')->default(false);
            $table->unsignedInteger('km_keluar')->nullable();
            $table->string('bbm_keluar')->nullable();
            $table->json('foto_keluar')->nullable();
            $table->dateTime('waktu_keluar')->nullable();
            $table->unsignedInteger('km_kembali')->nullable();
            $table->string('bbm_kembali')->nullable();
            $table->json('foto_kembali')->nullable();
            $table->dateTime('waktu_kembali')->nullable();
            $table->unsignedInteger('biaya_overtime_aktual')->default(0);
            $table->unsignedInteger('biaya_kerusakan_lainnya')->default(0);
            $table->text('catatan_serah_terima')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_handovers');
    }
};
