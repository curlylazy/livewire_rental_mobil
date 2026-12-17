<?php

use App\Lib\MetaTag;
use App\Models\BookingModel;
use Livewire\Attributes\Url;
use Livewire\Component;

new class extends Component
{
    #[Url]
    public string $kode = '';

    public string $no_wa = '';

    public ?BookingModel $booking = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $meta = new MetaTag;
        $meta->title = 'Cek Status Booking & E-Voucher';
        $meta->url = url()->current();
        $meta->genMetaTag();
    }

    public function cari(): void
    {
        $this->errorMessage = null;
        $this->booking = null;

        $this->validate([
            'kode' => 'required|string|max:40',
            'no_wa' => 'required|string|min:6|max:25',
        ]);

        $cleanWa = preg_replace('/\D+/', '', $this->no_wa);
        $lastDigits = substr($cleanWa, -6);

        $found = BookingModel::with(['mobil', 'unit', 'tarif', 'payments'])
            ->where('kode_booking', strtoupper(trim($this->kode)))
            ->where('no_wa', 'like', "%{$lastDigits}")
            ->first();

        if (! $found) {
            $this->errorMessage = 'Data booking tidak ditemukan. Pastikan Kode Booking dan Nomor WhatsApp sesuai.';

            return;
        }

        $this->booking = $found;
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.front');
    }
};

?>

<div class="bg-[var(--canvas-light)] text-[var(--ink)] min-h-screen py-14">
    <div class="mx-auto max-w-2xl px-4 sm:px-6 space-y-6">
        <div class="text-center space-y-2 print:hidden">
            <h1 class="text-3xl font-bold">Cek Status Booking & E-Voucher</h1>
            <p class="text-sm text-black/65">Masukkan Kode Booking dan Nomor WhatsApp Anda untuk melihat status, plat nomor unit, dan E-Voucher.</p>
        </div>

        <form wire:submit="cari" class="rounded-2xl bg-white p-6 ring-1 ring-black/10 space-y-4 print:hidden">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-black/70 mb-1">Kode Booking</label>
                    <input type="text" wire:model="kode" placeholder="BCT-20261217-XXXXXX" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm uppercase font-mono" required />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-black/70 mb-1">Nomor WhatsApp</label>
                    <input type="text" wire:model="no_wa" placeholder="08123456789" class="w-full rounded-lg border border-black/15 px-3 py-2 text-sm" required />
                </div>
            </div>
            <button type="submit" class="btn-pill btn-primary w-full justify-center text-sm">Cek Status Booking</button>

            @if ($errorMessage)
                <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-700">{{ $errorMessage }}</div>
            @endif
        </form>

        @if ($booking)
            <div class="rounded-2xl bg-white p-8 ring-1 ring-black/10 shadow-sm space-y-5">
                <div class="flex items-start justify-between border-b border-black/10 pb-4">
                    <div>
                        <div class="text-xs uppercase tracking-wider text-black/55">E-Voucher Rental Mobil</div>
                        <div class="font-mono text-xl font-bold mt-1">{{ $booking->kode_booking }}</div>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-zinc-100">{{ $booking->status }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div>
                        <div class="text-xs text-black/55">Penyewa</div>
                        <div class="font-semibold">{{ $booking->nama_penyewa }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-black/55">Mobil & Paket</div>
                        <div class="font-semibold">{{ $booking->mobil?->merk }} {{ $booking->mobil?->nama_mobil }} ({{ $booking->tarif?->nama_paket }})</div>
                    </div>
                    <div>
                        <div class="text-xs text-black/55">Plat Nomor Unit</div>
                        <div class="font-mono font-bold">{{ $booking->unit?->plat_nomor ?? 'Menunggu Konfirmasi Admin' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-black/55">Sopir</div>
                        <div>{{ $booking->nama_sopir ? $booking->nama_sopir . ' (' . $booking->no_wa_sopir . ')' : '-' }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-black/55">Tanggal Sewa</div>
                        <div>{{ $booking->tanggal_mulai->format('d M Y') }} – {{ $booking->tanggal_selesai->format('d M Y') }} ({{ $booking->jumlah_hari }} hari)</div>
                    </div>
                    <div>
                        <div class="text-xs text-black/55">Pengambilan</div>
                        <div>{{ $booking->lokasi_jemput_detail }}</div>
                    </div>
                </div>

                <div class="rounded-xl bg-zinc-50 p-4 space-y-1.5 text-sm border border-black/10">
                    <div class="flex justify-between"><span>Total Harga</span><span class="font-semibold">Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-emerald-700"><span>Sudah Dibayar</span><span>Rp {{ number_format($booking->total_terbayar, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between font-bold border-t border-black/10 pt-1.5"><span>Sisa Tagihan</span><span>Rp {{ number_format($booking->sisa_tagihan, 0, ',', '.') }}</span></div>
                </div>

                <div class="print:hidden">
                    <button type="button" onclick="window.print()" class="btn-pill btn-outline w-full justify-center text-sm">
                        🖨️ Cetak / Simpan PDF E-Voucher
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>
