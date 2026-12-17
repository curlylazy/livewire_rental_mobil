<?php

use App\Lib\MetaTag;
use App\Models\MobilModel;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url]
    public string $katakunci = '';

    #[Url]
    public string $kategori = '';

    #[Url]
    public string $layanan = '';

    #[Url]
    public string $transmisi = '';

    #[Url]
    public string $mulai = '';

    #[Url]
    public string $selesai = '';

    public function resetFilter(): void
    {
        $this->katakunci = '';
        $this->kategori = '';
        $this->layanan = '';
        $this->transmisi = '';
        $this->mulai = '';
        $this->selesai = '';
    }

    public function mount(): void
    {
        $meta = new MetaTag;
        $meta->title = 'Paket Armada';
        $meta->description = 'Pilih armada terbaik di Bali: City Car, MPV, SUV, hingga Luxury. Cek ketersediaan tanggal dan booking langsung atau via WhatsApp 24/7.';
        $meta->url = url()->current();
        $meta->image = asset('images/banner.png');
        $meta->genMetaTag();
    }

    public function render()
    {
        $categories = MobilModel::query()
            ->where('is_active', true)
            ->select('tipe_mobil')
            ->distinct()
            ->orderBy('tipe_mobil')
            ->pluck('tipe_mobil');

        $hasDateFilter = $this->mulai !== '' && $this->selesai !== '';
        $startDate = $hasDateFilter ? Carbon::parse($this->mulai)->startOfDay() : now()->startOfDay();
        $endDate = $hasDateFilter ? Carbon::parse($this->selesai)->endOfDay() : now()->addDay()->endOfDay();
        if ($endDate->lte($startDate)) {
            $endDate = $startDate->copy()->addDay()->endOfDay();
        }

        $availability = app(AvailabilityService::class);

        $mobils = MobilModel::query()
            ->where('is_active', true)
            ->with(['tarifs' => fn ($q) => $q->where('is_active', true)->orderBy('harga_per_hari')])
            ->when($this->katakunci !== '', fn ($q) => $q->search($this->katakunci))
            ->when($this->kategori !== '', fn ($q) => $q->where('tipe_mobil', $this->kategori))
            ->when($this->transmisi !== '', fn ($q) => $q->where('transmisi', $this->transmisi))
            ->when($this->layanan !== '', function ($q) {
                $q->whereHas('tarifs', fn ($tq) => $tq->where('is_active', true)->where('jenis_layanan', $this->layanan));
            })
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function (MobilModel $mobil) use ($availability, $startDate, $endDate) {
                $mobil->available_units_count = $availability->countAvailableUnits($mobil->id, $startDate, $endDate);

                return $mobil;
            });

        if ($hasDateFilter) {
            $mobils = $mobils->filter(fn ($m) => $m->available_units_count > 0)->values();
        }

        return $this->view([
            'mobils' => $mobils,
            'categories' => $categories,
            'hasDateFilter' => $hasDateFilter,
        ])
            ->layout('layouts.front');
    }
};

?>

<div>
    <section class="relative bg-[var(--canvas-night)] overflow-hidden">
        <div class="pointer-events-none absolute inset-0">
            <img class="h-full w-full object-cover" src="{{ asset('images/banner.png') }}" alt="Background mobil" />
            <div class="absolute inset-0 bg-black/55"></div>
        </div>
        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 sm:py-14">
            <div class="max-w-3xl">
                <h1 class="mt-5 display-xxl lg:text-6xl font-medium leading-tight text-shadow-soft">
                    Armada Handal, Kapan Saja dan Dimana Saja
                </h1>
                <p class="mt-3 text-sm sm:text-base text-white/85 max-w-2xl">
                    Cek ketersediaan unit sesuai tanggal Anda, lihat rincian tarif transparan, lalu booking langsung di web atau via WhatsApp 24/7.
                </p>
            </div>
        </div>
    </section>

    <main class="bg-[var(--canvas-light)] text-[var(--ink)]">
        <section class="bg-[var(--canvas-light)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div class="text-xs font-semibold tracking-wide text-black/60 uppercase">Katalog Armada</div>
                        <h2 class="mt-2 text-3xl sm:text-4xl font-medium">Cari armada sesuai kebutuhan</h2>
                    </div>
                    @if ($hasDateFilter || $katakunci !== '' || $kategori !== '' || $layanan !== '' || $transmisi !== '')
                        <button type="button" wire:click="resetFilter" class="text-xs font-semibold text-black/70 underline">Reset Filter</button>
                    @endif
                </div>

                <!-- Filter Controls -->
                <div class="mt-8 grid grid-cols-1 gap-3 sm:grid-cols-12 items-end bg-white p-4 rounded-2xl ring-1 ring-black/10">
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-black/70 mb-1">Kata kunci</label>
                        <input type="text" wire:model.live.debounce.300ms="katakunci" placeholder="Avanza, Brio, Alphard..." class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-black/70 mb-1">Tanggal Mulai</label>
                        <input type="date" wire:model.live="mulai" min="{{ date('Y-m-d') }}" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-black/70 mb-1">Tanggal Selesai</label>
                        <input type="date" wire:model.live="selesai" min="{{ $mulai ?: date('Y-m-d') }}" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-black/70 mb-1">Layanan</label>
                        <select wire:model.live="layanan" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm bg-white">
                            <option value="">Semua</option>
                            <option value="lepas_kunci">Lepas Kunci</option>
                            <option value="dengan_sopir">Dengan Sopir</option>
                            <option value="all_in">All-in (Sopir+BBM)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-black/70 mb-1">Kategori</label>
                        <select wire:model.live="kategori" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm bg-white">
                            <option value="">Semua</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-1">
                        <label class="block text-xs font-semibold text-black/70 mb-1">Transmisi</label>
                        <select wire:model.live="transmisi" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm bg-white">
                            <option value="">All</option>
                            <option value="AT">AT</option>
                            <option value="MT">MT</option>
                        </select>
                    </div>
                </div>

                <!-- Grid Mobil -->
                <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($mobils as $mobil)
                        @php
                            $minTarif = $mobil->tarifs->min('harga_per_hari');
                            $detailUrl = '/armada/' . $mobil->slug . ($hasDateFilter ? '?mulai=' . urlencode($mulai) . '&selesai=' . urlencode($selesai) : '');
                        @endphp
                        <div class="flex flex-col rounded-2xl bg-white ring-1 ring-black/10 overflow-hidden shadow-sm hover:shadow-md transition">
                            <div class="relative h-48 bg-zinc-100">
                                @if ($mobil->gambar_utama)
                                    <img src="{{ asset('storage/' . $mobil->gambar_utama) }}" alt="{{ $mobil->merk }} {{ $mobil->nama_mobil }}" class="h-full w-full object-cover" />
                                @else
                                    <img src="{{ asset('images/banner.png') }}" alt="{{ $mobil->merk }} {{ $mobil->nama_mobil }}" class="h-full w-full object-cover opacity-80" />
                                @endif
                                <div class="absolute top-3 left-3 flex gap-1.5">
                                    <span class="rounded-full bg-black/75 px-2.5 py-1 text-[11px] font-medium text-white">{{ $mobil->tipe_mobil }}</span>
                                    <span class="rounded-full bg-emerald-600/90 px-2.5 py-1 text-[11px] font-medium text-white">
                                        {{ $mobil->available_units_count }} unit ready
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <div class="text-xs text-black/55">{{ $mobil->merk }}</div>
                                        <h3 class="text-lg font-semibold text-black">{{ $mobil->nama_mobil }}</h3>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-[11px] text-black/55">Mulai dari</div>
                                        <div class="text-base font-bold text-black">
                                            {{ $minTarif ? 'Rp ' . number_format($minTarif, 0, ',', '.') : 'Hubungi Admin' }}
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2 text-xs text-black/70">
                                    <span>{{ $mobil->kapasitas_penumpang }} Kursi</span>
                                    <span>•</span>
                                    <span>{{ $mobil->transmisi }}</span>
                                    <span>•</span>
                                    <span>{{ $mobil->bahan_bakar }}</span>
                                </div>

                                <div class="mt-auto pt-5">
                                    <a href="{{ $detailUrl }}" class="btn-pill btn-primary w-full justify-center text-sm">
                                        Pilih & Cek Harga →
                                    </a>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full rounded-2xl bg-white p-8 text-center ring-1 ring-black/10">
                            <p class="text-sm text-black/70">Tidak ada armada yang tersedia sesuai filter atau tanggal yang dipilih.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </main>
</div>
