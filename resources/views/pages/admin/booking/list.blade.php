<?php

use App\Models\BookingModel;
use Flux\Flux;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $pageTitle = 'Inquiry & Booking';

    #[Url]
    public string $katakunci = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $sumberFilter = '';

    public function hapus(string $id): void
    {
        $booking = BookingModel::findOrFail($id);
        $kode = $booking->kode_booking;
        $booking->delete();
        Flux::toast(heading: 'Berhasil', text: "Booking {$kode} dihapus.", variant: 'success');
    }

    public function render()
    {
        $bookings = BookingModel::query()
            ->with(['mobil', 'unit', 'tarif'])
            ->when($this->katakunci !== '', function ($q) {
                $k = $this->katakunci;
                $q->where(function ($sub) use ($k) {
                    $sub->where('kode_booking', 'like', "%{$k}%")
                        ->orWhere('nama_penyewa', 'like', "%{$k}%")
                        ->orWhere('no_wa', 'like', "%{$k}%")
                        ->orWhereHas('unit', fn ($uq) => $uq->where('plat_nomor', 'like', "%{$k}%"));
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->sumberFilter !== '', fn ($q) => $q->where('sumber', $this->sumberFilter))
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return $this->view(['bookings' => $bookings])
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
        <flux:breadcrumbs.item>Inquiry & Booking</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-4" />

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
        <div class="flex items-center gap-2">
            <flux:button href="/admin/booking/add" icon="plus" variant="primary" wire:navigate.hover>Input Booking Offline</flux:button>
            <flux:button href="/admin/kalender" icon="calendar-days" variant="outline" wire:navigate.hover>Kalender Unit</flux:button>
        </div>
        <div class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
            <flux:select wire:model.live="statusFilter" class="sm:w-40">
                <option value="">Semua Status</option>
                <option value="inquiry">Inquiry (Web)</option>
                <option value="confirmed">Confirmed</option>
                <option value="ongoing">Ongoing</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </flux:select>
            <flux:select wire:model.live="sumberFilter" class="sm:w-36">
                <option value="">Semua Sumber</option>
                <option value="web">Web</option>
                <option value="offline">Offline / WA</option>
            </flux:select>
            <flux:input wire:model.live.debounce.300ms="katakunci" placeholder="Kode, nama, WA, plat..." icon="magnifying-glass" clearable class="sm:w-60" />
        </div>
    </div>

    <div class="overflow-x-auto bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-4 py-3">Kode / Sumber</th>
                    <th class="px-4 py-3">Penyewa</th>
                    <th class="px-4 py-3">Mobil & Plat</th>
                    <th class="px-4 py-3">Tanggal Sewa</th>
                    <th class="px-4 py-3 text-right">Total / Sisa</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($bookings as $b)
                    @php
                        $badgeColor = match ($b->status) {
                            'inquiry' => 'amber',
                            'confirmed' => 'blue',
                            'ongoing' => 'emerald',
                            'completed' => 'zinc',
                            default => 'red',
                        };
                    @endphp
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                        <td class="px-4 py-3">
                            <div class="font-mono text-xs font-semibold">{{ $b->kode_booking }}</div>
                            <div class="text-[11px] text-zinc-500 uppercase">{{ $b->sumber }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $b->nama_penyewa }}</div>
                            <div class="text-xs text-zinc-500">{{ $b->no_wa }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ $b->mobil?->merk }} {{ $b->mobil?->nama_mobil }}</div>
                            <div class="text-xs text-zinc-500">
                                {{ $b->tarif?->nama_paket }}
                                @if ($b->unit)
                                    • <span class="font-mono font-semibold text-zinc-700 dark:text-zinc-300">{{ $b->unit->plat_nomor }}</span>
                                @else
                                    • <span class="text-amber-600">Belum pilih plat</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <div>{{ $b->tanggal_mulai->format('d M Y') }} – {{ $b->tanggal_selesai->format('d M Y') }}</div>
                            <div class="text-zinc-500">{{ $b->jumlah_hari }} hari</div>
                        </td>
                        <td class="px-4 py-3 text-right text-xs">
                            <div class="font-semibold">Rp {{ number_format($b->total_harga, 0, ',', '.') }}</div>
                            @if ($b->sisa_tagihan > 0)
                                <div class="text-amber-600">Sisa: Rp {{ number_format($b->sisa_tagihan, 0, ',', '.') }}</div>
                            @else
                                <div class="text-emerald-600">Lunas</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <flux:badge color="{{ $badgeColor }}" size="sm">{{ strtoupper($b->status) }}</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="xs" variant="primary" href="/admin/booking/{{ $b->id }}" wire:navigate.hover>Kelola</flux:button>
                                <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600" wire:click="hapus('{{ $b->id }}')" wire:confirm="Yakin ingin menghapus data booking {{ $b->kode_booking }}?" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-zinc-500">Belum ada data inquiry atau booking.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $bookings->links() }}</div>
</div>
