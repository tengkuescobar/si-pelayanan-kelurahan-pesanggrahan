@extends('layout')
@section('title','Katalog layanan')
@section('content')
<div class="page-head"><div><h1>Layanan administrasi</h1><p class="muted">Temukan persyaratan sebelum mengajukan layanan.</p></div></div>
<form class="toolbar card" action="/layanan"><label class="grow">Cari layanan<input type="search" name="q" maxlength="100" value="{{$q}}" placeholder="Misalnya, ahli waris atau KK"></label><button class="btn btn-primary"><x-icon name="search" size="17"/> Cari</button>@if($q!=='')<a class="btn" href="/layanan">Reset</a>@endif</form>
<p class="muted">{{$services->count()}} layanan ditemukan</p><div class="grid grid-3">@forelse($services as $item)@include('portal.tile')@empty<p class="card empty">Belum ada layanan yang cocok. Coba kata lain atau <a href="/layanan">lihat semua layanan</a>.</p>@endforelse</div>
@endsection