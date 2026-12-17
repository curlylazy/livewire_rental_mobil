<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('metode_jemput')->default('antar')->after('zona_kembali_id'); // ambil_lokasi, antar
            $table->string('metode_kembali')->default('jemput')->after('metode_jemput'); // ambil_lokasi, jemput
            $table->decimal('jemput_lat', 10, 7)->nullable()->after('lokasi_jemput_detail');
            $table->decimal('jemput_lng', 10, 7)->nullable()->after('jemput_lat');
            $table->decimal('kembali_lat', 10, 7)->nullable()->after('lokasi_kembali_detail');
            $table->decimal('kembali_lng', 10, 7)->nullable()->after('kembali_lat');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'metode_jemput',
                'metode_kembali',
                'jemput_lat',
                'jemput_lng',
                'kembali_lat',
                'kembali_lng',
            ]);
        });
    }
};
