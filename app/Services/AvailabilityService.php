<?php

namespace App\Services;

use App\Models\BookingModel;
use App\Models\MobilModel;
use App\Models\MobilUnitModel;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Get all available physical unit IDs for a given mobil in a date range.
     */
    public function getAvailableUnits(string $mobilId, Carbon $mulai, Carbon $selesai, bool $lockForUpdate = false): Collection
    {
        $busyUnitIds = BookingModel::query()
            ->where('mobil_id', $mobilId)
            ->whereNotNull('mobil_unit_id')
            ->whereIn('status', ['confirmed', 'ongoing'])
            ->where('tanggal_mulai', '<', $selesai)
            ->where('tanggal_selesai', '>', $mulai)
            ->pluck('mobil_unit_id')
            ->unique()
            ->values();

        $query = MobilUnitModel::query()
            ->where('mobil_id', $mobilId)
            ->where('status', 'ready')
            ->whereNotIn('id', $busyUnitIds)
            ->orderBy('plat_nomor');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    /**
     * Count available units for a given mobil in a date range.
     */
    public function countAvailableUnits(string $mobilId, Carbon $mulai, Carbon $selesai): int
    {
        return $this->getAvailableUnits($mobilId, $mulai, $selesai)->count();
    }

    /**
     * Allocate one available unit inside an active DB transaction.
     * Locks the parent MobilModel row first to serialize concurrent bookings for the same car.
     */
    public function allocateUnit(string $mobilId, Carbon $mulai, Carbon $selesai): ?MobilUnitModel
    {
        MobilModel::query()->where('id', $mobilId)->lockForUpdate()->first();

        return $this->getAvailableUnits($mobilId, $mulai, $selesai, true)->first();
    }
}
