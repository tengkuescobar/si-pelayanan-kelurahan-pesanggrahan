# Verifikasi teknis · Capstone 008

Lingkup: prototipe Laravel 13 di komputer lokal, SQLite. Hasil ini bukan UAT, SUS, atau pengujian resmi Pemprov.

## Hasil pengujian

Eksekusi ulang 2026-12-18: **37 tes lulus, 685 asersi**. Tidak ada kegagalan, galat, atau tes dilewati. PHP 8.3.37, PHPUnit 12.5.50. Database tes `:memory:`.

| Kelompok tes | Tes | Asersi |
|---|---:|---:|
| ApplicationStatesTest | 1 | 2 |
| CatalogTest | 1 | 24 |
| ExampleTest | 1 | 6 |
| LocalAccessTest | 2 | 10 |
| ManagementTest | 9 | 171 |
| MonitoringTest | 6 | 89 |
| PortalTest | 2 | 26 |
| RegionalComplaintTest | 7 | 191 |
| WorkflowTest | 8 | 166 |

Perintah: `php vendor/bin/phpunit --do-not-cache-result`. Daftar rute aplikasi: 52 entri di luar vendor. Validasi Composer lulus. Beranda, katalog, halaman pengaduan, dan pendaftaran merespons HTTP 200 saat dicek ulang. Pengunjung tanpa sesi diarahkan ke `/masuk` dari antrean Petugas atau pengesahan Lurah.

## Skenario Chromium yang telah dijalankan pada server QA terpisah

- Halaman publik diuji pada 1440, 768 dan 390 piksel. Pemeriksa katalog terakhir: 0 FAIL, 0 WARN.
- Registrasi dari layanan terpilih kembali ke formulir yang dipilih. Menu akun, logout, unduhan draf PDF dan akses PDF privat pengesah telah diuji.
- PM1: draf, unggah, revisi warga, kirim ulang, verifikasi, jadwal, proses, pengesahan internal Lurah, finalisasi Petugas, notifikasi kesiapan, serah terima.
- Pengaduan RT/RW tanpa lampiran warga, penugasan dan tenggat, catatan perkembangan, penyelesaian dengan bukti. Catatan internal tidak ditampilkan pada pemilik laporan. Status publik tidak menampilkan uraian.
- Akun dan kategori uji dibuat hanya di basis data QA. Saat layanan PM1 diubah ke versi baru, pengajuan lama mempertahankan versi serta kewenangan sebelumnya.
- Monitoring dan unduhan PDF rekap dengan filter RT/RW; isi laporan dibandingkan dengan skenario uji.

## Pemeriksaan tampilan

Rekonstruksi dari acuan layar 4.2: foto kantor, lambang, Plus Jakarta Sans, tombol biru keabu-abuan, navigasi publik dan sidebar per peran. Pertahankan orientasi visual, bukan salinan piksel atau penggunaan ulang kode React. Gaya kerja editorial-greeting (seed 168430683) tunduk pada acuan portal. Yang diperbaiki: layar login memakai foto penuh, jadwal masa depan tidak muncul sebagai jadwal aktif setelah layanan selesai, tombol antrean mobile terlihat tanpa menggulir mendatar. PDF tersedia lewat tautan privat bila browser tidak mendukung pratinjau. Verifikasi desktop dan ponsel dilakukan dengan tangkapan layar, bukan penilaian pengguna.

## Batas

Catatan waktu respons, penetapan wilayah, persyaratan, dan kewenangan masih perlu disahkan oleh pemilik proses. Gunakan data uji. Tidak ada migrasi Supabase atau pengiriman ke instansi eksternal. Kredensial lokal dan data QA tidak termasuk paket.
