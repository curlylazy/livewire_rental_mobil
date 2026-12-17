<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('kode_booking')->unique();
            $table->foreignUuid('mobil_id')->constrained('mobils')->cascadeOnDelete();
            $table->foreignUuid('mobil_unit_id')->nullable()->constrained('mobil_units')->nullOnDelete();
            $table->foreignUuid('mobil_tarif_id')->constrained('mobil_tarifs')->cascadeOnDelete();
            $table->foreignUuid('zona_jemput_id')->nullable()->constrained('zona_antar_jemputs')->nullOnDelete();
            $table->foreignUuid('zona_kembali_id')->nullable()->constrained('zona_antar_jemputs')->nullOnDelete();
            $table->string('sumber')->default('web'); // web, offline
            $table->string('nama_penyewa');
            $table->string('no_wa');
            $table->string('email')->nullable();
            $table->dateTime('tanggal_mulai');
            $table->dateTime('tanggal_selesai');
            $table->unsignedInteger('jumlah_hari')->default(1);
            $table->string('lokasi_jemput_detail')->nullable();
            $table->string('lokasi_kembali_detail')->nullable();
            $table->unsignedInteger('subtotal_sewa')->default(0);
            $table->unsignedInteger('biaya_antar_jemput')->default(0);
            $table->unsignedInteger('diskon_nominal')->default(0);
            $table->unsignedInteger('total_harga')->default(0);
            $table->string('tipe_bayar')->default('dp'); // dp, full
            $table->unsignedInteger('nominal_tagihan_awal')->default(0);
            $table->unsignedInteger('total_terbayar')->default(0);
            $table->unsignedInteger('sisa_tagihan')->default(0);
            $table->string('status')->default('pending_payment'); // pending_payment, confirmed, ongoing, completed, cancelled, expired
            $table->dateTime('hold_expires_at')->nullable();
            $table->boolean('setuju_syarat')->default(false);
            $table->text('catatan_penyewa')->nullable();
            $table->string('nama_sopir')->nullable();
            $table->string('no_wa_sopir')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
