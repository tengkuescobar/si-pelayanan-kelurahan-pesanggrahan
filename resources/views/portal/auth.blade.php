@extends('layout')
@section('title',$register?'Daftar akun':'Masuk')
@section('content')
<div class="auth-wrap"><form class="auth-form stack" method="post" action="{{$register?'/daftar':'/masuk'}}">@csrf
<div><h1>{{$register?'Daftar akun warga':'Masuk'}}</h1><p class="muted">{{$register?'Masukkan NIK 16 digit. Akun dapat digunakan setelah petugas menyetujui pendaftaran.':'Masuk dengan email dan kata sandi Anda.'}}</p></div>
@if($register)<label>Nama lengkap<input name="name" autocomplete="name" value="{{old('name')}}" required maxlength="100"></label>
<label>NIK (Nomor Induk Kependudukan)
    <input name="nik" type="text" inputmode="numeric" pattern="[0-9]{16}" minlength="16" maxlength="16" autocomplete="off" placeholder="16 angka tanpa spasi" required>
</label>@endif
<label>Email<input type="email" name="email" value="{{old('email')}}" autocomplete="email" required></label>
<div><label for="pw">Kata sandi</label><div class="pw"><input id="pw" type="password" name="password" autocomplete="{{$register?'new-password':'current-password'}}" required @if($register) minlength="12" maxlength="72" @endif><button type="button" data-password="pw">Lihat</button></div>@if($register)<small>Minimal 12 karakter.</small>@endif</div>
@if($register)<label>Konfirmasi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" required></label>@endif
<button class="btn btn-primary">{{$register?'Daftar Akun':'Masuk'}}</button>
<div class="muted">{{$register?'Sudah punya akun?':'Belum punya akun?'}} <a href="{{$register?'/masuk':'/daftar'}}">{{$register?'Masuk':'Daftar akun warga'}}</a></div></form>
<aside class="auth-image"><h2>Satu portal untuk<br>pelayanan warga.</h2><p>Akses layanan kelurahan melalui akun Anda. Hak akses mengikuti peran yang diberikan oleh petugas.</p><div class="safety"><x-icon name="check" size="26"/><div><strong>Akses sesuai kewenangan</strong><small>Masuk dengan email dan kata sandi akun terdaftar.</small></div></div></aside></div>
@endsection
