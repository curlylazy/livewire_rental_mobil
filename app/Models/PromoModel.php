<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Table('promos')]
#[Unguarded]
class PromoModel extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'min_hari' => 'integer',
            'diskon_nilai' => 'integer',
            'berlaku_mulai' => 'date',
            'berlaku_selesai' => 'date',
            'kuota' => 'integer',
            'terpakai' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function isValidFor(?CarbonInterface $date = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $date ??= now()->startOfDay();

        if ($this->berlaku_mulai && $date->lt($this->berlaku_mulai->startOfDay())) {
            return false;
        }

        if ($this->berlaku_selesai && $date->gt($this->berlaku_selesai->endOfDay())) {
            return false;
        }

        if ($this->kuota !== null && $this->terpakai >= $this->kuota) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(int $subtotal): int
    {
        if ($subtotal <= 0 || $this->diskon_nilai <= 0) {
            return 0;
        }

        if ($this->diskon_tipe === 'percentage') {
            $pct = min(100, $this->diskon_nilai);
            return (int) floor(($subtotal * $pct) / 100);
        }

        return min($subtotal, $this->diskon_nilai);
    }
}
