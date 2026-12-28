# Portal Kelurahan Pesanggrahan · Kelompok 8

[![Pengujian Laravel](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/actions/workflows/laravel.yml/badge.svg)](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/actions/workflows/laravel.yml)

Aplikasi Capstone untuk pengajuan administrasi dan pengaduan warga tingkat RT/RW. **Laravel 13 · PHP 8.3 · Blade · SQLite**. Tidak perlu npm atau MySQL. Gunakan data sintetis: ini prototipe lokal, bukan kanal pemerintah.

**Mulai dari sini:** [Panduan instalasi dan demo](docs/PANDUAN-INSTALASI.md) · [Tugas per berkas](PEMBAGIAN-TUGAS.md) · [Alur kontribusi](CONTRIBUTING.md) · [Daftar Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues) · [Empat diagram proses](docs/probis/README.md)

## Koordinasi kelompok

[Papan kerja](https://github.com/users/tengkuescobar/projects/1/views/1) · [Tabel PIC dan peninjau](https://github.com/users/tengkuescobar/projects/1/views/2) · [Milestone Waterfall](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/milestones)

Pilih kartu sesuai PIC, sepakati penugasan lewat Issue, lalu buat branch dari `main`. Alur: **Backlog → Ready → In Progress → Code Review → Testing → Done**. Kolom PIC dan peninjau menunjukkan pembagian kerja; **Assignees** menunjukkan akun GitHub yang sudah ditugaskan. Akses ke papan privat dan ke repository diatur terpisah.

## Pembagian empat anggota

Aplikasi sudah berfungsi sebelum dimasukkan ke GitHub. `main` adalah versi dasar bersama. Tabel berikut membagi tanggung jawab **pekerjaan lanjutan**, bukan atribusi penulisan kode lama. Setiap anggota menguji, memperbaiki atau mendokumentasikan temuan pada branch sendiri. Tidak perlu menyalin ulang seluruh aplikasi.

| PIC | Lingkup | Berkas yang menjadi titik awal | Peninjau |
|---|---|---|---|
| [Anggota 1](PEMBAGIAN-TUGAS.md#anggota-1) | UC-01–03 · katalog, pengajuan, revisi | `PortalController.php`, `ApplicationController.php`, `resources/views/portal/`, `applications/form.blade.php`, `applications/pdf.blade.php` | Anggota 2 |
| [Anggota 2](PEMBAGIAN-TUGAS.md#anggota-2) | UC-04–06 · pemrosesan, pengesahan, pelaporan | `ApplicationController.php`, `Workflow.php`, `applications/actions.blade.php`, `applications/review.blade.php`, `complaints/create.blade.php` | Anggota 3 |
| [Anggota 3](PEMBAGIAN-TUGAS.md#anggota-3) | UC-07–09 · tiket, tindak lanjut, monitoring | `ComplaintController.php`, `MonitoringController.php`, `resources/views/complaints/`, `monitoring/summary.blade.php` | Anggota 4 |
| [Anggota 4](PEMBAGIAN-TUGAS.md#anggota-4) | UC-10–12 · rekap PDF, akun, layanan | `MonitoringController.php`, `ManagementController.php`, `monitoring/pdf.blade.php`, `resources/views/management/` | Anggota 1 |

Controller berada di `app/Http/Controllers/`, service di `app/Services/` dan nama tampilan relatif terhadap `resources/views/`. [Matriks per UC](PEMBAGIAN-TUGAS.md) mencantumkan path lengkap, method, pengujian, dan kriteria penerimaan. Untuk file bersama, ubah hanya bagian yang terkait dengan Issue. Jangan unggah `.env`, database, kredensial, identitas warga atau dokumen nyata.

Untuk VPS demo terisolasi, lihat [panduan Lightsail](docs/DEMO-LIGHTSAIL.md).

## Instalasi baru

```bash
git clone https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan.git capstone_008
cd capstone_008
composer install --prefer-dist --no-interaction
php -r "if(!file_exists('.env'))copy('.env.example','.env'); if(!file_exists('database/database.sqlite'))touch('database/database.sqlite');"
php artisan key:generate
php artisan about --only=environment,drivers
```

Berhenti jika bukan **local + SQLite** milik salinan baru. Jangan membuat ulang kunci di instalasi yang sudah dipakai. Perintah berikut dijalankan satu kali pada basis data kosong:

```bash
php artisan migrate --seed
php artisan portal:akun-demo
php artisan serve --host=127.0.0.1 --port=8008 --tries=1
```

Buka [portal lokal](http://127.0.0.1:8008). Di Windows dapat memakai `JALANKAN-LOKAL.bat` sebagai pengganti `artisan serve`. Akses demo dibuat acak di masing-masing komputer; lihat panduan untuk lokasinya. Gunakan profil browser berbeda untuk Warga, Petugas dan Lurah.

## Ruang lingkup

- Pelayanan: registrasi pernyataan ahli waris, PM1, perubahan KK, pindah keluar dan pendampingan usaha/NIB. Jadwal kunjungan mengikuti pengajuan, bukan nomor antrean loket.
- Keputusan internal mengikuti versi layanan. **Disahkan** adalah keputusan dokumen. **Selesai** berarti hasil siap. **Diterima Warga** hanya setelah penyerahan fisik. Tidak ada penerbitan TTE atau perizinan resmi.
- Pengaduan wilayah: tiket, verifikasi, penugasan, tenggat, bukti dan riwayat privat. Monitoring oleh Petugas dan Lurah, rekap PDF oleh Lurah. Pengelolaan akun/layanan oleh semua Petugas aktif.

## Pengujian dan dokumentasi

```bash
php vendor/bin/phpunit --do-not-cache-result
```

Tes wajib menggunakan SQLite `:memory:`. GitHub Actions menjalankan tes saat push ke `main` dan saat PR menuju `main`. Hasil lokal bukan bukti CI atau UAT. Lihat [cakupan](docs/CAKUPAN.md), [hasil uji lokal](docs/VERIFIKASI-LOKAL.md), [diagram PDF](docs/probis/Proses-Bisnis-Pesanggrahan.pdf) dan [verifikasi instalasi](docs/Verifikasi-instalasi.json). Detail SOP masih memerlukan persetujuan kelurahan.
