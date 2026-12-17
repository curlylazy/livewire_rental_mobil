<?php

use App\Models\ZonaAntarJemputModel;
use Flux\Flux;
use Livewire\Component;

new class extends Component
{
    public string $pageTitle = 'Tambah Zona Antar-Jemput';

    public bool $isEdit = false;

    public string $id = '';

    public string $nama_zona = '';

    public int $biaya_antar = 0;

    public int $biaya_jemput = 0;

    public bool $is_active = true;

    public function mount(?string $id = null): void
    {
        if (! empty($id)) {
            $this->isEdit = true;
            $this->pageTitle = 'Edit Zona Antar-Jemput';
            $this->id = $id;
            $zona = ZonaAntarJemputModel::findOrFail($id);
            $this->nama_zona = $zona->nama_zona;
            $this->biaya_antar = (int) $zona->biaya_antar;
            $this->biaya_jemput = (int) $zona->biaya_jemput;
            $this->is_active = (bool) $zona->is_active;
        }
    }

    public function save(): void
    {
        $this->validate([
            'nama_zona' => 'required|string|max:120',
            'biaya_antar' => 'required|integer|min:0',
            'biaya_jemput' => 'required|integer|min:0',
        ]);

        $payload = [
            'nama_zona' => $this->nama_zona,
            'biaya_antar' => $this->biaya_antar,
            'biaya_jemput' => $this->biaya_jemput,
            'is_active' => $this->is_active,
        ];

        if ($this->isEdit) {
            ZonaAntarJemputModel::where('id', $this->id)->update($payload);
        } else {
            ZonaAntarJemputModel::create($payload);
        }

        Flux::toast(heading: 'Berhasil', text: 'Data zona disimpan.', variant: 'success');
        $this->redirect('/admin/zona', navigate: true);
    }

    public function render()
    {
        return $this->view()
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
        <flux:breadcrumbs.item href="/admin/zona" wire:navigate>Zona Antar-Jemput</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>{{ $isEdit ? 'Edit' : 'Tambah' }}</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-4" />

    <form wire:submit="save" class="max-w-xl bg-white dark:bg-zinc-900 p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
        <flux:input wire:model="nama_zona" label="Nama Zona (mis. Bandara Ngurah Rai / Kuta)" required />
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:input type="number" wire:model="biaya_antar" label="Biaya Antar (Rp)" min="0" required />
            <flux:input type="number" wire:model="biaya_jemput" label="Biaya Jemput (Rp)" min="0" required />
        </div>
        <flux:checkbox wire:model="is_active" label="Zona Aktif" />
        <div class="flex gap-2 pt-2">
            <flux:button type="submit" variant="primary">Simpan</flux:button>
            <flux:button href="/admin/zona" variant="ghost" wire:navigate>Batal</flux:button>
        </div>
    </form>
</div>
