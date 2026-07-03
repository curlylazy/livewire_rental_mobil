<?php

use App\Models\UserModel;
use Flux\Flux;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public $pageTitle = 'User';

    public $pageName = 'user';

    public $selectedKode = '';

    public $selectedNama = '';

    #[Url]
    public $katakunci = '';

    public function mount() {}

    public function readData()
    {
        $data = UserModel::search($this->katakunci)->paginate(20);

        return $data;
    }

    public function hapus(string $id)
    {
        try {
            $data = UserModel::findOrFail($id);
            $namadata = $data->nama;
            $data->delete();
            Flux::modal('modalConfirm')->close();

            $this->readData();

            session()->flash('success', "berhasil hapus data $namadata");
        } catch (Exception $e) {
            $this->dispatch('notif', message: 'gagal simpan data : '.$e->getMessage(), icon: 'error');
        }
    }

    public function render()
    {
        return $this->view([
            'dataRows' => $this->readData(),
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
        <flux:breadcrumbs.item href="/admin/user">User</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>List</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class='mb-3' />

    {{-- *** Search, Add, Back --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
        <div class="flex items-center gap-2">
            <flux:button href="/admin/dashboard" icon="arrow-left" variant="outline" wire:navigate></flux:button>
            <flux:button href="/admin/user/add" icon="plus" variant="primary" wire:navigate>Tambah</flux:button>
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
                <flux:table.column>User</flux:table.column>
                <flux:table.column>Nama</flux:table.column>
                <flux:table.column>Create</flux:table.column>
                <flux:table.column></flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($dataRows as $data)
                    <flux:table.row class="hover:cursor-pointer">
                        <flux:table.cell>{{ $loop->index + 1 }}</flux:table.cell>
                        <flux:table.cell>{{ $data->username }}</flux:table.cell>
                        <flux:table.cell>{{ $data->nama }}</flux:table.cell>
                        <flux:table.cell>{{ IDateTime::formatDate($data->created_at) }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:button variant="primary" size="xs" icon="pencil-square" href='{{ url("/admin/$pageName/edit/$data->id") }}' />
                            <flux:button variant="danger" size="xs" icon="trash" wire:click="$dispatch('confirm-delete', { data: {{ $data }} })" />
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
                <flux:card 
                    size="sm" 
                    class="hover:bg-zinc-50 dark:hover:bg-zinc-700 hover:cursor-pointer"
                >
                    <flux:heading size="lg">{{ $data->username }}</flux:heading>
                    <div class="flex gap-y-2">
                        <div class="grow flex flex-col gap-1 mt-2">
                            <flux:text>{{ $data->nama }}</flux:text>
                            <flux:text>{{ IDateTime::formatDate($data->created_at) }}</flux:text>
                        </div>
                        <div>
                            <flux:button variant="primary" size="xs" icon="pencil-square" href='{{ url("/admin/$pageName/edit/$data->id") }}' />
                            <flux:button variant="danger" size="xs" icon="trash" wire:click="$dispatch('confirm-delete', { data: {{ $data }} })"/>
                        </div>
                    </div>
                </flux:card>
            @endforeach
        </div>
        <flux:pagination :paginator="$dataRows" />
    </x-partials.viewsmall>
</div>

{{-- *** Script --}}
<script>
    $wire.on('confirm-delete', (e) => {
        Swal.fire({
            title: 'Hapus Data',
            text: `Hapus data ${e.data.nama} dari sistem, lanjutkan ?`,
            icon: "question",
            showCancelButton: true,
        }).then((result) => {
            if (result.isConfirmed) {
                $wire.hapus($e.data.kodeuser);
            }
        });
    });
</script>
