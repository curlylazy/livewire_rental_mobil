<?php

namespace App\Services;

use App\Models\PromoModel;

class PromoService
{
    /**
     * Hitung diskon otomatis dari promo long-stay.
     *
     * @return array{promo: ?PromoModel, diskon_nominal: int, promo_label: ?string}
     */
    public function calculate(int $subtotalSewa, int $jumlahHari): array
    {
        $now = now()->startOfDay();

        $longStayPromo = PromoModel::where('tipe', 'long_stay')
            ->where('is_active', true)
            ->where('min_hari', '<=', max(1, $jumlahHari))
            ->get()
            ->filter(fn (PromoModel $p) => $p->isValidFor($now))
            ->sortByDesc(fn (PromoModel $p) => $p->calculateDiscount($subtotalSewa))
            ->first();

        $longStayDiscount = $longStayPromo ? $longStayPromo->calculateDiscount($subtotalSewa) : 0;

        if ($longStayPromo && $longStayDiscount > 0) {
            return [
                'promo' => $longStayPromo,
                'diskon_nominal' => $longStayDiscount,
                'promo_label' => $longStayPromo->nama_promo,
            ];
        }

        return [
            'promo' => null,
            'diskon_nominal' => 0,
            'promo_label' => null,
        ];
    }
}
