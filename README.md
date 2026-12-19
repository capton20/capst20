# JOGO Kopi

Sistem pemesanan mandiri dan reservasi meja berbasis website untuk **JOGO Kopi & Traditional Pizza Wood-Fired Napoletana**. Proyek Capstone Design Kelompok 20.

## Fitur

**Pelanggan**
- Melihat menu, mengisi keranjang, dan memesan
- Membayar online lewat Midtrans (QRIS, e-wallet, Virtual Account) atau tunai di kasir
- Memantau status dan riwayat pesanan
- Reservasi meja berdasarkan nomor meja

**Kasir**
- Memantau dan memperbarui status pesanan
- Mencatat pembayaran tunai dan mencetak nota
- Mengatur ketersediaan menu
- Mengonfirmasi atau menolak reservasi

**Admin**
- Mengelola kategori, menu, meja, dan pengguna
- Melihat dasbor dan laporan penjualan

## Teknologi

Laravel 13, Blade, Tailwind CSS, Alpine.js, MySQL, dan Midtrans Snap.

## Instalasi

Kebutuhan: PHP 8.3 atau lebih baru, Composer, Node.js, dan MySQL (misalnya dari XAMPP).

1. Clone repositori:

   ```bash
   git clone https://github.com/capton20/capst20.git
   cd capst20
   ```

2. Buat database kosong bernama `jogokopi`.

3. Salin `.env.example` menjadi `.env`, lalu sesuaikan:

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=jogokopi
   DB_USERNAME=root
   DB_PASSWORD=

   MIDTRANS_SERVER_KEY=
   MIDTRANS_IS_PRODUCTION=false
   ```

   Server key diambil dari dashboard Sandbox Midtrans. Jangan commit file `.env`.

4. Pasang dependensi, buat tabel, dan isi data awal:

   ```bash
   composer run setup
   php artisan db:seed
   php artisan storage:link
   ```

5. Jalankan aplikasi, lalu buka http://localhost:8000:

   ```bash
   php artisan serve
   ```

## Akun awal

Dibuat oleh `php artisan db:seed` untuk pengembangan lokal. Ganti passwordnya sebelum aplikasi dipakai.

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@jogokopi.com` | `password` |
| Kasir | `kasir@jogokopi.com` | `password` |
| Pelanggan | `pelanggan@jogokopi.com` | `password` |
| Pelanggan | `budi@jogokopi.com` | `password` |
| Pelanggan | `siti@jogokopi.com` | `password` |

Pelanggan baru bisa mendaftar lewat halaman registrasi. Perintah yang sama juga mengisi menu beserta fotonya, pesanan, pembayaran, dan reservasi contoh.

## Pembayaran Midtrans

Dalam mode sandbox, pembayaran disimulasikan lewat https://simulator.sandbox.midtrans.com tanpa uang sungguhan.

Agar status pembayaran berubah otomatis, aplikasi harus bisa diakses dari internet. Isi Payment Notification URL di dashboard Midtrans dengan:

```
https://<alamat-aplikasi>/payments/midtrans/notification
```

Di localhost, status diperbarui saat pelanggan kembali dari halaman Midtrans.

## Deploy ke Vercel dan Supabase

Aplikasi berjalan di Vercel lewat `api/index.php` dan `vercel.json`, dengan database PostgreSQL dan penyimpanan foto di Supabase. Isi konfigurasi di `.env.production` (jangan di-commit), lalu siapkan databasenya dari laptop:

```bash
php -d extension=pdo_pgsql artisan migrate --seed --force --env=production
```

Variabel yang sama diisikan ke Environment Variables di Vercel.

## Pengujian

```bash
php artisan test
```
