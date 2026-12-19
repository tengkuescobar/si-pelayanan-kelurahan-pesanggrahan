# Proses bisnis Kelurahan Pesanggrahan

[Buka PDF empat halaman](Proses-Bisnis-Pesanggrahan.pdf) · A3 mendatar, satu diagram per halaman. Untuk mencetak di A4, pilih **Sesuaikan dengan halaman**. Gunakan SVG untuk mengubah teks, bentuk, dan panah; gunakan PNG untuk menyisipkan gambar ke dokumen.

| Halaman | Diagram | Sumber sunting | Gambar | Pembanding asli |
|---|---|---|---|---|
| 01 | As-Is · Pelayanan kependudukan di loket | [SVG](svg/01-as-is-pelayanan.svg) | [PNG](png/01-as-is-pelayanan.png) | [JPEG hlm. 43](acuan/01-loket.jpeg) |
| 02 | To-Be · Pelayanan administrasi melalui portal | [SVG](svg/02-to-be-pelayanan.svg) | [PNG](png/02-to-be-pelayanan.png) | — |
| 03 | As-Is · Pengaduan warga melalui JAKI/CRM | [SVG](svg/03-as-is-pengaduan.svg) | [PNG](png/03-as-is-pengaduan.png) | [JPEG hlm. 44](acuan/03-pengaduan.jpeg) |
| 04 | To-Be · Pengaduan langsung ke kelurahan | [SVG](svg/04-to-be-pengaduan.svg) | [PNG](png/04-to-be-pengaduan.png) | — |

**Cara membaca.** Mulai dari lingkaran hijau. Lajur menunjukkan penanggung jawab, kotak membulat menunjukkan kegiatan, dan belah ketupat berisi pertanyaan memisahkan pilihan **Ya** dan **Tidak**. Belah ketupat kosong menyatukan jalur alternatif. Pada As-Is, garis putus-putus menunjukkan pertukaran informasi atau berkas. Lingkaran merah menandai akhir suatu jalur, bukan selalu status *Selesai*. Ini diagram umum bergaya BPMN, bukan model eksekusi BPMN 2.0 atau SOP final.

## Dasar perbandingan

**As-Is.** Kedua diagram digambar ulang agar teks dan jalur balik mudah dibaca. Kegiatan penerimaan pesan ditulis sebagai kegiatan biasa. JPEG di `acuan/` adalah gambar pertama yang diekstrak langsung dari tiap halaman rujukan, tanpa pengodean ulang. Pembagian tanda tangan pada gambar loket mengikuti laporan, bukan penetapan kewenangan untuk semua jenis layanan. Wawancara menyebut kewenangan pejabat masih perlu diperjelas.[1]

**To-Be pelayanan.** Warga boleh mencetak draf bila diperlukan. Draf bukan dokumen resmi. Jadwal kunjungan melekat pada pengajuan yang sudah diverifikasi, bukan antrean terpisah. Pengesahan internal hanya diminta jika versi layanan mewajibkannya, kepada satu pihak: Petugas **atau** Lurah. Jika tanda tangan resmi diperlukan, Petugas mengonfirmasi hasilnya di luar aplikasi sebelum finalisasi. Persyaratan dan kewenangan per layanan masih perlu dikonfirmasi kepada kelurahan.[2][3]

Berbeda dari rumusan lama FR-04.5 dan UC-04, **Selesai** berarti pemrosesan sudah tuntas dan hasil siap. Hanya setelah penyerahan fisik nyata boleh dicatat **Diterima Warga**. Konsultasi cukup berakhir dengan catatan hasil. Petugas tidak menerbitkan dokumen Dukcapil atau NIB melalui portal ini.[1][2]

**To-Be pengaduan.** Warga melapor langsung lewat portal lokal, bukan melalui API JAKI/CRM. Foto atau berkas pendukung dari pelapor bersifat opsional. Hanya laporan valid dalam kewenangan kelurahan yang masuk penugasan. Tiket duplikat atau di luar kewenangan ditutup dengan alasan; untuk yang terakhir, warga juga menerima arahan. Penutupan tiket tersebut bukan penyelesaian masalah di lapangan.[2][3]

## Rujukan

- **[1]** `Laporan Capstone_Kelompok8 (1).pdf`, Bab IV, §4.1.1. Wawancara hlm. 41–42; As-Is pelayanan hlm. 43 (halaman fisik PDF 48, gambar pertama) dan pengaduan hlm. 44 (PDF 49, gambar pertama); persyaratan hlm. 48–51 dan uraian UC-04–08 hlm. 62–69. Nomor halaman tanpa keterangan PDF merujuk pada nomor tercetak.
- **[2]** `docs/superpowers/specs/2026-12-18-pesanggrahan-design.md`, Pendekatan dan bagian 1–2. Rancangan lokal ini menjadi acuan To-Be jika istilah atau tahapan pada laporan lama berbeda.
- **[3]** `docs/superpowers/plans/2026-12-18-portal.md`, fokus peninjauan dan tugas 2–3: siklus pengajuan, pengesahan, penyerahan, dan hasil verifikasi pengaduan.
