<?php

namespace Database\Seeders;

use App\Models\ComplaintCategory;
use App\Models\Service;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Kebersihan dan sampah', 'Saluran air', 'Ketertiban lingkungan', 'Pohon dan ruang hijau', 'Aktivitas usaha', 'Fasilitas umum', 'Pelayanan kelurahan', 'Lainnya'] as $name) {
            ComplaintCategory::firstOrCreate(['name' => $name], ['active' => true]);
        }
        $field = fn ($key, $label, $type = 'text', $options = [], $required = true) => compact('key', 'label', 'type', 'options', 'required');
        $file = fn ($key, $label, $template = null, $required = true) => compact('key', 'label', 'required', 'template');
        $person = [$field('nama', 'Nama lengkap pemohon'), $field('nik', 'NIK pemohon', 'nik'), $field('alamat', 'Alamat pemohon', 'textarea')];
        $id = $file('ktp', 'KTP pemohon');
        $kk = $file('kk', 'Kartu Keluarga');
        $rt = $file('pengantar', 'Surat pengantar RT/RW');
        $add = function ($code, $name, $category, $description, $fields, $requirements, $approval_role = null, $physical = true, $requires_signature = false) {
            Service::firstOrCreate(['code' => $code], compact('name', 'category', 'description', 'fields', 'requirements', 'approval_role', 'physical', 'requires_signature') + ['version' => 1, 'active' => true]);
        };
        $add('waris', 'Registrasi Surat Pernyataan Ahli Waris', 'Administrasi Umum', 'Siapkan draf pernyataan dan jadwalkan pemeriksaan dokumen asli setelah berkas diverifikasi.', [...$person, $field('pewaris', 'Nama pewaris'), $field('wafat', 'Tanggal meninggal', 'date'), $field('ahli', 'Daftar ahli waris dan hubungan keluarga', 'textarea'), $field('saksi', 'Nama dua saksi', 'textarea')], [$rt, $file('identitas', 'Identitas dan KK ahli waris (gabungkan dalam satu PDF)'), $file('kematian', 'Bukti kematian pewaris'), $file('pernyataan', 'Pernyataan bertanda tangan ahli waris, saksi serta RT/RW'), $file('pendukung', 'Dokumen pendukung lain', null, false)], 'lurah', true, true);
        $add('pm1', 'Surat Keterangan Umum (PM1)', 'Administrasi Umum', 'Sampaikan keperluan surat keterangan yang dapat ditangani di tingkat kelurahan.', [...$person, $field('tujuan', 'Keperluan surat', 'textarea'), $field('instansi', 'Instansi tujuan')], [$id, $kk, $rt, $file('bukti', 'Surat pernyataan atau bukti pendukung')], 'lurah', true, true);
        $add('kk', 'Perubahan Data Kartu Keluarga', 'Kependudukan', 'Ajukan pemeriksaan awal perubahan data pendidikan atau pekerjaan sebelum proses Dukcapil.', [...$person, $field('nomor_kk', 'Nomor KK', 'nik'), $field('anggota', 'Nama anggota keluarga'), $field('elemen', 'Data yang diubah', 'select', ['Pendidikan', 'Pekerjaan']), $field('lama', 'Nilai semula'), $field('baru', 'Nilai yang benar')], [$kk, $file('form', 'Pernyataan perubahan elemen data (F-1.06)', 'f106.pdf'), $file('bukti', 'Bukti pendidikan atau pekerjaan'), $file('pendaftaran', 'Formulir F-1.02 bila diminta', 'f102.pdf', false)]);
        $add('pindah', 'Pindah Keluar', 'Kependudukan', 'Periksa kelengkapan data perpindahan dan anggota keluarga yang pindah bersama Anda.', [...$person, $field('tujuan', 'Alamat tujuan lengkap, termasuk kabupaten dan provinsi', 'textarea'), $field('alasan', 'Alasan pindah'), $field('anggota', 'Nama anggota keluarga yang pindah', 'textarea')], [$id, $kk, $file('form','Formulir perpindahan penduduk (F-1.03)','f103.pdf')]);
        $add('nib','Pendampingan Perizinan Usaha / NIB','Fasilitasi PTSP','Konsultasikan kebutuhan usaha dan alur pengajuan melalui OSS. Kelurahan tidak menerbitkan NIB.',[$field('nama','Nama pemohon'), $field('usaha','Nama dan jenis usaha'), $field('lokasi','Alamat lokasi usaha beserta RT/RW','textarea'), $field('nib','Status NIB','select',['Belum memiliki', 'Sudah memiliki']), $field('kebutuhan','Hal yang ingin dikonsultasikan','textarea')],[$file('lokasi','Foto lokasi usaha',null,false)],null,false,false);
    }
}
