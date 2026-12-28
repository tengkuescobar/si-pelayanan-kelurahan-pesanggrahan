# Dua proses dan pemetaan ruang lingkup

Sumber: Laporan Capstone_Kelompok8 (1).pdf, versi folder Casptone Laporan, halaman cetak 34, 43–52, 62–64, 78–79, 91 dan 113–114. Ini pemetaan rancangan baru. Versi laporan, diagram lama serta status Pass lama tidak diubah. Pengujian sistem yang dibangun ulang berdiri sendiri.

| Kode | Skenario utama pada portal | Batas atau alternatif penting |
|---|---|---|
| UC-01 | Katalog, pencarian, detail syarat dan panduan | Tanpa login. Layanan nonaktif tidak ditawarkan. |
| UC-02 | Warga mengisi draf, melengkapi berkas dan mengirim | Formulir mengikuti versi layanan. Ringkasan PDF bukan formulir resmi yang disahkan. |
| UC-03 | Warga melacak pengajuan, melihat jadwal dan memperbaiki berkas | Nomor publik hanya menunjukkan status minimal. Detail memerlukan akun pemilik. |
| UC-04 | Petugas memeriksa lalu menerima, meminta revisi atau menolak; mengatur kunjungan, memfinalisasi, mencatat penyerahan | Catatan wajib untuk penolakan/revisi. Selesai tidak otomatis berarti sudah diterima. |
| UC-05 | Petugas atau Lurah memeriksa PDF sesuai kewenangan versi layanan | Satu keputusan per versi; tidak berurutan. Pengembalian internal bukan revisi oleh warga. Bukan TTE. |
| UC-06 | Pengaduan langsung berisi lokasi, RT/RW, kategori dan uraian | Lampiran opsional, penerbitan tiket. Bukan pengiriman otomatis ke CRM. |
| UC-07 | Warga memantau pengaduan dan tindak lanjut | Tidak ada klaim pelaksanaan fitur opsional survei kepuasan atau keberatan. |
| UC-08 | Petugas menangani tiket atau memberi alasan duplikat/di luar kewenangan | Prioritas, penanggung jawab, tenggat dan bukti sesuai alur penanganan. |
| UC-09 | Monitoring transaksi berdasarkan data tersimpan | Petugas dan Lurah. Bukan dashboard gabungan resmi Pemprov. |
| UC-10 | Rekapitulasi dan unduhan hasil | Lurah. Gunakan angka aktual dari basis data portal. |
| UC-11 | Pengelolaan akun dan hak akses | Semua Petugas aktif. Tidak ada role Admin. Pengunjung adalah status belum login. |
| UC-12 | Layanan, persyaratan, kewenangan dan kategori pengaduan | Semua Petugas aktif. Pengajuan lama mempertahankan salinan aturan layanan ketika dibuat. |

## Hal yang perlu divalidasi sebelum UAT

- Format registrasi ahli waris dari kelurahan, kehadiran saksi, kebutuhan bukti, dan urutan pemeriksaan berkas asli. Jangan tetapkan foto nisan sebagai syarat baku tanpa SOP.
- Keperluan PM1 yang selesai di kelurahan dan cabang yang harus dirujuk ke kecamatan. Kewenangan pengesahan administratif bukan hak menerbitkan surat resmi.
- Rute pendampingan dan bentuk hasil Dukcapil atau PTSP; jangan menyalin seluruh berkas ke dua aplikasi hanya demi demonstrasi.
- Wilayah RT/RW, jam pelayanan, petugas bertanggung jawab, penanganan laporan sensitif dan SOP penerusan ke kanal resmi.
- Validasi kelembagaan terpisah dari uji fungsional. Untuk menilai manfaat, ukur kunjungan ulang, kelengkapan awal, waktu tunggu dan lama tindak lanjut terhadap kondisi awal yang sebanding.
