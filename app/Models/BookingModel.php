<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Table(name: 'bookings', key: 'id', keyType: 'string', incrementing: false)]
#[Unguarded]
class BookingModel extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public function mobil(): BelongsTo
    {
        return $this->belongsTo(MobilModel::class, 'mobil_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(MobilUnitModel::class, 'mobil_unit_id');
    }

    public function tarif(): BelongsTo
    {
        return $this->belongsTo(MobilTarifModel::class, 'mobil_tarif_id');
    }

    public function zonaJemput(): BelongsTo
    {
        return $this->belongsTo(ZonaAntarJemputModel::class, 'zona_jemput_id');
    }

    public function zonaKembali(): BelongsTo
    {
        return $this->belongsTo(ZonaAntarJemputModel::class, 'zona_kembali_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BookingPaymentModel::class, 'booking_id');
    }

    public function handover(): HasOne
    {
        return $this->hasOne(BookingHandoverModel::class, 'booking_id');
    }

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'datetime',
            'tanggal_selesai' => 'datetime',
            'hold_expires_at' => 'datetime',
            'setuju_syarat' => 'boolean',
        ];
    }
}
