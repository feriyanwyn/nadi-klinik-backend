# Nadi Klinik — Sistem Manajemen Klinik (Umum & Kecantikan)

Aplikasi web **Sistem Manajemen Klinik** berbasis **Laravel**, **Tailwind CSS (Vite)**, **MySQL**, dan **`barryvdh/laravel-dompdf`** untuk mengelola layanan **Pengobatan Umum (Biru)**, **Perawatan Kecantikan (Pink)**, **Stock Obat & Pembelian Bebas**, **Riwayat Pasien**, **Catatan Keuangan & Piutang**, serta **Pengaturan Klinik**.

## Persyaratan Sistem
- PHP >= 8.3 (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`)
- Composer >= 2.x
- Node.js >= 20.x & npm
- MySQL >= 8.0 / MariaDB >= 10.4

## Langkah Instalasi

1. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

2. **Konfigurasi `.env`**
   Salin `.env.example` menjadi `.env`, lalu sesuaikan koneksi MySQL:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nadi_klinik
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Generate application key dan storage symlink:
   ```bash
   php artisan key:generate
   php artisan storage:link
   ```

3. **Migrasi & Seeder Database**
   Pastikan database `nadi_klinik` sudah dibuat di MySQL, lalu jalankan:
   ```bash
   php artisan migrate --seed
   ```
   Seeder otomatis membuat **4 role (3 user per role)**, **20 pasien + 6 member aktif**, **30 obat (15 generik + 15 kecantikan)**, **3 promo aktif**, dan sample kunjungan/transaksi.

4. **Jalankan Server Lokal**
   Buka dua terminal:
   ```bash
   npm run dev
   ```
   ```bash
   php artisan serve
   ```
   Buka browser di `http://127.0.0.1:8000`.

## Akun Login Demo

Semua akun menggunakan kata sandi: `password`

| Role | Email | Hak Akses Utama |
| --- | --- | --- |
| **Admin / Pemilik** | `admin@nadiklinik.id` | Akses penuh seluruh modul, pengaturan klinik, user/role, dan keuangan |
| **Resepsionis** | `resepsionis@nadiklinik.id` | Registrasi pasien, antrian, pembayaran, riwayat, catatan keuangan & piutang |
| **Dokter** | `dokter@nadiklinik.id` | Sistem RME: keluhan, diagnosis, tindakan, resep obat, surat rujukan RS |
| **Apoteker** | `apoteker@nadiklinik.id` | Stock obat generik & kecantikan, tambah stok, penjualan obat bebas |
