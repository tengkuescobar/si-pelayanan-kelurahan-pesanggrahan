@extends('layout')
@section('title','Lacak status')
@section('content')
<div class="narrow stack"><div><h1>Lacak status</h1><p class="muted">Masukkan nomor pengajuan atau tiket pengaduan dari tanda terima Anda.</p></div>
<form class="card stack" action="/lacak"><div class="field"><label for="nomor">Nomor pengajuan atau tiket</label><input id="nomor" name="nomor" maxlength="90" autocomplete="off" value="{{ $number }}" required></div><div class="actions"><button class="btn btn-primary">Lacak status</button>@if($number)<a href="/lacak">Bersihkan</a>@endif</div></form>
@if($number)<section class="card" aria-live="polite">@if($status)<h2>{{ $kind }}</h2><p>{{ $number }}</p><span class="badge">{{ $status }}</span>@else<h2>Nomor tidak ditemukan</h2><p>Periksa kembali nomor Anda. Draf belum dapat dilacak.</p>@endif</section>@endif
<p>Untuk melihat catatan petugas dan detail pribadi, <a href="{{auth()->check()?'/profil':'/masuk'}}">buka akun Anda</a>.</p></div>
@endsection