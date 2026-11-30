<?php

use App\Lib\MetaTag;
use App\Models\PaketModel;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url]
    public string $katakunci = '';

    #[Url]
    public string $kategori = '';

    public function resetFilter(): void
    {
        $this->katakunci = '';
        $this->kategori = '';
    }

    public function mount(): void
    {
        $meta = new MetaTag;
        $meta->title = 'Paket Armada';
        $meta->description = 'Pilih paket armada terbaik di Bali: SUV, MPV, Mobil Keluarga, hingga Luxury. Booking langsung via WhatsApp 24/7.';
        $meta->url = url()->current();
        $meta->image = asset('images/banner.png');
        $meta->addKeywordArray([
            'paket armada bali',
            'daftar harga sewa mobil bali',
            'rental mobil bali',
            'bli catra transport',
        ]);
        $meta->genMetaTag();
    }

    public function render()
    {
        $categories = PaketModel::query()
            ->select('tipe_mobil')
            ->distinct()
            ->orderBy('tipe_mobil')
            ->pluck('tipe_mobil');

        $pakets = PaketModel::query()
            ->when($this->katakunci !== '', fn ($q) => $q->search($this->katakunci))
            ->when($this->kategori !== '', fn ($q) => $q->where('tipe_mobil', $this->kategori))
            ->orderBy('created_at', 'asc')
            ->get();

        return $this->view([
            'pakets' => $pakets,
            'categories' => $categories,
        ])
            ->layout('layouts.front');
    }
};

?>

@php
    $waNumber = preg_replace('/\D+/', '', (string) config('app.wa', '6289652764880'));
@endphp

<div>
    <!-- HERO (Cinematic, shorter) -->
    <section class="relative bg-[var(--canvas-night)] overflow-hidden">
        <!-- Background image layer -->
        <div class="pointer-events-none absolute inset-0">
            <img
                class="h-full w-full object-cover"
                src="{{ asset('images/banner.png') }}"
                alt="Background mobil"
            />
            <div class="absolute inset-0 bg-black/55"></div>
        </div>

        <!-- Content -->
        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 sm:py-14">
            <div class="max-w-3xl">
                <h1 class="mt-5 display-xxl lg:text-6xl font-medium leading-tight text-shadow-soft">
                    Armada Handal, Kapan Saja dan Dimana Saja
                </h1>

                <p class="mt-3 text-sm sm:text-base text-white/85 max-w-2xl">
                    Pilih mobil favorit Anda, cek paket lengkapnya, lalu booking now langsung ke WhatsApp 24/7.
                </p>
            </div>
        </div>
    </section>

    <!-- MAIN (Light Track) -->
    <main class="bg-[var(--canvas-light)] text-[var(--ink)]">

        <!-- Search + Category + Armada list -->
        <section class="bg-[var(--canvas-light)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 sm:py-14">

                <!-- Section heading -->
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div class="text-xs font-semibold tracking-wide text-black/60 uppercase">Paket Armada</div>
                        <h2 class="mt-2 text-3xl sm:text-4xl font-medium">Cari armada sesuai kebutuhan</h2>
                        <p class="mt-3 text-sm sm:text-base text-black/70 max-w-2xl">
                            Gunakan kolom pencarian dan dropdown kategori untuk menemukan pilihan paling cocok.
                        </p>
                    </div>
                </div>

                <!-- Search controls -->
                <div class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-12 items-end">
                    <!-- keyword search -->
                    <div class="sm:col-span-7">
                        <label class="block text-xs font-semibold text-black/70 mb-2" for="keyword">
                            Kata kunci (mis. Alphard, Terios, Toyota)
                        </label>
                        <input
                            id="keyword"
                            type="text"
                            wire:model.live.debounce.300ms="katakunci"
                            placeholder="Cari armada (mis. Alphard, Terios, Toyota)..."
                            class="w-full h-11 rounded-md border border-[var(--hairline-light)] bg-white px-4 text-sm focus:outline-none focus:ring-2 focus:ring-black/10"
                        />
                    </div>

                    <!-- category dropdown -->
                    <div class="sm:col-span-5">
                        <label class="block text-xs font-semibold text-black/70 mb-2" for="category">
                            Kategori mobil
                        </label>
                        <select
                            id="category"
                            wire:model.live="kategori"
                            class="w-full h-11 rounded-md border border-[var(--hairline-light)] bg-white px-4 text-sm focus:outline-none focus:ring-2 focus:ring-black/10"
                        >
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Armada grid -->
                <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3" id="armadaGrid">
                    @forelse ($pakets as $paket)
                        @php
                            $fasilitas = is_array($paket->fasilitas) ? $paket->fasilitas : (json_decode($paket->fasilitas ?? '[]', true) ?: []);
                            $isAloe = ($loop->iteration % 3) === 0;
                            $isCream = ! $isAloe && $loop->odd;
                            $cardBg = $isAloe ? 'bg-[var(--aloe-10)]' : ($isCream ? 'bg-[var(--canvas-cream)]' : 'bg-white');
                            $pricePillBg = $isAloe ? 'bg-white/70' : ($isCream ? 'bg-[var(--aloe-10)]' : 'bg-black/5');
                            $badgeBg = $isAloe ? 'bg-white/60' : 'bg-black/5';
                            $waText = rawurlencode("Halo " . config('app.webname', 'Bli Catra Transport') . ", saya ingin booking {$paket->merk} {$paket->mobil}. Kategori: {$paket->tipe_mobil}. Terima kasih.");
                        @endphp

                        <article wire:key="paket-{{ $paket->kodepaket }}" class="flex flex-col justify-between rounded-lg border border-[var(--hairline-light)] overflow-hidden {{ $cardBg }}">
                            <div>
                                @if ($paket->gambar)
                                    <div class="relative">
                                        <img
                                            class="h-44 w-full object-cover"
                                            src="{{ asset('storage/image/thumb/' . $paket->gambar) }}"
                                            alt="{{ $paket->merk }} {{ $paket->mobil }}"
                                            loading="lazy"
                                        />
                                        <div class="absolute left-4 top-4 rounded-full bg-black/70 px-3 py-1 text-xs text-white">{{ $paket->tipe_mobil }}</div>
                                    </div>
                                @endif

                                <div class="p-5 sm:p-6">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-medium text-black/60">{{ $paket->merk }}</span>
                                        @if (! $paket->gambar)
                                            <span class="rounded-full bg-black/70 px-3 py-1 text-xs text-white">{{ $paket->tipe_mobil }}</span>
                                        @endif
                                    </div>

                                    <h3 class="mt-1 text-lg sm:text-xl font-semibold">{{ $paket->mobil }}</h3>

                                    <div class="mt-3">
                                        <span class="inline-flex items-center rounded-full {{ $pricePillBg }} px-3 py-1 text-xs font-semibold">
                                            <span class="mr-2">Harga</span>
                                            <span class="font-bold text-black">Rp {{ number_format((float) $paket->harga, 0, ',', '.') }}</span>
                                        </span>
                                    </div>

                                    <div class="mt-4">
                                        <div class="text-xs font-semibold text-black/70 uppercase tracking-wide">Include</div>
                                        <ul class="mt-2 text-sm text-black/80 space-y-1">
                                            <li>• {{ $paket->isDriver ? 'Driver' : 'Lepas Kunci' }}</li>
                                            @if ($paket->isFuel)
                                                <li>• BBM / Bensin</li>
                                            @endif
                                        </ul>
                                    </div>

                                    @if (count($fasilitas) > 0)
                                        <div class="mt-4">
                                            <div class="text-xs font-semibold text-black/70 uppercase tracking-wide">Fasilitas</div>
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                @foreach ($fasilitas as $item)
                                                    <span class="rounded-full {{ $badgeBg }} px-3 py-1 text-xs font-medium">{{ $item }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="px-5 pb-5 sm:px-6 sm:pb-6">
                                <a
                                    class="btn-pill btn-primary w-full"
                                    href="https://wa.me/{{ $waNumber }}?text={{ $waText }}"
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Booking Now
                                </a>
                            </div>
                        </article>
                    @empty
                        <div class="md:col-span-2 lg:col-span-3 rounded-lg border border-[var(--hairline-light)] bg-[var(--canvas-cream)] p-8 text-center">
                            <div class="text-sm text-black/70">
                                Armada tidak ditemukan untuk filter saat ini.
                            </div>
                            @if ($katakunci !== '' || $kategori !== '')
                                <button
                                    type="button"
                                    wire:click="resetFilter"
                                    class="btn-pill btn-outline-on-light mt-4 text-sm"
                                >
                                    Reset Filter
                                </button>
                            @endif
                        </div>
                    @endforelse
                </div>

            </div>
        </section>

        <!-- CTA Footer-like Section -->
        <section id="paket-footer" class="bg-[var(--canvas-light)] border-t border-[var(--hairline-light)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
                <div class="rounded-lg bg-[var(--canvas-cream)] border border-[var(--hairline-light)] p-5 sm:p-7">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <div class="text-sm font-semibold text-black">Butuh rekomendasi armada?</div>
                            <p class="mt-1 text-sm text-black/70">Kirim detail tanggal perjalanan dan jumlah rombongan agar kami bantu pilih paket terbaik.</p>
                        </div>
                        <a
                            class="btn-pill btn-primary"
                            href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode('Halo ' . config('app.webname', 'Bli Catra Transport') . ', saya butuh rekomendasi armada. Tanggal: [isi], Jumlah penumpang: [isi]. Terima kasih.') }}"
                            target="_blank"
                            rel="noreferrer"
                        >
                            Chat via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </section>

    </main>
</div>
