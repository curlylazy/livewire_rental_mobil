<?php

use App\Models\MobilModel;
use Flux\Flux;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $pageTitle = 'Master Mobil';

    public string $selectedKode = '';

    public string $selectedNama = '';

    #[Url]
    public string $katakunci = '';

    public function readData()
    {
        return MobilModel::query()
            ->withCount(['units', 'tarifs'])
            ->search($this->katakunci)
            ->orderBy('created_at', 'desc')
            ->paginate(20);
    }

    public function hapus(string $id): void
    {
        try {
            $data = MobilModel::findOrFail($id);
            $nama = $data->merk.' '.$data->nama_mobil;
            $data->delete();
            Flux::modal('modalConfirm')->close();
            Flux::toast(heading: 'Berhasil', text: "Berhasil hapus data {$nama}", variant: 'success');
        } catch (\Exception $e) {
            Flux::toast(heading: 'Kesalahan', text: 'Gagal hapus data: '.$e->getMessage(), variant: 'danger');
        }
    }

    public function render()
    {
        return $this->view([
            'dataRows' => $this->readData(),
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
        <flux:breadcrumbs.item href="/admin/dashboard" wire:navigate>Dashboard</flux:breadcrumbs.item>
        <flux:breadcrumbs.item href="/admin/mobil" wire:navigate>Master Mobil</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>List</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-3" />

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
        <div class="flex items-center gap-2">
            <flux:button href="/admin/dashboard" icon="arrow-left" variant="outline" wire:navigate></flux:button>
            <flux:button href="/admin/mobil/add" icon="plus" variant="primary" wire:navigate>Tambah Mobil</flux:button>
        </div>
        <div class="w-full md:w-100">
            <flux:input.group>
                <flux:input wire:model.live.debounce.300ms="katakunci" placeholder="Cari merk, nama mobil, tipe..." icon="magnifying-glass" clearable />
                <flux:button icon="arrow-path" wire:click="$refresh"></flux:button>
            </flux:input.group>
        </div>
    </div>

    <div class="overflow-x-auto bg-white dark:bg-zinc-900 rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="w-full text-sm text-left">
            <thead class="bg-zinc-50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 text-xs uppercase text-zinc-500">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Mobil</th>
                    <th class="px-4 py-3">Tipe</th>
                    <th class="px-4 py-3">Spesifikasi</th>
                    <th class="px-4 py-3 text-center">Unit Fisik</th>
                    <th class="px-4 py-3 text-center">Variasi Tarif</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                @forelse ($dataRows as $row)
                    <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50">
                        <td class="px-4 py-3 font-mono text-xs">{{ $row->kode_mobil }}</td>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-zinc-900 dark:text-white">{{ $row->merk }} {{ $row->nama_mobil }}</div>
                            <div class="text-xs text-zinc-500">{{ $row->slug }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $row->tipe_mobil }}</td>
                        <td class="px-4 py-3 text-xs text-zinc-600 dark:text-zinc-300">
                            {{ $row->kapasitas_penumpang }} Kursi • {{ $row->transmisi }} • {{ $row->bahan_bakar }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <flux:badge color="zinc" size="sm">{{ $row->units_count }} unit</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <flux:badge color="blue" size="sm">{{ $row->tarifs_count }} tarif</flux:badge>
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if ($row->is_active)
                                <flux:badge color="green" size="sm">Aktif</flux:badge>
                            @else
                                <flux:badge color="red" size="sm">Nonaktif</flux:badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="sm" variant="ghost" icon="pencil-square" href="/admin/mobil/edit/{{ $row->id }}" wire:navigate>Edit & Unit/Tarif</flux:button>
                                <flux:button
                                    size="sm"
                                    variant="ghost"
                                    icon="trash"
                                    class="text-red-600"
                                    wire:click="$set('selectedKode', '{{ $row->id }}'); $set('selectedNama', '{{ addslashes($row->merk . ' ' . $row->nama_mobil) }}')"
                                    x-on:click="$flux.modal('modalConfirm').show()"
                                />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-zinc-500">Belum ada data Master Mobil.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $dataRows->links() }}
    </div>

    <flux:modal name="modalConfirm" class="min-w-[22rem]">
        <div class="space-y-4">
            <flux:heading size="lg">Hapus Master Mobil?</flux:heading>
            <p class="text-sm text-zinc-600 dark:text-zinc-300">
                Anda yakin ingin menghapus <strong>{{ $selectedNama }}</strong>?
            </p>
            <div class="flex justify-end gap-2">
                <flux:button variant="ghost" x-on:click="$flux.modal('modalConfirm').close()">Batal</flux:button>
                <flux:button variant="danger" wire:click="hapus('{{ $selectedKode }}')">Hapus</flux:button>
            </div>
        </div>
    </flux:modal>
</div>
