<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table(name: 'mobil_units', key: 'id', keyType: 'string', incrementing: false)]
#[Unguarded]
class MobilUnitModel extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public function mobil(): BelongsTo
    {
        return $this->belongsTo(MobilModel::class, 'mobil_id');
    }

    public function scopeSearch(Builder $query, string $katakunci): void
    {
        if ($katakunci === '') {
            return;
        }

        $query->where(function (Builder $q) use ($katakunci) {
            $q->where('plat_nomor', 'like', "%{$katakunci}%")
                ->orWhere('warna', 'like', "%{$katakunci}%")
                ->orWhereHas('mobil', function (Builder $mq) use ($katakunci) {
                    $mq->where('nama_mobil', 'like', "%{$katakunci}%")
                        ->orWhere('merk', 'like', "%{$katakunci}%");
                });
        });
    }
}
