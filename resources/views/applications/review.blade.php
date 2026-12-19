@extends('layout')
@section('title','Keputusan pengesahan')
@section('content')
@php($path='/pengajuan/'.$a->id.'/berkas/'.$f->id)
<div class="stack"><a href="/{{auth()->user()->role}}/pengesahan">← Antrean pengesahan</a><div class="page-head"><div><h1>{{$a->snapshot['name']}}</h1><p>{{$a->reference}} · {{$a->applicant->name}}</p></div><span class="badge {{$d->status}}">{{$d::LABELS[$d->status]}}</span></div>
<div class="split"><section class="card stack"><h2>Dokumen v{{$f->version}}</h2><a href="{{$path}}" target="_blank" rel="noopener">Buka PDF privat · {{$f->name}} ↗</a><object aria-label="Pratinjau PDF" data="{{$path}}" type="application/pdf" class="preview"><p>Gunakan tautan di atas untuk membuka dokumen di pembaca PDF.</p></object><small>Jika pratinjau kosong, buka PDF privat di tab baru.</small></section>
<aside class="card stack"><h2>Keputusan pengesahan</h2><p>Persetujuan administratif internal, bukan tanda tangan elektronik resmi. Periksa isi dokumen sebelum mengambil keputusan.</p>
@if($d->status==='pending' && $f->current && $a->status==='awaiting_approval')<form class="stack" method="post" action="/pengesahan/{{$d->id}}">@csrf<input type="hidden" name="sequence" value="{{$a->sequence}}"><label>Catatan internal (wajib untuk pengembalian)<textarea name="note" rows="4" maxlength="2000">{{old('note')}}</textarea></label><button name="decision" value="approved" class="btn btn-primary">Setujui dokumen</button><button name="decision" value="returned" class="btn btn-secondary">Kembalikan ke petugas</button></form>
@else<div class="alert"><strong>{{$d::LABELS[$d->status]}}</strong><p>{{$d->actor_name}} · {{$d->decided_at?->format('d/m/Y H:i')}} WIB</p>{{$d->note}}</div>@endif
<p class="muted">Status pengajuan: {{$a->label()}}</p></aside></div></div>
@endsection