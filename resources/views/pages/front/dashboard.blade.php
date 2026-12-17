<?php

use App\Lib\MetaTag;
use App\Models\GaleriModel;
use App\Models\MobilModel;
use App\Models\OurServiceModel;
use App\Models\TestimoniModel;
use Livewire\Component;

new class extends Component
{
    public string $mulai = '';

    public string $selesai = '';

    public string $layanan = '';

    public function mount(): void
    {
        $this->mulai = date('Y-m-d');
        $this->selesai = date('Y-m-d', strtotime('+1 day'));

        $meta = new MetaTag;
        $meta->title = 'Perjalanan Nyaman dan Elegan di Pulau Dewata';
        $meta->url = url()->current();
        $meta->image = asset('images/banner.png');
        $meta->addKeywordArray([
            'rental mobil bali',
            'sewa mobil bali',
            'bli catra transport',
            'sewa mobil lepas kunci bali',
            'sewa alphard bali',
        ]);
        $meta->genMetaTag();
    }

    public function cariArmada(): void
    {
        $params = array_filter([
            'mulai' => $this->mulai,
            'selesai' => $this->selesai,
            'layanan' => $this->layanan,
        ]);

        $this->redirect('/armada?'.http_build_query($params));
    }

    public function render()
    {
        $mobils = MobilModel::query()
            ->where('is_active', true)
            ->with(['tarifs' => fn ($q) => $q->where('is_active', true)->orderBy('harga_per_hari')])
            ->orderBy('created_at', 'asc')
            ->limit(3)
            ->get();
        $previewArmada = MobilModel::query()
            ->where('is_active', true)
            ->orderBy('created_at', 'asc')
            ->get()
            ->groupBy('tipe_mobil')
            ->take(3);
        $services = OurServiceModel::orderBy('created_at', 'asc')->get();
        $galeris = GaleriModel::orderBy('created_at', 'desc')->limit(6)->get();
        $testimonis = TestimoniModel::orderBy('created_at', 'desc')->limit(6)->get();

        return $this->view([
            'mobils' => $mobils,
            'previewArmada' => $previewArmada,
            'services' => $services,
            'galeris' => $galeris,
            'testimonis' => $testimonis,
        ])
            ->layout('layouts.front');
    }
};

?>

<div>
    <!-- Hero (cinematic) -->
    <section id="home" class="relative flex w-full items-center bg-[var(--canvas-night)] min-h-[70vh] lg:min-h-screen">
        <!-- Background layer -->
        <div class="pointer-events-none absolute inset-0">
            <img
                class="h-full w-full object-cover"
                src="{{ asset('images/banner.png') }}"
                alt="Foto mobil mewah"
            />
            <div class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/60 to-black/35"></div>
        </div>

        <!-- Content layer -->
        <div class="relative w-full mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-10 pb-16 pt-14 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1 text-xs text-white/80">
                        <span class="h-2 w-2 rounded-full bg-[var(--aloe-10)]"></span>
                        <span>Rental Mobil di Bali</span>
                    </div>

                    <h1 class="mt-6 display-xxl font-medium">Perjalanan Nyaman dan Elegan di Pulau Dewata</h1>
                    <p class="mt-5 max-w-2xl text-base sm:text-lg text-white/85">
                        Armada terawat, sopir profesional, dan chat WhatsApp 24/7 untuk bantuan darurat maupun reservasi.
                    </p>

                    <div class="mt-7 flex flex-col sm:flex-row gap-3">
                        <a class="btn-pill btn-outline-on-dark" href="/armada">Lihat Armada</a>
                        <a
                            class="btn-pill btn-primary"
                            href="#contact"
                            onclick="document.getElementById('wa-link').click(); return false;"
                        >Chat via WhatsApp 24/7</a>
                    </div>

                    <!-- Hero Search Bar -->
                    <form wire:submit="cariArmada" class="mt-8 rounded-2xl bg-black/50 p-4 ring-1 ring-white/15 backdrop-blur">
                        <div class="text-xs font-semibold uppercase tracking-wider text-white/75 mb-3">Cek Ketersediaan Armada Instan</div>
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                            <div>
                                <label class="block text-xs text-white/75 mb-1">Tanggal Mulai</label>
                                <input type="date" wire:model="mulai" min="{{ date('Y-m-d') }}" class="w-full rounded-lg bg-white/10 border border-white/20 px-3 py-2 text-xs text-white" required />
                            </div>
                            <div>
                                <label class="block text-xs text-white/75 mb-1">Tanggal Selesai</label>
                                <input type="date" wire:model="selesai" min="{{ date('Y-m-d') }}" class="w-full rounded-lg bg-white/10 border border-white/20 px-3 py-2 text-xs text-white" required />
                            </div>
                            <div>
                                <label class="block text-xs text-white/75 mb-1">Layanan</label>
                                <select wire:model="layanan" class="w-full rounded-lg bg-zinc-900 border border-white/20 px-3 py-2 text-xs text-white">
                                    <option value="">Semua Layanan</option>
                                    <option value="lepas_kunci">Lepas Kunci</option>
                                    <option value="dengan_sopir">Dengan Sopir</option>
                                    <option value="all_in">All-in (Sopir + BBM)</option>
                                </select>
                            </div>
                            <div>
                                <button type="submit" class="btn-pill btn-primary w-full justify-center py-2 text-xs cursor-pointer">Cari Unit Ready</button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Fleet preview -->
                <div class="lg:col-span-5">
                    <div class="rounded-2xl bg-black/40 p-5 ring-1 ring-white/10 backdrop-blur">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-sm font-semibold">Preview Armada</div>
                                <div class="mt-1 text-sm text-white/75">Pilih kategori sesuai kebutuhan Anda.</div>
                            </div>
                            <div class="rounded-full bg-white/10 px-3 py-1 text-xs text-white/80">Bali</div>
                        </div>

                        <div class="mt-5 grid gap-3">
                            @forelse ($previewArmada as $tipe => $items)
                                <a href="/armada?kategori={{ urlencode($tipe) }}" class="group flex items-center justify-between rounded-xl bg-white/5 p-4 hover:bg-white/10 transition">
                                    <div>
                                        <div class="text-sm font-semibold">{{ $tipe }}</div>
                                        <div class="mt-1 text-xs text-white/70">{{ $items->pluck('nama_mobil')->take(3)->implode(', ') }}</div>
                                    </div>
                                    <span class="text-white/80">→</span>
                                </a>
                            @empty
                                <div class="rounded-xl bg-white/5 p-4 text-xs text-white/70">
                                    Belum ada data armada tersedia.
                                </div>
                            @endforelse
                        </div>

                        <div class="mt-5">
                            <a class="btn-pill btn-outline-on-dark w-full" href="#contact">Konsultasi Paket</a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Light sections wrapper -->
    <main class="text-[var(--ink)]">

        <!-- Armada -->
        <section id="fleet" class="bg-[var(--canvas-light)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div class="text-xs font-semibold tracking-wide text-black/60 uppercase">Armada</div>
                        <h2 class="mt-2 text-4xl sm:text-5xl font-medium">Katalog Armada Terpopuler</h2>
                        <p class="mt-3 max-w-2xl text-sm sm:text-base text-black/70">
                            SUV, mobil keluarga, hingga luxury—siap untuk perjalanan Anda di Bali.
                        </p>
                    </div>
                    <div class="hidden sm:block">
                        <div class="rounded-full bg-black/5 px-4 py-2 text-sm">Harga fleksibel • Reservasi cepat</div>
                    </div>
                </div>

                <div class="mt-10 grid gap-6 lg:grid-cols-3">
                    @forelse ($mobils as $mobil)
                        @php
                            $fasilitas = is_array($mobil->fasilitas) ? $mobil->fasilitas : [];
                            $minHarga = $mobil->tarifs->min('harga_per_hari');
                            $isCream = $loop->odd;
                        @endphp
                        <article class="flex flex-col justify-between rounded-2xl border border-[var(--hairline-light)] {{ $isCream ? 'bg-[var(--canvas-cream)]' : 'bg-white' }} overflow-hidden">
                            <div>
                                <div class="relative">
                                    <img
                                        class="h-48 w-full object-cover"
                                        src="{{ $mobil->gambar_utama ? asset('storage/' . $mobil->gambar_utama) : asset('images/banner.png') }}"
                                        alt="{{ $mobil->merk }} {{ $mobil->nama_mobil }}"
                                        loading="lazy"
                                    />
                                    <div class="absolute left-4 top-4 rounded-full bg-black/70 px-3 py-1 text-xs text-white">{{ $mobil->tipe_mobil }}</div>
                                </div>
                                <div class="p-6">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-medium text-black/60">{{ $mobil->merk }}</span>
                                        <span class="text-xs text-black/55">{{ $mobil->kapasitas_penumpang }} Kursi • {{ $mobil->transmisi }}</span>
                                    </div>

                                    <h3 class="mt-2 text-xl font-semibold">{{ $mobil->nama_mobil }}</h3>
                                    <div class="mt-2 text-2xl font-semibold text-black">
                                        @if ($minHarga)
                                            <span class="text-xs font-normal text-black/55 block">Mulai dari</span>
                                            Rp {{ number_format((float) $minHarga, 0, ',', '.') }}<span class="text-xs font-normal text-black/55">/hari</span>
                                        @else
                                            <span class="text-base font-medium text-black/60">Hubungi Admin</span>
                                        @endif
                                    </div>

                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @foreach ($fasilitas as $item)
                                            <span class="rounded-full {{ $isCream ? 'bg-[var(--aloe-10)]' : 'bg-black/5' }} px-3 py-1 text-xs font-medium">{{ $item }}</span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="px-6 pb-6">
                                <a
                                    class="btn-pill btn-outline-on-light w-full justify-center"
                                    href="/armada/{{ $mobil->slug }}"
                                >Pilih & Cek Harga →</a>
                            </div>
                        </article>
                    @empty
                        <div class="lg:col-span-3 rounded-2xl border border-[var(--hairline-light)] bg-[var(--canvas-cream)] p-8 text-center text-sm text-black/60">
                            Belum ada data armada yang tersedia saat ini.
                        </div>
                    @endforelse
                </div>

                <div class="mt-10 flex justify-center">
                    <a class="btn-pill btn-primary" href="/armada">Lihat Semua Armada →</a>
                </div>

            </div>
        </section>

        <!-- Services (8 Layanan) -->
        <section id="services" class="bg-[var(--canvas-light)] border-t border-[var(--hairline-light)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16">

                <div class="mb-12 text-center sm:text-left">
                    <div class="inline-flex items-center gap-2 rounded-full bg-black/5 px-3 py-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-[var(--aloe-10)]"></span>
                        <span class="text-sm font-semibold">Layanan Kami</span>
                    </div>
                    <h2 class="mt-4 text-4xl sm:text-5xl font-medium">Layanan Perjalanan Anda</h2>
                    <p class="mt-3 text-sm sm:text-base text-black/70">Berbagai solusi transportasi profesional untuk melengkapi aktivitas dan mobilitas Anda di Bali.</p>
                </div>

                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
                    @forelse ($services as $service)
                        @php
                            $row = intdiv($loop->index, 4);
                            $col = $loop->index % 4;
                            $isCream = (($row + $col) % 2) === 0;
                        @endphp
                        <article class="rounded-2xl border border-[var(--hairline-light)] {{ $isCream ? 'bg-[var(--canvas-cream)]' : 'bg-white' }} p-6 hover:shadow-sm transition-shadow">
                            @if (! empty($service->icon))
                                <div class="mb-4 inline-flex h-11 w-11 items-center justify-center rounded-xl bg-[var(--aloe-10)] text-black [&>svg]:h-6 [&>svg]:w-6">
                                    {!! $service->icon !!}
                                </div>
                            @endif
                            <div class="text-base font-semibold">{{ $service->title }}</div>
                            <div class="mt-3 text-sm text-black/70 leading-relaxed">{{ $service->description }}</div>
                        </article>
                    @empty
                        <div class="md:col-span-2 lg:col-span-4 rounded-2xl border border-[var(--hairline-light)] bg-[var(--canvas-cream)] p-8 text-center text-sm text-black/60">
                            Belum ada data layanan yang tersedia saat ini.
                        </div>
                    @endforelse
                </div>

                <div class="mt-10 rounded-2xl bg-[var(--pistachio-10)] p-6 md:p-8">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                        <div>
                            <div class="text-base font-semibold">Butuh rekomendasi armada atau layanan khusus?</div>
                            <div class="mt-1 text-sm text-black/70">Kirim detail tanggal perjalanan dan jumlah rombongan Anda untuk layanan terbaik.</div>
                        </div>
                        <a class="btn-pill btn-primary whitespace-nowrap" href="#contact" onclick="document.getElementById('wa-link').click(); return false;">Chat WhatsApp Sekarang</a>
                    </div>
                </div>

            </div>
        </section>

        <!-- About -->
        <section id="about" class="bg-[var(--canvas-cream)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16">
                <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-5">
                        <div class="rounded-2xl overflow-hidden border border-[var(--hairline-light)] bg-white">
                            <img
                                class="h-72 w-full object-cover"
                                src="{{ asset('images/banner.png') }}"
                                alt="Armada dan layanan Bli Catra Transport"
                            />
                        </div>
                    </div>
                    <div class="lg:col-span-7">
                        <div class="inline-flex items-center gap-2 rounded-full bg-black/5 px-3 py-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-[var(--pistachio-10)]"></span>
                            <span class="text-sm font-semibold">Tentang Kami</span>
                        </div>
                        <h2 class="mt-4 text-4xl sm:text-5xl font-medium">Visi & komitmen Bli Catra Transport</h2>

                        <div class="mt-5 grid gap-4 md:grid-cols-2">
                            <div class="rounded-2xl border border-[var(--hairline-light)] bg-white p-6">
                                <div class="text-sm font-semibold">Visi</div>
                                <p class="mt-2 text-sm text-black/70">Menjadi pilihan utama rental mobil di Bali dengan layanan yang rapi, aman, dan terpercaya.</p>
                            </div>
                            <div class="rounded-2xl border border-[var(--hairline-light)] bg-white p-6">
                                <div class="text-sm font-semibold">Misi</div>
                                <ul class="mt-2 space-y-2 text-sm text-black/70">
                                    <li>• Menyediakan armada terawat dan layak jalan.</li>
                                    <li>• Memberikan sopir profesional dan responsif.</li>
                                    <li>• Memastikan kemudahan reservasi lewat chat 24/7.</li>
                                </ul>
                            </div>
                        </div>

                        <div class="mt-5 rounded-2xl bg-white p-6 border border-[var(--hairline-light)]">
                            <div class="text-sm font-semibold">Komitmen pelayanan</div>
                            <p class="mt-2 text-sm text-black/70">Setiap perjalanan kami rancang agar terasa nyaman—dari penjemputan hingga akhir waktu sewa.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        @if (false)
        <!-- Galeri -->
        <section id="galeri" class="bg-[var(--canvas-light)] border-t border-[var(--hairline-light)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <div class="inline-flex items-center gap-2 rounded-full bg-black/5 px-3 py-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-[var(--aloe-10)]"></span>
                            <span class="text-sm font-semibold">Galeri</span>
                        </div>
                        <h2 class="mt-4 text-4xl sm:text-5xl font-medium">Dokumentasi Perjalanan</h2>
                        <p class="mt-3 max-w-2xl text-sm sm:text-base text-black/70">
                            Momen perjalanan pelanggan bersama armada terbaik kami di berbagai destinasi Bali.
                        </p>
                    </div>
                </div>

                <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @forelse ($galeris as $galeri)
                        <figure class="group overflow-hidden rounded-2xl border border-[var(--hairline-light)] bg-[var(--canvas-cream)]">
                            <div class="aspect-[4/3] overflow-hidden">
                                <img
                                    class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                    src="{{ asset('storage/image/thumb/' . $galeri->gambar) }}"
                                    alt="{{ $galeri->nama ?? 'Dokumentasi perjalanan Bli Catra Transport' }}"
                                    loading="lazy"
                                />
                            </div>
                            @if (! empty($galeri->nama))
                                <figcaption class="px-5 py-3 text-sm font-medium text-black/80">{{ $galeri->nama }}</figcaption>
                            @endif
                        </figure>
                    @empty
                        <div class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-[var(--hairline-light)] bg-[var(--canvas-cream)] p-8 text-center text-sm text-black/60">
                            Belum ada dokumentasi galeri yang ditambahkan.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <!-- Testimoni -->
        <section id="testimoni" class="bg-[var(--canvas-cream)] border-t border-[var(--hairline-light)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-black/5 px-3 py-2">
                        <span class="h-2.5 w-2.5 rounded-full bg-[var(--aloe-10)]"></span>
                        <span class="text-sm font-semibold">Testimoni</span>
                    </div>
                    <h2 class="mt-4 text-4xl sm:text-5xl font-medium">Kata Pelanggan Kami</h2>
                    <p class="mt-3 max-w-2xl text-sm sm:text-base text-black/70">
                        Pengalaman nyata wisatawan dan tamu yang menggunakan layanan kami di Bali.
                    </p>
                </div>

                <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @forelse ($testimonis as $testimoni)
                        <article class="flex flex-col justify-between rounded-2xl border border-[var(--hairline-light)] bg-white p-6">
                            <p class="text-sm sm:text-base leading-relaxed text-black/80">
                                “{{ $testimoni->isi }}”
                            </p>
                            <div class="mt-6 flex items-center justify-between border-t border-[var(--hairline-light)] pt-4">
                                <div>
                                    <div class="text-sm font-semibold text-black">{{ $testimoni->nama }}</div>
                                    @if (! empty($testimoni->alamat))
                                        <div class="text-xs text-black/60">{{ $testimoni->alamat }}</div>
                                    @endif
                                </div>
                                <span class="rounded-full bg-[var(--aloe-10)] px-3 py-1 text-xs font-medium text-black">Terverifikasi</span>
                            </div>
                        </article>
                    @empty
                        <div class="md:col-span-2 lg:col-span-3 rounded-2xl border border-[var(--hairline-light)] bg-white p-8 text-center text-sm text-black/60">
                            Belum ada testimoni pelanggan saat ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
        @endif

        <!-- Contact -->
        <section id="contact" class="bg-[var(--canvas-light)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16">
                <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
                    <div class="lg:col-span-5">
                        <div class="inline-flex items-center gap-2 rounded-full bg-black/5 px-3 py-2">
                            <span class="h-2.5 w-2.5 rounded-full bg-[var(--aloe-10)]"></span>
                            <span class="text-sm font-semibold">Kontak</span>
                        </div>

                        <h2 class="mt-4 text-4xl sm:text-5xl font-medium">Chat via WhatsApp 24/7</h2>
                        <p class="mt-3 text-sm sm:text-base text-black/70">Kirim kebutuhan Anda: tanggal, jumlah penumpang, dan preferensi armada.</p>

                        <div class="mt-6 rounded-2xl border border-[var(--hairline-light)] bg-white p-6">
                            <div class="text-sm font-semibold">Reservasi</div>
                            <p class="mt-2 text-sm text-black/70">Kami akan bantu rekomendasi paket dan ketersediaan armada.</p>

                            @php
                                $ownerWaNum = preg_replace('/\D+/', '', (string) \App\Models\AppSettingModel::getVal('whatsapp_number', '6289652764880'));
                                $ownerWaDisplay = '+'.$ownerWaNum;
                            @endphp
                            <a id="wa-link" class="btn-pill btn-aloe mt-5 w-full" href="https://wa.me/{{ $ownerWaNum }}" target="_blank" rel="noreferrer">Chat WhatsApp Sekarang</a>
                            <p class="mt-3 text-xs text-black/50">Nomor bantuan: {{ $ownerWaDisplay }}</p>
                        </div>

                        <div class="mt-4 rounded-2xl border border-[var(--hairline-light)] bg-[var(--canvas-cream)] p-6">
                            <div class="text-sm font-semibold">Informasi</div>
                            <div class="mt-3 space-y-2 text-sm text-black/70">
                                <div>📍 Lokasi: Bali (pool terdekat akan kami informasikan)</div>
                                <div>✉️ Email: info@blicatratransport.com</div>
                                <div>☎️ WhatsApp: {{ $ownerWaDisplay }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-7">
                        <div class="rounded-2xl overflow-hidden border border-[var(--hairline-light)] bg-[var(--canvas-cream)]">
                            <div class="h-72 sm:h-80 md:h-96">
                                <iframe
                                    class="w-full h-full border-0"
                                    src="https://www.openstreetmap.org/export/embed.html?bbox=115.13%2C-8.74%2C115.29%2C-8.58&layer=mapnik&marker=-8.6705%2C115.2126"
                                    loading="lazy"
                                    title="Lokasi Bli Catra Transport Denpasar Bali"
                                ></iframe>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </main>
</div>
