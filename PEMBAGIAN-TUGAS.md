# Pembagian tugas · Kelompok 8

Gunakan berkas ini untuk menentukan batas perubahan. **Bukan daftar file yang wajib diunggah ulang.** Klik nama file untuk membuka implementasi. Ambil satu Issue, baca aturan, sepakati penanggung jawab dan peninjau, lalu buat PR dari branch yang sesuai. Nama branch di bawah adalah contoh, bukan branch yang sudah dibuat. Jika hanya menyusun bukti evaluasi gunakan awalan `docs/`; untuk perbaikan gunakan `fix/`.

[Anggota 1](#anggota-1) · [Anggota 2](#anggota-2) · [Anggota 3](#anggota-3) · [Anggota 4](#anggota-4) · [Berkas bersama](#berkas-bersama)

## Anggota 1

Peninjau silang: **Anggota 2**.

### UC-01 · Informasi pelayanan

**Tugas:** Cocokkan keterbacaan syarat wajib dan opsional serta tautan formulir dengan arsip yang masih berlaku.

**Diterima bila:** Dokumentasikan perbedaan atau konfirmasi untuk seluruh layanan, termasuk versi formulir; tandai SOP yang belum disahkan.

- Branch: `test/uc01-katalog` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-01)
- Controller: `PortalController` → `catalog, detail, home`
- Uji: `php vendor/bin/phpunit --filter CatalogTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/PortalController.php`](app/Http/Controllers/PortalController.php)
  - [`resources/views/portal/catalog.blade.php`](resources/views/portal/catalog.blade.php)
  - [`resources/views/portal/detail.blade.php`](resources/views/portal/detail.blade.php)
  - [`resources/views/portal/tile.blade.php`](resources/views/portal/tile.blade.php)
  - [`resources/views/portal/home.blade.php`](resources/views/portal/home.blade.php)
  - [`resources/views/portal/guide.blade.php`](resources/views/portal/guide.blade.php)
  - [`routes/web.php`](routes/web.php)
  - [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php)
  - [`app/Models/Service.php`](app/Models/Service.php)
  - [`tests/Feature/CatalogTest.php`](tests/Feature/CatalogTest.php)

### UC-02 · Pengajuan layanan

**Tugas:** Uji pengajuan KK dan pindah keluar dengan berkas wajib yang kurang, lalu lengkapi tanpa membuat pengajuan ganda.

**Diterima bila:** Draf dapat dibuka, pesan menunjukkan berkas yang kurang, pengiriman valid menghasilkan satu nomor dan tidak mengubah pengajuan lain.

- Branch: `test/uc02-pengajuan` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-02)
- Controller: `ApplicationController` → `form, store, pdf`
- Uji: `php vendor/bin/phpunit --filter WorkflowTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ApplicationController.php`](app/Http/Controllers/ApplicationController.php)
  - [`resources/views/applications/form.blade.php`](resources/views/applications/form.blade.php)
  - [`resources/views/applications/pdf.blade.php`](resources/views/applications/pdf.blade.php)
  - [`routes/applications.php`](routes/applications.php)
  - [`app/Services/Workflow.php`](app/Services/Workflow.php)
  - [`app/Models/ApplicationFile.php`](app/Models/ApplicationFile.php)
  - [`tests/Feature/WorkflowTest.php`](tests/Feature/WorkflowTest.php)

### UC-03 · Pelacakan dan revisi

**Tugas:** Bandingkan hasil pelacakan publik dengan akun pemilik dan akun warga lain. Uji revisi setelah permintaan Petugas.

**Diterima bila:** Hanya pemilik memperoleh rincian pribadi; revisi mempertahankan nomor pengajuan dan riwayat berkas lama.

- Branch: `test/uc03-pelacakan` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-03)
- Controller: `ApplicationController` → `index, show, edit, update, download`
- Uji: `php vendor/bin/phpunit --filter WorkflowTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ApplicationController.php`](app/Http/Controllers/ApplicationController.php)
  - [`resources/views/applications/index.blade.php`](resources/views/applications/index.blade.php)
  - [`resources/views/applications/show.blade.php`](resources/views/applications/show.blade.php)
  - [`resources/views/portal/track.blade.php`](resources/views/portal/track.blade.php)
  - [`routes/applications.php`](routes/applications.php)
  - [`app/Services/Workflow.php`](app/Services/Workflow.php)
  - [`app/Http/Controllers/PortalController.php`](app/Http/Controllers/PortalController.php)
  - [`app/Models/Application.php`](app/Models/Application.php)
  - [`tests/Feature/WorkflowTest.php`](tests/Feature/WorkflowTest.php)

## Anggota 2

Peninjau silang: **Anggota 3**.

### UC-04 · Pemrosesan pengajuan

**Tugas:** Bandingkan alur dengan dan tanpa kunjungan serta contoh hasil fisik dan nonfisik. Uji pembaruan dari tab yang kedaluwarsa.

**Diterima bila:** Catatan wajib untuk revisi atau penolakan. Jadwal yang selesai tidak tampil sebagai jadwal aktif dan serah terima tidak bisa mendahului Selesai.

- Branch: `test/uc04-verifikasi` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-04)
- Controller: `ApplicationController` → `index, show, act`
- Uji: `php vendor/bin/phpunit --filter WorkflowTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ApplicationController.php`](app/Http/Controllers/ApplicationController.php)
  - [`resources/views/applications/actions.blade.php`](resources/views/applications/actions.blade.php)
  - [`resources/views/applications/show.blade.php`](resources/views/applications/show.blade.php)
  - [`resources/views/applications/index.blade.php`](resources/views/applications/index.blade.php)
  - [`routes/applications.php`](routes/applications.php)
  - [`app/Services/Workflow.php`](app/Services/Workflow.php)
  - [`app/Models/ApplicationEvent.php`](app/Models/ApplicationEvent.php)
  - [`tests/Feature/WorkflowTest.php`](tests/Feature/WorkflowTest.php)

### UC-05 · Pengesahan administratif

**Tugas:** Periksa satu pengesah sesuai aturan, kembalikan dokumen, ajukan versi baru, dan pastikan dokumen sebelumnya tidak bisa diputuskan lagi.

**Diterima bila:** Catat bukti bahwa persetujuan tidak menandai serah terima atau mengirim notifikasi siap diambil sebelum finalisasi. Tidak ada klaim TTE.

- Branch: `test/uc05-pengesahan` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-05)
- Controller: `ApplicationController` → `queue, review, decide`
- Uji: `php vendor/bin/phpunit --filter WorkflowTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ApplicationController.php`](app/Http/Controllers/ApplicationController.php)
  - [`resources/views/applications/queue.blade.php`](resources/views/applications/queue.blade.php)
  - [`resources/views/applications/review.blade.php`](resources/views/applications/review.blade.php)
  - [`routes/applications.php`](routes/applications.php)
  - [`app/Services/Workflow.php`](app/Services/Workflow.php)
  - [`app/Models/Decision.php`](app/Models/Decision.php)
  - [`tests/Feature/WorkflowTest.php`](tests/Feature/WorkflowTest.php)

### UC-06 · Penyampaian pengaduan

**Tugas:** Uji pengiriman tanpa bukti dan dengan lampiran valid, lalu RT/RW nol dan berkas yang melebihi batas.

**Diterima bila:** Tiket hanya dibuat untuk data valid. Kesalahan menunjukkan kolom yang perlu dibetulkan dan tidak meninggalkan bukti yatim.

- Branch: `test/uc06-lapor` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-06)
- Controller: `ComplaintController` → `create, store`
- Uji: `php vendor/bin/phpunit --filter RegionalComplaintTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ComplaintController.php`](app/Http/Controllers/ComplaintController.php)
  - [`resources/views/complaints/create.blade.php`](resources/views/complaints/create.blade.php)
  - [`resources/views/complaints/evidence.blade.php`](resources/views/complaints/evidence.blade.php)
  - [`routes/complaints.php`](routes/complaints.php)
  - [`app/Models/Complaint.php`](app/Models/Complaint.php)
  - [`tests/Feature/RegionalComplaintTest.php`](tests/Feature/RegionalComplaintTest.php)

## Anggota 3

Peninjau silang: **Anggota 4**.

### UC-07 · Pemantauan pengaduan

**Tugas:** Periksa tampilan pada dua akun warga, akses berkas privat dan isi notifikasi menggunakan data sintetis.

**Diterima bila:** Riwayat dan bukti yang sesuai hanya muncul untuk pemilik; catatan khusus petugas tidak muncul pada halaman warga.

- Branch: `test/uc07-riwayat-aduan` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-07)
- Controller: `ComplaintController` → `index, show, download`
- Uji: `php vendor/bin/phpunit --filter RegionalComplaintTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ComplaintController.php`](app/Http/Controllers/ComplaintController.php)
  - [`resources/views/complaints/index.blade.php`](resources/views/complaints/index.blade.php)
  - [`resources/views/complaints/show.blade.php`](resources/views/complaints/show.blade.php)
  - [`routes/complaints.php`](routes/complaints.php)
  - [`app/Models/ComplaintEvent.php`](app/Models/ComplaintEvent.php)
  - [`app/Services/Inbox.php`](app/Services/Inbox.php)
  - [`tests/Feature/RegionalComplaintTest.php`](tests/Feature/RegionalComplaintTest.php)

### UC-08 · Penanganan pengaduan

**Tugas:** Uji tiket valid, duplikat dan di luar kewenangan. Verifikasi penanggung jawab nonaktif, arahan warga dan syarat bukti penanganan.

**Diterima bila:** Penugasan ulang bisa dilanjutkan, tiket terminal tidak berubah lagi, dan alasan serta bukti tercatat pada tahap yang sesuai.

- Branch: `test/uc08-tindak-lanjut` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-08)
- Controller: `ComplaintController` → `update, record, withEvidence`
- Uji: `php vendor/bin/phpunit --filter RegionalComplaintTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ComplaintController.php`](app/Http/Controllers/ComplaintController.php)
  - [`resources/views/complaints/actions.blade.php`](resources/views/complaints/actions.blade.php)
  - [`resources/views/complaints/show.blade.php`](resources/views/complaints/show.blade.php)
  - [`resources/views/complaints/evidence.blade.php`](resources/views/complaints/evidence.blade.php)
  - [`routes/complaints.php`](routes/complaints.php)
  - [`app/Models/Complaint.php`](app/Models/Complaint.php)
  - [`app/Models/ComplaintEvent.php`](app/Models/ComplaintEvent.php)
  - [`tests/Feature/RegionalComplaintTest.php`](tests/Feature/RegionalComplaintTest.php)

### UC-09 · Monitoring pelayanan

**Tugas:** Buat data lokal dengan satu draf, satu pengajuan yang dikirim ulang dan dua pengaduan beda wilayah. Bandingkan hasil filter tanggal dan RT/RW.

**Diterima bila:** Draf tidak terhitung, pengiriman ulang tidak dihitung dua kali, dan filter RT/RW hanya mengubah bagian pengaduan.

- Branch: `test/uc09-monitoring` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-09)
- Controller: `MonitoringController` → `index, report`
- Uji: `php vendor/bin/phpunit --filter MonitoringTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/MonitoringController.php`](app/Http/Controllers/MonitoringController.php)
  - [`resources/views/monitoring/index.blade.php`](resources/views/monitoring/index.blade.php)
  - [`resources/views/monitoring/summary.blade.php`](resources/views/monitoring/summary.blade.php)
  - [`resources/views/monitoring/counts.blade.php`](resources/views/monitoring/counts.blade.php)
  - [`routes/monitoring.php`](routes/monitoring.php)
  - [`app/Models/Application.php`](app/Models/Application.php)
  - [`app/Models/Complaint.php`](app/Models/Complaint.php)
  - [`tests/Feature/MonitoringTest.php`](tests/Feature/MonitoringTest.php)

## Anggota 4

Peninjau silang: **Anggota 1**.

### UC-10 · Rekapitulasi dan PDF

**Tugas:** Periksa nilai periode, kategori, wilayah dan status pada layar serta PDF untuk periode kosong dan berisi data.

**Diterima bila:** Angka PDF sama dengan layar, tidak ada identitas pemohon, dan pengguna non-Lurah tidak dapat mengunduh rekap.

- Branch: `test/uc10-rekap` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-10)
- Controller: `MonitoringController` → `index, pdf, report`
- Uji: `php vendor/bin/phpunit --filter MonitoringTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/MonitoringController.php`](app/Http/Controllers/MonitoringController.php)
  - [`resources/views/monitoring/index.blade.php`](resources/views/monitoring/index.blade.php)
  - [`resources/views/monitoring/pdf.blade.php`](resources/views/monitoring/pdf.blade.php)
  - [`resources/views/monitoring/summary.blade.php`](resources/views/monitoring/summary.blade.php)
  - [`routes/monitoring.php`](routes/monitoring.php)
  - [`public/css/monitoring.css`](public/css/monitoring.css)
  - [`tests/Feature/MonitoringTest.php`](tests/Feature/MonitoringTest.php)

### UC-11 · Akun dan hak akses

**Tugas:** Uji kesetaraan akses seluruh Petugas aktif, verifikasi pendaftaran dan perlindungan Petugas aktif terakhir pada data lokal terisolasi.

**Diterima bila:** Warga dan Lurah tidak dapat mengelola akun. Penonaktifan tidak menghapus riwayat dan Petugas aktif terakhir tidak dapat dinonaktifkan atau diganti perannya.

- Branch: `test/uc11-akun` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-11)
- Controller: `ManagementController` → `accounts, reviewRegistration, approveRegistration, accountForm, saveAccount, accountStatus, writeAccount`
- Uji: `php vendor/bin/phpunit --filter ManagementTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ManagementController.php`](app/Http/Controllers/ManagementController.php)
  - [`resources/views/management/accounts.blade.php`](resources/views/management/accounts.blade.php)
  - [`resources/views/management/account-form.blade.php`](resources/views/management/account-form.blade.php)
  - [`resources/views/management/status.blade.php`](resources/views/management/status.blade.php)
  - [`routes/management.php`](routes/management.php)
  - [`app/Http/Middleware/PortalRole.php`](app/Http/Middleware/PortalRole.php)
  - [`app/Models/User.php`](app/Models/User.php)
  - [`tests/Feature/ManagementTest.php`](tests/Feature/ManagementTest.php)

### UC-12 · Layanan dan kategori

**Tugas:** Bandingkan pengajuan sebelum dan sesudah perubahan syarat dan kewenangan. Cek kategori nonaktif dan perubahan konfigurasi tanpa perubahan substansi.

**Diterima bila:** Pengajuan lama tetap memakai snapshot lama; pengajuan baru memakai versi terbaru; kategori nonaktif tidak dapat dipilih untuk tiket baru.

- Branch: `test/uc12-konfigurasi` · [Cari Issue](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues?q=is%3Aissue+UC-12)
- Controller: `ManagementController` → `services, serviceForm, saveService, serviceData, categories, saveCategory`
- Uji: `php vendor/bin/phpunit --filter ManagementTest`
- Jalur yang dipelajari dan diubah **bila diperlukan**:
  - [`app/Http/Controllers/ManagementController.php`](app/Http/Controllers/ManagementController.php)
  - [`resources/views/management/services.blade.php`](resources/views/management/services.blade.php)
  - [`resources/views/management/service-form.blade.php`](resources/views/management/service-form.blade.php)
  - [`resources/views/management/service-row.blade.php`](resources/views/management/service-row.blade.php)
  - [`resources/views/management/categories.blade.php`](resources/views/management/categories.blade.php)
  - [`routes/management.php`](routes/management.php)
  - [`app/Models/ComplaintCategory.php`](app/Models/ComplaintCategory.php)
  - [`app/Models/Service.php`](app/Models/Service.php)
  - [`database/seeders/DatabaseSeeder.php`](database/seeders/DatabaseSeeder.php)
  - [`tests/Feature/ManagementTest.php`](tests/Feature/ManagementTest.php)

## Berkas bersama

| File | Cara koordinasi |
|---|---|
| `app/Http/Controllers/ApplicationController.php` | Anggota 1 menangani unggah/draf dan riwayat, Anggota 2 menangani `act`, `queue`, `review`, `decide`. Tinjau `show`, `index`, `download` bersama. |
| `app/Services/Workflow.php` | Anggota 1: `submit`. Anggota 2: `act`, `decide`. Saat mengubah helper transaksi, cek kedua jalur. |
| `app/Http/Controllers/ComplaintController.php` | Anggota 2: `create` dan `store`. Anggota 3: `index`, `show`, `download`, `update`. Sepakati perubahan pada penyimpanan bukti dan riwayat. |
| `app/Http/Controllers/MonitoringController.php` | Anggota 3: monitoring. Anggota 4: `pdf` dan rekap. `report` dan filter digunakan bersama. |
| `app/Http/Controllers/PortalController.php` | `track` lintas UC-03 dan UC-07; `inbox`, `read`, `readAll` harus tetap membatasi pemilik. |
| `resources/views/layout.blade.php`, `public/css/portal.css`, `public/portal.js` | Koordinasi di Issue. Pakai CSS modul di `public/css/` bila perubahan hanya untuk satu modul. |
| `routes/web.php`, `app/Services/Inbox.php`, `database/migrations/`, `database/seeders/`, `composer.lock`, `.github/` | Tinjau bersama koordinator. Tambahkan migrasi baru untuk perubahan skema, jangan timpa riwayat. |

**Selesai** berarti PR sudah ditinjau, hasil tes dicatat, perubahan digabung, dan Issue ditutup. Jika tidak ada bug, laporkan hasil pemeriksaan beserta bukti atau tambahkan tes yang relevan, bukan perubahan kosmetik kosong. Jangan mengeklaim verifikasi SOP/UAT bila belum dilakukan.
