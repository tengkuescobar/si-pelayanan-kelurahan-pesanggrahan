@extends('layout')
@section('title','Notifikasi')
@section('content')
<div class="page-head"><h1>Notifikasi</h1>@if($notices->count())<form action="/notifikasi/baca-semua" method="post">@csrf<button class="btn btn-secondary">Tandai semua dibaca</button></form>@endif</div>
<div class="card">@forelse($notices as $item)<form method="post" action="/notifikasi/{{$item->id}}" class="list-row">@csrf<div><strong>{{$item->title}}</strong> @if(!$item->read_at)<span class="badge">Baru</span>@endif<p>{{$item->message}}</p><small>{{date('d/m/Y H:i',strtotime($item->created_at))}} WIB</small></div><button class="btn btn-secondary">Buka</button></form>@empty<div class="empty">Belum ada notifikasi. Perkembangan layanan akan muncul di sini.</div>@endforelse</div>{{$notices->links()}}
@endsection