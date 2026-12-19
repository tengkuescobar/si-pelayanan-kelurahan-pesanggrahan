@extends('layout')
@section('title','Beranda')
@section('content')
<section class="intro"><div class="wrap hero-layout"><div class="lead-copy"><div class="place"><x-icon name="pin" size="17"/> Kelurahan Pesanggrahan, Jakarta Selatan</div>
<h1>Layanan warga,<br>lebih mudah</h1>
<p>Urus dokumen, sampaikan pengaduan, dan pantau perkembangan layanan tanpa harus bolak-balik ke kelurahan.</p>
<div class="actions"><a class="btn btn-primary" href="/layanan">Ajukan Layanan <x-icon name="arrow" size="18"/></a><a class="btn btn-secondary" href="/pengaduan"><x-icon name="msg" size="18"/> Buat Pengaduan</a></div>
<div class="quick"><a href="/layanan"><x-icon name="check"/>Persyaratan</a><a href="/panduan#formulir"><x-icon name="file"/>Formulir</a><a href="/lacak"><x-icon name="search"/>Pelacakan</a></div></div>
<figure class="office"><img src="/images/kantor.webp" alt="Kantor Kelurahan Pesanggrahan, Jakarta Selatan" fetchpriority="high"><figcaption><div><x-icon name="pin"/><span><strong>Kantor Kelurahan Pesanggrahan</strong><small>Jakarta Selatan</small></span></div><a href="/panduan#kunjungan" title="Panduan kunjungan"><x-icon name="clock"/> Kunjungan</a></figcaption></figure></div></section>
<section class="wrap choices"><div class="page-head"><div><h2>Apa yang ingin Anda urus?</h2><p class="muted">Pilih layanan untuk melihat persyaratan dan cara pengajuan.</p></div><a href="/layanan">Semua layanan →</a></div>
<div class="grid grid-3">@foreach($services->take(3) as $item)@include('portal.tile')@endforeach</div>
<div class="callout"><div><h2>Ada masalah di lingkungan Anda?</h2><p>Kirim laporan dengan lokasi RT/RW, lalu ikuti tindak lanjut petugas.</p></div><a class="btn btn-secondary" href="/pengaduan">Pengaduan warga <x-icon name="arrow"/></a></div></section>
@endsection