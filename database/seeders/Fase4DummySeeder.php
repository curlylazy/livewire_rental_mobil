<?php

namespace Database\Seeders;

use App\Models\AppSettingModel;
use App\Models\BookingModel;
use App\Models\FaqModel;
use App\Models\MobilModel;
use App\Models\MobilTarifModel;
use App\Models\MobilUnitModel;
use App\Models\PromoModel;
use App\Models\ZonaAntarJemputModel;
use Illuminate\Database\Seeder;

class Fase4DummySeeder extends Seeder
{
    public function run(): void
    {
        // 1. Update nomor WhatsApp owner & S&K (ID & EN)
        AppSettingModel::setVal('whatsapp_number', '6289652764880', 'general');

        AppSettingModel::setVal('terms_id', implode("\n\n", [
            "1. Persyaratan Sewa Lepas Kunci:\nPenyewa wajib menunjukkan KTP asli, SIM A aktif, serta bukti tiket pesawat pulang-pergi atau booking hotel di Bali.",
            "2. Durasi Sewa & Keterlambatan:\nHitungan sewa adalah per 24 jam. Keterlambatan pengembalian di atas 2 jam akan dikenakan biaya overtime sebesar 10% per jam dari tarif harian.",
            "3. Bahan Bakar & Kebersihan:\nMobil diserahkan dalam kondisi bersih dan bahan bakar sesuai catatan serah terima. Harap dikembalikan pada level bahan bakar yang sama.",
            "4. Area Penggunaan:\nUnit hanya diperbolehkan digunakan di dalam wilayah Pulau Bali. Penggunaan ke luar pulau wajib izin tertulis dari manajemen.",
            "5. Pembatalan & Perubahan Jadwal:\nPembatalan maksimal H-2 sebelum jadwal penjemputan akan mendapatkan pengembalian DP 100% atau reschedule gratis sesuai ketersediaan unit.",
        ]), 'legal');

        AppSettingModel::setVal('terms_en', implode("\n\n", [
            "1. Self-Drive Rental Requirements:\nRenters must present a valid Passport/ID, an International Driving Permit (IDP) or valid Indonesian SIM A, and return flight/hotel booking confirmation in Bali.",
            "2. Rental Duration & Overtime:\nRental is calculated per 24 hours. Late returns exceeding 2 hours will incur an overtime fee of 10% per hour of the daily rate.",
            "3. Fuel & Cleanliness:\nVehicles are delivered clean with fuel recorded at handover. Please return the vehicle with the same fuel level.",
            "4. Permitted Area:\nVehicles may only be driven within Bali Island. Taking the vehicle outside Bali requires prior written approval.",
            "5. Cancellation & Rescheduling:\nCancellations made at least 48 hours prior to pickup are eligible for a 100% deposit refund or free rescheduling subject to availability.",
        ]), 'legal');

        // 2. Seed Promo Long-Stay
        if (PromoModel::count() === 0) {
            PromoModel::create([
                'nama_promo' => 'Hemat Sewa 3+ Hari (5%)',
                'tipe' => 'long_stay',
                'kode_promo' => null,
                'min_hari' => 3,
                'diskon_tipe' => 'percentage',
                'diskon_nilai' => 5,
                'is_active' => true,
            ]);

            PromoModel::create([
                'nama_promo' => 'Hemat Sewa 7+ Hari (10%)',
                'tipe' => 'long_stay',
                'kode_promo' => null,
                'min_hari' => 7,
                'diskon_tipe' => 'percentage',
                'diskon_nilai' => 10,
                'is_active' => true,
            ]);
        }

        // 3. Seed FAQ (ID & EN)
        if (FaqModel::count() === 0) {
            $faqs = [
                [
                    'kategori' => 'umum',
                    'urutan' => 1,
                    'pertanyaan_id' => 'Apakah bisa antar-jemput mobil langsung ke Bandara Ngurah Rai?',
                    'pertanyaan_en' => 'Can the car be delivered directly to Ngurah Rai Airport?',
                    'jawaban_id' => 'Ya, kami menyediakan layanan antar-jemput langsung ke Bandara I Gusti Ngurah Rai, hotel, maupun vila di area Kuta, Seminyak, Canggu, Ubud, dan sekitarnya.',
                    'jawaban_en' => 'Yes, we provide direct delivery and pickup at I Gusti Ngurah Rai Airport, hotels, and villas across Kuta, Seminyak, Canggu, Ubud, and surrounding areas.',
                ],
                [
                    'kategori' => 'lepas_kunci',
                    'urutan' => 2,
                    'pertanyaan_id' => 'Apa saja syarat untuk sewa mobil lepas kunci?',
                    'pertanyaan_en' => 'What are the requirements for self-drive car rental?',
                    'jawaban_id' => 'Cukup siapkan e-KTP/Paspor, SIM A aktif (atau SIM Internasional untuk WNA), serta bukti tiket pulang-pergi atau reservasi hotel selama di Bali.',
                    'jawaban_en' => 'Simply prepare your Passport/ID, a valid International Driving Permit (or Indonesian SIM A), and your return flight ticket or hotel reservation in Bali.',
                ],
                [
                    'kategori' => 'pembayaran',
                    'urutan' => 3,
                    'pertanyaan_id' => 'Bagaimana sistem pembayaran dan apakah perlu DP?',
                    'pertanyaan_en' => 'How does payment work and is a deposit required?',
                    'jawaban_id' => 'Setelah booking dikonfirmasi via WhatsApp, Anda dapat melakukan pembayaran DP atau pelunasan saat serah terima unit melalui transfer bank atau tunai.',
                    'jawaban_en' => 'Once confirmed via WhatsApp, you can pay a booking deposit or settle the balance upon vehicle handover via bank transfer or cash.',
                ],
                [
                    'kategori' => 'pembatalan',
                    'urutan' => 4,
                    'pertanyaan_id' => 'Bagaimana jika saya ingin mengubah tanggal atau membatalkan pesanan?',
                    'pertanyaan_en' => 'What if I need to reschedule or cancel my booking?',
                    'jawaban_id' => 'Perubahan jadwal dan pembatalan gratis apabila diinformasikan maksimal 48 jam (H-2) sebelum waktu penjemputan.',
                    'jawaban_en' => 'Rescheduling and cancellation are free of charge if notified at least 48 hours prior to the scheduled pickup time.',
                ],
            ];

            foreach ($faqs as $faq) {
                FaqModel::create(array_merge($faq, ['is_active' => true]));
            }
        }

        // 4. Seed sample Bookings for testing Kalender, Booking List, & Cek Booking
        if (BookingModel::count() === 0) {
            $mobil = MobilModel::with(['tarifs', 'units'])->whereHas('tarifs')->first();
            $zona = ZonaAntarJemputModel::where('is_active', true)->first();

            if ($mobil && $mobil->tarifs->isNotEmpty()) {
                $tarif = $mobil->tarifs->first();
                $unit = $mobil->units->first();

                // Sample 1: Confirmed booking
                $mulai1 = now()->addDays(2)->startOfDay();
                $selesai1 = now()->addDays(5)->startOfDay();
                $hari1 = 3;
                $sub1 = $tarif->harga_per_hari * $hari1;
                $diskon1 = (int) floor($sub1 * 0.05);
                $total1 = $sub1 - $diskon1 + ($zona?->biaya_antar ?? 0);

                BookingModel::create([
                    'kode_booking' => 'BCT-DEMO-001',
                    'mobil_id' => $mobil->id,
                    'mobil_unit_id' => $unit?->id,
                    'mobil_tarif_id' => $tarif->id,
                    'zona_jemput_id' => $zona?->id,
                    'zona_kembali_id' => $zona?->id,
                    'metode_jemput' => 'antar',
                    'metode_kembali' => 'jemput',
                    'sumber' => 'web',
                    'nama_penyewa' => 'Budi Santoso',
                    'no_wa' => '6281234567890',
                    'email' => 'budi@example.com',
                    'tanggal_mulai' => $mulai1,
                    'tanggal_selesai' => $selesai1,
                    'jumlah_hari' => $hari1,
                    'lokasi_jemput_detail' => 'Bandara Ngurah Rai - Terminal Domestik',
                    'lokasi_kembali_detail' => 'Hotel Santika Kuta',
                    'subtotal_sewa' => $sub1,
                    'biaya_antar_jemput' => $zona?->biaya_antar ?? 0,
                    'diskon_nominal' => $diskon1,
                    'total_harga' => $total1,
                    'tipe_bayar' => 'manual_wa',
                    'nominal_tagihan_awal' => 0,
                    'total_terbayar' => (int) ceil($total1 * 0.3),
                    'sisa_tagihan' => $total1 - (int) ceil($total1 * 0.3),
                    'status' => 'dp_paid',
                    'setuju_syarat' => true,
                    'catatan_penyewa' => 'Mohon siapkan baby car seat jika tersedia.',
                ]);

                // Sample 2: New inquiry
                $mulai2 = now()->addDays(7)->startOfDay();
                $selesai2 = now()->addDays(9)->startOfDay();
                $hari2 = 2;
                $sub2 = $tarif->harga_per_hari * $hari2;

                BookingModel::create([
                    'kode_booking' => 'BCT-DEMO-002',
                    'mobil_id' => $mobil->id,
                    'mobil_unit_id' => null,
                    'mobil_tarif_id' => $tarif->id,
                    'metode_jemput' => 'ambil_lokasi',
                    'metode_kembali' => 'ambil_lokasi',
                    'sumber' => 'web',
                    'nama_penyewa' => 'Sarah Jenkins',
                    'no_wa' => '6281999888777',
                    'email' => 'sarah@example.com',
                    'tanggal_mulai' => $mulai2,
                    'tanggal_selesai' => $selesai2,
                    'jumlah_hari' => $hari2,
                    'lokasi_jemput_detail' => 'Ambil di Lokasi Rental',
                    'lokasi_kembali_detail' => 'Kembalikan ke Lokasi Rental',
                    'subtotal_sewa' => $sub2,
                    'biaya_antar_jemput' => 0,
                    'diskon_nominal' => 0,
                    'total_harga' => $sub2,
                    'tipe_bayar' => 'manual_wa',
                    'nominal_tagihan_awal' => 0,
                    'total_terbayar' => 0,
                    'sisa_tagihan' => $sub2,
                    'status' => 'inquiry',
                    'setuju_syarat' => true,
                ]);
            }
        }
    }
}
