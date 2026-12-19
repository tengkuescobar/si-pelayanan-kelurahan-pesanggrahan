@extends('layout')
@section('title', 'Pengaduan Warga')
@section('content')
<div class="adu-compose stack">
    <header class="adu-intro">
        <h1>Pengaduan Warga Kelurahan Pesanggrahan</h1>
        <p class="muted">Laporkan masalah lingkungan atau pelayanan publik di wilayah RT/RW Anda.</p>
    </header>
    @guest
        <section class="card stack">
            <h2>Kirim laporan sebagai warga</h2>
            <p>Masuk untuk mencantumkan lokasi, menjelaskan kejadian, dan melampirkan bukti bila tersedia. Anda akan menerima nomor tiket untuk memantau tindak lanjut.</p>
            <div class="actions">
                <a class="btn btn-primary" href="/masuk?lanjut=%2Fpengaduan">Masuk untuk melapor</a>
                <a class="btn btn-secondary" href="/daftar?lanjut=%2Fpengaduan">Daftar akun</a>
            </div>
        </section>
    @elseif(auth()->user()->role !== 'warga')
        <div class="card stack">
            <p>Hanya akun warga yang dapat mengirim pengaduan.</p>
            @if(auth()->user()->role === 'petugas')
                <a href="/petugas/pengaduan">Lihat pengaduan warga</a>
            @elseif(auth()->user()->role === 'lurah')
                <a href="/monitoring">Lihat monitoring</a>
            @endif
        </div>
    @elseif($categories->isEmpty())
        <p class="card empty">Belum ada kategori pengaduan aktif. Silakan hubungi petugas kelurahan.</p>
    @else
        <form class="card stack" method="post" action="/warga/pengaduan" enctype="multipart/form-data">
            @csrf
            <div>
                <h2>Formulir Penyampaian Pengaduan</h2>
                <p class="muted">Gunakan data uji. Jangan sertakan NIK, nomor telepon, atau identitas orang lain.</p>
            </div>
            <div class="field">
                <label for="title">Judul pengaduan</label>
                <input id="title" name="title" maxlength="150" required value="{{ old('title') }}" placeholder="Contoh: Lampu penerangan jalan padam">
            </div>
            <div class="grid grid-2">
                <div class="field">
                    <label for="complaint_category_id">Kategori pengaduan</label>
                    <select id="complaint_category_id" name="complaint_category_id" required>
                        <option value="">Pilih kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('complaint_category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="location">Lokasi kejadian</label>
                    <input id="location" name="location" maxlength="255" required value="{{ old('location') }}" placeholder="Nama jalan atau patokan terdekat">
                </div>
            </div>
            <div class="adu-region">
                @foreach(['rt' => '002', 'rw' => '003'] as $key => $example)
                    <div class="field">
                        <label for="{{ $key }}">{{ strtoupper($key) }}</label>
                        <input id="{{ $key }}" name="{{ $key }}" required inputmode="numeric" maxlength="3" pattern="(?!0+$)[0-9]{1,3}" title="Angka 1 sampai 999" value="{{ old($key) }}" placeholder="Contoh: {{ $example }}">
                    </div>
                @endforeach
            </div>
            <div class="field">
                <label for="description">Uraian laporan</label>
                <textarea id="description" name="description" required maxlength="5000" rows="5" placeholder="Jelaskan masalah, waktu kejadian, dan dampaknya.">{{ old('description') }}</textarea>
            </div>
            @include('complaints.evidence', ['label' => 'Bukti laporan'])
            <div class="actions adu-end">
                <a href="/warga/pengaduan">Pengaduan saya</a>
                <button type="submit" class="btn btn-primary">Kirim pengaduan sekarang</button>
            </div>
        </form>
    @endguest
    <p class="muted adu-guidance">Untuk dugaan pungli, gunakan kanal pengawasan resmi Inspektorat Provinsi DKI Jakarta. Jangan tulis rincian atau identitas pelapor di sini.</p>
</div>
@endsection