<?php

use App\Lib\MetaTag;
use App\Models\AppSettingModel;
use App\Models\BookingModel;
use App\Models\MobilModel;
use App\Models\ZonaAntarJemputModel;
use App\Services\AvailabilityService;
use App\Services\PromoService;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    public MobilModel $mobil;

    #[Url]
    public string $mulai = '';

    #[Url]
    public string $selesai = '';

    public string $tarif_id = '';

    public string $zona_jemput_id = '';

    public string $zona_kembali_id = '';

    public string $metode_jemput = 'antar'; // ambil_lokasi, antar

    public string $metode_kembali = 'jemput'; // ambil_lokasi, jemput

    public ?float $jemput_lat = -8.650000;

    public ?float $jemput_lng = 115.216667;

    // Guest Booking form
    public string $nama_penyewa = '';

    public string $no_wa = '';

    public string $email = '';

    public string $lokasi_jemput_detail = '';

    public string $lokasi_kembali_detail = '';

    public bool $setuju_syarat = false;

    public string $catatan_penyewa = '';

    public ?string $errorMessage = null;

    public function mount(string $slug): void
    {
        $this->mobil = MobilModel::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['tarifs' => fn ($q) => $q->where('is_active', true)->orderBy('harga_per_hari')])
            ->firstOrFail();

        if ($this->mulai === '') {
            $this->mulai = date('Y-m-d');
        }
        if ($this->selesai === '' || $this->selesai <= $this->mulai) {
            $this->selesai = Carbon::parse($this->mulai)->addDay()->format('Y-m-d');
        }

        $firstTarif = $this->mobil->tarifs->first();
        if ($firstTarif) {
            $this->tarif_id = $firstTarif->id;
        }

        $firstZona = ZonaAntarJemputModel::where('is_active', true)->orderBy('biaya_antar')->first();
        if ($firstZona) {
            $this->zona_jemput_id = $firstZona->id;
            $this->zona_kembali_id = $firstZona->id;
        }

        $meta = new MetaTag;
        $meta->title = $this->mobil->merk.' '.$this->mobil->nama_mobil;
        $meta->url = url()->current();
        $meta->genMetaTag();
    }

    public function submitBooking(): void
    {
        $this->errorMessage = null;

        // 1. Rate Limit per IP (anti spam inquiry)
        $ipKey = 'guest-inquiry:'.request()->ip();
        if (RateLimiter::tooManyAttempts($ipKey, 5)) {
            $seconds = RateLimiter::availableIn($ipKey);
            $this->errorMessage = "Terlalu banyak percobaan. Silakan tunggu {$seconds} detik lagi.";

            return;
        }

        // 2. Validasi ketat seluruh input
        $this->validate([
            'tarif_id' => 'required|exists:mobil_tarifs,id',
            'mulai' => 'required|date|after_or_equal:today',
            'selesai' => 'required|date|after:mulai',
            'nama_penyewa' => 'required|string|max:120',
            'no_wa' => 'required|string|min:9|max:25',
            'email' => 'nullable|email|max:120',
            'metode_jemput' => 'required|in:ambil_lokasi,antar',
            'metode_kembali' => 'required|in:ambil_lokasi,jemput',
            'zona_jemput_id' => $this->metode_jemput === 'antar'
                ? ['required', Rule::exists('zona_antar_jemputs', 'id')->where('is_active', true)]
                : ['nullable'],
            'zona_kembali_id' => $this->metode_kembali === 'jemput'
                ? ['required', Rule::exists('zona_antar_jemputs', 'id')->where('is_active', true)]
                : ['nullable'],
            'lokasi_jemput_detail' => $this->metode_jemput === 'antar' ? 'required|string|max:255' : 'nullable|string|max:255',
            'lokasi_kembali_detail' => ($this->metode_kembali === 'jemput' && $this->metode_jemput === 'ambil_lokasi')
                ? 'required|string|max:255'
                : 'nullable|string|max:255',
            'jemput_lat' => 'nullable|numeric|between:-90,90',
            'jemput_lng' => 'nullable|numeric|between:-180,180',
            'setuju_syarat' => 'accepted',
        ], [
            'setuju_syarat.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan sebelum melanjutkan.',
            'zona_jemput_id.required' => 'Zona antar wajib dipilih.',
            'zona_kembali_id.required' => 'Zona jemput kembali wajib dipilih.',
            'lokasi_kembali_detail.required' => 'Detail alamat jemput kembali wajib diisi.',
        ]);

        $startDate = Carbon::parse($this->mulai)->startOfDay();
        $endDate = Carbon::parse($this->selesai)->endOfDay();
        $jumlahHari = max(1, (int) Carbon::parse($this->mulai)->diffInDays(Carbon::parse($this->selesai)));

        $tarif = $this->mobil->tarifs->firstWhere('id', $this->tarif_id);
        if (! $tarif) {
            $this->errorMessage = 'Variasi tarif tidak valid.';

            return;
        }

        $zonaJemput = ($this->metode_jemput === 'antar' && $this->zona_jemput_id)
            ? ZonaAntarJemputModel::where('id', $this->zona_jemput_id)->where('is_active', true)->first()
            : null;
        $zonaKembali = ($this->metode_kembali === 'jemput' && $this->zona_kembali_id)
            ? ZonaAntarJemputModel::where('id', $this->zona_kembali_id)->where('is_active', true)->first()
            : null;

        $subtotalSewa = $tarif->harga_per_hari * $jumlahHari;
        $biayaAntarJemput = ($zonaJemput?->biaya_antar ?? 0) + ($zonaKembali?->biaya_jemput ?? 0);
        $promoResult = app(PromoService::class)->calculate($subtotalSewa, $jumlahHari);
        $diskonNominal = $promoResult['diskon_nominal'];
        $appliedPromo = $promoResult['promo'];
        $totalHarga = max(0, $subtotalSewa - $diskonNominal) + $biayaAntarJemput;

        $cleanWa = preg_replace('/\D+/', '', $this->no_wa);
        $kodeBooking = 'BCT-'.date('Ymd').'-'.strtoupper(Str::random(6));

        try {
            $booking = BookingModel::create([
                'kode_booking' => $kodeBooking,
                'mobil_id' => $this->mobil->id,
                'mobil_unit_id' => null, // Unit fisik dikunci oleh Admin saat konfirmasi deal di WA
                'mobil_tarif_id' => $tarif->id,
                'zona_jemput_id' => $this->metode_jemput === 'antar' ? ($this->zona_jemput_id ?: null) : null,
                'zona_kembali_id' => $this->metode_kembali === 'jemput' ? ($this->zona_kembali_id ?: null) : null,
                'metode_jemput' => $this->metode_jemput,
                'metode_kembali' => $this->metode_kembali,
                'sumber' => 'web',
                'nama_penyewa' => $this->nama_penyewa,
                'no_wa' => $cleanWa,
                'email' => $this->email ?: null,
                'tanggal_mulai' => $startDate,
                'tanggal_selesai' => $endDate,
                'jumlah_hari' => $jumlahHari,
                'lokasi_jemput_detail' => $this->metode_jemput === 'ambil_lokasi' ? 'Ambil di Lokasi Rental' : $this->lokasi_jemput_detail,
                'jemput_lat' => $this->metode_jemput === 'antar' ? $this->jemput_lat : null,
                'jemput_lng' => $this->metode_jemput === 'antar' ? $this->jemput_lng : null,
                'lokasi_kembali_detail' => $this->metode_kembali === 'ambil_lokasi'
                    ? 'Kembalikan ke Lokasi Rental'
                    : ($this->lokasi_kembali_detail ?: $this->lokasi_jemput_detail),
                'subtotal_sewa' => $subtotalSewa,
                'biaya_antar_jemput' => $biayaAntarJemput,
                'diskon_nominal' => $diskonNominal,
                'promo_id' => $appliedPromo?->id,
                'kode_promo' => $appliedPromo?->kode_promo,
                'total_harga' => $totalHarga,
                'tipe_bayar' => 'manual_wa',
                'nominal_tagihan_awal' => 0,
                'total_terbayar' => 0,
                'sisa_tagihan' => $totalHarga,
                'status' => 'inquiry',
                'hold_expires_at' => null,
                'setuju_syarat' => true,
                'catatan_penyewa' => $this->catatan_penyewa ?: null,
            ]);

            RateLimiter::hit($ipKey, 900);

            if ($appliedPromo) {
                $appliedPromo->increment('terpakai');
            }

            $this->redirect('/booking/sukses/'.$booking->kode_booking);
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render()
    {
        $zonas = ZonaAntarJemputModel::where('is_active', true)->orderBy('biaya_antar')->get();
        $selectedTarif = $this->mobil->tarifs->firstWhere('id', $this->tarif_id) ?? $this->mobil->tarifs->first();

        $startDate = Carbon::parse($this->mulai)->startOfDay();
        $endDate = Carbon::parse($this->selesai)->endOfDay();
        if ($endDate->lte($startDate)) {
            $endDate = $startDate->copy()->addDay()->endOfDay();
        }
        $jumlahHari = max(1, (int) Carbon::parse($this->mulai)->diffInDays(Carbon::parse($this->selesai)));

        $availableCount = app(AvailabilityService::class)->countAvailableUnits($this->mobil->id, $startDate, $endDate);

        $zonaJemput = $this->metode_jemput === 'antar' ? $zonas->firstWhere('id', $this->zona_jemput_id) : null;
        $zonaKembali = $this->metode_kembali === 'jemput' ? $zonas->firstWhere('id', $this->zona_kembali_id) : null;

        $subtotalSewa = ($selectedTarif?->harga_per_hari ?? 0) * $jumlahHari;
        $biayaAntarJemput = ($zonaJemput?->biaya_antar ?? 0) + ($zonaKembali?->biaya_jemput ?? 0);
        $promoResult = app(PromoService::class)->calculate($subtotalSewa, $jumlahHari);
        $diskonNominal = $promoResult['diskon_nominal'];
        $promoLabel = $promoResult['promo_label'];
        $totalHarga = max(0, $subtotalSewa - $diskonNominal) + $biayaAntarJemput;

        $paymentMode = (string) AppSettingModel::getVal('payment_mode', 'both');
        $dpType = (string) AppSettingModel::getVal('dp_type', 'percentage');
        $dpValue = (int) AppSettingModel::getVal('dp_value', 30);
        $nominalDp = $dpType === 'percentage' ? (int) ceil($totalHarga * ($dpValue / 100)) : min($totalHarga, $dpValue);

        $waNumber = preg_replace('/\D+/', '', (string) AppSettingModel::getVal('whatsapp_number', '6289652764880'));
        $infoJemput = $this->metode_jemput === 'ambil_lokasi'
            ? 'Ambil di Lokasi Rental (Gratis)'
            : ($zonaJemput?->nama_zona ?? '-') . ($this->jemput_lat && $this->jemput_lng ? " (Maps: https://maps.google.com/?q={$this->jemput_lat},{$this->jemput_lng})" : '');
        $waText = "Halo Bli Catra Transport, saya mau tanya/booking:\n"
            ."Mobil: {$this->mobil->merk} {$this->mobil->nama_mobil}\n"
            .'Paket: '.($selectedTarif?->nama_paket ?? '-')."\n"
            ."Tanggal: {$this->mulai} s/d {$this->selesai} ({$jumlahHari} hari)\n"
            ."Pengambilan: {$infoJemput}\n"
            .'Estimasi Total: Rp '.number_format($totalHarga, 0, ',', '.');
        $waUrl = "https://wa.me/{$waNumber}?text=".urlencode($waText);

        $reqs = json_decode((string) AppSettingModel::getVal('lepas_kunci_requirements', '[]'), true);
        if (! is_array($reqs)) {
            $reqs = [];
        }

        return $this->view([
            'zonas' => $zonas,
            'selectedTarif' => $selectedTarif,
            'jumlahHari' => $jumlahHari,
            'availableCount' => $availableCount,
            'subtotalSewa' => $subtotalSewa,
            'biayaAntarJemput' => $biayaAntarJemput,
            'diskonNominal' => $diskonNominal,
            'promoLabel' => $promoLabel,
            'totalHarga' => $totalHarga,
            'waUrl' => $waUrl,
            'lepasKunciReqs' => $reqs,
        ])
            ->layout('layouts.front');
    }
};

?>

<div class="bg-[var(--canvas-light)] text-[var(--ink)] min-h-screen py-10">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <a href="/armada" class="text-xs font-semibold text-black/60 hover:text-black">← Kembali ke Katalog Armada</a>

        <div class="mt-6 grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left: Car Info & Tariff -->
            <div class="lg:col-span-7 space-y-6">
                <div class="rounded-2xl bg-white overflow-hidden ring-1 ring-black/10">
                    <div class="h-72 sm:h-96 bg-zinc-100">
                        @if ($mobil->gambar_utama)
                            <img src="{{ asset('storage/' . $mobil->gambar_utama) }}" alt="{{ $mobil->merk }} {{ $mobil->nama_mobil }}" class="h-full w-full object-cover" />
                        @else
                            <img src="{{ asset('images/banner.png') }}" alt="{{ $mobil->merk }} {{ $mobil->nama_mobil }}" class="h-full w-full object-cover" />
                        @endif
                    </div>
                    <div class="p-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-black/55">{{ $mobil->tipe_mobil }} • {{ $mobil->merk }}</span>
                                <h1 class="text-2xl sm:text-3xl font-bold mt-1">{{ $mobil->nama_mobil }}</h1>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $availableCount > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                {{ $availableCount > 0 ? $availableCount . ' unit tersedia' : 'Penuh di tanggal ini' }}
                            </span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-3 text-xs text-black/70">
                            <span class="rounded-lg bg-zinc-100 px-3 py-1.5">{{ $mobil->kapasitas_penumpang }} Kursi</span>
                            <span class="rounded-lg bg-zinc-100 px-3 py-1.5">Transmisi {{ $mobil->transmisi }}</span>
                            <span class="rounded-lg bg-zinc-100 px-3 py-1.5">{{ $mobil->bahan_bakar }}</span>
                        </div>

                        @if ($mobil->deskripsi_id)
                            <p class="mt-4 text-sm text-black/75 leading-relaxed">{{ $mobil->deskripsi_id }}</p>
                        @endif

                        @if (! empty($mobil->fasilitas))
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($mobil->fasilitas as $fas)
                                    <span class="text-xs bg-emerald-50 text-emerald-800 px-2.5 py-1 rounded-full">✓ {{ $fas }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Variasi Tarif -->
                <div class="rounded-2xl bg-white p-6 ring-1 ring-black/10 space-y-4">
                    <h2 class="text-lg font-semibold">1. Pilih Variasi Tarif</h2>
                    <div class="grid grid-cols-1 gap-3">
                        @foreach ($mobil->tarifs as $t)
                            <label class="flex items-start justify-between gap-4 rounded-xl border p-4 cursor-pointer transition {{ $tarif_id === $t->id ? 'border-black bg-zinc-50' : 'border-black/15 hover:border-black/40' }}">
                                <div class="flex items-start gap-3">
                                    <input type="radio" wire:model.live="tarif_id" value="{{ $t->id }}" class="mt-1" />
                                    <div>
                                        <div class="font-semibold text-sm">{{ $t->nama_paket }}</div>
                                        <div class="text-xs text-black/60 mt-0.5">Durasi {{ $t->durasi_jam }} jam/hari • Overtime Rp {{ number_format($t->biaya_overtime_per_jam, 0, ',', '.') }}/jam</div>
                                        @if (! empty($t->include_items))
                                            <div class="text-xs text-emerald-700 mt-1">Include: {{ implode(', ', $t->include_items) }}</div>
                                        @endif
                                        @if (! empty($t->exclude_items))
                                            <div class="text-xs text-amber-700">Exclude: {{ implode(', ', $t->exclude_items) }}</div>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-right font-bold text-sm whitespace-nowrap">
                                    Rp {{ number_format($t->harga_per_hari, 0, ',', '.') }}<span class="text-xs font-normal text-black/55">/hari</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right: Calculator & Dual-Track Booking -->
            <div class="lg:col-span-5">
                <div class="sticky top-6 rounded-2xl bg-white p-6 ring-1 ring-black/10 space-y-5 shadow-sm">
                    <h2 class="text-lg font-semibold">2. Cek Harga & Booking</h2>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-black/70 mb-1">Tanggal Mulai</label>
                            <input type="date" wire:model.live="mulai" min="{{ date('Y-m-d') }}" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-black/70 mb-1">Tanggal Selesai</label>
                            <input type="date" wire:model.live="selesai" min="{{ $mulai }}" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <!-- Metode Pengambilan & Pengembalian -->
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-black/70 mb-1">Pengambilan Unit</label>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <label class="flex items-center gap-2 rounded-lg border p-2.5 cursor-pointer {{ $metode_jemput === 'ambil_lokasi' ? 'border-black bg-zinc-50 font-semibold' : 'border-black/15' }}">
                                    <input type="radio" wire:model.live="metode_jemput" value="ambil_lokasi" />
                                    <span>Ambil di Lokasi (Gratis)</span>
                                </label>
                                <label class="flex items-center gap-2 rounded-lg border p-2.5 cursor-pointer {{ $metode_jemput === 'antar' ? 'border-black bg-zinc-50 font-semibold' : 'border-black/15' }}">
                                    <input type="radio" wire:model.live="metode_jemput" value="antar" />
                                    <span>Antar ke Alamat</span>
                                </label>
                            </div>
                        </div>

                        @if ($metode_jemput === 'antar')
                            <div>
                                <label class="block text-xs font-semibold text-black/70 mb-1">Zona Antar</label>
                                <select wire:model.live="zona_jemput_id" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm bg-white">
                                    @foreach ($zonas as $z)
                                        <option value="{{ $z->id }}">{{ $z->nama_zona }} ({{ $z->biaya_antar > 0 ? '+Rp ' . number_format($z->biaya_antar, 0, ',', '.') : 'Gratis' }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-black/70 mb-1">Pengembalian Unit</label>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <label class="flex items-center gap-2 rounded-lg border p-2.5 cursor-pointer {{ $metode_kembali === 'ambil_lokasi' ? 'border-black bg-zinc-50 font-semibold' : 'border-black/15' }}">
                                    <input type="radio" wire:model.live="metode_kembali" value="ambil_lokasi" />
                                    <span>Ke Lokasi Rental (Gratis)</span>
                                </label>
                                <label class="flex items-center gap-2 rounded-lg border p-2.5 cursor-pointer {{ $metode_kembali === 'jemput' ? 'border-black bg-zinc-50 font-semibold' : 'border-black/15' }}">
                                    <input type="radio" wire:model.live="metode_kembali" value="jemput" />
                                    <span>Jemput di Alamat</span>
                                </label>
                            </div>
                        </div>

                        @if ($metode_kembali === 'jemput')
                            <div>
                                <label class="block text-xs font-semibold text-black/70 mb-1">Zona Jemput Kembali</label>
                                <select wire:model.live="zona_kembali_id" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm bg-white">
                                    @foreach ($zonas as $z)
                                        <option value="{{ $z->id }}">{{ $z->nama_zona }} ({{ $z->biaya_jemput > 0 ? '+Rp ' . number_format($z->biaya_jemput, 0, ',', '.') : 'Gratis' }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    <!-- Rincian Harga -->
                    <div class="rounded-xl bg-zinc-50 p-4 space-y-2 text-sm border border-black/10">
                        <div class="flex justify-between">
                            <span class="text-black/70">{{ __('Sewa') }} ({{ $jumlahHari }} {{ __('hari') }})</span>
                            <span>Rp {{ number_format($subtotalSewa, 0, ',', '.') }}</span>
                        </div>
                        @if ($diskonNominal > 0)
                            <div class="flex justify-between text-emerald-700 font-medium">
                                <span>{{ __('Hemat') }}: {{ $promoLabel }}</span>
                                <span>-Rp {{ number_format($diskonNominal, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-black/70">{{ __('Antar-Jemput') }}</span>
                            <span>Rp {{ number_format($biayaAntarJemput, 0, ',', '.') }}</span>
                        </div>
                        <div class="border-t border-black/10 pt-2 flex justify-between font-bold text-base">
                            <span>{{ __('Total Estimasi') }}</span>
                            <span>Rp {{ number_format($totalHarga, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if ($errorMessage)
                        <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-700">
                            {{ $errorMessage }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-700 space-y-1">
                            <div class="font-semibold">Mohon periksa kembali data Anda:</div>
                            <ul class="list-disc pl-4">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Form Inquiry Booking via WhatsApp -->
                    <form wire:submit="submitBooking" class="space-y-3 border-t border-black/10 pt-4">
                        <div class="text-xs font-semibold uppercase tracking-wider text-black/60">Data Penyewa (Booking via WhatsApp)</div>

                        <input type="text" wire:model="nama_penyewa" placeholder="Nama Lengkap *" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" required />
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" wire:model="no_wa" placeholder="No. WhatsApp (08...) *" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" required />
                            <input type="email" wire:model="email" placeholder="Email (opsional)" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" />
                        </div>
                        @if ($metode_jemput === 'antar')
                            <input id="input-lokasi-jemput" type="text" wire:model="lokasi_jemput_detail" placeholder="Detail Alamat / Nama Hotel / No. Flight *" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" required />

                            <!-- Pin Maps (Leaflet + OpenStreetMap + Alpine.js) -->
                            <div
                                wire:ignore
                                class="space-y-1.5"
                                x-data="{
                                    map: null,
                                    marker: null,
                                    lat: @js($jemput_lat ?? -8.650000),
                                    lng: @js($jemput_lng ?? 115.216667),
                                    locating: false,
                                    detectedZoneNote: '',
                                    geocodeTimer: null,
                                    zonasList: @js($zonas->map(fn ($z) => ['id' => $z->id, 'nama' => $z->nama_zona])->values()),
                                    initMap() {
                                        if (typeof L === 'undefined') {
                                            setTimeout(() => this.initMap(), 150);
                                            return;
                                        }
                                        this.map = L.map(this.$refs.mapEl).setView([this.lat, this.lng], 13);
                                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                            attribution: '© OpenStreetMap'
                                        }).addTo(this.map);

                                        this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);

                                        this.marker.on('dragend', (e) => {
                                            const pos = e.target.getLatLng();
                                            this.setCoords(pos.lat, pos.lng, false);
                                        });

                                        this.map.on('click', (e) => {
                                            this.setCoords(e.latlng.lat, e.latlng.lng, true);
                                        });

                                        setTimeout(() => this.map.invalidateSize(), 200);
                                    },
                                    setCoords(newLat, newLng, moveView = false, fetchAddress = true) {
                                        this.lat = Number(newLat);
                                        this.lng = Number(newLng);
                                        if (this.marker) this.marker.setLatLng([this.lat, this.lng]);
                                        if (moveView && this.map) {
                                            this.map.invalidateSize();
                                            this.map.setView([this.lat, this.lng], 16, { animate: true });
                                        }
                                        $wire.set('jemput_lat', this.lat, false);
                                        $wire.set('jemput_lng', this.lng, false);
                                        if (fetchAddress) {
                                            clearTimeout(this.geocodeTimer);
                                            this.geocodeTimer = setTimeout(() => {
                                                this.reverseGeocode(this.lat, this.lng);
                                            }, 500);
                                        }
                                    },
                                    async reverseGeocode(lat, lng) {
                                        try {
                                            const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}&accept-language=id`);
                                            if (!res.ok) return;
                                            const data = await res.json();
                                            if (data && data.display_name) {
                                                const inputEl = document.getElementById('input-lokasi-jemput');
                                                if (inputEl) inputEl.value = data.display_name;
                                                $wire.set('lokasi_jemput_detail', data.display_name, false);

                                                // Auto-detect Zona (Kecamatan) from Nominatim address fields
                                                const addr = data.address || {};
                                                const kecamatanCandidates = [
                                                    addr.suburb,
                                                    addr.city_district,
                                                    addr.municipality,
                                                    addr.town,
                                                    addr.county,
                                                    addr.village,
                                                ].filter(Boolean).map(s => s.toLowerCase());
                                                const hay = (kecamatanCandidates.join(' ') + ' ' + data.display_name).toLowerCase();

                                                let matched = null;
                                                let bestLen = 0;
                                                for (const z of this.zonasList) {
                                                    const keywords = z.nama.toLowerCase().split(/[\/,()]+/).map(s => s.trim()).filter(Boolean);
                                                    for (const kw of keywords) {
                                                        if (kw.length > bestLen && (kecamatanCandidates.some(kc => kc.includes(kw)) || hay.includes(kw))) {
                                                            matched = z;
                                                            bestLen = kw.length;
                                                        }
                                                    }
                                                }
                                                if (matched) {
                                                    $wire.set('zona_jemput_id', matched.id);
                                                    this.detectedZoneNote = '✓ Kecamatan/Zona terdeteksi: ' + matched.nama;
                                                } else {
                                                    this.detectedZoneNote = 'Kecamatan belum terdaftar di zona — silakan pilih zona terdekat.';
                                                }
                                            }
                                        } catch (e) {}
                                    },
                                    useMyLocation() {
                                        if (!navigator.geolocation) {
                                            alert('Browser tidak mendukung geolokasi.');
                                            return;
                                        }
                                        this.locating = true;
                                        navigator.geolocation.getCurrentPosition(
                                            (pos) => {
                                                this.locating = false;
                                                this.setCoords(pos.coords.latitude, pos.coords.longitude, true);
                                            },
                                            (err) => {
                                                this.locating = false;
                                                alert('Gagal mengambil lokasi (' + err.message + '). Pastikan izin lokasi aktif.');
                                            },
                                            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
                                        );
                                    }
                                }"
                                x-init="initMap()"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-black/70">Pin Titik Antar di Peta (geser pin atau klik)</span>
                                    <button type="button" @click="useMyLocation()" :disabled="locating" class="text-[11px] font-semibold text-emerald-700 hover:underline disabled:opacity-50">
                                        <span x-text="locating ? '⏳ Mengambil lokasi...' : '📍 Gunakan Lokasi Saya'"></span>
                                    </button>
                                </div>
                                <div x-ref="mapEl" class="h-44 w-full rounded-xl border border-black/15 z-0"></div>
                                <div class="text-[11px] text-black/55">
                                    Koordinat: <span x-text="lat.toFixed(5) + ', ' + lng.toFixed(5)"></span>
                                </div>
                                <div x-show="detectedZoneNote" x-text="detectedZoneNote" class="text-[11px] font-medium text-emerald-700"></div>
                                <div class="text-[10px] text-black/45">* Jika zona terpilih tidak sesuai dengan titik peta, selisih biaya akan dikonfirmasi admin.</div>
                            </div>
                        @endif

                        @if ($metode_kembali === 'jemput')
                            <input
                                type="text"
                                wire:model="lokasi_kembali_detail"
                                placeholder="{{ $metode_jemput === 'antar' ? 'Detail Alamat Jemput Kembali (kosongkan jika sama)' : 'Detail Alamat Jemput Kembali (Hotel / Lokasi) *' }}"
                                class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm"
                                @required($metode_jemput === 'ambil_lokasi')
                            />
                            @error('lokasi_kembali_detail')
                                <div class="text-xs text-red-600">{{ $message }}</div>
                            @enderror
                        @endif

                        @if ($selectedTarif && $selectedTarif->jenis_layanan === 'lepas_kunci' && ! empty($lepasKunciReqs))
                            <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900 space-y-1">
                                <div class="font-semibold">Syarat Wajib Lepas Kunci:</div>
                                <ul class="list-disc pl-4 space-y-0.5">
                                    @foreach ($lepasKunciReqs as $req)
                                        <li>{{ $req }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <label class="flex items-start gap-2 text-xs text-black/75 cursor-pointer">
                            <input type="checkbox" wire:model="setuju_syarat" class="mt-0.5" />
                            <span>Saya menyetujui Syarat & Ketentuan sewa serta verifikasi dokumen fisik saat serah terima kunci.</span>
                        </label>
                        @error('setuju_syarat')
                            <div class="text-xs text-red-600">{{ $message }}</div>
                        @enderror

                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="btn-pill btn-primary w-full justify-center text-sm disabled:opacity-50"
                            @disabled($availableCount === 0)
                        >
                            <span wire:loading.remove wire:target="submitBooking">
                                {{ $availableCount > 0 ? 'Ajukan Booking & Lanjut ke WhatsApp' : 'Unit Penuh di Tanggal Ini' }}
                            </span>
                            <span wire:loading wire:target="submitBooking">Memproses booking...</span>
                        </button>
                    </form>

                    <!-- Tanya Cepat WA tanpa isi form -->
                    <div class="text-center pt-1">
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn-pill btn-outline w-full justify-center text-xs">
                            Hanya Tanya-Tanya Cepat via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</div>
