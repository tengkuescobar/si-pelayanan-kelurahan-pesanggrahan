# Demo Laravel di Lightsail (Ubuntu)

Gunakan data sintetis saja. Ini bukan layanan resmi dan tidak terhubung ke Dukcapil. Jangan salin `.env`, kunci, kredensial atau data lokal ke server. Batasi akses selama pemasangan; aktifkan HTTPS sebelum login lewat jaringan.

## Berkas privat

Arahkan root Nginx hanya ke `public/`. Buat direktori permanen di luar rilis untuk disk `local` yang dipakai pengajuan dan pengaduan. Untuk instalasi baru dengan PHP-FPM `www-data`:

```bash
sudo install -d -o www-data -g www-data -m 0700 /var/lib/pesanggrahan/private
```

Isi `.env` server dengan `FILESYSTEM_DISK=local`, `PORTAL_PRIVATE_PATH=/var/lib/pesanggrahan/private`, `APP_DEBUG=false` dan URL HTTPS. Jangan buat symlink atau alias publik ke direktori ini. Pertahankan `APP_KEY` antar-rilis karena data NIK terenkripsi. Cadangkan kunci, berkas privat dan MySQL secara aman. Jika memindahkan instalasi lama, salin dan periksa berkas lama sebelum mengganti lokasi disk.

## Tiga akun untuk peragaan

Hanya pada VPS demo baru, setelah mengecek target dengan `SELECT DATABASE(), CURRENT_USER(), @@port;` dan memastikan `users` kosong. Jalankan dari direktori aplikasi sebagai `ubuntu`, bukan root. Laravel harus menggunakan MySQL InnoDB `capstone_user@127.0.0.1`, port `3306`, database `capstone_008_full`, lingkungan `production` atau `staging`. Pastikan migrasi dan katalog siap sebelum membuka akses publik.

```bash
php artisan migrate:status
# Hanya pada instalasi demo baru yang sudah diperiksa:
php artisan migrate --seed --force
CAPSTONE_DEMO_ONCE=1 php artisan db:seed --class=LightsailDemoSeeder --force
```

`DatabaseSeeder` mengisi katalog, bukan akun. Perintah terakhir hanya dijalankan sekali dan tidak diatur permanen dalam `.env`. Jika sudah ada pengguna, tidak ada akun yang ditambahkan atau diubah. Jika berkas akses sudah ada tetapi tabel kosong, seeder berhenti tanpa menimpanya.

Berkas `/home/ubuntu/akses-demo-capstone.txt` dibuat privat (0600) berisi `warga@capstone.test`, `petugas@capstone.test`, `lurah@capstone.test` beserta kata sandi acak yang berbeda. Pindahkan ke pengelola kata sandi secara aman lalu hapus TXT. Jangan tampilkan isinya saat berbagi layar. Petugas dapat memeriksa NIK dan mengelola seluruh akun, layanan dan kategori. Jangan gunakan akun demo untuk data warga asli.

## Pemeriksaan sebelum demo

Periksa jumlah dan peran akun. Uji masuk dan keluar dengan sesi berbeda. Gunakan PDF, JPG dan PNG sintetis maksimal 2 MB per berkas. Unduh sebagai pemilik, pastikan warga lain ditolak dan ulangi setelah restart PHP-FPM. Periksa bahwa berkas masih dapat dibaca setelah penggantian rilis. Tes lokal tidak membuktikan konfigurasi server.
