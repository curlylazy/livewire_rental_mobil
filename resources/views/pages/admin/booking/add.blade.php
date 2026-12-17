<?php

use App\Models\BookingModel;
use App\Models\BookingPaymentModel;
use App\Models\MobilModel;
use App\Models\MobilTarifModel;
use App\Models\ZonaAntarJemputModel;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Flux\Flux;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component
{
    public string $pageTitle = 'Input Booking Offline / Manual';

    public string $mobil_id = '';

    public string $mobil_unit_id = '';

    public string $mobil_tarif_id = '';

    public string $mulai = '';

    public string $selesai = '';

    public string $nama_penyewa = '';

    public string $no_wa = '';

    public string $metode_jemput = 'ambil_lokasi';

    public string $zona_jemput_id = '';

    public string $lokasi_jemput_detail = '';

    public int $nominal_dibayar = 0;

    public string $metode_bayar = 'cash';

    public string $catatan_penyewa = '';

    public function mount(): void
    {
        $this->mulai = date('Y-m-d');
        $this->selesai = date('Y-m-d', strtotime('+1 day'));

        $firstMobil = MobilModel::where('is_active', true)->first();
        if ($firstMobil) {
            $this->mobil_id = $firstMobil->id;
            $firstTarif = MobilTarifModel::where('mobil_id', $firstMobil->id)->where('is_active', true)->first();
            if ($firstTarif) {
                $this->mobil_tarif_id = $firstTarif->id;
            }
        }
    }

    public function updatedMobilId(): void
    {
        $this->mobil_unit_id = '';
        $firstTarif = MobilTarifModel::where('mobil_id', $this->mobil_id)->where('is_active', true)->first();
        $this->mobil_tarif_id = $firstTarif?->id ?? '';
    }

    public function save(): void
    {
        $this->validate([
            'mobil_id' => 'required|exists:mobils,id',
            'mobil_unit_id' => 'required|exists:mobil_units,id',
            'mobil_tarif_id' => 'required|exists:mobil_tarifs,id',
            'mulai' => 'required|date',
            'selesai' => 'required|date|after:mulai',
            'nama_penyewa' => 'required|string|max:120',
            'no_wa' => 'required|string|max:25',
            'nominal_dibayar' => 'required|integer|min:0',
        ]);

        $startDate = Carbon::parse($this->mulai)->startOfDay();
        $endDate = Carbon::parse($this->selesai)->endOfDay();
        $jumlahHari = max(1, (int) Carbon::parse($this->mulai)->diffInDays(Carbon::parse($this->selesai)));

        $tarif = MobilTarifModel::findOrFail($this->mobil_tarif_id);
        $zona = ($this->metode_jemput === 'antar' && $this->zona_jemput_id)
            ? ZonaAntarJemputModel::find($this->zona_jemput_id)
            : null;

        $subtotal = $tarif->harga_per_hari * $jumlahHari;
        $biayaAntar = $zona?->biaya_antar ?? 0;
        $totalHarga = $subtotal + $biayaAntar;
        $terbayar = min($totalHarga, $this->nominal_dibayar);

        $kodeBooking = 'BCT-'.date('Ymd').'-'.strtoupper(Str::random(6));

        $booking = BookingModel::create([
            'kode_booking' => $kodeBooking,
            'mobil_id' => $this->mobil_id,
            'mobil_unit_id' => $this->mobil_unit_id,
            'mobil_tarif_id' => $this->mobil_tarif_id,
            'zona_jemput_id' => $this->metode_jemput === 'antar' ? ($this->zona_jemput_id ?: null) : null,
            'metode_jemput' => $this->metode_jemput,
            'metode_kembali' => 'ambil_lokasi',
            'sumber' => 'offline',
            'nama_penyewa' => $this->nama_penyewa,
            'no_wa' => preg_replace('/\D+/', '', $this->no_wa),
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => $endDate,
            'jumlah_hari' => $jumlahHari,
            'lokasi_jemput_detail' => $this->metode_jemput === 'ambil_lokasi' ? 'Ambil di Lokasi Rental' : $this->lokasi_jemput_detail,
            'lokasi_kembali_detail' => 'Kembalikan ke Lokasi Rental',
            'subtotal_sewa' => $subtotal,
            'biaya_antar_jemput' => $biayaAntar,
            'diskon_nominal' => 0,
            'total_harga' => $totalHarga,
            'tipe_bayar' => $terbayar >= $totalHarga ? 'full' : 'dp',
            'nominal_tagihan_awal' => $terbayar,
            'total_terbayar' => $terbayar,
            'sisa_tagihan' => max(0, $totalHarga - $terbayar),
            'status' => 'confirmed',
            'setuju_syarat' => true,
            'catatan_penyewa' => $this->catatan_penyewa ?: null,
        ]);

        if ($terbayar > 0) {
            BookingPaymentModel::create([
                'booking_id' => $booking->id,
                'order_id' => $kodeBooking.'-OFF',
                'payment_channel' => $this->metode_bayar,
                'amount' => $terbayar,
                'status' => 'paid',
                'paid_at' => now(),
            ]);
        }

        Flux::toast(heading: 'Berhasil', text: "Booking offline {$kodeBooking} tercatat & unit terkunci.", variant: 'success');
        $this->redirect('/admin/booking/'.$booking->id, navigate: true);
    }

    public function render()
    {
        $mobils = MobilModel::where('is_active', true)->orderBy('merk')->get();
        $tarifs = $this->mobil_id ? MobilTarifModel::where('mobil_id', $this->mobil_id)->where('is_active', true)->get() : collect();
        $zonas = ZonaAntarJemputModel::where('is_active', true)->orderBy('nama_zona')->get();

        $availableUnits = collect();
        if ($this->mobil_id && $this->mulai && $this->selesai && $this->selesai > $this->mulai) {
            $availableUnits = app(AvailabilityService::class)->getAvailableUnits(
                $this->mobil_id,
                Carbon::parse($this->mulai)->startOfDay(),
                Carbon::parse($this->selesai)->endOfDay()
            );
        }

        return $this->view([
            'mobils' => $mobils,
            'tarifs' => $tarifs,
            'zonas' => $zonas,
            'availableUnits' => $availableUnits,
        ])
            ->layout('layouts.admin')
            ->title("{$this->pageTitle} | ".config('app.webname'));
    }
};

?>

<div>
    <x-partials.loader />

    <flux:heading size="xl" level="1">{{ $pageTitle }}</flux:heading>
    <flux:breadcrumbs class="mt-2 mb-2">
        <flux:breadcrumbs.item href="/admin/dashboard" wire:navigate.hover>Dashboard</flux:breadcrumbs.item>
        <flux:breadcrumbs.item href="/admin/booking" wire:navigate.hover>Inquiry & Booking</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>Input Offline</flux:breadcrumbs.item>
    </flux:breadcrumbs>
    <flux:separator variant="subtle" class="mb-4" />

    <form wire:submit="save" class="max-w-3xl bg-white dark:bg-zinc-900 p-6 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:input type="date" wire:model.live="mulai" label="Tanggal Mulai" required />
            <flux:input type="date" wire:model.live="selesai" label="Tanggal Selesai" required />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <flux:select wire:model.live="mobil_id" label="Pilih Mobil">
                @foreach ($mobils as $m)
                    <option value="{{ $m->id }}">{{ $m->merk }} {{ $m->nama_mobil }}</option>
                @endforeach
            </flux:select>

            <flux:select wire:model="mobil_unit_id" wire:key="unit-select-{{ $mobil_id }}-{{ $mulai }}-{{ $selesai }}" label="Unit Fisik (Plat Ready)">
                <option value="">-- Pilih Plat Nomor --</option>
                @foreach ($availableUnits as $u)
                    <option value="{{ $u->id }}">{{ $u->plat_nomor }} ({{ $u->warna }})</option>
                @endforeach
            </flux:select>

            <flux:select wire:model="mobil_tarif_id" wire:key="tarif-select-{{ $mobil_id }}" label="Variasi Tarif">
                @foreach ($tarifs as $t)
                    <option value="{{ $t->id }}">{{ $t->nama_paket }} (Rp {{ number_format($t->harga_per_hari, 0, ',', '.') }})</option>
                @endforeach
            </flux:select>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:input wire:model="nama_penyewa" label="Nama Penyewa" required />
            <flux:input wire:model="no_wa" label="No. WhatsApp" placeholder="08..." required />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:select wire:model.live="metode_jemput" label="Pengambilan">
                <option value="ambil_lokasi">Ambil di Lokasi Rental</option>
                <option value="antar">Antar ke Alamat</option>
            </flux:select>

            @if ($metode_jemput === 'antar')
                <flux:select wire:model="zona_jemput_id" label="Zona Antar">
                    <option value="">-- Pilih Zona --</option>
                    @foreach ($zonas as $z)
                        <option value="{{ $z->id }}">{{ $z->nama_zona }} (+Rp {{ number_format($z->biaya_antar, 0, ',', '.') }})</option>
                    @endforeach
                </flux:select>
            @endif
        </div>

        @if ($metode_jemput === 'antar')
            <flux:input wire:model="lokasi_jemput_detail" label="Detail Alamat Antar" />
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <flux:input type="number" wire:model="nominal_dibayar" label="DP / Pembayaran Diterima (Rp)" min="0" />
            <flux:select wire:model="metode_bayar" label="Metode Bayar">
                <option value="cash">Tunai / Cash</option>
                <option value="transfer_manual">Transfer Bank</option>
            </flux:select>
        </div>

        <flux:textarea wire:model="catatan_penyewa" label="Catatan Tambahan" rows="2" />

        <div class="flex gap-2 pt-2">
            <flux:button type="submit" variant="primary">Simpan & Kunci Unit</flux:button>
            <flux:button href="/admin/booking" variant="ghost" wire:navigate.hover>Batal</flux:button>
        </div>
    </form>
</div>
