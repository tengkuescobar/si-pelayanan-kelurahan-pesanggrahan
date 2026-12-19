@extends('layout')
@section('title','Pengesahan dokumen')
@section('content')
<div class="page-head"><div><h1>Pengesahan dokumen</h1><p class="muted">Antrean dan riwayat sesuai kewenangan {{ucfirst(auth()->user()->role)}}.</p></div></div>
<div class="card stack"><form class="toolbar"><label>Keputusan<select name="status">@foreach(\App\Models\Decision::LABELS+['all'=>'Semua status'] as $key=>$label)<option value="{{$key}}" @selected($status===$key)>{{$label}}</option>@endforeach</select></label><label class="grow">Nomor pengajuan<input type="search" name="q" value="{{$q}}" maxlength="80"></label><button class="btn btn-primary">Cari</button><a class="btn" href="{{url()->current()}}">Reset</a></form>
<div class="table-wrap"><table class="responsive-table"><thead><tr><th>Pengajuan</th><th>Pemohon</th><th>Versi</th><th>Keputusan</th><th>Tindakan</th></tr></thead><tbody>
@forelse($items as $d)<tr><td data-label="Pengajuan"><strong>{{$d->application->reference}}</strong><small>{{$d->application->snapshot['name']}}</small></td><td data-label="Pemohon">{{$d->application->applicant->name}}</td><td data-label="Versi">v{{$d->document->version}}</td><td data-label="Keputusan"><span class="badge {{$d->status}}">{{$d::LABELS[$d->status]}}</span></td><td data-label="Tindakan"><a class="btn btn-secondary" href="/pengesahan/{{$d->id}}">Periksa</a></td></tr>
@empty<tr><td colspan="5" class="empty">Belum ada dokumen untuk pilihan ini.</td></tr>@endforelse</tbody></table></div>{{$items->links()}}</div>
@endsection