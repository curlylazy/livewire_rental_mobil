<?php

use App\Models\FaqModel;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts::admin')] #[Title('FAQ - Admin')] class extends Component {
    use WithPagination;

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function toggleActive(string $id): void
    {
        $faq = FaqModel::findOrFail($id);
        $faq->update(['is_active' => ! $faq->is_active]);
    }

    public function delete(string $id): void
    {
        FaqModel::findOrFail($id)->delete();
        session()->flash('success', 'FAQ berhasil dihapus.');
    }

    public function with(): array
    {
        $faqs = FaqModel::query()
            ->when($this->search, function ($q) {
                $q->where('pertanyaan_id', 'like', "%{$this->search}%")
                  ->orWhere('pertanyaan_en', 'like', "%{$this->search}%");
            })
            ->orderBy('urutan')
            ->latest()
            ->paginate(10);

        return compact('faqs');
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <flux:heading size="xl">Manajemen FAQ</flux:heading>
            <flux:text class="mt-1">Kelola pertanyaan yang sering diajukan (Indonesia & Inggris).</flux:text>
        </div>
        <flux:button href="/admin/faq/add" wire:navigate variant="primary" icon="plus">
            Tambah FAQ
        </flux:button>
    </div>

    @if (session('success'))
        <flux:callout variant="success" icon="check-circle">
            {{ session('success') }}
        </flux:callout>
    @endif

    <div class="flex items-center gap-3">
        <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari pertanyaan..." icon="magnifying-glass" class="max-w-sm" />
    </div>

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700 text-sm">
            <thead class="bg-zinc-50 dark:bg-zinc-800/60 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500">
                <tr>
                    <th class="px-4 py-3">Urutan</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Pertanyaan (ID)</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($faqs as $faq)
                    <tr class="hover:bg-zinc-50/60 dark:hover:bg-zinc-800/40">
                        <td class="px-4 py-3 font-mono text-zinc-500">{{ $faq->urutan }}</td>
                        <td class="px-4 py-3">
                            <flux:badge size="sm" color="zinc">{{ str_replace('_', ' ', ucfirst($faq->kategori)) }}</flux:badge>
                        </td>
                        <td class="px-4 py-3 font-medium text-zinc-900 dark:text-zinc-100">{{ $faq->pertanyaan_id }}</td>
                        <td class="px-4 py-3">
                            <button type="button" wire:click="toggleActive('{{ $faq->id }}')" class="cursor-pointer">
                                @if ($faq->is_active)
                                    <flux:badge color="green" size="sm">Aktif</flux:badge>
                                @else
                                    <flux:badge color="zinc" size="sm">Nonaktif</flux:badge>
                                @endif
                            </button>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <flux:button href="/admin/faq/edit/{{ $faq->id }}" wire:navigate size="sm" variant="ghost" icon="pencil-square" />
                            <flux:button wire:click="delete('{{ $faq->id }}')" wire:confirm="Hapus FAQ ini?" size="sm" variant="ghost" icon="trash" class="text-red-500" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500">Belum ada data FAQ.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $faqs->links() }}</div>
</div>
