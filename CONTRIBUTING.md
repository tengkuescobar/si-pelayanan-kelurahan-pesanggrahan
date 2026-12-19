# Panduan kolaborasi Kelompok 8

[Instalasi](README.md#instalasi-baru) · [Matriks UC dan file](PEMBAGIAN-TUGAS.md) · [Issues](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/issues) · [Pull Requests](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/pulls) · [CI](https://github.com/tengkuescobar/si-pelayanan-kelurahan-pesanggrahan/actions)

## Satu Issue, satu branch, satu PR

1. Gunakan akun GitHub sendiri; terima undangan pemilik repo. Jangan berbagi kata sandi. Clone satu kali dengan petunjuk di README, lalu jalankan tes pada komputer masing-masing.
2. Pilih Issue sesuai PIC. Tulis komentar bahwa Anda mengambilnya, lalu tetapkan assignee bila memiliki akses. Sepakati dahulu bila controller, tampilan, atau migrasi juga disentuh anggota lain.
3. Gunakan `git status` untuk memeriksa perubahan lokal. Jika bersih, mulai dari `main` terbaru. Contoh UC-05:

```bash
git switch main
git pull --ff-only origin main
git switch -c test/uc05-pengesahan
```

4. Baca skenario dan uji lebih dahulu. Untuk perbaikan, buat tes yang gagal karena masalah yang dimaksud, perbaiki, lalu uji ulang. Gunakan identitas sintetis. Jangan lakukan pengujian terhadap data kelurahan atau sistem pemerintah.

```bash
php vendor/bin/phpunit --filter WorkflowTest
php vendor/bin/phpunit --do-not-cache-result
git diff --check
git status --short
```

5. Pilih perubahan aktual milik Anda. Contoh ini hanya jika file tes tersebut benar-benar diubah. Untuk file bersama, `git add -p` membantu memilih bagian yang tepat.

```bash
git add -p tests/Feature/WorkflowTest.php
git diff --cached --stat
git diff --cached
git commit -m "test(uc05): periksa keputusan setelah revisi dokumen"
git push -u origin HEAD
```

6. Buka Pull Request ke `main`. Isi tujuan, skenario, hasil, dampak lintas modul dan `Closes #N` menggunakan **nomor GitHub**, bukan asumsi nomor UC. Minta peninjau silang sesuai matriks. Editor kode bersama sebaiknya juga meninjau. Jangan setujui PR sendiri.
7. Jika ada masukan, perbaiki di branch yang sama. Tunggu pemeriksaan `PHPUnit` berhasil, pastikan tidak ada konflik, lalu reviewer atau koordinator dapat menggabungkan. Jangan gunakan push paksa. Bila perlindungan branch tidak didukung, langkah ini tetap aturan tim.

## Pelacakan

Tahapan kerja yang disarankan: **Backlog → Ready → In Progress → Review → Testing → Done**. Papan GitHub Projects menampilkan Issue yang sama; tidak perlu menggandakan tiket. Milestone menandai tahap Waterfall yang sedang diverifikasi, bukan tanggal rekaan. Laporan hasil pengujian yang sudah ada merupakan acuan, bukan bukti pengujian oleh masing-masing anggota.

## Keamanan dan kepemilikan

- Daftar PIC adalah pembagian tugas, bukan penulis historis atau pembatas izin direktori. Setelah anggota mempunyai akses tulis, koordinator dapat memperbarui `.github/CODEOWNERS`. File tersebut mengusulkan reviewer, bukan pengganti hak akses aplikasi.
- Jangan commit `.env`, `akses-lokal.txt`, database, dump, sesi, log, kunci, tangkapan layar berisi identitas, `vendor/` atau `node_modules/`. Gunakan `.env.example` tanpa nilai rahasia.
- Untuk perubahan aturan layanan, verifikasi bahwa pengajuan lama tidak ikut berubah. Perbedaan peran, nomor pengajuan, kondisi revisi, notifikasi dan serah terima adalah bagian dari review.
- Jika mendapat temuan sensitif, hubungi koordinator secara privat tanpa mengunggah bukti yang berisi data penduduk.
