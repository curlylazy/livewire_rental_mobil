<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table(name: 'mobil_tarifs', key: 'id', keyType: 'string', incrementing: false)]
#[Unguarded]
class MobilTarifModel extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public function mobil(): BelongsTo
    {
        return $this->belongsTo(MobilModel::class, 'mobil_id');
    }

    protected function casts(): array
    {
        return [
            'is_driver' => 'boolean',
            'is_fuel' => 'boolean',
            'is_active' => 'boolean',
            'include_items' => 'array',
            'exclude_items' => 'array',
        ];
    }
}
