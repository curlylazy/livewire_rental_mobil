<?php

use App\Lib\MetaTag;
use App\Models\FaqModel;
use Livewire\Component;

new class extends Component {
    public string $kategori = 'semua';

    public function render()
    {
        $meta = new MetaTag;
        $meta->title = __('FAQ - Bli Catra Transport');
        $meta->description = __('Pertanyaan yang sering diajukan seputar sewa mobil di Bali.');
        $meta->genMetaTag();

        $faqs = FaqModel::where('is_active', true)
            ->when($this->kategori !== 'semua', fn ($q) => $q->where('kategori', $this->kategori))
            ->orderBy('urutan')
            ->get();

        return $this->view(compact('faqs'))
            ->layout('layouts.front');
    }
}; ?>

<div class="bg-white text-zinc-900 min-h-[70vh] py-16">
    <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="text-center">
            <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight">{{ __('Pertanyaan Umum (FAQ)') }}</h1>
            <p class="mt-3 text-black/70">{{ __('Temukan jawaban cepat seputar penyewaan mobil, lepas kunci, pembayaran, dan pembatalan.') }}</p>
        </div>

        <div class="mt-8 flex flex-wrap justify-center gap-2">
            @foreach ([
                'semua' => __('Semua'),
                'umum' => __('Umum'),
                'lepas_kunci' => __('Lepas Kunci'),
                'pembayaran' => __('Pembayaran'),
                'pembatalan' => __('Pembatalan'),
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="$set('kategori', '{{ $key }}')"
                    class="rounded-full px-4 py-2 text-sm font-medium transition {{ $kategori === $key ? 'bg-black text-white' : 'bg-zinc-100 text-black/70 hover:bg-zinc-200' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="mt-10 space-y-4">
            @forelse ($faqs as $faq)
                <details class="group rounded-2xl border border-black/10 bg-zinc-50/70 p-5 open:bg-white open:shadow-sm transition">
                    <summary class="flex cursor-pointer list-none items-center justify-between font-semibold text-base">
                        <span>{{ $faq->getPertanyaan() }}</span>
                        <span class="ml-4 text-black/40 group-open:rotate-180 transition-transform">▼</span>
                    </summary>
                    <div class="mt-3 text-sm leading-relaxed text-black/75 whitespace-pre-line">
                        {{ $faq->getJawaban() }}
                    </div>
                </details>
            @empty
                <div class="rounded-2xl border border-dashed border-black/15 p-10 text-center text-black/60">
                    {{ __('Belum ada FAQ untuk kategori ini.') }}
                </div>
            @endforelse
        </div>
    </div>
</div>
