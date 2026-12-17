<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table(name: 'zona_antar_jemputs', key: 'id', keyType: 'string', incrementing: false)]
#[Unguarded]
class ZonaAntarJemputModel extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public function scopeSearch(Builder $query, string $katakunci): void
    {
        if ($katakunci === '') {
            return;
        }

        $query->where('nama_zona', 'like', "%{$katakunci}%");
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
