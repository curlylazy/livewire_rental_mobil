<?php

use App\Models\BookingModel;
use App\Models\MobilUnitModel;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    public string $pageTitle = 'Kalender Jadwal Unit';

    #[Url]
    public string $startDate = '';

    public function mount(): void
    {
        if ($this->startDate === '') {
            $this->startDate = date('Y-m-d');
        }
    }

    public function prevWeek(): void
    {
        $this->startDate = Carbon::parse($this->startDate)->subDays(7)->format('Y-m-d');
    }

    public function nextWeek(): void
    {
        $this->startDate = Carbon::parse($this->startDate)->addDays(7)->format('Y-m-d');
    }

    public function render()
    {
        $start = Carbon::parse($this->startDate)->startOfDay();
        $days = collect(range(0, 13))->map(fn ($i) => $start->copy()->addDays($i));
        $end = $start->copy()->addDays(13)->endOfDay();

        $units = MobilUnitModel::with('mobil')->orderBy('plat_nomor')->get();

        $bookings = BookingModel::query()
            ->whereNotNull('mobil_unit_id')
            ->whereIn('status', ['confirmed', 'ongoing'])
            ->where('tanggal_mulai', '<=', $end)
            ->where('tanggal_selesai', '>=', $start)
            ->get()
            ->groupBy('mobil_unit_id');

        return $this->view([
            'days' => $days,
            'units' => $units,
            'bookingsByUnit' => $bookings,
        ])
            ->layout('layouts.admin')
            ->title("{$this->pageTitle} | ".config('app.webname'));
    }
};

?>

<div>
    <x-partials.loader />

    <flux:heading size="xl" level="1">{{ $pageTitle }}</flux:heading>
    <flux:breadcrumbs class="mt-2 mb-2">
        <flux:breadcrumbs.item href="/admin/dashboard" wire:navigate.hover>Dashboard</flux:breadcrumbs.item>
        <flux:breadcrumbs.item href="/admin/booking" wire:navigate.hover>Inquiry & Booking</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>Kalender Unit</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-4" />

    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-2">
            <flux:button wire:click="prevWeek" icon="chevron-left" variant="outline" size="sm">7 Hari Lalu</flux:button>
            <flux:input type="date" wire:model.live="startDate" class="w-40" />
            <flux:button wire:click="nextWeek" icon-trailing="chevron-right" variant="outline" size="sm">7 Hari Depan</flux:button>
        </div>
        <div class="flex items-center gap-3 text-xs">
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-blue-500"></span> Confirmed</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-500"></span> Ongoing</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-400"></span> Maintenance</span>
        </div>
    </div>

    <div class="overflow-x-auto bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-xs text-left border-collapse">
            <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                <tr>
                    <th class="px-3 py-2.5 min-w-44 sticky left-0 bg-zinc-50 dark:bg-zinc-800 z-10">Unit / Plat Nomor</th>
                    @foreach ($days as $day)
                        <th class="px-2 py-2.5 text-center min-w-14 border-l border-zinc-200 dark:border-zinc-700">
                            <div class="font-semibold">{{ $day->format('d') }}</div>
                            <div class="text-[10px] text-zinc-500">{{ $day->format('M') }}</div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($units as $unit)
                    @php
                        $unitBookings = $bookingsByUnit->get($unit->id, collect());
                    @endphp
                    <tr>
                        <td class="px-3 py-2.5 sticky left-0 bg-white dark:bg-zinc-900 z-10 border-r border-zinc-200 dark:border-zinc-700">
                            <div class="font-mono font-semibold">{{ $unit->plat_nomor }}</div>
                            <div class="text-[11px] text-zinc-500">{{ $unit->mobil?->merk }} {{ $unit->mobil?->nama_mobil }}</div>
                        </td>
                        @foreach ($days as $day)
                            @php
                                $dayStart = $day->copy()->startOfDay();
                                $dayEnd = $day->copy()->endOfDay();
                                $match = $unitBookings->first(fn ($b) => $b->tanggal_mulai <= $dayEnd && $b->tanggal_selesai >= $dayStart);
                            @endphp
                            <td class="p-1 text-center border-l border-zinc-200 dark:border-zinc-700">
                                @if ($unit->status === 'maintenance')
                                    <div class="h-6 rounded bg-amber-400/80" title="Maintenance"></div>
                                @elseif ($match)
                                    <a
                                        href="/admin/booking/{{ $match->id }}"
                                        wire:navigate.hover
                                        title="{{ $match->kode_booking }} - {{ $match->nama_penyewa }}"
                                        class="block h-6 leading-6 rounded text-[10px] text-white font-semibold truncate px-1 {{ $match->status === 'ongoing' ? 'bg-emerald-500' : 'bg-blue-500' }}"
                                    >
                                        {{ Str::limit($match->nama_penyewa, 6, '') }}
                                    </a>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
