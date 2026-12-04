# BUKU PANDUAN MANUAL OPERASIONAL NAMIROH HOTEL
## Sistem Manajemen Alokasi Kamar, Reservasi 3 Pilar, & Keuangan Kas Saudi
**Platform**: an.alhidayah.id  
**Grup Pengguna Resmi**: Tim Operasional & Keuangan Hotel Saudi  
**Versi**: 1.0 (Desember 2026)

---

## DAFTAR ISI
1. [HAK AKSES PENGGUNA TERBATAS & KEBIJAKAN KEAMANAN (DATABASE RBAC)](#1-hak-akses-pengguna-terbatas--kebijakan-keamanan-database-rbac)
2. [ALUR UTUH OPERASIONAL HULU KE HILIR](#2-alur-utuh-operasional-hulu-ke-hilir)
3. [MANAJEMEN ROMBONGAN & ITINERARY (KANTOR VS AGEN)](#3-manajemen-rombongan--itinerary-kantor-vs-agen)
4. [RESERVASI HOTEL, 3 PILAR LAYANAN, & KONTROL INTERAKTIF](#4-reservasi-hotel-3-pilar-layanan--kontrol-interaktif)
5. [ROOMING LIST & PENOMORAN KAMAR FISIK (ROOM NUMBERING)](#5-rooming-list--penomoran-kamar-fisik-room-numbering)
6. [BUKU KAS SAUDI & KEUANGAN VENDOR MUASSASAH (SAR)](#6-buku-kas-saudi--keuangan-vendor-muassasah-sar)
7. [PENGELOLAAN ZIAROH TAMBAHAN DI LUAR PAKET](#7-pengelolaan-ziaroh-tambahan-di-luar-paket)
8. [GENERATOR LAPORAN CHECK-IN HARIAN WHATSAPP (FORMAT RESMI)](#8-generator-laporan-check-in-harian-whatsapp-format-resmi)
9. [MODUL IMPORT EXCEL & CSV DI SEMUA SEGMEN](#9-modul-import-excel--csv-di-semua-segmen)
10. [REFERENSI LENGKAP ENDPOINT REST API](#10-referensi-lengkap-endpoint-rest-api)

---

## 1. HAK AKSES PENGGUNA TERBATAS & KEBIJAKAN KEAMANAN (DATABASE RBAC)

Sistem pembagian hak akses Namiroh Hotel dikelola secara terpusat melalui **Database-Driven Role-Based Access Control (RBAC)** bawaan an.alhidayah.id. Seluruh otorisasi disimpan dinamis pada tabel `master_role_users`, `role_users`, `menus`, dan `role_menuses`.

### 1.1 Daftar Akun Pengguna Resmi (Hak Akses Sama / Equal Access)
Keempat staf berikut memiliki **peran dan wewenang yang sama persis** (Full Operator Access) di modul hotel:

| No | Nama Akun | Alamat Email | Role Database | Akses Modul | Password Standar |
|:--:|:---|:---|:---|:---|:---|
| 1 | Tim Rihlah Hotel | `rihlah@mail.com` | `hotel-namiroh` | Penuh (Operasional & Keuangan) | `wwwfacebookcom1A` |
| 2 | Hana Alokasi Hotel | `hana@mail.com` | `hotel-namiroh` | Penuh (Operasional & Keuangan) | `wwwfacebookcom1A` |
| 3 | Fahrul Kas Lapangan | `fahrul@mail.com` | `hotel-namiroh` | Penuh (Operasional & Keuangan) | `wwwfacebookcom1A` |
| 4 | Nia Keuangan Hotel | `nia@email.com` | `hotel-namiroh` | Penuh (Operasional & Keuangan) | `wwwfacebookcom1A` |
| 5 | Dr. Moch Yasin | `yasin@namiroh.com` | `hotel-namiroh` | Administrator & Pengawas | `wwwfacebookcom1A` |

> 🔒 **ISOLASI KEAMANAN (SECURITY GUARANTEE):**  
> Akun di luar pengguna tersebut tidak memiliki keterkaitan ke Role `hotel-namiroh` maupun Menu `namiroh-hotel` di database. Setiap upaya akses tidak sah akan langsung diblokir secara otomatis oleh sistem dengan respons **HTTP 403 Forbidden** (*"Anda tidak memiliki akses ke menu ini"*).

### 1.2 Konfigurasi Entitas RBAC di Basis Data
* **Master Role**: `hotel-namiroh` (ID: 14) pada tabel `master_role_users`.
* **Master Menu**: `Namiroh Hotel` (ID: 31, slug: `namiroh-hotel`, route_name: `namiroh-hotel`) pada tabel `menus`.
* **Relasi Izin Menu**: Terdaftar di `role_menuses` (Role 14 -> Menu 31).
* **Penetapan Pengguna**: Seluruh akun terkait dihubungkan ke Role 14 pada tabel `role_users`.

### 1.3 Cara Masuk ke Sistem (Login)
1. **Melalui Antarmuka Web**:
   - Buka browser: `https://an.alhidayah.id/`
   - Buka modal Login di menu sidebar
   - Masukkan email Anda dan password: `wwwfacebookcom1A`
   - Klik menu **Namiroh Hotel** di sidebar; sistem akan membukanya langsung di **Tab Baru**.
2. **Melalui REST API / Aplikasi Mobile**:
   - Kirim `POST https://an.alhidayah.id/api/login` dengan JSON `{"email": "...", "password": "wwwfacebookcom1A"}`
   - Gunakan `access_token` yang diterima sebagai header `Authorization: Bearer <token>` pada setiap pemanggilan API.

---

## 2. ALUR UTUH OPERASIONAL HULU KE HILIR

Operasional hotel jamaah di Saudi Arabia mengikuti 6 tahap terintegrasi:

```text
[Tahap 1: Keberangkatan]    --> Input Grup, KEB, Pax, Rute (Kantor vs Agen)
           │
[Tahap 2: Alokasi Hotel]    --> Penentuan Hotel Madinah & Makkah, Tgl In/Out, Meals FB
           │
[Tahap 3: 3 Pilar Layanan]  --> Konfirmasi Reservasi: Hotel, Katering, dan Bus
           │
[Tahap 4: Rooming List]     --> Penomoran Kamar Fisik (No. Kamar) & Plotting Jamaah
           │
[Tahap 5: Keuangan Saudi]   --> Pembayaran Cash SAR di Saudi & Transfer Bank ke Muassasah
           │
[Tahap 6: Laporan Harian]   --> 1-Klik Generate WhatsApp Broadcast untuk Tim Lapangan
```

---

## 3. MANAJEMEN ROMBONGAN & ITINERARY (KANTOR VS AGEN)

Modul ini membedakan rombongan yang mendaftar langsung melalui **Kantor Pusat/Cabang** dengan rombongan titipan dari **Agen Eksternal Mitra**.

### 3.1 Input Rombongan Baru
* **Group Code**: Kode identitas grup (contoh: `1682-HIJRAH GOLDEN`, `PAK KHOLIS JMBG`, `PAK UMAM`).
* **Source Category**: Pilih **KANTOR** atau **AGEN**.
* **Departure Date (KEB)**: Tanggal terbang dari bandara asal di Indonesia.
* **Total Pax**: Jumlah jemaah riil dalam rombongan (contoh: 21, 38, 45, 90).
* **Duration Days**: Lama paket perjalanan (contoh: `11D`, `12D`, `14D`, `16D`).
* **Flight Route**: Maskapai dan rute penerbangan (contoh: `GASOCMED`, `JT JEDSUB`, `SUBKUL JED - JED`).
* **Guide Name**: Nama Muthowwif / Tour Guide yang mendampingi keberangkatan.
* **Season Type**: Kategori musim (`umroh_reguler`, `rihlah`, `haji`, `ramadhan`).

---

## 4. RESERVASI HOTEL, 3 PILAR LAYANAN, & KONTROL INTERAKTIF

### 4.1 Parameter Alokasi Hotel
* **Kota Tujuan**: Pilih `MADINAH` atau `MAKKAH`.
* **Nama Hotel**: Pilih dari master hotel atau ketik nama hotel (contoh: *Amjad Assalam, Golden Tulip Al Shakren, Mather Jiwar, Manazil, Grand Plaza*).
* **Tanggal In & Out**: Waktu kedatangan dan kepulangan grup dari hotel.
* **Durasi Malam (Night)**: Dihitung otomatis oleh sistem berdasarkan selisih tanggal.
* **Paket Makanan (Meals Plan)**:
  - `FB` (**Full Board**): Makan 3x sehari (Sarapan, Makan Siang, Makan Malam).
  - `BB` (**Bed & Breakfast**): Hanya sarapan pagi.
  - `RO` (**Room Only**): Hanya sewa kamar tanpa katering.

### 4.2 Status Reservasi 3 Pilar Layanan
Sistem memantau 3 komponen kritis secara terpisah untuk mencegah keterlambatan di lapangan:
1. **Status Reservasi Hotel (6 Status & Kode Warna Resmi Sesuai Email #297)**:
   - 🟦 **CONFIRMED (Biru)**: Reservasi kamar telah terkonfirmasi resmi oleh pihak hotel/Syarikah.
   - 🟧 **CHECK IN (Orange)**: Jamaah rombongan telah tiba dan menerima kunci kamar hotel.
   - ⬜ **CHECK OUT (Abu-abu)**: Masa inap rombongan telah selesai dan kamar telah diserahkan.
   - 🟨 **AMEND (Kuning)**: Status perubahan jadwal, perubahan komposisi kamar, atau revisi alokasi.
   - ⚪ **PENDING (Putih)**: Alokasi masih dalam antrean pengajuan ke pihak hotel.
   - 🟥 **CANCELLED (Merah)**: Alokasi atau rombongan dibatalkan.
2. **Status Reservasi Katering**: `NONE` -> `ORDERED` -> `CONFIRMED` -> `DELIVERED`.
3. **Status Reservasi Bus**: `NONE` -> `ORDERED` -> `CONFIRMED` -> `ASSIGNED`.

### 4.3 Fitur Kontrol Interaktif (Tambah Manual, Inline Edit, Delete, Detail, & Live Search)
Selain import massal Excel, sistem menyediakan kontrol operasional lengkap langsung pada tabel web:
1. **Pencarian Live Real-Time (Live AJAX Search)**:
   - Ketikkan kata kunci pada kotak pencarian atas (contoh: *AMJAD, UMAM, SHIDIQ, TULIP*).
   - Tabel memfilter data secara instan (*debounced 300ms*) mencakup nama hotel, nama grup, nomor voucher, dan nama guide tanpa reload halaman.
2. **Filter Cepat Multi-Kategori**:
   - Filter Kota (`MADINAH` / `MAKKAH`).
   - Filter Status Reservasi (`CONFIRMED`, `CHECKED_IN`, `PENDING`, `CHECKED_OUT`).
   - Filter Paket Makan (`FB`, `BB`, `RO`).
3. **Tambah Alokasi Manual (+ Tambah Manual)**:
   - Klik tombol biru **+ Tambah Manual** untuk membuka modal formulir.
   - Isi nama rombongan, kota, hotel, tanggal In/Out (malam terhitung otomatis), komposisi kamar (Quad, Triple, Double, Quint), nomor voucher, dan nama guide.
   - Klik **Simpan Alokasi**; data seketika masuk ke database dan tabel langsung ter-refresh.
4. **Inline Edit (Edit Cepat di Baris Tabel)**:
   - Ubah status reservasi atau paket makan langsung melalui dropdown di baris tabel.
   - Perubahan tersimpan otomatis (*auto-save*) ke database dengan notifikasi toast hijau.
5. **Detail Alokasi (Ikon Mata 👁️)**:
   - Klik ikon mata untuk melihat kartu ringkasan lengkap: detail rombongan, masa inap, status 3 pilar, dan breakdown kamar.
6. **Hapus Alokasi (Ikon Tong Sampah 🗑️)**:
   - Klik ikon hapus dengan konfirmasi keamanan SweetAlert2 sebelum data dihapus secara permanen.

---

## 5. ROOMING LIST & PENOMORAN KAMAR FISIK (ROOM NUMBERING)

### 5.1 Distribusi Komposisi Kamar
Sistem mendukung 5 tipe alokasi kamar standar Saudi:
* **Double (DBL)**: Kamar isi 2 jamaah.
* **Triple (TRPL)**: Kamar isi 3 jamaah.
* **Quad (QUAD)**: Kamar isi 4 jamaah (standar umum).
* **Quint (QNT)**: Kamar isi 5 jamaah.
* **Bed / Room Only**: Penjualan per bed mandiri.

### 5.2 Pengisian Nomor Kamar Fisik (Room Numbering)
Ketika rombongan tiba di hotel dan kunci kamar dibagikan oleh pihak resepsionis:
1. Buka menu **Rooming List** rombongan terkait.
2. Masukkan nomor kamar fisik (contoh: Kamar `504`, `505`, `612`).
3. Tentukan kapasitas bed dan ketikkan nama-nama jamaah/keluarga yang menempati kamar tersebut.
4. Data ini menjadi pegangan resmi Tour Guide dan Tim Medis darurat di hotel.

---

## 6. BUKU KAS SAUDI & KEUANGAN VENDOR MUASSASAH (SAR)

Modul keuangan hotel mengelola buku besar hutang-piutang kepada **25+ vendor Muassasah di Saudi Arabia** (Bakkah Star, Raha, Alif Buroq, Bintang Global, Mawakeb, dll.).

### 6.1 Formula Perhitungan Tagihan
* **Tagihan Kamar (SAR)** = Jumlah Kamar x Jumlah Malam x Tarif Satuan (SAR)
* **Sisa Hutang (SAR)** = Total Tagihan - (Setoran Transfer Bank + Setoran Kas Saudi)

### 6.2 Cara Menginput Pembayaran Kas Saudi (Cash SAR)
Bagi tim lapangan yang melakukan pembayaran tunai langsung di Saudi kepada perwakilan vendor:
1. Buka menu **Keuangan & Kas Saudi**.
2. Klik tombol **Input Pembayaran**.
3. Pilih **Nama Vendor Muassasah** (contoh: *Bakkah Star*).
4. Pilih Metode Pembayaran: `CASH_SAUDI` (atau `BANK_TRANSFER`).
5. Masukkan **Nominal dalam SAR** (contoh: `15,000`).
6. Masukkan nomor kuitansi / referensi voucher cash.
7. Simpan transaksi. Sistem seketika mengupdate saldo sisa hutang (*Remaining Due SAR*) vendor tersebut.

---

## 7. PENGELOLAAN ZIAROH TAMBAHAN DI LUAR PAKET

Jika rombongan (baik Kantor maupun Agen) mengajukan kunjungan ziaroh tambahan di luar paket reguler (seperti ziaroh ke **Kota Thaif**, **Medan Perang Badar**, **Hudaibiyah**, atau **Museum Alam Terbuka Madinah**):
1. Masukkan data destinasi dan tanggal pelaksanaan ziaroh.
2. Masukkan jumlah jemaah yang ikut serta.
3. Catat nama penyedia bus / driver dan Tour Guide pendamping.
4. Masukkan biaya operasional bus (Cost SAR) dan tarif yang dibebankan ke kas rombongan.

---

## 8. GENERATOR LAPORAN CHECK-IN HARIAN WHATSAPP (FORMAT RESMI)

Fitur ini dibuat khusus untuk mempermudah koordinasi grup WhatsApp antara manajemen Surabaya/Jakarta dengan staf handling di Jeddah, Madinah, dan Makkah.

### 8.1 Cara Penggunaan (1-Klik Generate)
1. Buka Dashboard: `https://an.alhidayah.id/namiroh-hotel`
2. Pada tab **Laporan Harian WA**, pilih **Tanggal Check-In** (contoh: `2026-06-20` atau tanggal keberangkatan).
3. Pilih filter kota (`MADINAH` atau `MAKKAH`) dan filter sumber (`AGEN` atau `KANTOR`).
4. Klik tombol **Tampilkan**. Teks laporan instan akan muncul di kotak hijau.
5. Klik **Salin ke WhatsApp** dan tempel (*paste*) langsung ke grup WhatsApp operasional.

### 8.2 Contoh Hasil Format Laporan:
```text
GRUP CHECK IN 20 JUN MADINAH & MAKKAH -- KANTOR & AGEN

20 JUN PAK UMAM 14D -- 21PAX
RAHA MADINAH
🏨 AMJAD ASSALAM
IN 20 JUN - 24 JUN
4 QUINT, 1 QUINT

==============
```

---

## 9. MODUL IMPORT EXCEL & CSV DI SEMUA SEGMEN

Sesuai instruksi operasional, staf tidak perlu menginput ratusan baris data satu demi satu. Disediakan engine import otomatis:

### 9.1 Berkas yang Didukung
1. **`DOC-20261203-WA0007.xlsx`**: Mengimpor seluruh jadwal keberangkatan, alokasi hotel, durasi malam, dan tipe kamar (14 sheet: Rihlah, Jun-Mar, Haji, Extend).
2. **`KEUANGAN HOTEL 1448H.xlsx`**: Mengimpor buku besar keuangan 25 vendor muassasah dan riwayat setoran bayar SAR.
3. **Berkas CSV Mandiri**: Tersedia untuk unggah massal data grup, kamar, dan kas harian.

### 9.2 Prosedur Import via Web
1. Masuk ke tab **Import Excel / CSV**.
2. Pilih berkas yang akan diunggah.
3. Klik **Proses Import**. Sistem akan memvalidasi baris data dan menampilkan ringkasan data yang berhasil masuk dalam hitungan detik.

---

## 10. REFERENSI LENGKAP ENDPOINT REST API

Bagi tim teknis pengembang bot Telegram, voice assistant, atau aplikasi mobile:

| Endpoint | Method | Keterangan |
|:---|:--:|:---|
| `/api/v1/namiroh-hotel/groups` | `GET / POST` | CRUD data rombongan (Kantor vs Agen) |
| `/api/v1/namiroh-hotel/allocations` | `GET / POST` | CRUD reservasi hotel & 3 pilar layanan |
| `/api/v1/namiroh-hotel/rooming` | `GET / POST` | Manajemen nomor kamar & plotting jamaah |
| `/api/v1/namiroh-hotel/finance/vendor-recap` | `GET` | Rekap saldo & sisa hutang 25 vendor SAR |
| `/api/v1/namiroh-hotel/finance/payments` | `POST` | Input pembayaran kas Saudi (SAR) |
| `/api/v1/namiroh-hotel/extra-ziarah` | `GET / POST` | Pengelolaan ziaroh tambahan luar paket |
| `/api/v1/namiroh-hotel/report/daily-wa` | `GET` | Generator teks broadcast WhatsApp harian |
| `/api/v1/namiroh-hotel/import/schedule` | `POST` | Unggah & parse Excel alokasi kamar |
| `/api/v1/namiroh-hotel/import/finance` | `POST` | Unggah & parse Excel keuangan vendor |

---
*Dokumen ini diterbitkan oleh Tim Pengembang Sistem Informasi an.alhidayah.id untuk panduan resmi operasional Namiroh Hotel.*
