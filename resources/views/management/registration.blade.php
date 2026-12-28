@extends('layout')
@section('title', 'Verifikasi pendaftaran warga')
@section('content')
<div class="stack">
    <a href="/kelola/akun">← Kelola akun</a>
    <h1>Verifikasi pendaftaran warga</h1>
    <form method="post" class="card stack" action="/kelola/akun/{{ $account->id }}/verifikasi">
        @csrf
        <dl class="info-grid">
            <div><dt>Nama lengkap</dt><dd>{{ $account->name }}</dd></div>
            <div><dt>NIK</dt><dd>{{ $account->nik }}</dd></div>
            <div><dt>Email</dt><dd>{{ $account->email }}</dd></div>
        </dl>
        <p>Cocokkan nama dan NIK dengan dokumen identitas warga. Jika masih ragu, pilih Kembali agar pendaftaran tetap menunggu.</p>
        <label class="check"><input type="checkbox" name="confirmed" value="1" required> Saya telah memeriksa nama dan NIK warga.</label>
        <div class="actions">
            <button class="btn btn-primary" type="submit">Setujui akun</button>
            <a class="btn btn-secondary" href="/kelola/akun">Kembali</a>
        </div>
    </form>
    <form method="post" class="card stack" action="{{ route('management.registration.reject', $account) }}">
        @csrf
        <h2>Tolak pendaftaran</h2>
        <p>Jika data tidak cocok, penolakan akan menghapus pendaftaran ini secara permanen. NIK dan email dapat digunakan untuk mendaftar kembali.</p>
        <label class="check"><input type="checkbox" name="confirm_rejection" value="1" required> Saya yakin ingin menolak dan menghapus pendaftaran ini.</label>
        <div class="actions">
            <button class="btn btn-secondary" type="submit">Tolak pendaftaran</button>
        </div>
    </form>
</div>
@endsection
