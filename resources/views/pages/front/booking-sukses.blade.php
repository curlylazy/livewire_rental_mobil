<?php

use App\Models\AppSettingModel;
use App\Models\BookingModel;
use Livewire\Component;

new class extends Component
{
    public BookingModel $booking;

    public string $waUrl = '';

    public function mount(string $kode_booking): void
    {
        $this->booking = BookingModel::with(['mobil', 'tarif', 'unit', 'zonaJemput', 'zonaKembali'])
            ->where('kode_booking', $kode_booking)
            ->firstOrFail();

        $waNumber = preg_replace('/\D+/', '', (string) AppSettingModel::getVal('whatsapp_number', '6289652764880'));

        $infoJemput = $this->booking->metode_jemput === 'ambil_lokasi'
            ? 'Ambil di Lokasi Rental (Gratis)'
            : ($this->booking->zonaJemput?->nama_zona ?? '-').' — '.$this->booking->lokasi_jemput_detail;

        if ($this->booking->jemput_lat && $this->booking->jemput_lng) {
            $infoJemput .= "\nTitik Maps: https://maps.google.com/?q={$this->booking->jemput_lat},{$this->booking->jemput_lng}";
        }

        $infoKembali = $this->booking->metode_kembali === 'ambil_lokasi'
            ? 'Kembalikan ke Lokasi Rental (Gratis)'
            : ($this->booking->zonaKembali?->nama_zona ?? '-').' — '.$this->booking->lokasi_kembali_detail;

        $waText = "Halo Bli Catra Transport, saya sudah mengajukan booking melalui website:\n\n"
            ."Kode Booking: *{$this->booking->kode_booking}*\n"
            ."Nama: {$this->booking->nama_penyewa}\n"
            ."Mobil: {$this->booking->mobil?->merk} {$this->booking->mobil?->nama_mobil}\n"
            ."Paket: {$this->booking->tarif?->nama_paket}\n"
            ."Tanggal: {$this->booking->tanggal_mulai->format('d M Y')} s/d {$this->booking->tanggal_selesai->format('d M Y')} ({$this->booking->jumlah_hari} hari)\n"
            ."Pengambilan: {$infoJemput}\n"
            ."Pengembalian: {$infoKembali}\n"
            .'Estimasi Total: *Rp '.number_format($this->booking->total_harga, 0, ',', '.')."*\n\n"
            .'Mohon konfirmasi ketersediaan & instruksi selanjutnya. Terima kasih!';

        $this->waUrl = "https://wa.me/{$waNumber}?text=".urlencode($waText);
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.front');
    }
};

?>

<div class="bg-[var(--canvas-light)] text-[var(--ink)] min-h-screen py-14">
    <div class="mx-auto max-w-2xl px-4 sm:px-6">
        <div class="rounded-2xl bg-white p-8 ring-1 ring-black/10 shadow-sm space-y-6">
            <div class="text-center space-y-2">
                <div class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 text-xl font-bold">✓</div>
                <h1 class="text-2xl font-bold">Permintaan Booking Tercatat!</h1>
                <p class="text-sm text-black/70">Silakan klik tombol WhatsApp di bawah agar admin segera mengonfirmasi & mengunci unit untuk Anda.</p>
                <div class="mt-2 inline-block rounded-xl bg-zinc-100 px-4 py-2 font-mono text-lg font-bold tracking-wider">
                    {{ $booking->kode_booking }}
                </div>
            </div>

            <div class="rounded-xl bg-zinc-50 p-4 space-y-2 text-sm border border-black/10">
                <div class="flex justify-between gap-4">
                    <span class="text-black/65">Nama Penyewa</span>
                    <span class="font-semibold text-right">{{ $booking->nama_penyewa }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-black/65">Mobil</span>
                    <span class="font-semibold text-right">{{ $booking->mobil?->merk }} {{ $booking->mobil?->nama_mobil }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-black/65">Paket</span>
                    <span class="text-right">{{ $booking->tarif?->nama_paket }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-black/65">Tanggal</span>
                    <span class="text-right">{{ $booking->tanggal_mulai->format('d M Y') }} – {{ $booking->tanggal_selesai->format('d M Y') }} ({{ $booking->jumlah_hari }} hari)</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-black/65">Pengambilan</span>
                    <span class="text-right">{{ $booking->lokasi_jemput_detail }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-black/65">Pengembalian</span>
                    <span class="text-right">{{ $booking->lokasi_kembali_detail }}</span>
                </div>
                <div class="flex justify-between gap-4 border-t border-black/10 pt-2">
                    <span class="text-black/65">Estimasi Total</span>
                    <span class="font-bold text-base">Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-black/65">Status</span>
                    <span class="font-semibold uppercase text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-800">{{ $booking->status }}</span>
                </div>
            </div>

            <div class="space-y-3">
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn-pill btn-primary w-full justify-center text-sm py-3">
                    💬 Lanjutkan & Konfirmasi via WhatsApp Admin
                </a>
                <div class="flex flex-col sm:flex-row gap-3">
                    <a href="/armada" class="btn-pill btn-outline flex-1 justify-center text-xs">Kembali ke Katalog</a>
                    <a href="/" class="btn-pill btn-outline flex-1 justify-center text-xs">Ke Halaman Utama</a>
                </div>
            </div>
        </div>
    </div>
</div>
