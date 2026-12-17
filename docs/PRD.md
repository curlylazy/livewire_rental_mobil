# PRD — Sistem Informasi & Booking Rental Mobil (Bli Catra Transport — Bali)

Dokumen ini menjadi *Single Source of Truth* untuk pengembangan website **Bli Catra Transport** dari katalog sederhana menjadi platform rental mobil lengkap yang menjawab kebiasaan & permasalahan nyata penyewa (wisatawan domestik/mancanegara di Bali) serta kebutuhan operasional pemilik rental.

---

## 1. Ringkasan Produk & Masalah yang Diselesaikan

### Masalah Penyewa (Customer Pain Points)
| Kebiasaan / Masalah | Solusi di Website |
|---|---|
| Cari cepat lewat HP, malas bikin akun/login, ingin langsung tahu mobil *ready* atau tidak | **Hero Search Bar** (filter tanggal & layanan) + **Guest Inquiry** tanpa login |
| Suka konfirmasi langsung lewat WhatsApp, tapi malas ketik ulang detail & shareloc | **Smart WhatsApp Booking (Inquiry + WA)**: isi data singkat, pilih ambil/antar + Pin Maps (auto-deteksi zona), otomatis tersimpan di admin & lanjut WA terstruktur |
| Takut *hidden cost* (antar-jemput bandara/hotel, sopir, BBM, *overtime*, kebijakan batal) | **Kalkulator Harga Transparan** (rincian tarif, opsi ambil di lokasi gratis vs antar, zona otomatis, *include/exclude*, *overtime*, dan S&K jelas) |
| Ragu upload foto KTP ke website asing (takut penyalahgunaan data) | **Tanpa upload KTP di web** — verifikasi KTP/SIM fisik dilakukan langsung saat serah terima kunci |
| Ingin kepastian setelah deal di WA (plat mobil berapa, siapa sopirnya, sisa tagihan berapa) | **Halaman Cek Status Booking & E-Voucher** cukup pakai Kode Booking + No. WA |
| Wisatawan sewa 3–7 hari terbiasa minta diskon; banyak juga turis asing di Bali | **Diskon Otomatis Long-Stay / Kode Promo** + **Multi-bahasa (ID / EN)** |

### Masalah Pemilik Rental (Owner Pain Points)
| Masalah Operasional | Solusi di Panel Admin |
|---|---|
| *Fake booking* / spam kunci unit tanpa bayar | **Sistem Inquiry (`status = inquiry`)** — unit fisik tidak terkunci otomatis; admin baru mengunci plat nomor saat tamu benar-benar *deal* di WA |
| Harus ketik ulang data tamu yang masuk dari WA | Data dari website sudah tersimpan sebagai **Inquiry / Lead** — kalau *deal* di WA, admin tinggal klik **Konfirmasi & Pilih Plat Nomor** |
| Pesanan offline (WA/telepon) bentrok dengan ketersediaan di web (*double booking*) | **Input Booking Offline** + **Kalender Timeline per Unit Fisik (Plat Nomor)** |
| Bingung plat nomor mana sedang dipakai siapa atau sedang servis | Pemisahan **Master Mobil**, **Unit Fisik (Plat Nomor + Status)**, dan **Variasi Tarif** |
| Sengketa baret/lecet & posisi BBM saat mobil kembali | **Checklist Serah Terima** (catat verifikasi KTP/SIM, KM, bar BBM, foto kondisi keluar & kembali) |

---

## 2. Arsitektur Teknis & Konvensi Kode

- **Stack**: PHP `^8.3`, Laravel `^13.8`, Livewire `^4.3` (Single File Components), Livewire Flux `^2.15`, Spatie Laravel Permission `^8.1`, Intervention Image `^4.1`.
- **Peta & Lokasi**: **Leaflet + OpenStreetMap (Nominatim)** (gratis tanpa API key) untuk Pin Maps, *reverse geocoding* alamat otomatis, dan deteksi zona otomatis.
- **Alur Pemesanan**: **Inquiry / Lead di Database + Konfirmasi Manual via WhatsApp** (tanpa Payment Gateway otomatis).
- **Konvensi Wajib di Repository Ini**:
  1. **Model PHP 8 Attributes**: Gunakan `#[Table(...)]`, `#[Unguarded]` / `#[Fillable]`, dll. dari `Illuminate\Database\Eloquent\Attributes` (tanpa properti klasik `$table`, `$primaryKey`, `$guarded`).
  2. **Import Trait**: Semua trait (`HasFactory`, `HasUuids`, `SoftDeletes`) di-import di bagian atas file, gunakan nama singkat di dalam class.
  3. **Primary Key**: Gunakan UUID (`HasUuids`, `keyType: 'string'`, `incrementing: false`) konsisten dengan model yang sudah ada.
  4. **Navigasi View/Layout**: Gunakan path literal langsung (contoh: `/admin/mobil`, `/cek-booking`) dan `request()->is('admin/mobil*')` (bukan `route(...)` atau `request()->routeIs(...)`).

---

## 3. Workflow Utama (End-to-End)

### 3.1 Alur Booking Pengunjung (Inquiry + Smart WhatsApp)

```mermaid
flowchart TD
    A["Pengunjung buka Web (Home / Armada)"] --> B["Pilih Tanggal Mulai, Tanggal Selesai & Layanan"]
    B --> C["Sistem cek Unit Fisik ready & tidak bentrok jadwal confirmed/ongoing"]
    C --> D["Buka Detail Mobil & Pilih Variasi Tarif + Ambil Lokasi / Antar + Pin Maps"]
    D --> E["Isi Form Singkat (Nama, WA, Alamat/Pin, Centang S&K)"]
    E --> F["Simpan ke DB sebagai Inquiry (status: inquiry, unit belum terkunci)"]
    F --> G["Halaman Sukses + Kode Booking + Tombol Lanjut ke WhatsApp Admin"]
    G --> H["Admin terima chat WA lengkap (Kode, Mobil, Tanggal, Link Maps, Total)"]
    H -->|"Deal di WA"| I["Admin klik Konfirmasi & Pilih Plat Nomor (status: confirmed, unit terkunci)"]
    H -->|"Batal / Tidak Lanjut"| J["Admin ubah status: cancelled (unit tidak pernah terblokir)"]
```

### 3.2 Siklus Status Booking

```mermaid
stateDiagram-v2
    [*] --> inquiry : "Submit Inquiry dari Web"
    [*] --> confirmed : "Input Booking Offline (Admin)"
    inquiry --> confirmed : "Admin Konfirmasi & Alokasi Unit Fisik (Plat)"
    inquiry --> cancelled : "Tamu Batal / Tidak Lanjut"
    confirmed --> ongoing : "Serah Terima Kunci + Verifikasi KTP/SIM + Checklist Keluar"
    confirmed --> cancelled : "Dibatalkan Admin / Penyewa"
    ongoing --> completed : "Mobil Kembali + Checklist Kembali + Pelunasan Sisa"
```

---

## 4. PRD Fase 1 — Fondasi Data, Master Armada & Pengaturan Sistem

### Tujuan
Memisahkan struktur data dari tabel `paket` yang datar menjadi arsitektur operasional penuh: **Master Mobil**, **Unit Fisik (Plat Nomor)**, **Variasi Tarif**, **Zona Antar-Jemput**, dan **Pengaturan Sistem** beserta seluruh CRUD Admin-nya.

### Skema Database & Relasi

```mermaid
erDiagram
    mobils ||--o{ mobil_units : "memiliki"
    mobils ||--o{ mobil_tarifs : "memiliki"
    mobils {
        uuid id PK
        string kode_mobil UK
        string slug UK
        string tipe_mobil "MPV, SUV, Luxury, Minibus"
        string merk "Toyota, Daihatsu, Honda"
        string nama_mobil "Avanza, Alphard, Innova Zenix"
        int kapasitas_penumpang
        string transmisi "AT, MT"
        string bahan_bakar "Bensin, Diesel, Hybrid, EV"
        string gambar_utama
        json galeri_gambar
        json fasilitas
        text deskripsi_id
        text deskripsi_en
        boolean is_active
    }
    mobil_units {
        uuid id PK
        uuid mobil_id FK
        string plat_nomor UK "DK 1234 AB"
        string warna
        int tahun
        string status "ready, maintenance, nonaktif"
        text catatan
    }
    mobil_tarifs {
        uuid id PK
        uuid mobil_id FK
        string nama_paket "Lepas Kunci 24 Jam, Dengan Sopir 12 Jam, All-in"
        string jenis_layanan "lepas_kunci, dengan_sopir, all_in"
        int durasi_jam "24, 12, 10"
        int harga_per_hari
        int biaya_overtime_per_jam
        boolean is_driver
        boolean is_fuel
        json include_items
        json exclude_items
        boolean is_active
    }
    zona_antar_jemputs {
        uuid id PK
        string nama_zona "Bandara Ngurah Rai, Kuta/Seminyak, Ubud, Canggu"
        int biaya_antar
        int biaya_jemput
        boolean is_active
    }
    app_settings {
        uuid id PK
        string key UK
        text value
        string group "payment, booking, general"
    }
```

> [!NOTE]
> **Strategi Transisi dari Tabel `paket` Lama**: Tabel `paket` yang sudah ada tidak langsung dihapus di Fase 1 agar halaman publik lama tetap berjalan sampai Fase 2 selesai. Kita sediakan *Seeder / Command migrasi data* opsional untuk memindahkan data `paket` ke `mobils` + `mobil_tarifs`.

### Daftar Pengaturan Sistem (`app_settings`)
| Key | Contoh Nilai | Fungsi |
|---|---|---|
| `payment_mode` | `both` / `dp_only` / `full_only` | Menentukan opsi bayar yang muncul di checkout |
| `dp_type` | `percentage` / `fixed` | Jenis perhitungan DP (persentase atau nominal flat) |
| `dp_value` | `30` (30%) atau `200000` | Besaran DP minimal |
| `payment_hold_minutes` | `60` | Lama *hold* sementara sebelum transaksi belum dibayar dilepas |
| `whatsapp_number` | `6289652764880` | Nomor WA admin tujuan Smart WA |
| `lepas_kunci_requirements` | JSON list | Syarat wajib lepas kunci (KTP asli, SIM A aktif, dll.) |

### Fitur & Route Admin (Fase 1)
- `/admin/mobil` (List, Tambah, Edit, Hapus Master Mobil + manajemen tab/sub-section **Unit Fisik** & **Variasi Tarif** di dalam detail/edit mobil agar admin tidak bolak-balik menu).
- `/admin/unit` (Daftar seluruh Unit Fisik lintas mobil, filter status `ready` / `maintenance` / `nonaktif`, ubah status cepat).
- `/admin/zona` (CRUD Zona Antar-Jemput & tarifnya).
- `/admin/pengaturan` (Form pengaturan pembayaran DP/Lunas, durasi *hold*, nomor WA, dan syarat lepas kunci).

### Acceptance Criteria Fase 1
- [ ] Admin dapat membuat Master Mobil, menambahkan beberapa Unit Fisik (plat nomor unik), dan beberapa Variasi Tarif (Lepas Kunci / Dengan Sopir / All-in) pada mobil yang sama.
- [ ] Admin dapat menonaktifkan atau menandai unit tertentu sebagai `maintenance`.
- [ ] Admin dapat mengatur Zona Antar-Jemput (termasuk zona Rp 0 / gratis).
- [ ] Admin dapat mengubah kebijakan pembayaran (`both` / `dp_only` / `full_only` + nilai DP) dari `/admin/pengaturan` dan tersimpan di database.
- [ ] Seluruh Model mengikuti aturan PHP 8 Attributes, trait import di atas, UUID, dan sidebar admin memakai path literal.

---

## 5. PRD Fase 2 — Katalog Baru, Cek Ketersediaan, Dual-Track Booking & Midtrans Snap

### Tujuan
Menghadirkan pengalaman pencarian & pemesanan end-to-end bagi pengunjung: cek ketersediaan unit real-time berdasarkan tanggal, kalkulasi harga transparan, pilihan **Booking Langsung (Midtrans Snap)** atau **Booking Manual via WhatsApp**.

### Skema Database Baru

```mermaid
erDiagram
    mobils ||--o{ bookings : "dipesan"
    mobil_units ||--o{ bookings : "dialokasikan"
    mobil_tarifs ||--o{ bookings : "menggunakan"
    zona_antar_jemputs ||--o{ bookings : "antar_jemput"
    bookings ||--o{ booking_payments : "memiliki"
    bookings {
        uuid id PK
        string kode_booking UK "BCT-20261217-XXXX"
        uuid mobil_id FK
        uuid mobil_unit_id FK "Unit fisik yang dikunci"
        uuid mobil_tarif_id FK
        uuid zona_jemput_id FK
        uuid zona_kembali_id FK
        string sumber "web, offline"
        string nama_penyewa
        string no_wa
        string email
        datetime tanggal_mulai
        datetime tanggal_selesai
        int jumlah_hari
        string lokasi_jemput_detail "Nomor flight / Nama Hotel"
        string lokasi_kembali_detail
        int subtotal_sewa
        int biaya_antar_jemput
        int diskon_nominal
        int total_harga
        string tipe_bayar "dp, full"
        int nominal_tagihan_awal "Nominal yang dibayar via Midtrans"
        int total_terbayar
        int sisa_tagihan
        string status "pending_payment, confirmed, ongoing, completed, cancelled, expired"
        datetime hold_expires_at
        boolean setuju_syarat
        text catatan_penyewa
    }
    booking_payments {
        uuid id PK
        uuid booking_id FK
        string order_id UK "Order ID Midtrans"
        string payment_channel "midtrans, cash, transfer_manual"
        string payment_type "qris, bank_transfer, credit_card, gopay"
        int amount
        string status "pending, paid, failed, expired, refunded"
        string snap_token
        json raw_response
        datetime paid_at
    }
```

### Aturan Bisnis Ketersediaan & Anti Double-Booking
1. **Definisi Bentrok Jadwal**: Sebuah `mobil_unit` dianggap **tidak tersedia** pada rentang `[tanggal_mulai, tanggal_selesai]` jika:
   - Status unit bukan `ready`, **ATAU**
   - Terdapat booking pada `mobil_unit_id` tersebut dengan rentang tanggal yang beririsan (`existing.tanggal_mulai < req.tanggal_selesai AND existing.tanggal_selesai > req.tanggal_mulai`) dan statusnya:
     - `confirmed` atau `ongoing`, **ATAU**
     - `pending_payment` dengan `hold_expires_at > now()`.
2. **Alokasi Unit Otomatis (Race-Condition Safe)**: Saat pengunjung submit booking di web, sistem menggunakan `DB::transaction()` + `lockForUpdate()` untuk memilih 1 unit `ready` yang bebas bentrok, mengikatnya ke `bookings.mobil_unit_id`, dan menetapkan `hold_expires_at = now()->addMinutes(payment_hold_minutes)`.
3. **Auto-Release Hold**: Jika pembayaran belum masuk melewati `hold_expires_at` atau Midtrans mengirim webhook `expire` / `cancel` / `deny`, status booking berubah menjadi `expired` dan unit otomatis kembali tersedia untuk penyewa lain.

### Fitur & Route Front-End (Fase 2)
- `/` (Home): Tambahkan **Hero Search Bar** (Tanggal Mulai, Tanggal Selesai, Jenis Layanan) yang mengarahkan ke `/armada` dengan parameter query aktif.
- `/armada`: Katalog Master Mobil (tanpa duplikasi kartu), menampilkan badge jumlah unit tersedia di tanggal terpilih, harga mulai dari, filter kategori & transmisi & layanan.
- `/armada/{slug}`: Halaman Detail Mobil:
  - Galeri foto, spesifikasi, fasilitas.
  - Pilihan **Variasi Tarif** (menampilkan rincian *Include / Exclude* & tarif *Overtime*).
  - **Kalkulator Harga Real-Time**: pilih tanggal mulai/selesai, zona jemput & kembali → tampil rincian transparan (Sewa × Hari + Antar-Jemput = Total).
  - **Dual-Track CTA**:
    1. **Booking Langsung di Web** → Form Guest Booking (Nama, No. WA, Email opsional, Detail Lokasi Jemput/Flight/Hotel, Pilih DP/Lunas sesuai `app_settings`, Tampilkan Syarat Lepas Kunci jika relevan + Checkbox Persetujuan S&K) → buka popup **Midtrans Snap**.
    2. **Tanya / Booking via WhatsApp** → link WA dengan pesan otomatis terstruktur.
- `POST /webhook/midtrans`: Endpoint webhook Midtrans (verifikasi `signature_key` SHA-512, idempotent, update `booking_payments` & `bookings.status` → `confirmed` / `expired`).
- `/booking/sukses/{kode_booking}`: Halaman konfirmasi setelah pembayaran dengan ringkasan pesanan & tombol ke Cek Status / E-Voucher.

### Acceptance Criteria Fase 2
- [ ] Hero Search Bar & halaman `/armada` hanya menampilkan mobil yang punya minimal 1 unit kosong di rentang tanggal yang dipilih.
- [ ] Jika seluruh unit suatu mobil sudah terpakai/di-hold di tanggal tersebut, sistem menampilkan info tidak tersedia dan mencegah booking ganda.
- [ ] Kalkulator harga menghitung total & DP/Lunas secara akurat sesuai pengaturan admin.
- [ ] Tombol *Booking Manual via WA* menghasilkan pesan WA terstruktur berisi nama mobil, variasi tarif, tanggal, zona, dan estimasi harga.
- [ ] Integrasi Midtrans Snap (Sandbox) berhasil memunculkan pembayaran, webhook memverifikasi signature dengan benar, status booking berubah ke `confirmed` saat `settlement`, dan hold terlepas saat `expire`.

---

## 6. PRD Fase 3 — Operasional Admin, Kalender Unit, Checklist Serah Terima & Cek Status

### Tujuan
Melengkapi alat kerja operasional harian pemilik rental agar pesanan online & offline terkelola dalam satu tempat, tanpa sengketa kondisi mobil, serta memberi transparansi penuh ke penyewa lewat halaman Cek Status & E-Voucher.

### Skema Database Tambahan

```mermaid
erDiagram
    bookings ||--o| booking_handovers : "serah_terima"
    bookings {
        uuid id PK
        string nama_sopir "Opsional, jika dengan sopir"
        string no_wa_sopir "Opsional"
    }
    booking_handovers {
        uuid id PK
        uuid booking_id FK
        boolean ktp_terverifikasi
        boolean sim_terverifikasi
        int km_keluar
        string bbm_keluar "Full, 3/4, 1/2, 1/4"
        json foto_keluar "4 sisi mobil + dokumen opsional"
        datetime waktu_keluar
        int km_kembali
        string bbm_kembali
        json foto_kembali
        datetime waktu_kembali
        int biaya_overtime_aktual
        int biaya_kerusakan_lainnya
        text catatan_serah_terima
    }
```

### Fitur Admin (Fase 3)
- `/admin/booking` (Manajemen Booking):
  - Daftar booking (filter status, sumber `web`/`offline`, rentang tanggal, pencarian Kode Booking / Nama / Plat).
  - **Input Booking Offline/Manual** (`/admin/booking/add`): admin pilih mobil, tanggal, unit fisik (plat nomor), tarif, zona, data penyewa, dan status bayar (tunai/transfer) → langsung memblokir jadwal di web.
  - **Detail & Aksi Booking** (`/admin/booking/{id}`):
    - Ganti alokasi Unit Fisik (plat nomor lain yang kosong di tanggal sama).
    - Isi Nama & No. WA Sopir (jika paket dengan sopir).
    - **Catat Pelunasan Manual** (tunai / transfer saat serah terima untuk booking yang sebelumnya baru bayar DP).
    - **Form Checklist Serah Terima Keluar** (`confirmed` → `ongoing`): centang verifikasi KTP & SIM fisik, input KM keluar, bar BBM, upload foto kondisi mobil.
    - **Form Checklist Pengembalian** (`ongoing` → `completed`): input KM kembali, bar BBM, foto kondisi kembali, biaya *overtime*/tambahan jika ada.
    - **Tombol WA 1-Klik**: template pesan otomatis ke penyewa (konfirmasi penugasan plat nomor & sopir + link E-Voucher).
- `/admin/kalender`: **Kalender / Timeline Jadwal Unit** (tampilan grid: baris = Unit Fisik / Plat Nomor, kolom = Tanggal) dengan kode warna status (`confirmed`, `ongoing`, `pending_payment`, `maintenance`).

### Fitur Front-End (Fase 3)
- `/cek-booking`: Penyewa memasukkan **Kode Booking + No. WA** untuk melihat:
  - Status booking & riwayat pembayaran (DP terbayar, sisa tagihan).
  - Detail mobil, **Plat Nomor** yang ditugaskan, info **Sopir** (jika ada), lokasi & waktu jemput.
  - Tombol **Cetak / Unduh E-Voucher & Invoice** (tampilan print-friendly / PDF).
  - Tombol lanjutkan bayar jika status masih `pending_payment` dan belum *expired*.

### Acceptance Criteria Fase 3
- [ ] Booking offline yang diinput admin langsung memblokir ketersediaan unit tersebut di pencarian front-end.
- [ ] Kalender admin menampilkan jadwal seluruh unit fisik secara jelas tanpa tumpang tindih.
- [ ] Admin dapat mencatat verifikasi KTP/SIM fisik, KM, BBM, foto serah terima (keluar & kembali), serta mencatat pelunasan sisa tagihan.
- [ ] Penyewa dapat mengecek status pesanannya menggunakan Kode Booking + No. WA dan mencetak E-Voucher.

---

## 7. PRD Fase 4 — Konversi, Edukasi & Multi-Bahasa (ID / EN)

### Tujuan
Memaksimalkan tingkat konversi penyewa (baik wisatawan lokal maupun turis asing di Bali) melalui transparansi informasi, insentif sewa jangka panjang, dan dukungan dwibahasa.

### Skema Database Tambahan
- `faqs`: `id (uuid)`, `kategori` (`umum`, `lepas_kunci`, `pembayaran`, `pembatalan`), `pertanyaan_id`, `pertanyaan_en`, `jawaban_id`, `jawaban_en`, `urutan`, `is_active`.
- `promos`: `id (uuid)`, `nama_promo`, `tipe` (`long_stay`, `voucher`), `kode_promo` (nullable, unik untuk tipe voucher), `min_hari` (mis. `3` atau `7`), `diskon_tipe` (`percentage`, `fixed`), `diskon_nilai`, `berlaku_mulai`, `berlaku_selesai`, `kuota`, `terpakai`, `is_active`.

### Fitur (Fase 4)
- **Diskon Otomatis Long-Stay & Kode Promo**:
  - Jika penyewa memilih durasi ≥ `min_hari` (mis. 3 hari diskon 5%, 7 hari diskon 10%), diskon otomatis diterapkan di kalkulator harga dengan label hemat yang jelas.
  - Kolom input **Kode Promo** di halaman checkout untuk voucher musiman.
  - CRUD Manajemen Promo di `/admin/promo`.
- **FAQ & Syarat Ketentuan Dinamis**:
  - Halaman `/faq` & `/syarat-ketentuan` (serta ringkasan FAQ di halaman utama & checkout).
  - CRUD FAQ di `/admin/faq` dan editor S&K (ID/EN) di `/admin/pengaturan`.
- **Multi-Bahasa (Indonesia & Inggris)**:
  - Switcher bahasa `ID | EN` di navbar front-end (tersimpan di session/cookie).
  - Seluruh label UI front-end memakai Laravel localization (`lang/id`, `lang/en`) dan konten dinamis (deskripsi mobil, FAQ, S&K) menampilkan kolom `_id` atau `_en` sesuai bahasa aktif (dengan *fallback* ke `id`).

### Acceptance Criteria Fase 4
- [ ] Sewa berdurasi memenuhi syarat `long_stay` otomatis memotong total harga di kalkulator dan tersimpan di `bookings.diskon_nominal`.
- [ ] Kode promo valid dapat diterapkan saat checkout dan menghormati masa berlaku serta kuota.
- [ ] Admin dapat menambah/edit FAQ dan Syarat Ketentuan tanpa menyentuh kode.
- [ ] Pengunjung dapat berganti bahasa antara Indonesia dan Inggris di seluruh alur front-end (Home, Armada, Detail, Checkout, Cek Booking, FAQ).

---

## 8. Ringkasan Urutan Eksekusi

| Fase | Fokus Utama | Hasil yang Langsung Bisa Dipakai |
|---|---|---|
| **Fase 1** | Master Mobil, Unit Fisik, Variasi Tarif, Zona, Pengaturan | Admin sudah bisa input data armada lengkap, plat nomor, variasi harga, & aturan DP |
| **Fase 2** | Hero Search, Cek Ketersediaan, Pin Maps + Auto-Zona, Inquiry + Smart WA | Pengunjung bisa cek tanggal kosong, hitung biaya + pin peta, kirim inquiry yang tercatat di admin & lanjut WA |
| **Fase 3** | Kalender Unit, Booking Offline, Checklist Serah Terima, Cek Status | Pemilik bisa kelola booking online+offline anti bentrok; penyewa dapat E-Voucher |
| **Fase 4** | Diskon Long-Stay/Promo, FAQ & S&K Dinamis, Multi-bahasa (ID/EN) | Website siap penuh untuk wisatawan lokal & mancanegara di Bali |
