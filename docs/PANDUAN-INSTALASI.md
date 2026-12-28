# Capstone 008 · Portal Kelurahan Pesanggrahan

Prototipe akademik berbahasa Indonesia. **Gunakan data sintetis saja.** Bukan kanal resmi pemerintah. Tidak terhubung ke Dukcapil, JakEVO, OSS, JAKI/CRM atau Supabase. Tidak menerbitkan surat, izin, maupun tanda tangan elektronik resmi. Alur, daftar persyaratan, jenis layanan serta kewenangan awal masih memerlukan konfirmasi SOP Pesanggrahan.

## Membuka instalasi di komputer ini

1. Buka **http://127.0.0.1:8008/**. Jika server berhenti, klik dua kali `JALANKAN-LOKAL.bat` di folder ini. Biarkan jendela terbuka. Untuk menghentikannya gunakan Ctrl+C. Tidak perlu menyalakan MySQL, Apache, Vite, atau npm.
2. Klik **Daftar Akun** dengan NIK sintetis unik 16 digit. Pendaftaran tidak otomatis masuk. Petugas dengan izin pengelolaan membuka **Kelola akun → Periksa NIK**, mencocokkan nama dan NIK, lalu mencentang konfirmasi dan memilih **Setujui akun**. Setelah itu warga dapat masuk. Akun lama tetap berlaku. Untuk simulasi tiga peran, lihat `storage\app\private\akses-lokal.txt` di File Explorer pada instalasi lokal, bukan melalui browser. File berisi kredensial acak khusus instalasi ini. Simpan aman, ubah di Profil saya, kemudian hapus berkas akses. Jangan kirim ke chat, laporan atau repositori. Petugas uji mempunyai izin pengelolaan.
   Jika data tidak cocok, petugas pengelola dapat mencentang konfirmasi terpisah lalu memilih **Tolak pendaftaran**. Tindakan ini menghapus permanen hanya pendaftaran warga yang masih menunggu dan belum aktif. NIK dan email dapat digunakan untuk mendaftar kembali. Akun lama dan akun yang pernah disetujui tidak dapat ditolak. Jika masih ragu, pilih **Kembali** tanpa mengubah pendaftaran.
3. Gunakan tiga profil browser terpisah bila ingin masuk sebagai Warga, Petugas, dan Lurah bersamaan. Tab pada satu profil berbagi sesi. Menu akun terletak pada avatar kanan atas. Ikon lonceng membuka notifikasi yang tersimpan. Bukan push/SMS/WhatsApp.
4. Untuk instalasi yang sudah berjalan, **jangan** mengulang `key:generate`, migrasi awal atau setup akun. Tidak ada data bisnis contoh di basis data yang diserahkan. Beranda dan katalog memakai data dari tabel layanan; rekap akan kosong sampai transaksi dicatat.

## Memperbarui instalasi lama

Cadangkan database dan simpan `APP_KEY` secara aman. Periksa `php artisan migrate:status` pada database tujuan sebelum menjalankan `php artisan migrate`. Tidak perlu seeding ulang. NIK pendaftar baru disimpan terenkripsi dengan indeks HMAC untuk mencegah duplikasi. Jangan mengganti `APP_KEY` tanpa rencana enkripsi ulang dan pembuatan ulang indeks. Persetujuan manual bukan validasi Dukcapil. Akun lama tanpa NIK tetap dapat digunakan; NIK mereka belum tercakup dalam pemeriksaan duplikasi.

## Skenario peragaan

- **PM1 dan registrasi ahli waris:** Warga → Layanan Administrasi → pilih layanan → Ajukan → simpan draf → unduh ringkasan PDF. Lengkapi syarat contoh, lalu kirim. Petugas → Antrean pelayanan → Detail → Mulai verifikasi. Minta revisi (wajib beri catatan), atau terima, tentukan jadwal bila perlu dan proses. Unggah PDF pemeriksaan. Lurah → Pengesahan → Periksa → setujui atau kembalikan dengan catatan. Setelah dikembalikan Petugas mengunggah versi berbeda. Setelah disetujui, Petugas memfinalisasi hanya bila tahapan wajib, termasuk tanda tangan di luar sistem, benar-benar tuntas. **Selesai** tidak mencatat penerimaan. Catat **Diterima Warga** terpisah setelah penyerahan.
- **KK dan pindah keluar:** pemeriksaan kelengkapan, jadwal opsional, pencatatan hasil proses oleh Petugas. Tidak ada penerbitan dokumen Dukcapil oleh aplikasi. **Pendampingan NIB** tidak menerbitkan izin dan tidak membutuhkan serah terima fisik. Jenis layanan mengikuti salinan aturan yang berlaku ketika pengajuan dibuat. Formulir PDF F-1.02, F-1.03 dan F-1.06 di Panduan adalah formulir kosong dari arsip, bukan keluaran yang sudah ditandatangani. Ringkasan draf yang dihasilkan tidak menggantikan format resmi.
- **Pengaduan:** pilih Pengaduan Warga, isi judul, lokasi, RT/RW, kategori dan uraian. Bukti opsional. Pantau tanggapan menggunakan tiket dan akun. Hindari memasukkan data korban, dugaan pungli sensitif atau bukti nyata; gunakan kanal pengawasan resmi yang aman untuk perkara tersebut.
- **Pengelolaan:** akun Petugas tanpa izin pengelolaan tidak mengakses pengaturan. Petugas berizin mengatur akun, kategori dan layanan. Monitoring dibatasi untuk Petugas/Lurah; rekap khusus Lurah. Jadwal kunjungan bukan nomor loket, reservasi kuota atau pemanggilan antrean.

## Memasang salinan dari paket source (Windows)

Hanya pada folder baru dan basis data baru. Gunakan PHP 8.3 yang memiliki `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `dom`, `xml` dan Composer 2. PHP pada komputer pengembangan: `C:\xampp\php\php.exe`. Perintah Command Prompt berikut mengasumsikan PHP tersebut ada di PATH.

```bat
composer install --prefer-dist --no-interaction
copy .env.example .env
php artisan key:generate
php -r "if(!file_exists('database/database.sqlite'))touch('database/database.sqlite');"
php artisan about --only=environment,drivers
```

Lanjut hanya jika environment `local`, koneksi `sqlite`, `DB_URL` tidak terisi, database mengarah tepat ke `database/database.sqlite` di folder salinan, dan tidak ada config cache. Tidak perlu `--force`.

```bat
php artisan migrate --seed
php artisan portal:akun-demo
JALANKAN-LOKAL.bat
```

Cara alternatif: `php artisan serve --host=127.0.0.1 --port=8008 --tries=1`. Pastikan port bebas. Gunakan `public/` sebagai web root, bukan direktori proyek. `.htaccess` di root menolak akses langsung dari Apache. Jangan gunakan server pengembangan ini untuk publik. Paket sengaja tidak berisi `.env`, akun lokal, database, berkas warga, dependensi vendor, log, atau sesi. Instalasi di komputer ini sudah mempunyai dependensi.

## Pemeriksaan

```bat
php vendor/bin/phpunit --do-not-cache-result
php artisan route:list --except-vendor
php artisan view:cache
php artisan view:clear
```

PHPUnit memakai SQLite `:memory:` dan storage uji, serta menolak konfigurasi database lain sebelum migrasi tes. Aplikasi menggunakan Blade dan aset CSS/JS yang langsung disajikan, bukan React/Vite. Pengujian teknis tidak menggantikan UAT, SUS, verifikasi SOP atau audit keamanan penerapan nyata. Untuk penggunaan nyata, tetapkan pengendalian akses, retensi data, pencadangan, pengelolaan akun dan perangkat, serta prosedur instansi. Jangan menyebarkan file SQLite atau direktori `storage`.

## Dokumentasi dan sumber

- `docs/superpowers/specs/2026-12-18-pesanggrahan-design.md`: ruang lingkup dua proses dan lima layanan.
- `docs/superpowers/plans/2026-12-18-portal.md`: rencana implementasi dan kontrak antarmodul, bukan bukti tes.
- `docs/CAKUPAN.md`: pemetaan kebutuhan, batasan, dan rencana validasi.
- Tampilan dibangun ulang dari tangkapan layar 4.2 Hasil Rancangan serta aset gedung dan lambang yang tersedia dalam folder Capstone. Foto, lambang dan formulir lokal tetap milik pemiliknya. Font lokal Plus Jakarta Sans menggunakan OFL (lihat `public/fonts/LICENSE.txt`).
