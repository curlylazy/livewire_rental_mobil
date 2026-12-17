<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'booking_handovers', key: 'id', keyType: 'string', incrementing: false)]
#[Unguarded]
class BookingHandoverModel extends Model
{
    use HasFactory, HasUuids;

    public function booking(): BelongsTo
    {
        return $this->belongsTo(BookingModel::class, 'booking_id');
    }

    protected function casts(): array
    {
        return [
            'ktp_terverifikasi' => 'boolean',
            'sim_terverifikasi' => 'boolean',
            'foto_keluar' => 'array',
            'foto_kembali' => 'array',
            'waktu_keluar' => 'datetime',
            'waktu_kembali' => 'datetime',
        ];
    }
}
