# Aplikasi Pembukuan Tiro's Gym

Aplikasi web untuk mencatat pemasukan, pengeluaran, dan bagi hasil Tiro's Gym. Dibuat sebagai proyek capstone (Proyek Perangkat Lunak) Program Studi Sistem Informasi, Universitas KH. A. Wahab Hasbullah.

Sebelumnya pembukuan dicatat di buku tulis dan file Excel. Catatan sering terlewat, selisihnya besar, dan hitungannya kadang salah. Aplikasi ini menggantikannya dengan pencatatan satu tempat dan perhitungan bagi hasil otomatis.

## Fitur

- Login dengan dua peran: **Owner** (akses penuh) dan **Admin** (operasional harian)
- Lupa password lewat email (tautan sekali pakai, berlaku 60 menit)
- Kunci akun setelah 5 kali salah password (5 menit), keluar otomatis setelah 1 jam tanpa aktivitas
- Transaksi: Paket Sesi (8x, 16x, 20x), Regular Bulanan, Member Harian (termasuk rombongan), Tiros Keliling
- Bagi hasil otomatis: bagian PT, gym, perawatan, listrik, dan manajemen
- Data member (status aktif, selesai, belum bayar dihitung otomatis) dan data PT
- Penjualan minum, pengeluaran, penggajian PT
- Tarif bisa diatur Owner lewat menu Atur tarif
- Rekap bulanan dan tahunan, grafik dashboard, dan unduh PDF
- Log aktivitas

## Teknologi

Laravel 13, PHP, MySQL, Blade, Bootstrap 5.3.3, Chart.js, mPDF, SMTP untuk email.

## Instalasi

Butuh PHP (sesuai syarat Laravel 13), Composer, dan MySQL.

```bash
git clone https://github.com/reno05-23/tirosgym-capstone.git
cd tirosgym-capstone
composer install
cp .env.example .env
php artisan key:generate
```

Isi koneksi database dan email di file `.env`. Isi juga `OWNER_EMAIL`, `OWNER_PASSWORD`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` untuk akun awal. Lalu:

```bash
php artisan migrate
php artisan db:seed
php artisan serve
```

Buka `http://127.0.0.1:8000` dan login dengan akun Owner tadi.

## Struktur singkat

- `app/Http/Controllers`: logika tiap menu
- `app/Support/RevenueSplitter.php`: perhitungan bagi hasil
- `app/Services/ReportService.php`: perhitungan rekap
- `resources/views`: tampilan (Blade)
- `database/migrations`: struktur database
- `tests`: pengujian otomatis perhitungan bagi hasil

## Pengujian

```bash
php artisan test
```

## Tim

- Reno Aries Prayoga (2402060865)
- Dosen pembimbing: Nur Khafidhoh, M.kom
- Mitra: Tiro's Gym