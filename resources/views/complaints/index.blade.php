@extends('layout')
@section('title', $staff ? 'Pengaduan warga' : 'Pengaduan saya')
@section('content')
@php($base = $staff ? '/petugas/pengaduan' : '/warga/pengaduan')
<header class="page-head">
    <div>
        <h1>{{ $staff ? 'Pengaduan warga' : 'Pengaduan saya' }}</h1>
        <p class="muted">{{ $staff ? 'Periksa laporan baru dan pantau pengaduan yang Anda tangani.' : 'Lihat status dan riwayat penanganan laporan Anda.' }}</p>
    </div>
    @unless($staff)<a class="btn btn-primary" href="/pengaduan">Buat pengaduan baru</a>@endunless
</header>
<div class="card stack adu-list">
    <form class="toolbar" method="get" action="{{ $base }}">
        <div class="field">
            <label for="status">Status pengaduan</label>
            <select name="status" id="status">
                <option value="">Semua status</option>
                @foreach(\App\Models\Complaint::LABELS as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-secondary">Terapkan</button>
        <a href="{{ $base }}">{{ $status ? 'Hapus filter' : 'Muat ulang' }}</a>
        <span class="muted adu-total">{{ $tickets->total() }} pengaduan</span>
    </form>
    @forelse($tickets as $item)
        <article class="adu-row">
            <div>
                <span class="adu-ref">{{ $item->reference }}</span>
                <h2>{{ $item->title }}</h2>
                <p class="muted">{{ $item->category->name }} · {{ $item->location }} · RT {{ $item->rt }} / RW {{ $item->rw }}</p>
                @if($item->due_at && !$item->completed_at)
                    <p class="{{ $item->due_at->isPast() ? 'adu-late' : 'muted' }}">{{ $item->due_at->isPast() ? 'Lewat tenggat' : 'Tenggat' }}: {{ $item->due_at->format('d/m/Y H:i') }} WIB</p>
                @endif
            </div>
            <div class="adu-meta">
                <span class="badge adu-{{ $item->status }}">{{ $item::LABELS[$item->status] }}</span>
                <time class="muted" datetime="{{ $item->created_at->toAtomString() }}">{{ $item->created_at->format('d/m/Y H:i') }} WIB</time>
                <a class="btn btn-secondary" href="{{ $base }}/{{ $item->id }}" aria-label="Buka {{ $item->reference }}">{{ $staff && !$item->completed_at ? 'Periksa' : 'Buka detail' }}</a>
            </div>
        </article>
    @empty
        <p class="empty">{{ $status ? 'Tidak ada pengaduan dengan status ini.' : 'Belum ada pengaduan.' }}</p>
    @endforelse
    {{ $tickets->links() }}
</div>
@endsection