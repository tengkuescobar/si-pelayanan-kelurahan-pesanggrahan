<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="referrer" content="same-origin"><meta name="robots" content="noindex,nofollow"><title>@yield('title','Layanan warga') · Kelurahan Pesanggrahan</title>
<link rel="icon" href="/images/logo.webp"><link rel="preload" href="/fonts/jakarta.woff2" as="font" type="font/woff2" crossorigin>
@foreach(['portal','applications','complaints','monitoring','management'] as $sheet)
@if(is_file(public_path('css/'.$sheet.'.css')))<link rel="stylesheet" href="/css/{{$sheet}}.css?v={{filemtime(public_path('css/'.$sheet.'.css'))}}">@endif
@endforeach
@stack('styles')<script src="/portal.js" defer></script></head>
@php
$viewer=auth()->user();$roleName=$viewer?->role;
$publicPage=!$viewer||request()->is('/','layanan','layanan/*','panduan','lacak','pengaduan','masuk','daftar','warga/pengajuan/*/ubah');
$desk=match($roleName){'warga'=>'/warga/pengajuan','petugas'=>'/petugas/pengajuan',default=>'/profil'};
$top=['/'=>['Beranda','home'],'/layanan'=>['Layanan Administrasi','file'],'/pengaduan'=>['Pengaduan Warga','msg'],'/panduan'=>['Panduan Layanan','book'],'/lacak'=>['Lacak Status','search']];
$side=match($roleName){'warga'=>['/warga/pengajuan'=>['Pengajuan saya','file'],'/warga/pengaduan'=>['Pengaduan saya','msg']], 'petugas'=>['/petugas/pengajuan'=>['Antrean pelayanan','folder'],'/petugas/pengesahan'=>['Pengesahan','check'],'/petugas/pengaduan'=>['Pengaduan warga','msg'],'/monitoring'=>['Monitoring','chart']], 'lurah'=>['/profil'=>['Ruang Lurah','home'],'/lurah/pengesahan'=>['Pengesahan','check'],'/monitoring'=>['Monitoring','chart'],'/rekap'=>['Rekapitulasi','box']],default=>[]};
if($roleName==='petugas' && $viewer->can_manage)$side+=['/kelola/akun'=>['Kelola akun','users'],'/kelola/layanan'=>['Jenis layanan','file'],'/kelola/kategori'=>['Kategori pengaduan','box']];
$navItems=$publicPage?$top:$side;
@endphp
<body class="{{$publicPage?'public':'workspace'}}"><a class="skip" href="#utama">Ke isi halaman</a>
<div class="shell">
<header class="mast"><div class="mast-inner">
<a href="/" class="brand"><img src="/images/logo.webp" width="46" height="46" alt=""><span>Kelurahan<strong>Pesanggrahan</strong>@unless($publicPage)<small>Kembali ke beranda</small>@endunless</span></a>
<button class="mobile-menu" id="toggle-nav" aria-label="Menu navigasi" aria-controls="nav" aria-expanded="false"><x-icon name="menu"/></button>
<nav id="nav" class="menu" aria-label="Navigasi utama">@foreach($navItems as $url=>[$label,$symbol])
<a href="{{$url}}" @if(request()->getPathInfo()===$url || ($url!=='/' && str_starts_with(request()->getPathInfo(),$url.'/'))) aria-current="page" @endif>@unless($publicPage)<x-icon :name="$symbol"/>@endunless{{$label}}</a>
@endforeach
@unless($publicPage)<a class="bottom-link" href="/profil"><x-icon name="user"/>Profil saya</a>@endunless
</nav>
@unless($publicPage)<div class="bar-title">Kelurahan Pesanggrahan <span> / {{ucfirst($roleName)}}</span></div>@endunless
<div class="account">
@guest<a class="enter" href="/masuk">Masuk</a><a class="btn btn-primary register" href="/daftar">Daftar<span class="desktop-only"> Akun</span></a>@else
@php($unread=DB::table('notices')->where('user_id',$viewer->id)->whereNull('read_at')->count())
<a class="bell" href="/notifikasi" aria-label="Notifikasi: {{$unread}} belum dibaca"><x-icon name="bell" size="23"/>@if($unread)<span>{{$unread}}</span>@endif</a>
<details class="account-menu"><summary aria-label="Menu akun {{$viewer->name}}"><span class="avatar">{{mb_strtoupper(mb_substr($viewer->name,0,1))}}</span><span class="who">{{ucfirst($roleName)}}</span><span aria-hidden="true">⌄</span></summary>
<div class="popover"><strong>{{$viewer->name}}</strong><small>{{$viewer->email}}</small>
<a href="/profil">Profil saya</a>@if($publicPage)@foreach($side as $path=>[$name,$mark])@if($path!='/profil')<a href="{{$path}}">{{$name}}</a>@endif @endforeach @else<a href="/">Beranda</a>@endif
<form method="post" action="/keluar">@csrf<button>Keluar</button></form></div></details>
@endguest
</div></div></header>
<main id="utama" class="{{ request()->is('/')?'home-main':(request()->is('daftar','masuk')?'auth-main':'canvas') }}">
@if(session('success'))<div role="status" class="alert positive">{{session('success')}}</div>@endif
@if(session('error'))<div role="alert" class="alert negative">{{session('error')}}</div>@endif
@if($errors->any())<div role="alert" class="alert negative"><strong>Periksa kembali isian Anda</strong><ul>@foreach($errors->all() as $error)<li>{{$error}}</li>@endforeach</ul></div>@endif
@yield('content')</main>
@if($publicPage)<footer class="foot"><div class="wrap"><div><strong>Kelurahan Pesanggrahan</strong><small>Jakarta Selatan · Prototipe Capstone, bukan kanal resmi. Gunakan data uji.</small></div><a href="/panduan">Panduan layanan</a><a href="/lacak">Lacak status</a></div></footer>@endif
</div>@stack('scripts')</body></html>
