@extends('layout')
@section('title',$service->name)
@section('content')
<div class="stack"><a href="/layanan">← Katalog layanan</a><div><h1>{{$service->name}}</h1><p class="muted">{{$service->description}}</p></div>
<div class="split"><section class="card"><h2>Persyaratan berkas</h2><p class="muted">PDF, JPG, atau PNG, maksimal 2 MB per berkas. Gunakan data uji.</p>
@forelse($service->requirements as $req)<div class="list-row"><div><strong>{{$req['label']}}</strong><small>{{($req['required']??false)?'Wajib':'Opsional'}}</small></div>@if(in_array($req['template']??null,['f102.pdf','f103.pdf','f106.pdf'],true))<a class="btn btn-secondary" href="/templates/{{$req['template']}}" download>Unduh PDF</a>@endif</div>@empty<p>Tidak ada lampiran wajib.</p>@endforelse
</section><aside class="card stack"><h2>Proses pelayanan</h2><ol class="steps"><li>Isi data pemohon dan lengkapi persyaratan.</li><li>Petugas memeriksa dan memberi catatan bila diperlukan.</li>@if($service->approval_role)<li>Pejabat berwenang meninjau dokumen.</li>@endif<li>{{$service->physical?'Tunggu pemberitahuan saat hasil siap diambil.':'Lihat hasil pendampingan di akun Anda.'}}</li></ol>
@if(!auth()->check()||auth()->user()->role==='warga')<a class="btn btn-primary" href="/layanan/{{$service->id}}/ajukan">Ajukan layanan <x-icon name="arrow"/></a>@else<p>Pengajuan hanya tersedia untuk akun warga.</p>@endif
<small>Versi {{$service->version}} · Rancangan persyaratan. SOP belum final.</small></aside></div></div>
@endsection