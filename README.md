# Pura Lelang Seni - Bali Art Real-time Auction Platform
Anggota Kelompok :
Ni Made Dwi Armitha Sari (2401010045)
Putu Novia Putri Wijayanti (2401010049)
Ngurah Gede Rangga Krishna Adiwangsa (2401010061)

Proyek UAS Pemrograman Berbasis Web: Platform Lelang Daring Real-time untuk Komunitas Kolektor Barang Seni di Bali.

---

## 1. Stack Teknologi & Fitur Utama

- **Backend:** Laravel 11/12, PHP 8.2+, MySQL 8, Laravel Sanctum, Laravel Reverb (WebSockets), Queue (database driver), Scheduler (every minute status updating)
- **Frontend:** Vue 3 (Composition API), Vite, Pinia, Vue Router, Axios, Laravel Echo + pusher-js (broadcaster reverb)
- **Fitur Utama:**
  - Autentikasi Sanctum SPA (token-based).
  - Manajemen Lelang (Penjual): CRUD dengan status `scheduled` dan upload multi-foto.
  - Penawaran Real-time (Bidder): Input bid dengan DB transactions (`lockForUpdate`), penawaran minimal kelipatan kenaikan, outbid notification.
  - Status Lelang Otomatis: Diperbarui via Scheduler & Job (`UpdateAuctionStatuses` & `CloseAuctionJob`).
  - **Fitur Bonus Terimplementasi:**
    1. **Anti-sniping:** Detik-detik penutupan (+30 detik jika bid masuk di 30 detik terakhir sebelum waktu berakhir).
    2. **Buy Now (Beli Sekarang):** Pembelian langsung dengan harga instan untuk segera memenangkan lelang.
    3. **Presence Channel:** Menampilkan jumlah viewer aktif yang sedang melihat halaman detail lelang.

---

## 2. Desain Database (ERD)

### Tabel `users`
| Kolom | Tipe Data | Keterangan |
|---|---|---|
| `id` | bigint (PK) | Auto increment |
| `name` | string | Nama lengkap user |
| `email` | string (Unique) | Email untuk login |
| `password` | string | Password terenkripsi |
| `remember_token` | string (Nullable) | Token remember me |
| `timestamps` | timestamp | `created_at` dan `updated_at` |

### Tabel `auctions`
| Kolom | Tipe Data | Keterangan |
|---|---|---|
| `id` | bigint (PK) | Auto increment |
| `user_id` | bigint (FK) | Relasi ke `users.id` (Pemilik lelang) |
| `title` | string | Nama barang seni |
| `description` | text | Deskripsi filosofi/detail barang seni |
| `starting_price` | decimal(15,2) | Harga awal pembukaan lelang |
| `bid_increment` | decimal(15,2) | Minimum kelipatan kenaikan penawaran |
| `current_price` | decimal(15,2) | Harga tertinggi saat ini (default = starting_price) |
| `buy_now_price` | decimal(15,2) (Nullable) | Harga pembelian langsung |
| `start_time` | datetime | Waktu mulai lelang |
| `end_time` | datetime | Waktu penutupan lelang |
| `status` | string | Status lelang (`scheduled`, `active`, `ended`) |
| `winner_id` | bigint (FK) (Nullable) | Relasi ke `users.id` (Pemenang lelang) |
| `timestamps` | timestamp | `created_at` dan `updated_at` |

### Tabel `auction_images`
| Kolom | Tipe Data | Keterangan |
|---|---|---|
| `id` | bigint (PK) | Auto increment |
| `auction_id` | bigint (FK) | Relasi ke `auctions.id` (On Delete Cascade) |
| `path` | string | URL/Path berkas foto barang seni |
| `timestamps` | timestamp | `created_at` dan `updated_at` |

### Tabel `bids`
| Kolom | Tipe Data | Keterangan |
|---|---|---|
| `id` | bigint (PK) | Auto increment |
| `auction_id` | bigint (FK) | Relasi ke `auctions.id` (On Delete Cascade) |
| `user_id` | bigint (FK) | Relasi ke `users.id` (Penawar) |
| `amount` | decimal(15,2) | Nominal tawaran yang diajukan |
| `status` | string | Status bid (`active`, `outbid`, `won`) |
| `timestamps` | timestamp | `created_at` dan `updated_at` |

---

## 3. Prasyarat Jalankan Aplikasi

Pastikan sistem Anda sudah terinstal:
- PHP >= 8.2 (dilengkapi ekstensi `pdo_mysql`, `fileinfo`, `gmp`, etc.)
- Composer (manajer dependensi PHP)
- Node.js >= 18 & NPM (manajer dependensi JavaScript)
- MySQL Server (atau MariaDB)

---

## 4. Instalasi & Setup

### Langkah 4.1: Persiapan Database MySQL
1. Buat database kosong bernama `db_lelang` di server MySQL lokal Anda:
   ```sql
   CREATE DATABASE db_lelang;
   ```

### Langkah 4.2: Setup Backend (Laravel)
1. Buka terminal dan masuk ke folder `backend`:
   ```bash
   cd backend
   ```
2. Instal dependensi PHP:
   ```bash
   composer install
   ```
3. Gandakan berkas konfigurasi `.env` (bila belum ada):
   ```bash
   cp .env.example .env
   ```
4. Generate key aplikasi:
   ```bash
   php artisan key:generate
   ```
5. Sesuaikan konfigurasi database di `.env` (secara default sudah dikonfigurasi ke database `db_lelang`, host `127.0.0.1`, user `root`, password kosong):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_lelang
   DB_USERNAME=root
   DB_PASSWORD=
   ```
6. Hubungkan direktori storage ke direktori publik:
   ```bash
   php artisan storage:link
   ```
7. Jalankan migrasi dan seeder database untuk membuat tabel serta memuat data contoh lukisan:
   ```bash
   php artisan migrate:fresh --seed
   ```

### Langkah 4.3: Setup Frontend (Vue 3)
1. Buka terminal baru dan masuk ke folder `frontend`:
   ```bash
   cd frontend
   ```
2. Instal dependensi Node:
   ```bash
   npm install
   ```
3. Buat berkas `.env` di dalam folder `frontend`:
   ```env
   VITE_API_URL=http://localhost:8000/api
   VITE_REVERB_APP_KEY=ptssfjwpiyfjoi5iqihm
   VITE_REVERB_HOST=localhost
   VITE_REVERB_PORT=8080
   VITE_REVERB_SCHEME=http
   ```

---

## 5. Cara Menjalankan Layanan (End-to-End)

Untuk mendemonstrasikan lelang secara realtime, Anda perlu menjalankan beberapa terminal terpisah di folder `backend`, dan satu terminal di folder `frontend`.

### Terminal 1: Jalankan Web Server Backend (Laravel)
```bash
cd backend
php artisan serve
```
*Layanan berjalan di: http://127.0.0.1:8000*

### Terminal 2: Jalankan WebSocket Reverb Server
```bash
cd backend
php artisan reverb:start
```
*Layanan berjalan di port: 8080*

### Terminal 3: Jalankan Background Queue Worker (Mengirim Event Broadcast)
```bash
cd backend
php artisan queue:work
```

### Terminal 4: Jalankan Scheduler (Untuk update status lelang otomatis tiap menit)
```bash
cd backend
php artisan schedule:work
```

### Terminal 5: Jalankan Vite Dev Server (Vue Frontend)
```bash
cd frontend
npm run dev
```
*Layanan berjalan di: http://localhost:5173*

---

## 6. Informasi Akun Demo & Skenario Demo

Anda dapat membuka dua peramban (browser) yang berbeda secara berdampingan (contoh: Google Chrome dan Edge/Incognito Window) untuk mendemonstrasikan fitur real-time.

1. **Akun Penjual (Seller):**
   - **Email:** `seller@example.com`
   - **Password:** `password`
   - **Aksi:** Masuk ke menu "Lelang Saya", lalu buat lelang baru atau pantau penawaran masuk secara real-time.

2. **Akun Penawar (Bidder):**
   - **Email:** `bidder@example.com`
   - **Password:** `password`
   - **Aksi:** Masuk ke "Galeri Lelang", pilih lelang aktif, dan ajukan penawaran. Anda akan melihat jumlah penonton (viewers) aktif meningkat.

3. **Skenario Realtime / Outbid:**
   - Di Browser A, masuk sebagai `seller@example.com`.
   - Di Browser B, masuk sebagai `bidder@example.com`.
   - Di Browser A (Incognito), daftarkan user baru (contoh: `kolektor2@example.com`).
   - Buka halaman lelang "Patung Garuda Wisnu Kencana" di kedua peramban penawar.
   - Lakukan penawaran dari salah satu akun. Akun lainnya akan melihat kenaikan harga secara real-time tanpa memuat ulang halaman.
   - Bila tawaran akun Kolektor 2 melampaui tawaran akun Bidder, akun Bidder akan langsung mendapatkan notifikasi toast kemunculan outbid di pojok kanan atas layar secara real-time.
   - Klik "Beli Sekarang" pada akun penawar. Lelang akan langsung diakhiri secara real-time, dan banner Pemenang (Winner Announcement) akan langsung ditampilkan kepada seluruh viewer lelang secara sinkron.
