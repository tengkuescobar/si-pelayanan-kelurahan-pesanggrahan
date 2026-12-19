@extends('layout')
@section('title','Profil saya')
@section('content')
<div class="page-head"><h1>{{auth()->user()->role==='lurah'?'Ruang Lurah':'Profil saya'}}</h1></div>
<div class="grid grid-2"><section class="card stack"><h2>{{auth()->user()->name}}</h2><div>{{auth()->user()->email}}<p class="muted">{{ucfirst(auth()->user()->role)}}{{auth()->user()->can_manage?' · Pengelola':''}}</p></div>
@if(auth()->user()->role==='lurah')<a href="/lurah/pengesahan">Periksa dokumen menunggu pengesahan →</a><a href="/monitoring">Monitoring pelayanan →</a><a href="/rekap">Rekapitulasi →</a>
@elseif(auth()->user()->role==='petugas')<a href="/petugas/pengajuan">Antrean pelayanan →</a><a href="/petugas/pengaduan">Pengaduan wilayah →</a>
@else<a href="/warga/pengajuan">Pengajuan saya →</a><a href="/warga/pengaduan">Pengaduan saya →</a>@endif
</section><form method="post" action="/profil" class="card stack">@csrf<h2>Kontak dan keamanan</h2><label>Nomor ponsel<input type="tel" name="phone" maxlength="16" value="{{old('phone',auth()->user()->phone)}}"></label><details><summary>Ubah kata sandi</summary><div class="stack"><label>Kata sandi saat ini<input name="current_password" type="password" autocomplete="current-password"></label><label>Kata sandi baru (minimal 12 karakter)<input name="password" minlength="12" type="password" autocomplete="new-password"></label><label>Ulangi kata sandi baru<input name="password_confirmation" type="password" autocomplete="new-password"></label></div></details><button class="btn btn-primary">Simpan perubahan</button></form></div>
@endsection