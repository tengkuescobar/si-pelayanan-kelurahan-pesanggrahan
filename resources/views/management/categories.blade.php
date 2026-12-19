@extends('layout')
@section('title', 'Kategori pengaduan')
@section('content')
<div class="page-head">
    <h1>Kategori pengaduan</h1>
    <p class="muted">Warga hanya bisa memilih kategori aktif saat mengirim pengaduan baru.</p>
</div>
<div class="stack">
    <form class="card stack mg-form" method="post" action="/kelola/kategori{{ $category->exists ? '/'.$category->id : '' }}">
        @csrf
        <h2>{{ $category->exists ? 'Ubah kategori' : 'Tambah kategori' }}</h2>
        <label class="field">Nama kategori
            <input name="name" value="{{ old('name', $category->name) }}" required maxlength="120" placeholder="Contoh: Penerangan jalan">
        </label>
        <div class="mg-head">
            <input type="hidden" name="active" value="0">
            <label class="mg-check"><input type="checkbox" name="active" value="1" @checked(old('active', $category->active ?? true))>Kategori aktif</label>
            <div class="actions">
                @if($category->exists)<a class="btn btn-secondary" href="/kelola/kategori">Batal</a>@endif
                <button type="submit" class="btn btn-primary">Simpan kategori</button>
            </div>
        </div>
    </form>
    <section class="card stack mg-list">
        <div class="mg-head"><h2>Daftar kategori</h2><span class="muted">{{ $categories->total() }} kategori</span></div>
        @if($categories->count())
        <div class="table-wrap"><table>
            <thead><tr><th>Nama kategori</th><th>Status</th><th>Tindakan</th></tr></thead>
            <tbody>
            @foreach($categories as $item)
                <tr>
                    <td><strong>{{ $item->name }}</strong></td>
                    <td>@include('management.status', ['active' => $item->active])</td>
                    <td class="mg-actions"><a class="btn btn-secondary" href="/kelola/kategori/{{ $item->id }}/ubah" aria-label="Ubah kategori {{ $item->name }}">Ubah</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $categories->links() }}
        @else
            <p class="empty">Belum ada kategori pengaduan.</p>
        @endif
    </section>
</div>
@endsection