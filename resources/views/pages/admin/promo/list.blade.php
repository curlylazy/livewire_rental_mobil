<?php

use App\Models\PromoModel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::admin')] #[Title('Promo & Diskon - Admin')] class extends Component {
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleActive(string $id): void
    {
        $promo = PromoModel::findOrFail($id);
        $promo->update(['is_active' => ! $promo->is_active]);
    }

    public function delete(string $id): void
    {
        PromoModel::findOrFail($id)->delete();
        session()->flash('success', 'Promo berhasil dihapus.');
    }

    public function with(): array
    {
        $promos = PromoModel::query()
            ->when($this->search, function ($q) {
                $q->where('nama_promo', 'like', "%{$this->search}%")
                  ->orWhere('kode_promo', 'like', "%{$this->search}%");
            })
            ->latest()
            ->paginate(10);

        return compact('promos');
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <flux:heading size="xl">Promo & Diskon</flux:heading>
            <flux:text class="mt-1">Kelola diskon otomatis long-stay dan kode voucher musiman.</flux:text>
        </div>
        <flux:button href="/admin/promo/add" wire:navigate variant="primary" icon="plus">
            Tambah Promo
        </flux:button>
    </div>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('success') }}
        </flux:callout>
    @endif

    <div class="flex items-center gap-3">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari nama atau kode promo..." icon="magnifying-glass" class="max-w-sm" />
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700 text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-800/60 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">
                <tr>
                    <th class="px-4 py-3">Nama Promo</th>
                    <th class="px-4 py-3">Tipe</th>
                    <th class="px-4 py-3">Kode / Min. Hari</th>
                    <th class="px-4 py-3">Diskon</th>
                    <th class="px-4 py-3">Masa Berlaku</th>
                    <th class="px-4 py-3">Kuota</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($promos as $promo)
                    <tr class="hover:bg-zinc-50/60 dark:hover:bg-zinc-800/40">
                        <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $promo->nama_promo }}</td>
                        <td class="px-4 py-3">
                            @if ($promo->tipe === 'long_stay')
                                <flux:badge color="blue" size="sm">Long-Stay</flux:badge>
                            @else
                                <flux:badge color="purple" size="sm">Voucher</flux:badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                            @if ($promo->tipe === 'long_stay')
                                Min. {{ $promo->min_hari }} hari
                            @else
                                <span class="font-mono font-semibold">{{ $promo->kode_promo }}</span>
                                @if ($promo->min_hari > 1)
                                    <span class="text-xs text-zinc-400">(min. {{ $promo->min_hari }}h)</span>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-3 font-semibold text-emerald-600 dark:text-emerald-400">
                            {{ $promo->diskon_tipe === 'percentage' ? $promo->diskon_nilai . '%' : 'Rp ' . number_format($promo->diskon_nilai, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-xs text-zinc-500">
                            @if ($promo->berlaku_mulai || $promo->berlaku_selesai)
                                {{ $promo->berlaku_mulai?->format('d M Y') ?? '∞' }} - {{ $promo->berlaku_selesai?->format('d M Y') ?? '∞' }}
                            @else
                                Selamanya
                            @endif
                        </td>
                        <td class="px-4 py-3 text-zinc-600 dark:text-zinc-300">
                            {{ $promo->terpakai }} / {{ $promo->kuota ?? '∞' }}
                        </td>
                        <td class="px-4 py-3">
                            <button type="button" wire:click="toggleActive('{{ $promo->id }}')" class="cursor-pointer">
                                @if ($promo->is_active)
                                    <flux:badge color="green" size="sm">Aktif</flux:badge>
                                @else
                                    <flux:badge color="zinc" size="sm">Nonaktif</flux:badge>
                                @endif
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <flux:button href="/admin/promo/edit/{{ $promo->id }}" wire:navigate size="sm" variant="ghost" icon="pencil-square" />
                            <flux:button wire:click="delete('{{ $promo->id }}')" wire:confirm="Hapus promo ini?" size="sm" variant="ghost" icon="trash" class="text-red-500" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-zinc-500">Belum ada data promo.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $promos->links() }}</div>
</div>
