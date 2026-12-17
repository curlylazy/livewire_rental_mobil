<?php

namespace Database\Seeders;

use App\Models\AppSettingModel;
use App\Models\MobilModel;
use App\Models\MobilTarifModel;
use App\Models\MobilUnitModel;
use App\Models\ZonaAntarJemputModel;
use Illuminate\Database\Seeder;

class RentalFase1Seeder extends Seeder
{
    public function run(): void
    {
        // 1. Default App Settings
        AppSettingModel::setVal('payment_mode', 'both', 'payment');
        AppSettingModel::setVal('dp_type', 'percentage', 'payment');
        AppSettingModel::setVal('dp_value', 30, 'payment');
        AppSettingModel::setVal('payment_hold_minutes', 60, 'booking');
        AppSettingModel::setVal('whatsapp_number', '6289652764880', 'general');
        AppSettingModel::setVal('lepas_kunci_requirements', [
            'Wajib menunjukkan KTP asli & SIM A aktif saat serah terima kunci',
            'Bersedia difoto bersama unit saat serah terima',
            'Verifikasi dokumen dilakukan langsung saat serah terima unit',
        ], 'booking');

        // 2. Zona Antar-Jemput Bali (per Kecamatan)
        $zonas = [
            ['nama_zona' => 'Kuta (Bandara / Seminyak / Legian)', 'biaya_antar' => 0, 'biaya_jemput' => 0],
            ['nama_zona' => 'Kuta Utara (Canggu / Kerobokan)', 'biaya_antar' => 50000, 'biaya_jemput' => 50000],
            ['nama_zona' => 'Kuta Selatan (Jimbaran / Nusa Dua / Uluwatu)', 'biaya_antar' => 75000, 'biaya_jemput' => 75000],
            ['nama_zona' => 'Denpasar Selatan (Sanur)', 'biaya_antar' => 50000, 'biaya_jemput' => 50000],
            ['nama_zona' => 'Denpasar Barat', 'biaya_antar' => 50000, 'biaya_jemput' => 50000],
            ['nama_zona' => 'Denpasar Timur', 'biaya_antar' => 50000, 'biaya_jemput' => 50000],
            ['nama_zona' => 'Denpasar Utara', 'biaya_antar' => 50000, 'biaya_jemput' => 50000],
            ['nama_zona' => 'Mengwi', 'biaya_antar' => 75000, 'biaya_jemput' => 75000],
            ['nama_zona' => 'Ubud', 'biaya_antar' => 100000, 'biaya_jemput' => 100000],
            ['nama_zona' => 'Sukawati', 'biaya_antar' => 75000, 'biaya_jemput' => 75000],
            ['nama_zona' => 'Gianyar', 'biaya_antar' => 100000, 'biaya_jemput' => 100000],
            ['nama_zona' => 'Tabanan', 'biaya_antar' => 125000, 'biaya_jemput' => 125000],
        ];

        foreach ($zonas as $z) {
            ZonaAntarJemputModel::updateOrCreate(
                ['nama_zona' => $z['nama_zona']],
                [
                    'biaya_antar' => $z['biaya_antar'],
                    'biaya_jemput' => $z['biaya_jemput'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Master Mobil + Unit Fisik + Variasi Tarif
        $mobils = [
            [
                'kode_mobil' => 'MBL-BRIO1',
                'slug' => 'honda-brio-rs-mbl-brio1',
                'tipe_mobil' => 'City Car',
                'merk' => 'Honda',
                'nama_mobil' => 'Brio RS',
                'kapasitas_penumpang' => 5,
                'transmisi' => 'AT',
                'bahan_bakar' => 'Bensin',
                'fasilitas' => ['AC Dingin', 'Audio Bluetooth', 'USB Charger', 'Irit BBM'],
                'deskripsi_id' => 'City car lincah dan irit bahan bakar, cocok untuk menjelajah jalanan Canggu, Seminyak, dan Kuta.',
                'deskripsi_en' => 'Agile and fuel-efficient city car, ideal for exploring Canggu, Seminyak, and Kuta.',
                'units' => [
                    ['plat_nomor' => 'DK 1102 AB', 'warna' => 'Putih', 'tahun' => 2023, 'status' => 'ready'],
                    ['plat_nomor' => 'DK 1458 AC', 'warna' => 'Kuning', 'tahun' => 2024, 'status' => 'ready'],
                ],
                'tarifs' => [
                    [
                        'nama_paket' => 'Lepas Kunci 24 Jam',
                        'jenis_layanan' => 'lepas_kunci',
                        'durasi_jam' => 24,
                        'harga_per_hari' => 300000,
                        'biaya_overtime_per_jam' => 35000,
                        'is_driver' => false,
                        'is_fuel' => false,
                        'include_items' => ['Unit bersih & terawat', 'Asuransi dasar'],
                        'exclude_items' => ['BBM', 'Parkir & Tol'],
                    ],
                    [
                        'nama_paket' => 'Dengan Sopir 12 Jam',
                        'jenis_layanan' => 'dengan_sopir',
                        'durasi_jam' => 12,
                        'harga_per_hari' => 450000,
                        'biaya_overtime_per_jam' => 45000,
                        'is_driver' => true,
                        'is_fuel' => false,
                        'include_items' => ['Sopir berpengalaman', 'Unit bersih'],
                        'exclude_items' => ['BBM', 'Parkir & Tol', 'Uang makan sopir (opsional)'],
                    ],
                ],
            ],
            [
                'kode_mobil' => 'MBL-AVZ01',
                'slug' => 'toyota-avanza-veloz-mbl-avz01',
                'tipe_mobil' => 'MPV',
                'merk' => 'Toyota',
                'nama_mobil' => 'Avanza Veloz',
                'kapasitas_penumpang' => 7,
                'transmisi' => 'AT',
                'bahan_bakar' => 'Bensin',
                'fasilitas' => ['AC Double Blower', 'Apple CarPlay', 'Kamera Mundur', 'Bagasi Luas'],
                'deskripsi_id' => 'MPV favorit keluarga di Bali dengan kabin lega dan suspensi nyaman untuk perjalanan jauh.',
                'deskripsi_en' => 'Favorite family MPV in Bali with spacious cabin and comfortable suspension for long trips.',
                'units' => [
                    ['plat_nomor' => 'DK 1820 AD', 'warna' => 'Hitam', 'tahun' => 2023, 'status' => 'ready'],
                    ['plat_nomor' => 'DK 1921 AE', 'warna' => 'Silver', 'tahun' => 2024, 'status' => 'ready'],
                    ['plat_nomor' => 'DK 1775 AF', 'warna' => 'Putih', 'tahun' => 2022, 'status' => 'maintenance'],
                ],
                'tarifs' => [
                    [
                        'nama_paket' => 'Lepas Kunci 24 Jam',
                        'jenis_layanan' => 'lepas_kunci',
                        'durasi_jam' => 24,
                        'harga_per_hari' => 350000,
                        'biaya_overtime_per_jam' => 40000,
                        'is_driver' => false,
                        'is_fuel' => false,
                        'include_items' => ['Unit bersih & wangi', 'Asuransi dasar'],
                        'exclude_items' => ['BBM', 'Parkir & Tol'],
                    ],
                    [
                        'nama_paket' => 'All-in (Sopir + BBM) 12 Jam',
                        'jenis_layanan' => 'all_in',
                        'durasi_jam' => 12,
                        'harga_per_hari' => 650000,
                        'biaya_overtime_per_jam' => 50000,
                        'is_driver' => true,
                        'is_fuel' => true,
                        'include_items' => ['Sopir ramah', 'BBM rute wisata Bali'],
                        'exclude_items' => ['Tiket masuk wisata', 'Parkir & Tol'],
                    ],
                ],
            ],
            [
                'kode_mobil' => 'MBL-ZNX01',
                'slug' => 'toyota-innova-zenix-mbl-znx01',
                'tipe_mobil' => 'MPV',
                'merk' => 'Toyota',
                'nama_mobil' => 'Innova Zenix',
                'kapasitas_penumpang' => 7,
                'transmisi' => 'AT',
                'bahan_bakar' => 'Hybrid',
                'fasilitas' => ['Captain Seat', 'Panoramic Sunroof', 'AC Digital', 'USB Type-C'],
                'deskripsi_id' => 'Kenyamanan premium untuk keluarga maupun perjalanan bisnis di Bali dengan teknologi hybrid yang senyap.',
                'deskripsi_en' => 'Premium comfort for family or business trips in Bali with quiet hybrid technology.',
                'units' => [
                    ['plat_nomor' => 'DK 1008 ZN', 'warna' => 'Hitam', 'tahun' => 2024, 'status' => 'ready'],
                    ['plat_nomor' => 'DK 1009 ZN', 'warna' => 'Putih', 'tahun' => 2024, 'status' => 'ready'],
                ],
                'tarifs' => [
                    [
                        'nama_paket' => 'Lepas Kunci 24 Jam',
                        'jenis_layanan' => 'lepas_kunci',
                        'durasi_jam' => 24,
                        'harga_per_hari' => 750000,
                        'biaya_overtime_per_jam' => 75000,
                        'is_driver' => false,
                        'is_fuel' => false,
                        'include_items' => ['Unit premium', 'Asuransi dasar'],
                        'exclude_items' => ['BBM', 'Parkir & Tol'],
                    ],
                    [
                        'nama_paket' => 'All-in (Sopir + BBM) 12 Jam',
                        'jenis_layanan' => 'all_in',
                        'durasi_jam' => 12,
                        'harga_per_hari' => 1100000,
                        'biaya_overtime_per_jam' => 90000,
                        'is_driver' => true,
                        'is_fuel' => true,
                        'include_items' => ['Sopir profesional', 'BBM'],
                        'exclude_items' => ['Parkir & Tol', 'Tiket wisata'],
                    ],
                ],
            ],
            [
                'kode_mobil' => 'MBL-ALP01',
                'slug' => 'toyota-alphard-transformer-mbl-alp01',
                'tipe_mobil' => 'Luxury',
                'merk' => 'Toyota',
                'nama_mobil' => 'Alphard',
                'kapasitas_penumpang' => 7,
                'transmisi' => 'AT',
                'bahan_bakar' => 'Bensin',
                'fasilitas' => ['Executive Lounge Seat', 'Sunroof', 'Ambient Light', 'Air Mineral'],
                'deskripsi_id' => 'Layanan VIP untuk tamu penting, acara pernikahan, atau liburan mewah di Pulau Dewata.',
                'deskripsi_en' => 'VIP service for executive guests, weddings, or luxury holidays in Bali.',
                'units' => [
                    ['plat_nomor' => 'DK 88 VIP', 'warna' => 'Hitam', 'tahun' => 2023, 'status' => 'ready'],
                ],
                'tarifs' => [
                    [
                        'nama_paket' => 'VIP All-in (Sopir + BBM) 12 Jam',
                        'jenis_layanan' => 'all_in',
                        'durasi_jam' => 12,
                        'harga_per_hari' => 2500000,
                        'biaya_overtime_per_jam' => 200000,
                        'is_driver' => true,
                        'is_fuel' => true,
                        'include_items' => ['Sopir berseragam rapi', 'BBM', 'Air mineral'],
                        'exclude_items' => ['Parkir & Tol', 'Tiket wisata'],
                    ],
                ],
            ],
        ];

        foreach ($mobils as $item) {
            $units = $item['units'];
            $tarifs = $item['tarifs'];
            unset($item['units'], $item['tarifs']);

            $mobil = MobilModel::updateOrCreate(
                ['kode_mobil' => $item['kode_mobil']],
                array_merge($item, ['is_active' => true])
            );

            foreach ($units as $u) {
                MobilUnitModel::updateOrCreate(
                    ['plat_nomor' => $u['plat_nomor']],
                    array_merge($u, ['mobil_id' => $mobil->id])
                );
            }

            foreach ($tarifs as $t) {
                MobilTarifModel::updateOrCreate(
                    ['mobil_id' => $mobil->id, 'nama_paket' => $t['nama_paket']],
                    array_merge($t, ['is_active' => true])
                );
            }
        }
    }
}
