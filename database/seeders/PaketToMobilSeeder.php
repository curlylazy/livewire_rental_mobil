<?php

namespace Database\Seeders;

use App\Models\MobilModel;
use App\Models\MobilTarifModel;
use App\Models\MobilUnitModel;
use App\Models\PaketModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PaketToMobilSeeder extends Seeder
{
    public function run(): void
    {
        $pakets = PaketModel::all();

        foreach ($pakets as $p) {
            $slug = Str::slug($p->merk.'-'.$p->mobil.'-'.substr((string) $p->kodepaket, 0, 6));

            $mobil = MobilModel::firstOrCreate(
                ['slug' => $slug],
                [
                    'kode_mobil' => 'PKT-'.strtoupper(substr(str_replace('-', '', (string) $p->kodepaket), -6)),
                    'tipe_mobil' => $p->tipe_mobil,
                    'merk' => $p->merk,
                    'nama_mobil' => $p->mobil,
                    'kapasitas_penumpang' => 7,
                    'transmisi' => 'AT',
                    'bahan_bakar' => 'Bensin',
                    'fasilitas' => is_array($p->fasilitas) ? $p->fasilitas : [],
                    'is_active' => true,
                ]
            );

            $layanan = $p->isDriver ? ($p->isFuel ? 'all_in' : 'dengan_sopir') : 'lepas_kunci';
            $namaPaket = $p->isDriver ? ($p->isFuel ? 'All-in (Sopir + BBM)' : 'Dengan Sopir') : 'Lepas Kunci';

            MobilTarifModel::firstOrCreate(
                ['mobil_id' => $mobil->id, 'nama_paket' => $namaPaket],
                [
                    'jenis_layanan' => $layanan,
                    'durasi_jam' => $p->isDriver ? 12 : 24,
                    'harga_per_hari' => (int) $p->harga,
                    'biaya_overtime_per_jam' => 0,
                    'is_driver' => (bool) $p->isDriver,
                    'is_fuel' => (bool) $p->isFuel,
                    'is_active' => true,
                ]
            );

            if ($mobil->units()->count() === 0) {
                MobilUnitModel::create([
                    'mobil_id' => $mobil->id,
                    'plat_nomor' => 'DK '.rand(1000, 9999).' '.strtoupper(Str::random(2)),
                    'status' => 'ready',
                ]);
            }
        }
    }
}
