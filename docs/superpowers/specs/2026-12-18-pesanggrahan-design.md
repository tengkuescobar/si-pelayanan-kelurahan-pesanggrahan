# Capstone 008 — Kelurahan Pesanggrahan · rancangan lokal

Acuan: keputusan diskusi dan Laporan Capstone_Kelompok8 (1).pdf (Casptone Laporan), hlm. 34, 43–52, 62–64, 78–79, 91, 113–114. Dokumen ini memisahkan rancangan aplikasi baru dari naskah lama, tidak mengubah laporan. Untuk ruang lingkup, keputusan setelah pembahasan laporan mengungguli istilah yang belum konsisten di naskah. Bukan SOP final.

## Pendekatan
Dua proses umum, bukan BPMN baru per layanan. Mempertahankan akses Warga, Petugas, Lurah; Pengunjung adalah pengguna tanpa login. Antrean berupa penjadwalan kunjungan pada pengajuan, bukan sistem pemanggilan terpisah. Keputusan administratif internal masuk lingkup; tanda tangan resmi, sertifikasi, penerbitan izin, koneksi Dukcapil/CRM/OSS/JakEVO, dan migrasi cloud tidak. Tidak menganggap waktu pelayanan lebih singkat tanpa pengukuran.

Source lama di lokasi acuan tidak lengkap. Daripada bergantung pada prototipe dengan transaksi simulasi, buat proyek Laravel 13 baru, Blade dengan CSS dan JS lokal, SQLite terpisah, berkas privat. Gunakan kembali tampilan dari screenshot Bab 4.2, gambar kantor, lambang dan formulir kosong yang tersedia. Tidak mengubah aplikasi lama. Instalasi hanya untuk pengujian lokal; data sintetis, tidak untuk data penduduk nyata.

## 1. Pelayanan administrasi (UC-01–05)
As-Is: warga mencari informasi, menyiapkan formulir dan tanda tangan fisik, menyerahkan berkas melalui loket; kekurangan dikembalikan; petugas memproses sesuai kewenangan lalu menyerahkan hasil. Jalur ini menggambarkan layanan loket, bukan seluruh layanan Jakarta.

To-Be: katalog publik → pilih layanan → masuk/daftar → isi draf, cetak draf bila relevan, lengkapi berkas → kirim → nomor referensi dan riwayat → Petugas memeriksa → tolak beralasan, minta perbaikan warga, atau verifikasi. Setelah verifikasi, bila diperlukan Petugas menjadwalkan kunjungan dan memeriksa berkas asli. Petugas memproses atau mencatat hasil pendampingan eksternal. Hanya bila diwajibkan oleh konfigurasi versi layanan, Petugas mengajukan PDF privat kepada **satu** pengesah (Petugas atau Lurah). Kembalikan ke Petugas dengan catatan, revisi dan ajukan ulang versi baru, atau setujui secara administratif. Catat pelaku, waktu, versi dan keputusan. Bukan TTE. Tanda tangan fisik atau resmi dilakukan di luar aplikasi dan dikonfirmasi sebelum finalisasi jika diwajibkan. Selesai = pemrosesan tuntas dan hasil siap. Diterima Warga = serah terima fisik nyata setelah Selesai, bukan otomatis. Untuk konsultasi nonfisik cukup catat hasil dan selesaikan. Pemberitahuan kesiapan hanya pada Selesai.

| Layanan awal | Fokus | Keputusan internal usulan | Hasil |
|---|---|---|---|
| Registrasi Surat Pernyataan Ahli Waris | Draf, berkas pendukung, tanda tangan fisik, registrasi | Lurah | Fisik |
| Surat Keterangan Umum (PM1) | Tujuan, pemeriksaan dan dokumen sesuai kewenangan lokal | Lurah, hanya contoh jalur kelurahan | Fisik |
| Perubahan Data KK | Pendidikan atau pekerjaan, bukti, hasil proses Dukcapil | Tidak untuk penerbitan KK | Hasil loket |
| Pindah Keluar | Daerah tujuan, anggota pindah, catatan hasil Dukcapil | Tidak untuk penerbitan | Hasil loket |
| Pendampingan Perizinan Usaha/NIB | Jenis usaha, lokasi, kebutuhan konsultasi dan hasil pendampingan | Bukan penerbit NIB | Konsultasi |

Seluruh contoh persyaratan dan kewenangan perlu disahkan kelurahan sebelum operasional. Versi yang sudah digunakan pengajuan tidak berubah saat katalog diedit. Formulir draf tidak sah atau resmi.

## 2. Pengaduan wilayah (UC-06–08)
As-Is: pengaduan resmi ditangani lewat kanal pemerintah sesuai kewenangan. To-Be: akun warga → laporan lokasi RT/RW, kategori dan uraian, bukti opsional → tiket → verifikasi (valid, duplikat, luar kewenangan dengan arahan) → prioritas, penugasan, tenggat → perkembangan dan bukti → hasil. Riwayat privat untuk pemilik dan Petugas terkait; tidak mempublikasikan identitas. Jangan menjadikan dugaan pungli sebagai laporan terbuka; sediakan arahan kanal pengawasan resmi.

## Fungsi pendukung (UC-09–12)
Monitoring Petugas/Lurah berdasarkan data sebenarnya dan periode, rekap dan ekspor Lurah; Petugas dengan izin pengelolaan dapat mengurus akun, layanan dan kategori. Profil, notifikasi, keluar, pelacakan publik dengan referensi acak dan status minimal. Tidak ada Admin keempat. Jaga pemisahan peran, pemilik, riwayat, status dan berkas. Uji otomatis pada SQLite memori dan uji browser terpisah dari database lokal yang diserahkan.
