<?php

use App\Models\ZonaAntarJemputModel;
use Flux\Flux;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $pageTitle = 'Zona Antar-Jemput';

    #[Url]
    public string $katakunci = '';

    public function hapus(string $id): void
    {
        ZonaAntarJemputModel::where('id', $id)->delete();
        Flux::toast(heading: 'Berhasil', text: 'Zona dihapus.', variant: 'success');
    }

    public function render()
    {
        $zonas = ZonaAntarJemputModel::query()
            ->search($this->katakunci)
            ->orderBy('nama_zona')
            ->paginate(20);

        return $this->view(['zonas' => $zonas])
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
        <flux:breadcrumbs.item>Zona Antar-Jemput</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-4" />

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
        <div class="flex items-center gap-2">
            <flux:button href="/admin/dashboard" icon="arrow-left" variant="outline" wire:navigate></flux:button>
            <flux:button href="/admin/zona/add" icon="plus" variant="primary" wire:navigate>Tambah Zona</flux:button>
        </div>
        <flux:input wire:model.live.debounce.300ms="katakunci" placeholder="Cari nama zona..." icon="magnifying-glass" clearable class="w-full md:w-72" />
    </div>

    <div class="overflow-x-auto bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-4 py-3">Nama Zona</th>
                    <th class="px-4 py-3 text-right">Biaya Antar</th>
                    <th class="px-4 py-3 text-right">Biaya Jemput</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($zonas as $zona)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                        <td class="px-4 py-3 font-medium">{{ $zona->nama_zona }}</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($zona->biaya_antar, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">Rp {{ number_format($zona->biaya_jemput, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-center">
                            <flux:badge color="{{ $zona->is_active ? 'green' : 'red' }}" size="sm">
                                {{ $zona->is_active ? 'Aktif' : 'Nonaktif' }}
                            </flux:badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <flux:button size="xs" variant="ghost" icon="pencil-square" href="/admin/zona/edit/{{ $zona->id }}" wire:navigate>Edit</flux:button>
                            <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600" wire:click="hapus('{{ $zona->id }}')" wire:confirm="Hapus zona ini?" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500">Belum ada data zona antar-jemput.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $zonas->links() }}</div>
</div>
