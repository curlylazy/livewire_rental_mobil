<?php

namespace Database\Seeders;

use App\Models\MobilModel;
use App\Models\MobilTarifModel;
use App\Models\MobilUnitModel;
use Illuminate\Database\Seeder;

class FixDummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Lengkapi data unit fisik yang belum punya warna/tahun
        $colors = ['Hitam', 'Putih', 'Silver', 'Abu-abu'];
        MobilUnitModel::query()->whereNull('warna')->orWhereNull('tahun')->get()->each(function (MobilUnitModel $u, int $i) use ($colors) {
            $u->update([
                'warna' => $u->warna ?: $colors[$i % count($colors)],
                'tahun' => $u->tahun ?: 2023,
            ]);
        });

        // 2. Lengkapi tarif yang belum punya overtime atau include/exclude
        MobilTarifModel::query()->get()->each(function (MobilTarifModel $t) {
            $updates = [];
            if ($t->biaya_overtime_per_jam === 0) {
                $updates['biaya_overtime_per_jam'] = (int) max(35000, round(($t->harga_per_hari * 0.1) / 5000) * 5000);
            }
            if (empty($t->include_items)) {
                $updates['include_items'] = $t->is_driver
                    ? ($t->is_fuel ? ['Sopir profesional', 'BBM rute wisata Bali', 'Unit bersih'] : ['Sopir ramah', 'Unit bersih & terawat'])
                    : ['Unit bersih & wangi', 'Asuransi dasar'];
            }
            if (empty($t->exclude_items)) {
                $updates['exclude_items'] = $t->is_fuel
                    ? ['Parkir & Tol', 'Tiket masuk wisata']
                    : ['BBM', 'Parkir & Tol'];
            }
            if (! empty($updates)) {
                $t->update($updates);
            }
        });

        // 3. Lengkapi deskripsi_id / deskripsi_en mobil yang masih kosong
        MobilModel::query()->whereNull('deskripsi_id')->orWhere('deskripsi_id', '')->get()->each(function (MobilModel $m) {
            $m->update([
                'deskripsi_id' => "{$m->merk} {$m->nama_mobil} ({$m->tipe_mobil}) terawat dan nyaman untuk perjalanan wisata maupun bisnis Anda di Bali.",
                'deskripsi_en' => "Well-maintained {$m->merk} {$m->nama_mobil} ({$m->tipe_mobil}) for a comfortable holiday or business trip in Bali.",
            ]);
        });
    }
}
