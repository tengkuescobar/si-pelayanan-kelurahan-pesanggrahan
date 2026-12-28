@extends('layout')
@section('title', 'Akun')
@section('content')
<div class="page-head mg-head">
    <div><h1>Akun</h1><p class="muted">Kelola akun dan akses ke Portal Kelurahan Pesanggrahan.</p></div>
    <a class="btn btn-primary" href="/kelola/akun/tambah">+ Tambah pengguna</a>
</div>
<section class="card stack mg-list">
    <div class="mg-head">
        <div><h2>Daftar pengguna</h2><span class="muted">{{ $accounts->total() }} akun {{ $q === '' ? 'terdaftar' : 'ditemukan' }}</span></div>
        <form class="mg-search" action="/kelola/akun" method="get" role="search">
            <label class="field">Nama atau email
                <input type="search" name="q" value="{{ $q }}" maxlength="100" placeholder="Cari nama atau email">
            </label>
            <button type="submit" class="btn btn-secondary">Cari</button>
            @if($q !== '')<a href="/kelola/akun">Atur ulang</a>@endif
        </form>
    </div>
    @if($accounts->count())
    <div class="table-wrap"><table>
        <thead><tr><th>Pengguna</th><th>Peran</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>
        @foreach($accounts as $account)
            <tr>
                <td><div class="mg-user">
                    <span class="mg-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($account->name, 0, 1)) }}</span>
                    <div><strong>{{ $account->name }}</strong> @if($account->is(auth()->user()))(Anda)@endif
                        <small class="muted">{{ $account->email }}</small>
                    </div>
                </div></td>
                <td>{{ ucfirst($account->role) }} @if($account->can_manage)<small class="muted">Pengelola</small>@endif</td>
                @if($account->awaitingApproval())
                <td><strong>Menunggu persetujuan</strong></td>
                <td><a class="btn btn-primary" href="/kelola/akun/{{ $account->id }}/verifikasi">Periksa NIK</a></td>
                @else
                <td>@include('management.status', ['active' => $account->is_active])</td>
                <td class="mg-actions"><div class="actions">
                    <a class="btn btn-secondary" href="/kelola/akun/{{ $account->id }}/ubah" aria-label="Ubah akun {{ $account->name }}">Ubah</a>
                    @unless($account->is(auth()->user()))
                    <form method="post" action="/kelola/akun/{{ $account->id }}/status" @if($account->is_active) data-deactivate="{{ $account->name }}" @endif>
                        @csrf
                        <input type="hidden" name="is_active" value="{{ $account->is_active ? 0 : 1 }}">
                        <button class="mg-link {{ $account->is_active ? 'mg-remove' : '' }}" type="submit">{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    @endunless
                </div></td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table></div>
    {{ $accounts->links() }}
    @else
        <p class="empty">Tidak ada akun yang cocok. Coba nama atau email lain.</p>
    @endif
</section>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-deactivate]').forEach(form => form.addEventListener('submit', event => {
    if (!confirm(`Nonaktifkan akun ${form.dataset.deactivate}? Pengguna tidak bisa masuk sampai akun diaktifkan kembali.`)) event.preventDefault();
}));
</script>
@endpush
