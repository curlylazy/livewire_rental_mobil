<?php

use App\Models\PromoModel;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Form Promo - Admin')] class extends Component {
    public ?string $id = null;

    public string $nama_promo = '';
    public int $min_hari = 3;
    public string $diskon_tipe = 'percentage';
    public int $diskon_nilai = 10;
    public ?string $berlaku_mulai = null;
    public ?string $berlaku_selesai = null;
    public ?int $kuota = null;
    public bool $is_active = true;

    public function mount(?string $id = null): void
    {
        $this->id = $id;
        if ($id) {
            $promo = PromoModel::findOrFail($id);
            $this->nama_promo = $promo->nama_promo;
            $this->min_hari = $promo->min_hari;
            $this->diskon_tipe = $promo->diskon_tipe;
            $this->diskon_nilai = $promo->diskon_nilai;
            $this->berlaku_mulai = $promo->berlaku_mulai?->format('Y-m-d');
            $this->berlaku_selesai = $promo->berlaku_selesai?->format('Y-m-d');
            $this->kuota = $promo->kuota;
            $this->is_active = $promo->is_active;
        }
    }

    public function save(): void
    {
        $rules = [
            'nama_promo' => 'required|string|max:255',
            'min_hari' => 'required|integer|min:1',
            'diskon_tipe' => 'required|in:percentage,fixed',
            'diskon_nilai' => 'required|integer|min:1',
            'berlaku_mulai' => 'nullable|date',
            'berlaku_selesai' => 'nullable|date|after_or_equal:berlaku_mulai',
            'kuota' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ];

        $this->validate($rules);

        $data = [
            'nama_promo' => $this->nama_promo,
            'tipe' => 'long_stay',
            'kode_promo' => null,
            'min_hari' => $this->min_hari,
            'diskon_tipe' => $this->diskon_tipe,
            'diskon_nilai' => $this->diskon_nilai,
            'berlaku_mulai' => $this->berlaku_mulai ?: null,
            'berlaku_selesai' => $this->berlaku_selesai ?: null,
            'kuota' => $this->kuota ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->id) {
            PromoModel::findOrFail($this->id)->update($data);
            session()->flash('success', 'Promo berhasil diperbarui.');
        } else {
            PromoModel::create($data);
            session()->flash('success', 'Promo berhasil ditambahkan.');
        }

        $this->redirect('/admin/promo', navigate: true);
    }
}; ?>

<div class="max-w-2xl space-y-6">
    <div>
        <flux:heading size="xl">{{ $id ? 'Edit Promo' : 'Tambah Promo' }}</flux:heading>
        <flux:text class="mt-1">Atur diskon otomatis long-stay atau kode voucher musiman.</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6">
        <flux:input wire:model="nama_promo" label="Nama Promo" placeholder="Misal: Hemat Sewa 7 Hari" required />

        <flux:input wire:model="min_hari" type="number" min="1" label="Minimal Durasi (Hari)" required />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:select wire:model="diskon_tipe" label="Tipe Diskon">
                <flux:select.option value="percentage">Persentase (%)</flux:select.option>
                <flux:select.option value="fixed">Nominal Tetap (Rp)</flux:select.option>
            </flux:select>
            <flux:input wire:model="diskon_nilai" type="number" min="1" label="Nilai Diskon" required />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:input wire:model="berlaku_mulai" type="date" label="Berlaku Mulai (Opsional)" />
            <flux:input wire:model="berlaku_selesai" type="date" label="Berlaku Selesai (Opsional)" />
        </div>

        <flux:input wire:model="kuota" type="number" min="1" label="Kuota Penggunaan (Kosongkan jika tanpa batas)" />

        <flux:switch wire:model="is_active" label="Promo Aktif" />

        <div class="flex items-center gap-3 pt-2">
            <flux:button type="submit" variant="primary">Simpan</flux:button>
            <flux:button href="/admin/promo" wire:navigate variant="ghost">Batal</flux:button>
        </div>
    </form>
</div>
