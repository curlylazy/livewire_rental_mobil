<?php

use App\Models\BookingHandoverModel;
use App\Models\BookingModel;
use App\Models\BookingPaymentModel;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Flux\Flux;
use Livewire\Component;

new class extends Component
{
    public BookingModel $booking;

    // Edit data penyewa & jadwal
    public string $edit_nama_penyewa = '';

    public string $edit_no_wa = '';

    public string $edit_mulai = '';

    public string $edit_selesai = '';

    public string $edit_lokasi_jemput = '';

    public string $edit_lokasi_kembali = '';

    public string $edit_catatan = '';

    public string $selected_unit_id = '';

    public string $nama_sopir = '';

    public string $no_wa_sopir = '';

    // Pembayaran manual
    public int $pay_amount = 0;

    public string $pay_channel = 'transfer_manual';

    // Checklist Serah Terima Keluar
    public bool $ktp_terverifikasi = false;

    public bool $sim_terverifikasi = false;

    public ?int $km_keluar = null;

    public string $bbm_keluar = 'Full';

    // Checklist Pengembalian
    public ?int $km_kembali = null;

    public string $bbm_kembali = 'Full';

    public int $biaya_overtime_aktual = 0;

    public int $biaya_kerusakan_lainnya = 0;

    public string $catatan_serah_terima = '';

    public function mount(string $id): void
    {
        $this->loadBooking($id);
    }

    public function loadBooking(string $id): void
    {
        $this->booking = BookingModel::with(['mobil', 'unit', 'tarif', 'zonaJemput', 'zonaKembali', 'payments', 'handover'])
            ->findOrFail($id);

        $this->selected_unit_id = (string) ($this->booking->mobil_unit_id ?? '');
        $this->nama_sopir = (string) ($this->booking->nama_sopir ?? '');
        $this->no_wa_sopir = (string) ($this->booking->no_wa_sopir ?? '');
        $this->pay_amount = (int) $this->booking->sisa_tagihan;

        $this->edit_nama_penyewa = (string) $this->booking->nama_penyewa;
        $this->edit_no_wa = (string) $this->booking->no_wa;
        $this->edit_mulai = $this->booking->tanggal_mulai->format('Y-m-d');
        $this->edit_selesai = $this->booking->tanggal_selesai->format('Y-m-d');
        $this->edit_lokasi_jemput = (string) ($this->booking->lokasi_jemput_detail ?? '');
        $this->edit_lokasi_kembali = (string) ($this->booking->lokasi_kembali_detail ?? '');
        $this->edit_catatan = (string) ($this->booking->catatan_penyewa ?? '');

        if ($this->booking->handover) {
            $h = $this->booking->handover;
            $this->ktp_terverifikasi = (bool) $h->ktp_terverifikasi;
            $this->sim_terverifikasi = (bool) $h->sim_terverifikasi;
            $this->km_keluar = $h->km_keluar;
            $this->bbm_keluar = $h->bbm_keluar ?? 'Full';
            $this->km_kembali = $h->km_kembali;
            $this->bbm_kembali = $h->bbm_kembali ?? 'Full';
            $this->biaya_overtime_aktual = (int) $h->biaya_overtime_aktual;
            $this->biaya_kerusakan_lainnya = (int) $h->biaya_kerusakan_lainnya;
            $this->catatan_serah_terima = (string) ($h->catatan_serah_terima ?? '');
        }
    }

    public function confirmAndAssignUnit(): void
    {
        $this->validate([
            'selected_unit_id' => 'required|exists:mobil_units,id',
        ], [
            'selected_unit_id.required' => 'Pilih plat nomor unit fisik terlebih dahulu.',
        ]);

        $this->booking->update([
            'mobil_unit_id' => $this->selected_unit_id,
            'nama_sopir' => $this->nama_sopir ?: null,
            'no_wa_sopir' => $this->no_wa_sopir ?: null,
            'status' => $this->booking->status === 'inquiry' ? 'confirmed' : $this->booking->status,
        ]);

        $this->loadBooking($this->booking->id);
        Flux::toast(heading: 'Berhasil', text: 'Unit & sopir disimpan, jadwal terkunci.', variant: 'success');
    }

    public function recordPayment(): void
    {
        $this->validate([
            'pay_amount' => 'required|integer|min:1',
            'pay_channel' => 'required|in:cash,transfer_manual',
        ]);

        BookingPaymentModel::create([
            'booking_id' => $this->booking->id,
            'order_id' => $this->booking->kode_booking.'-'.strtoupper(substr(uniqid(), -4)),
            'payment_channel' => $this->pay_channel,
            'amount' => $this->pay_amount,
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->recalculatePayments();
        $this->loadBooking($this->booking->id);
        Flux::toast(heading: 'Berhasil', text: 'Pembayaran dicatat.', variant: 'success');
    }

    public function deletePayment(string $paymentId): void
    {
        BookingPaymentModel::where('id', $paymentId)
            ->where('booking_id', $this->booking->id)
            ->delete();

        $this->recalculatePayments();
        $this->loadBooking($this->booking->id);
        Flux::toast(heading: 'Berhasil', text: 'Riwayat pembayaran dihapus & total terbayar diperbarui.', variant: 'success');
    }

    protected function recalculatePayments(): void
    {
        $totalPaid = (int) BookingPaymentModel::where('booking_id', $this->booking->id)
            ->where('status', 'paid')
            ->sum('amount');

        $this->booking->update([
            'total_terbayar' => $totalPaid,
            'sisa_tagihan' => max(0, $this->booking->total_harga - $totalPaid),
        ]);
    }

    public function handoverOut(): void
    {
        BookingHandoverModel::updateOrCreate(
            ['booking_id' => $this->booking->id],
            [
                'ktp_terverifikasi' => $this->ktp_terverifikasi,
                'sim_terverifikasi' => $this->sim_terverifikasi,
                'km_keluar' => $this->km_keluar,
                'bbm_keluar' => $this->bbm_keluar,
                'waktu_keluar' => now(),
                'catatan_serah_terima' => $this->catatan_serah_terima ?: null,
            ]
        );

        $this->booking->update(['status' => 'ongoing']);
        $this->loadBooking($this->booking->id);
        Flux::toast(heading: 'Berhasil', text: 'Serah terima keluar dicatat (Status: ONGOING).', variant: 'success');
    }

    public function handoverReturn(): void
    {
        BookingHandoverModel::updateOrCreate(
            ['booking_id' => $this->booking->id],
            [
                'km_kembali' => $this->km_kembali,
                'bbm_kembali' => $this->bbm_kembali,
                'waktu_kembali' => now(),
                'biaya_overtime_aktual' => $this->biaya_overtime_aktual,
                'biaya_kerusakan_lainnya' => $this->biaya_kerusakan_lainnya,
                'catatan_serah_terima' => $this->catatan_serah_terima ?: null,
            ]
        );

        $this->booking->update(['status' => 'completed']);
        $this->loadBooking($this->booking->id);
        Flux::toast(heading: 'Selesai', text: 'Pengembalian dicatat (Status: COMPLETED).', variant: 'success');
    }

    public function updateBookingInfo(): void
    {
        $this->validate([
            'edit_nama_penyewa' => 'required|string|max:120',
            'edit_no_wa' => 'required|string|max:25',
            'edit_mulai' => 'required|date',
            'edit_selesai' => 'required|date|after:edit_mulai',
        ]);

        $startDate = Carbon::parse($this->edit_mulai)->startOfDay();
        $endDate = Carbon::parse($this->edit_selesai)->endOfDay();
        $jumlahHari = max(1, (int) Carbon::parse($this->edit_mulai)->diffInDays(Carbon::parse($this->edit_selesai)));

        $hargaPerHari = $this->booking->tarif?->harga_per_hari ?? 0;
        $subtotalSewa = $hargaPerHari * $jumlahHari;
        $totalHarga = max(0, $subtotalSewa + $this->booking->biaya_antar_jemput - $this->booking->diskon_nominal);
        $sisaTagihan = max(0, $totalHarga - $this->booking->total_terbayar);

        $this->booking->update([
            'nama_penyewa' => $this->edit_nama_penyewa,
            'no_wa' => preg_replace('/\D+/', '', $this->edit_no_wa),
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => $endDate,
            'jumlah_hari' => $jumlahHari,
            'lokasi_jemput_detail' => $this->edit_lokasi_jemput ?: null,
            'lokasi_kembali_detail' => $this->edit_lokasi_kembali ?: null,
            'catatan_penyewa' => $this->edit_catatan ?: null,
            'subtotal_sewa' => $subtotalSewa,
            'total_harga' => $totalHarga,
            'sisa_tagihan' => $sisaTagihan,
        ]);

        $this->loadBooking($this->booking->id);
        Flux::toast(heading: 'Berhasil', text: 'Data booking diperbarui.', variant: 'success');
    }

    public function deleteBooking(): void
    {
        $kode = $this->booking->kode_booking;
        $this->booking->delete();
        Flux::toast(heading: 'Dihapus', text: "Booking {$kode} berhasil dihapus.", variant: 'success');
        $this->redirect('/admin/booking', navigate: true);
    }

    public function cancelBooking(): void
    {
        $this->booking->update(['status' => 'cancelled']);
        $this->loadBooking($this->booking->id);
        Flux::toast(heading: 'Dibatalkan', text: 'Booking dibatalkan dan unit dilepas.', variant: 'warning');
    }

    public function render()
    {
        $availableUnits = app(AvailabilityService::class)->getAvailableUnits(
            $this->booking->mobil_id,
            $this->booking->tanggal_mulai,
            $this->booking->tanggal_selesai
        );

        // Ensure currently assigned unit is also in the dropdown
        if ($this->booking->unit && ! $availableUnits->contains('id', $this->booking->unit->id)) {
            $availableUnits->prepend($this->booking->unit);
        }

        $cekUrl = url('/cek-booking?kode='.$this->booking->kode_booking);
        $waText = "Halo {$this->booking->nama_penyewa}, pesanan Anda di *Bli Catra Transport* telah dikonfirmasi!\n\n"
            ."Kode Booking: *{$this->booking->kode_booking}*\n"
            ."Mobil: {$this->booking->mobil?->merk} {$this->booking->mobil?->nama_mobil}\n"
            .'Plat Nomor: *'.($this->booking->unit?->plat_nomor ?? 'Menyusul')."*\n"
            .($this->booking->nama_sopir ? "Sopir: {$this->booking->nama_sopir} ({$this->booking->no_wa_sopir})\n" : '')
            ."Tanggal: {$this->booking->tanggal_mulai->format('d M Y')} – {$this->booking->tanggal_selesai->format('d M Y')}\n"
            .'Sisa Tagihan: Rp '.number_format($this->booking->sisa_tagihan, 0, ',', '.')."\n\n"
            ."Cek E-Voucher Anda di: {$cekUrl}";
        $waCustomerUrl = 'https://wa.me/'.$this->booking->no_wa.'?text='.urlencode($waText);

        return $this->view([
            'availableUnits' => $availableUnits,
            'waCustomerUrl' => $waCustomerUrl,
        ])
            ->layout('layouts.admin')
            ->title("Detail {$this->booking->kode_booking} | ".config('app.webname'));
    }
};

?>

<div>
    <x-partials.loader />

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
        <div>
            <flux:heading size="xl" level="1">Booking {{ $booking->kode_booking }}</flux:heading>
            <flux:breadcrumbs class="mt-1">
                <flux:breadcrumbs.item href="/admin/dashboard" wire:navigate.hover>Dashboard</flux:breadcrumbs.item>
                <flux:breadcrumbs.item href="/admin/booking" wire:navigate.hover>Inquiry & Booking</flux:breadcrumbs.item>
                <flux:breadcrumbs.item>{{ $booking->kode_booking }}</flux:breadcrumbs.item>
            </flux:breadcrumbs>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <flux:button href="{{ $waCustomerUrl }}" target="_blank" variant="primary" icon="chat-bubble-left-right">Kirim Info WA 1-Klik</flux:button>
            @if (! in_array($booking->status, ['completed', 'cancelled'], true))
                <flux:button wire:click="cancelBooking" wire:confirm="Batalkan booking ini?" variant="outline">Batalkan</flux:button>
            @endif
            <flux:button wire:click="deleteBooking" wire:confirm="Yakin ingin menghapus permanen booking ini?" variant="danger" icon="trash">Hapus</flux:button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Left: Summary & Unit Assignment --}}
        <div class="space-y-6">
            <div class="bg-white dark:bg-zinc-900 p-5 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-zinc-500">Status</span><flux:badge size="sm">{{ strtoupper($booking->status) }}</flux:badge></div>
                <div class="flex justify-between"><span class="text-zinc-500">Penyewa</span><span class="font-semibold">{{ $booking->nama_penyewa }} ({{ $booking->no_wa }})</span></div>
                <div class="flex justify-between"><span class="text-zinc-500">Mobil / Paket</span><span>{{ $booking->mobil?->merk }} {{ $booking->mobil?->nama_mobil }} • {{ $booking->tarif?->nama_paket }}</span></div>
                <div class="flex justify-between"><span class="text-zinc-500">Tanggal</span><span>{{ $booking->tanggal_mulai->format('d M Y') }} – {{ $booking->tanggal_selesai->format('d M Y') }} ({{ $booking->jumlah_hari }} hari)</span></div>
                <div class="flex justify-between"><span class="text-zinc-500">Pengambilan</span><span class="text-right">{{ $booking->lokasi_jemput_detail }}</span></div>
                @if ($booking->jemput_lat && $booking->jemput_lng)
                    <div class="flex justify-between">
                        <span class="text-zinc-500">Titik Maps</span>
                        <a href="https://maps.google.com/?q={{ $booking->jemput_lat }},{{ $booking->jemput_lng }}" target="_blank" class="text-blue-600 underline text-xs">Buka Google Maps →</a>
                    </div>
                @endif
                <div class="flex justify-between"><span class="text-zinc-500">Pengembalian</span><span class="text-right">{{ $booking->lokasi_kembali_detail }}</span></div>
                <div class="border-t border-zinc-200 dark:border-zinc-700 pt-2 flex justify-between font-bold">
                    <span>Total Harga</span><span>Rp {{ number_format($booking->total_harga, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-emerald-600"><span>Terbayar</span><span>Rp {{ number_format($booking->total_terbayar, 0, ',', '.') }}</span></div>
                <div class="flex justify-between text-amber-600 font-semibold"><span>Sisa Tagihan</span><span>Rp {{ number_format($booking->sisa_tagihan, 0, ',', '.') }}</span></div>
            </div>

            {{-- Edit Data Penyewa & Jadwal --}}
            <div class="bg-white dark:bg-zinc-900 p-5 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
                <flux:heading size="lg">Edit Data Penyewa & Jadwal</flux:heading>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <flux:input wire:model="edit_nama_penyewa" label="Nama Penyewa" required />
                    <flux:input wire:model="edit_no_wa" label="No. WhatsApp" required />
                    <flux:input type="date" wire:model="edit_mulai" label="Tanggal Mulai" required />
                    <flux:input type="date" wire:model="edit_selesai" label="Tanggal Selesai" required />
                </div>
                <flux:input wire:model="edit_lokasi_jemput" label="Detail Lokasi Pengambilan" />
                <flux:input wire:model="edit_lokasi_kembali" label="Detail Lokasi Pengembalian" />
                <flux:textarea wire:model="edit_catatan" label="Catatan Penyewa" rows="2" />
                <flux:button wire:click="updateBookingInfo" variant="outline" size="sm">Simpan Perubahan Data</flux:button>
            </div>

            {{-- Konfirmasi & Alokasi Unit --}}
            <div class="bg-white dark:bg-zinc-900 p-5 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
                <flux:heading size="lg">Konfirmasi & Alokasi Unit / Sopir</flux:heading>
                <flux:select wire:model="selected_unit_id" label="Unit Fisik (Plat Nomor)">
                    <option value="">-- Pilih Plat Nomor --</option>
                    @foreach ($availableUnits as $u)
                        <option value="{{ $u->id }}">{{ $u->plat_nomor }} ({{ $u->warna }} {{ $u->tahun }})</option>
                    @endforeach
                </flux:select>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <flux:input wire:model="nama_sopir" label="Nama Sopir (opsional)" />
                    <flux:input wire:model="no_wa_sopir" label="No. WA Sopir (opsional)" />
                </div>
                <flux:button wire:click="confirmAndAssignUnit" variant="primary">
                    {{ $booking->status === 'inquiry' ? 'Konfirmasi Booking & Kunci Plat' : 'Update Unit & Sopir' }}
                </flux:button>
            </div>
        </div>

        {{-- Right: Pembayaran & Checklist Serah Terima --}}
        <div class="space-y-6">
            <div class="bg-white dark:bg-zinc-900 p-5 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
                <flux:heading size="lg">Catat Pembayaran (DP / Pelunasan)</flux:heading>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <flux:input type="number" wire:model="pay_amount" label="Nominal (Rp)" min="1" />
                    <flux:select wire:model="pay_channel" label="Metode">
                        <option value="transfer_manual">Transfer Bank</option>
                        <option value="cash">Tunai / Cash</option>
                    </flux:select>
                </div>
                <flux:button wire:click="recordPayment" variant="outline" size="sm">Catat Pembayaran</flux:button>

                @if ($booking->payments->isNotEmpty())
                    <div class="border-t border-zinc-200 dark:border-zinc-700 pt-3 space-y-2">
                        <div class="text-xs font-semibold text-zinc-500 uppercase">Riwayat Pembayaran</div>
                        @foreach ($booking->payments as $pay)
                            <div class="flex items-center justify-between text-xs bg-zinc-100 dark:bg-zinc-800 px-3 py-2 rounded-lg border border-zinc-200 dark:border-zinc-700">
                                <div>
                                    <span class="font-semibold">Rp {{ number_format($pay->amount, 0, ',', '.') }}</span>
                                    <span class="text-zinc-500 ml-1">({{ $pay->payment_channel }} • {{ $pay->paid_at?->format('d M Y H:i') ?? $pay->created_at->format('d M Y H:i') }})</span>
                                </div>
                                <flux:button size="xs" variant="ghost" icon="trash" class="text-red-600" wire:click="deletePayment('{{ $pay->id }}')" wire:confirm="Hapus catatan pembayaran ini?" />
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white dark:bg-zinc-900 p-5 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
                <flux:heading size="lg">Checklist Serah Terima Keluar</flux:heading>
                <div class="flex gap-4">
                    <flux:checkbox wire:model="ktp_terverifikasi" label="KTP Asli Terverifikasi" />
                    <flux:checkbox wire:model="sim_terverifikasi" label="SIM A Aktif Terverifikasi" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <flux:input type="number" wire:model="km_keluar" label="KM Keluar" />
                    <flux:select wire:model="bbm_keluar" label="BBM Keluar">
                        <option value="Full">Full</option>
                        <option value="3/4">3/4</option>
                        <option value="1/2">1/2</option>
                        <option value="1/4">1/4</option>
                    </flux:select>
                </div>
                <flux:button wire:click="handoverOut" variant="primary" size="sm">Simpan Serah Terima Keluar (Ongoing)</flux:button>
            </div>

            <div class="bg-white dark:bg-zinc-900 p-5 rounded-xl border border-zinc-200 dark:border-zinc-700 space-y-4">
                <flux:heading size="lg">Checklist Pengembalian Unit</flux:heading>
                <div class="grid grid-cols-2 gap-3">
                    <flux:input type="number" wire:model="km_kembali" label="KM Kembali" />
                    <flux:select wire:model="bbm_kembali" label="BBM Kembali">
                        <option value="Full">Full</option>
                        <option value="3/4">3/4</option>
                        <option value="1/2">1/2</option>
                        <option value="1/4">1/4</option>
                    </flux:select>
                    <flux:input type="number" wire:model="biaya_overtime_aktual" label="Biaya Overtime (Rp)" min="0" />
                    <flux:input type="number" wire:model="biaya_kerusakan_lainnya" label="Biaya Lainnya (Rp)" min="0" />
                </div>
                <flux:textarea wire:model="catatan_serah_terima" label="Catatan Kondisi Mobil" rows="2" />
                <flux:button wire:click="handoverReturn" variant="primary" size="sm">Selesaikan Sewa (Completed)</flux:button>
            </div>
        </div>
    </div>
</div>
