<?php

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Url;
use App\Models\OurServiceModel;
use Flux\Flux;
use App\Lib\IDateTime;

new class extends Component
{
    use WithPagination;

    public $pageTitle = "Our Service";
    public $pageName = "our-service";
    public $selectedKode = "";
    public $selectedNama = "";

    #[Url]
    public $katakunci = "";

    public function readData()
    {
        return OurServiceModel::search($this->katakunci)->paginate(20);
    }

    public function hapus(String $id)
    {
        try
        {
            $data = OurServiceModel::findOrFail($id);
            $namadata = $data->title;
            $data->delete();
            Flux::modal('modalConfirm')->close();

            $this->readData();

            session()->flash('success', "berhasil hapus data $namadata");
        } catch (\Exception $e) {
            $this->dispatch('notif', message: "gagal hapus data : ".$e->getMessage(), icon: "error");
        }
    }

    public function render()
    {
        return $this->view([
            "dataRows" => $this->readData(),
        ])
        ->layout('layouts.admin')
        ->title("$this->pageTitle | ".config('app.webname'));
    }
};

?>

{{-- *** Views --}}
<div>

    <x-partials.loader />

    {{-- *** Header --}}
    <flux:heading size="xl" level="1">{{ $pageTitle }}</flux:heading>
    <flux:breadcrumbs class="mt-2 mb-2">
        <flux:breadcrumbs.item href="/admin/dashboard">Dashboard</flux:breadcrumbs.item>
        <flux:breadcrumbs.item href="/admin/our-service">Our Service</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>List</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class='mb-3' />

    {{-- *** Search, Add, Back --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
        <div class="flex items-center gap-2">
            <flux:button href="/admin/dashboard" icon="arrow-left" variant="outline" wire:navigate></flux:button>
            <flux:button href="/admin/our-service/add" icon="plus" variant="primary" wire:navigate>Tambah</flux:button>
        </div>
        <div class="w-full md:w-100">
            <flux:input.group>
                <flux:input wire:model.live.debounce.300ms="katakunci" placeholder="masukkan katakunci..." icon="magnifying-glass" clearable />
                <flux:button icon="arrow-path" wire:click='readData'></flux:button>
            </flux:input.group>
        </div>
    </div>

    {{-- *** Large Device --}}
    <x-partials.viewlarge>
        <flux:table :paginate="$dataRows">
            <flux:table.columns>
                <flux:table.column>No</flux:table.column>
                <flux:table.column>Icon</flux:table.column>
                <flux:table.column>Title</flux:table.column>
                <flux:table.column>Description</flux:table.column>
                <flux:table.column>Create</flux:table.column>
                <flux:table.column align="end">Aksi</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($dataRows as $data)
                    <flux:table.row>
                        <flux:table.cell>{{ $loop->index + 1 }}</flux:table.cell>
                        <flux:table.cell>
                            @if ($data->icon)
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800 [&>svg]:h-5 [&>svg]:w-5">
                                    {!! $data->icon !!}
                                </div>
                            @else
                                <span class="text-xs text-zinc-400">-</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell>{{ $data->title }}</flux:table.cell>
                        <flux:table.cell>{{ Str::limit($data->description, 60) }}</flux:table.cell>
                        <flux:table.cell>{{ IDateTime::formatDate($data->created_at) }}</flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex items-center justify-end gap-1">
                                <flux:button size="xs" variant="ghost" icon="pencil-square" href="/admin/our-service/edit/{{ $data->kodeour_service }}" wire:navigate.hover>Edit</flux:button>
                                <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600" wire:click="hapus('{{ $data->kodeour_service }}')" wire:confirm="Yakin ingin menghapus {{ $data->title }}?" />
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>
    </x-partials.viewlarge>

    {{-- *** Mobile --}}
    <x-partials.viewsmall>
        <div class="grid grid-cols-1 gap-2">
            @foreach ($dataRows as $data)
                <flux:card size="sm">
                    <div class="flex items-start justify-between gap-2">
                        <flux:heading size="lg">{{ $data->title }}</flux:heading>
                        <div class="flex items-center gap-1">
                            <flux:button size="xs" variant="ghost" icon="pencil-square" href="/admin/our-service/edit/{{ $data->kodeour_service }}" wire:navigate.hover />
                            <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600" wire:click="hapus('{{ $data->kodeour_service }}')" wire:confirm="Yakin ingin menghapus {{ $data->title }}?" />
                        </div>
                    </div>
                    <div class="flex flex-col gap-1 mt-2">
                        <flux:text class="line-clamp-2">{{ $data->description }}</flux:text>
                        <flux:text class="text-xs">{{ IDateTime::formatDate($data->created_at) }}</flux:text>
                    </div>
                </flux:card>
            @endforeach
        </div>
        <flux:pagination :paginator="$dataRows" />
    </x-partials.viewsmall>

    {{-- *** Modal Selected --}}
    <x-partials.modal-selected>
        <x-slot:pageTitle><span wire:text="pageTitle"></span></x-slot>
        <x-slot:selectedNama><span wire:text="selectedNama"></span></x-slot>
        <div class="flex flex-col gap-2">
            <flux:button wire:click="$dispatch('edit')" icon='pencil'>Edit</flux:button>
            <flux:button variant="danger" wire:click="$dispatch('confirm-delete')" icon='trash'>Delete</flux:button>
        </div>
    </x-partials.modal-selected>

    {{-- *** Modal Confirm : Hapus --}}
    <x-partials.modal-confirm mode="delete">
        <x-slot:selectedNama><span wire:text="selectedNama"></span></x-slot>
        <flux:button variant="danger" x-on:click="$wire.hapus($wire.selectedKode)">Ya</flux:button>
    </x-partials.modal-confirm>
</div>

{{-- *** Script --}}
<script>
    $wire.on('selected-data', (e) => {
        $wire.selectedNama = e.data.title;
        $wire.selectedKode = e.data.kodeour_service;
        Flux.modal('modalPilihData').show();
    });

    $wire.on('edit', (e) => {
        Livewire.navigate(`/admin/our-service/edit/${$wire.selectedKode}`);
    });

    $wire.on('confirm-delete', (e) => {
        Flux.modal('modalPilihData').close();
        Flux.modal('modalConfirm').show();
    });
</script>
