<?php

namespace Database\Seeders;

use App\Models\PaketModel;
use Illuminate\Database\Seeder;

class PaketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        PaketModel::withTrashed()->forceDelete();

        $pakets = [
            [
                'tipe_mobil' => 'SUV',
                'merk' => 'Toyota',
                'mobil' => 'Rush',
                'harga' => 450000,
                'gambar' => 'rush.jpg',
                'isDriver' => true,
                'isFuel' => false,
                'fasilitas' => ['Air Mineral', 'AC Dingin', 'Tissue'],
            ],
            [
                'tipe_mobil' => 'SUV',
                'merk' => 'Daihatsu',
                'mobil' => 'Terios',
                'harga' => 400000,
                'gambar' => 'terios.jpg',
                'isDriver' => false,
                'isFuel' => false,
                'fasilitas' => ['Air Mineral', 'Charger HP', 'Audio Bluetooth'],
            ],
            [
                'tipe_mobil' => 'MPV / Keluarga',
                'merk' => 'Toyota',
                'mobil' => 'Avanza',
                'harga' => 350000,
                'gambar' => 'avanza.jpg',
                'isDriver' => false,
                'isFuel' => false,
                'fasilitas' => ['AC Double Blower', 'Air Mineral', 'USB Charger'],
            ],
            [
                'tipe_mobil' => 'MPV / Keluarga',
                'merk' => 'Mitsubishi',
                'mobil' => 'Xpander',
                'harga' => 450000,
                'gambar' => 'xpander.jpg',
                'isDriver' => true,
                'isFuel' => false,
                'fasilitas' => ['Air Mineral', 'AC Dingin', 'Kabin Luas'],
            ],
            [
                'tipe_mobil' => 'Mobil Besar / Keluarga',
                'merk' => 'Toyota',
                'mobil' => 'Innova Reborn',
                'harga' => 750000,
                'gambar' => 'innova-reborn.jpg',
                'isDriver' => true,
                'isFuel' => true,
                'fasilitas' => ['Air Mineral', 'Snack', 'Tissue', 'Captain Seat'],
            ],
            [
                'tipe_mobil' => 'Mobil Besar / Keluarga',
                'merk' => 'Toyota',
                'mobil' => 'Innova Zenix',
                'harga' => 900000,
                'gambar' => 'innova-zenix.jpg',
                'isDriver' => true,
                'isFuel' => true,
                'fasilitas' => ['Air Mineral', 'Snack', 'Panoramic Roof', 'Hybrid Nyaman'],
            ],
            [
                'tipe_mobil' => 'Minibus / Rombongan',
                'merk' => 'Toyota',
                'mobil' => 'HiAce Commuter',
                'harga' => 1100000,
                'gambar' => 'hiace.jpg',
                'isDriver' => true,
                'isFuel' => true,
                'fasilitas' => ['14 Seat', 'AC Dingin', 'Audio Karaoke', 'Air Mineral'],
            ],
            [
                'tipe_mobil' => 'SUV Premium',
                'merk' => 'Toyota',
                'mobil' => 'Fortuner',
                'harga' => 1300000,
                'gambar' => 'fortuner.jpg',
                'isDriver' => true,
                'isFuel' => true,
                'fasilitas' => ['Air Mineral', 'Snack', 'Leather Seat', 'Tissue'],
            ],
            [
                'tipe_mobil' => 'Luxury',
                'merk' => 'Toyota',
                'mobil' => 'Alphard',
                'harga' => 2000000,
                'gambar' => 'alphard.jpg',
                'isDriver' => true,
                'isFuel' => true,
                'fasilitas' => ['Air Mineral', 'Snack', 'Selimut', 'Buah-buahan Segar'],
            ],
            [
                'tipe_mobil' => 'Luxury',
                'merk' => 'Toyota',
                'mobil' => 'Vellfire',
                'harga' => 2200000,
                'gambar' => 'vellfire.jpg',
                'isDriver' => true,
                'isFuel' => true,
                'fasilitas' => ['Air Mineral', 'Snack Premium', 'VIP Lounge Seat', 'Wi-Fi'],
            ],
        ];

        foreach ($pakets as $paket) {
            PaketModel::create($paket);
        }
    }
}
