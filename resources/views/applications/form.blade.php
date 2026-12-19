@extends('layout')
@section('title','Ajukan layanan')
@section('content')
<div class="stack narrow-form"><a href="{{$a?'/pengajuan/'.$a->id:'/layanan/'.$cfg['id']}}">← Kembali ke detail</a>
<div><h1>{{$cfg['name']}}</h1><p class="muted">{{$cfg['category']}} · Versi {{$cfg['version']}} · Kolom bertanda * wajib saat dikirim.</p></div>
@if($a?->status==='revision')<div class="alert">Catatan petugas: {{$a->events()->where('status','revision')->whereNotNull('note')->latest('id')->value('note')}}</div>@endif
<div class="alert">Prototipe lokal. Gunakan data dan berkas uji, bukan dokumen penduduk asli.</div>
<form action="{{$a?'/warga/pengajuan/'.$a->id.'/ubah':'/layanan/'.$cfg['id'].'/ajukan'}}" method="post" enctype="multipart/form-data" class="stack">@csrf<input type="hidden" name="version" value="{{$cfg['version']}}"><input type="hidden" name="sequence" value="{{$a?->sequence}}">
<section class="card stack"><h2>Data permohonan</h2><div class="grid grid-2">
@foreach($cfg['fields'] as $f)
@php($key=$f['key'])
@php($value=old('data.'.$key,$a?->data[$key]??($key==='nama'?auth()->user()->name:'')))
<div class="field {{$f['type']==='textarea'?'full':''}}"><label for="isian-{{$key}}">{{$f['label']}}{{!empty($f['required'])?' *':''}}</label>
@if($f['type']==='select')<select id="isian-{{$key}}" name="data[{{$key}}]"><option value="">Pilih salah satu</option>@foreach($f['options'] as $op)<option @selected($value===$op)>{{$op}}</option>@endforeach</select>
@elseif($f['type']==='textarea')<textarea rows="3" id="isian-{{$key}}" name="data[{{$key}}]" maxlength="2000">{{is_string($value)?$value:''}}</textarea>
@else<input id="isian-{{$key}}" type="{{$f['type']==='nik'?'text':$f['type']}}" name="data[{{$key}}]" value="{{is_string($value)?$value:''}}" @if($f['type']==='nik') inputmode="numeric" maxlength="16" pattern="[0-9]{16}" placeholder="16 digit" @else maxlength="255" @endif>@endif
@error('data.'.$key)<small class="negative">{{$message}}</small>@enderror</div>@endforeach</div>
<p class="muted">Simpan draf untuk mencetak ringkasan PDF sebelum melengkapi berkas. Draf bukan surat resmi.</p></section>
<section class="card stack"><div><h2>Berkas persyaratan</h2><p class="muted">PDF, JPG, atau PNG • maksimal 2 MB per berkas. Dokumen yang sudah tersimpan tidak perlu diunggah ulang jika tidak berubah.</p></div>
@forelse($cfg['requirements'] as $req)
@php($slot=$req['key'])
<div class="file-row"><div><label for="berkas-{{$slot}}">{{$req['label']}}{{!empty($req['required'])?' *':' (opsional)'}}</label>
@if(in_array($req['template']??null,['f102.pdf','f103.pdf','f106.pdf']))<a href="/templates/{{$req['template']}}" download>Unduh formulir kosong</a>@endif
@if($oldFile=$current->get($slot))<small>Tersimpan: {{$oldFile->name}} · v{{$oldFile->version}}</small>@endif</div>
<input id="berkas-{{$slot}}" type="file" name="files[{{$slot}}]" accept=".pdf,.png,.jpg,.jpeg" data-limit="2097152"></div>
@empty<p>Tidak ada berkas yang perlu dilampirkan.</p>@endforelse</section>
<div class="actions"><button class="btn btn-secondary" name="intent" value="draft" formnovalidate>Simpan draf</button><button class="btn btn-primary" name="intent" value="submit">Kirim pengajuan <x-icon name="arrow"/></button></div></form></div>
@endsection