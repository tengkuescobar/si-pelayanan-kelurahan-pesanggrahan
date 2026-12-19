@extends('layout')
@section('title', $account->exists ? 'Ubah pengguna' : 'Tambah pengguna')
@section('content')
<div class="page-head">
    <h1>{{ $account->exists ? 'Ubah pengguna' : 'Tambah pengguna' }}</h1>
    <p class="muted">Peran menentukan menu dan tindakan yang bisa diakses pengguna.</p>
</div>
<form class="card stack mg-form mg-account" action="/kelola/akun{{ $account->exists ? '/'.$account->id : '' }}" method="post">
    @csrf
    <label class="field">Nama lengkap
        <input name="name" required minlength="2" maxlength="100" value="{{ old('name', $account->name) }}" autocomplete="off">
    </label>
    <label class="field">Email
        <input type="email" name="email" required maxlength="200" value="{{ old('email', $account->email) }}" autocomplete="off">
    </label>
    <div class="grid grid-2">
        <label class="field">Peran
            <select id="mg-role" name="role" required>
                @foreach($roles as $id => $label)
                    <option value="{{ $id }}" @selected(old('role', $account->role) === $id)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">Nomor telepon (opsional)
            <input name="phone" type="tel" value="{{ old('phone', $account->phone) }}" pattern="\+?[0-9]{9,15}" maxlength="16" autocomplete="off">
        </label>
    </div>
    <div id="mg-permission">
        <input type="hidden" name="can_manage" value="0">
        <label class="mg-check"><input type="checkbox" name="can_manage" value="1" @checked(old('can_manage', $account->can_manage))>
            Izinkan Petugas mengelola akun, layanan, dan kategori pengaduan
        </label>
    </div>
    <div><h2>Kata sandi akun</h2>
        <p class="muted" id="mg-password-help">Gunakan 12 sampai 72 karakter. @if($account->exists)Kosongkan kedua kolom jika kata sandi tidak berubah.@endif</p>
    </div>
    <div class="grid grid-2">
        <label class="field">Kata sandi
            <input type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" @required(! $account->exists) aria-describedby="mg-password-help">
        </label>
        <label class="field">Konfirmasi kata sandi
            <input type="password" name="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" @required(! $account->exists)>
        </label>
    </div>
    <div>
        <input type="hidden" name="is_active" value="0">
        <label class="mg-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active))>Akun aktif</label>
        <small class="muted">Pengguna hanya bisa masuk jika akun aktif. Menonaktifkan akun tidak menghapus riwayat.</small>
    </div>
    <div class="actions mg-end">
        <a class="btn btn-secondary" href="/kelola/akun">Batal</a>
        <button class="btn btn-primary" type="submit">{{ $account->exists ? 'Simpan perubahan' : 'Buat akun' }}</button>
    </div>
</form>
@endsection
@push('scripts')
<script>
const role = document.getElementById('mg-role');
const permission = document.getElementById('mg-permission');
function showPermission() {
    permission.hidden = role.value !== 'petugas';
    permission.querySelector('[type=checkbox]').disabled = permission.hidden;
}
role.addEventListener('change', showPermission);
showPermission();
</script>
@endpush