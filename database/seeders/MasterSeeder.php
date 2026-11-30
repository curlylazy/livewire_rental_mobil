<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OurServiceModel;
use App\Models\PaketModel;
use App\Models\TestimoniModel;
use App\Models\GaleriModel;

class MasterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Seed Our Services (dipindahkan ke OurServiceSeeder)

        // 2. Seed Paket Rental (dipindahkan ke PaketSeeder)

        // 3. Seed Testimoni
        TestimoniModel::create([
            'nama' => 'Budi Santoso',
            'alamat' => 'Jakarta',
            'isi' => 'Sangat puas dengan pelayanan Bali Car Rental. Mobil Alphard-nya bersih wangi, dan driver-nya sangat profesional serta sabar mengantar keliling Kuta.',
        ]);
        TestimoniModel::create([
            'nama' => 'Siti Aminah',
            'alamat' => 'Surabaya',
            'isi' => 'Sewa Innova lepas kunci mudah sekali prosesnya. Mobil dalam keadaan sehat tanpa kendala selama 4 hari keliling Bali.',
        ]);

        // 4. Seed Galeri (no image files, just record names for now)
        GaleriModel::create([
            'nama' => 'Armada Alphard Luxury',
            'gambar' => '',
        ]);
        GaleriModel::create([
            'nama' => 'Penjemputan Tamu Bandara',
            'gambar' => '',
        ]);
    }
}
