@extends('layout')
@section('title', 'Data layanan')
@section('content')
<div class="page-head mg-head">
    <div><h1>Data layanan</h1><p class="muted">Kelola katalog, versi formulir, dan persyaratan layanan.</p></div>
    <a class="btn btn-primary" href="/kelola/layanan/tambah">+ Tambah layanan</a>
</div>
<section class="card stack mg-list">
    <div class="mg-head"><h2>Daftar layanan</h2><span class="muted">{{ $services->total() }} layanan</span></div>
    @if($services->count())
    <div class="table-wrap"><table>
        <thead><tr><th>Layanan</th><th>Formulir</th><th>Pengesah</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        @foreach($services as $service)
            <tr>
                <td><strong>{{ $service->name }}</strong><small class="muted">{{ $service->category }} · {{ $service->code }}</small></td>
                <td>Versi {{ $service->version }}<small class="muted">{{ count($service->fields) }} isian · {{ count($service->requirements) }} persyaratan</small></td>
                <td>{{ $service->approval_role ? ucfirst($service->approval_role) : 'Tanpa pengesahan' }}</td>
                <td>@include('management.status', ['active' => $service->active])</td>
                <td class="mg-actions"><a class="btn btn-secondary" href="/kelola/layanan/{{ $service->id }}/ubah" aria-label="Ubah layanan {{ $service->name }}">Ubah</a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $services->links() }}
    @else
        <p class="empty">Belum ada layanan. Tambahkan layanan untuk menyusun katalog.</p>
    @endif
</section>
@endsection
