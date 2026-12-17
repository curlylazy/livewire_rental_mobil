<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table(name: 'mobils', key: 'id', keyType: 'string', incrementing: false)]
#[Unguarded]
class MobilModel extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public function units(): HasMany
    {
        return $this->hasMany(MobilUnitModel::class, 'mobil_id');
    }

    public function tarifs(): HasMany
    {
        return $this->hasMany(MobilTarifModel::class, 'mobil_id');
    }

    public function scopeSearch(Builder $query, string $katakunci): void
    {
        if ($katakunci === '') {
            return;
        }

        $query->where(function (Builder $q) use ($katakunci) {
            $q->where('kode_mobil', 'like', "%{$katakunci}%")
                ->orWhere('tipe_mobil', 'like', "%{$katakunci}%")
                ->orWhere('merk', 'like', "%{$katakunci}%")
                ->orWhere('nama_mobil', 'like', "%{$katakunci}%");
        });
    }

    protected function casts(): array
    {
        return [
            'galeri_gambar' => 'array',
            'fasilitas' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
