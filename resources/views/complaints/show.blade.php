@extends('layout')
@section('title', 'Detail pengaduan')
@section('content')
@php($base = $staff ? '/petugas/pengaduan' : '/warga/pengaduan')
<header class="page-head">
    <div><h1>Detail pengaduan</h1><span class="adu-ref">{{ $ticket->reference }}</span></div>
    <a class="btn btn-secondary" href="{{ $base }}">Kembali ke daftar pengaduan</a>
</header>
<div class="stack adu-detail">
    <article class="card stack adu-report">
        <div class="adu-title">
            <h2>{{ $ticket->title }}</h2>
            <span class="badge adu-{{ $ticket->status }}">{{ $ticket::LABELS[$ticket->status] }}</span>
        </div>
        <dl class="grid grid-2">
            <div><dt>Kategori</dt><dd>{{ $ticket->category->name }}</dd></div>
            <div><dt>Lokasi kejadian</dt><dd>{{ $ticket->location }} · RT {{ $ticket->rt }} / RW {{ $ticket->rw }}</dd></div>
            @if($ticket->priority)
                <div><dt>Prioritas</dt><dd>{{ $ticket::PRIORITIES[$ticket->priority] }}</dd></div>
                <div><dt>Tenggat</dt><dd>{{ $ticket->due_at->format('d/m/Y H:i') }} WIB</dd></div>
                @if($staff)
                    <div><dt>Penanggung jawab</dt><dd>{{ $ticket->assignee->name }}</dd></div>
                @endif
            @endif
            @if($ticket->completed_at)
                <div><dt>Ditutup pada</dt><dd>{{ $ticket->completed_at->format('d/m/Y H:i') }} WIB</dd></div>
            @endif
        </dl>
        <div><h3>Uraian laporan</h3><p class="adu-text">{{ $ticket->description }}</p></div>
        @if($actions)<a href="#adu-action">Ke tindakan petugas</a>@endif
    </article>
    <section class="card stack">
        <h2>Riwayat tindak lanjut</h2>
        <ol class="timeline">
            @foreach($ticket->events as $event)
                <li>
                    <strong>{{ $ticket::LABELS[$event->status] }}</strong>
                    <p class="muted">{{ $event->created_at->format('d/m/Y H:i') }} WIB · {{ $staff ? $event->actor_name : ($event->status === 'submitted' ? 'Anda' : 'Petugas kelurahan') }}</p>
                    <p class="adu-text">{{ $event->note }}</p>
                    @if($staff && $event->internal_note)
                        <p class="adu-text adu-internal"><strong>Internal:</strong> {{ $event->internal_note }}</p>
                    @endif
                    @if($event->file_path)
                        <a class="adu-download" href="{{ $base }}/{{ $ticket->id }}/bukti/{{ $event->id }}">Unduh bukti {{ $event->status === 'submitted' ? 'laporan' : 'penanganan' }} ({{ strtoupper(pathinfo($event->file_path, PATHINFO_EXTENSION)) }})</a>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
    @if($staff && $actions)
        @include('complaints.actions')
    @endif
</div>
@endsection