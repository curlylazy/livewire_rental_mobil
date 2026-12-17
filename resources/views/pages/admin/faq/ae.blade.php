<?php

use App\Models\FaqModel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin')] #[Title('Form FAQ - Admin')] class extends Component {
    public ?string $id = null;

    public string $kategori = 'umum';
    public string $pertanyaan_id = '';
    public string $pertanyaan_en = '';
    public string $jawaban_id = '';
    public string $jawaban_en = '';
    public int $urutan = 0;
    public bool $is_active = true;

    public function mount(?string $id = null): void
    {
        $this->id = $id;
        if ($id) {
            $faq = FaqModel::findOrFail($id);
            $this->kategori = $faq->kategori;
            $this->pertanyaan_id = $faq->pertanyaan_id;
            $this->pertanyaan_en = $faq->pertanyaan_en ?? '';
            $this->jawaban_id = $faq->jawaban_id;
            $this->jawaban_en = $faq->jawaban_en ?? '';
            $this->urutan = $faq->urutan;
            $this->is_active = $faq->is_active;
        }
    }

    public function save(): void
    {
        $this->validate([
            'kategori' => 'required|in:umum,lepas_kunci,pembayaran,pembatalan',
            'pertanyaan_id' => 'required|string|max:255',
            'pertanyaan_en' => 'nullable|string|max:255',
            'jawaban_id' => 'required|string',
            'jawaban_en' => 'nullable|string',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $data = [
            'kategori' => $this->kategori,
            'pertanyaan_id' => $this->pertanyaan_id,
            'pertanyaan_en' => $this->pertanyaan_en ?: null,
            'jawaban_id' => $this->jawaban_id,
            'jawaban_en' => $this->jawaban_en ?: null,
            'urutan' => $this->urutan,
            'is_active' => $this->is_active,
        ];

        if ($this->id) {
            FaqModel::findOrFail($this->id)->update($data);
            session()->flash('success', 'FAQ berhasil diperbarui.');
        } else {
            FaqModel::create($data);
            session()->flash('success', 'FAQ berhasil ditambahkan.');
        }

        $this->redirect('/admin/faq', navigate: true);
    }
}; ?>

<div class="max-w-3xl space-y-6">
    <div>
        <flux:heading size="xl">{{ $id ? 'Edit FAQ' : 'Tambah FAQ' }}</flux:heading>
        <flux:text class="mt-1">Isi pertanyaan dan jawaban dalam Bahasa Indonesia serta Bahasa Inggris (opsional).</flux:text>
    </div>

    <form wire:submit="save" class="space-y-5 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:select wire:model="kategori" label="Kategori">
                <flux:select.option value="umum">Umum</flux:select.option>
                <flux:select.option value="lepas_kunci">Lepas Kunci</flux:select.option>
                <flux:select.option value="pembayaran">Pembayaran</flux:select.option>
                <flux:select.option value="pembatalan">Pembatalan</flux:select.option>
            </flux:select>
            <flux:input wire:model="urutan" type="number" min="0" label="Urutan Tampil" required />
        </div>

        <flux:input wire:model="pertanyaan_id" label="Pertanyaan (Indonesia)" required />
        <flux:textarea wire:model="jawaban_id" label="Jawaban (Indonesia)" rows="4" required />

        <flux:separator />

        <flux:input wire:model="pertanyaan_en" label="Question (English - Opsional)" />
        <flux:textarea wire:model="jawaban_en" label="Answer (English - Opsional)" rows="4" />

        <flux:switch wire:model="is_active" label="FAQ Aktif" />

        <div class="flex items-center gap-3 pt-2">
            <flux:button type="submit" variant="primary">Simpan</flux:button>
            <flux:button href="/admin/faq" wire:navigate variant="ghost">Batal</flux:button>
        </div>
    </form>
</div>
