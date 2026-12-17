<?php

use App\Models\MobilUnitModel;
use Flux\Flux;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $pageTitle = 'Daftar Unit Fisik';

    #[Url]
    public string $katakunci = '';

    #[Url]
    public string $statusFilter = '';

    public function updateStatus(string $id, string $status): void
    {
        MobilUnitModel::where('id', $id)->update(['status' => $status]);
        Flux::toast(heading: 'Berhasil', text: 'Status unit diperbarui.', variant: 'success');
    }

    public function render()
    {
        $units = MobilUnitModel::query()
            ->with('mobil')
            ->search($this->katakunci)
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('plat_nomor')
            ->paginate(25);

        return $this->view(['units' => $units])
            ->layout('layouts.admin')
            ->title("{$this->pageTitle} | ".config('app.webname'));
    }
};

?>

<div>
    <x-partials.loader />

    <flux:heading size="xl" level="1">{{ $pageTitle }}</flux:heading>
    <flux:breadcrumbs class="mt-2 mb-2">
        <flux:breadcrumbs.item href="/admin/dashboard" wire:navigate>Dashboard</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>Unit Fisik</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-4" />

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
        <div class="flex items-center gap-2">
            <flux:button href="/admin/mobil" icon="truck" variant="outline" wire:navigate>Kelola Master Mobil</flux:button>
        </div>
        <div class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
            <flux:select wire:model.live="statusFilter" class="sm:w-44">
                <option value="">Semua Status</option>
                <option value="ready">Ready</option>
                <option value="maintenance">Maintenance</option>
                <option value="nonaktif">Nonaktif</option>
            </flux:select>
            <flux:input wire:model.live.debounce.300ms="katakunci" placeholder="Cari plat atau mobil..." icon="magnifying-glass" clearable class="sm:w-64" />
        </div>
    </div>

    <div class="overflow-x-auto bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-4 py-3">Plat Nomor</th>
                    <th class="px-4 py-3">Mobil</th>
                    <th class="px-4 py-3">Warna / Tahun</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($units as $unit)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                        <td class="px-4 py-3 font-mono font-semibold">{{ $unit->plat_nomor }}</td>
                        <td class="px-4 py-3">{{ $unit->mobil?->merk }} {{ $unit->mobil?->nama_mobil }}</td>
                        <td class="px-4 py-3 text-xs text-zinc-500">{{ $unit->warna ?? '-' }} • {{ $unit->tahun ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <select
                                class="text-xs rounded border border-zinc-300 dark:border-zinc-600 bg-transparent px-2 py-1"
                                wire:change="updateStatus('{{ $unit->id }}', $event.target.value)"
                            >
                                <option value="ready" @selected($unit->status === 'ready')>Ready</option>
                                <option value="maintenance" @selected($unit->status === 'maintenance')>Maintenance</option>
                                <option value="nonaktif" @selected($unit->status === 'nonaktif')>Nonaktif</option>
                            </select>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if ($unit->mobil_id)
                                <flux:button size="xs" variant="ghost" href="/admin/mobil/edit/{{ $unit->mobil_id }}" wire:navigate>Lihat Mobil</flux:button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500">Belum ada data unit fisik.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $units->links() }}</div>
</div>
