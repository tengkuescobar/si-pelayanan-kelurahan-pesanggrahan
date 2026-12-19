@extends('layout')
@section('title','Detail pengajuan')
@section('content')
<div class="stack"><a href="/{{$staff?'petugas':'warga'}}/pengajuan">← Daftar pengajuan</a>
<div class="page-head"><div><h1>{{$a->snapshot['name']}}</h1><p class="muted">{{$a->reference}} · Layanan v{{$a->snapshot['version']}} · Revisi {{$a->revision}}</p></div><span class="badge {{$a->status}}">{{$a->label()}}</span></div>
@if($a->appointment?->isFuture() && !in_array($a->status,['completed','received','rejected']))<div class="alert"><strong>Jadwal kunjungan · {{$a->appointment->format('d/m/Y H:i')}} WIB</strong> — {{$a->visit_note}}</div>@endif
@if($a->result)<div class="alert positive"><strong>Hasil pelayanan:</strong> {{$a->result}} @if($a->status==='completed'&&$a->snapshot['physical']) Dokumen siap diambil. @endif</div>@endif
@if(!$staff && $a->editable())<div class="actions"><a class="btn btn-primary" href="/warga/pengajuan/{{$a->id}}/ubah">{{$a->status==='revision'?'Perbaiki pengajuan':'Lanjutkan draf'}}</a></div>@endif
<div class="split"><div class="stack"><section class="card"><h2>Data pemohon</h2><dl class="info-grid">@foreach($a->snapshot['fields'] as $field)<div><dt>{{$field['label']}}</dt><dd>{{$a->data[$field['key']]??'—'}}</dd></div>@endforeach</dl><a class="btn btn-secondary" href="/pengajuan/{{$a->id}}/draf">Unduh draf PDF</a></section>
<section class="card"><h2>Berkas dan versi</h2>
@forelse($a->files->filter(fn($f)=>$staff||$f->kind!=='approval') as $f)
<div class="list-row"><div><strong>{{$f->kind==='approval'?'Dokumen pengesahan':($f->kind==='result'?'Hasil akhir':(collect($a->snapshot['requirements'])->firstWhere('key',$f->slot)['label']??$f->slot))}}</strong><small>{{$f->name}} · v{{$f->version}} · {{$f->current?'Terkini':'Riwayat'}}</small></div><a href="/pengajuan/{{$a->id}}/berkas/{{$f->id}}" target="_blank" rel="noopener" class="btn btn-secondary">Buka</a></div>
@empty<p>Belum ada lampiran.</p>@endforelse</section>
@if($staff)@include('applications.actions')@endif</div>
<aside class="card"><h2>Riwayat pengajuan</h2><ol class="timeline">
@foreach($a->events as $e)<li><strong>{{$e->action}}</strong><small>{{$e->created_at->format('d/m/Y H:i')}} WIB @if($staff)· {{$e->actor_name}}@endif</small>@if($e->note && ($staff||!in_array($e->status,['returned','finalizing'])))<p>{{$e->note}}</p>@endif</li>@endforeach</ol></aside></div></div>
@endsection