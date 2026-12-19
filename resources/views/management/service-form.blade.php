@extends('layout')
@section('title', $service->exists ? 'Ubah layanan' : 'Tambah layanan')
@section('content')
<div class="page-head mg-head">
    <div>
        <h1>{{ $service->exists ? 'Ubah layanan' : 'Tambah layanan' }}</h1>
        <p class="muted">Perubahan hanya berlaku untuk pengajuan baru. Pengajuan lama tetap memakai versi sebelumnya.</p>
    </div>
    @if($service->exists)<span class="badge">Versi {{ $service->version }}</span>@endif
</div>
<form method="post" action="/kelola/layanan{{ $service->exists ? '/'.$service->id : '' }}" class="stack mg-form" id="mg-service">
    @csrf
    @if($service->exists)
        <input type="hidden" name="version" value="{{ old('version', $service->version) }}">
        @error('version')<a href="/kelola/layanan/{{ $service->id }}/ubah">Buka versi terbaru</a>@enderror
    @endif
    <nav class="mg-jump" aria-label="Bagian formulir layanan">
        <a href="#mg-info">Data layanan</a><a href="#mg-fields">Isian formulir</a><a href="#mg-requirements">Persyaratan</a>
    </nav>
    <section class="card stack" id="mg-info">
        <h2>Data layanan</h2>
        <div class="grid grid-2">
            <label class="field">Nama layanan
                <input name="name" value="{{ old('name', $service->name) }}" required maxlength="180">
            </label>
            <label class="field">Kode layanan
                <input name="code" value="{{ old('code', $service->code) }}" required maxlength="40" pattern="[a-z][a-z0-9_]{0,39}" aria-describedby="mg-key-note" @readonly($service->exists)>
            </label>
        </div>
        <small class="muted" id="mg-key-note">Awali kode dengan huruf kecil. Gunakan huruf kecil, angka, atau garis bawah, maksimal 40 karakter. Contoh: surat_umum.</small>
        <label class="field">Deskripsi layanan
            <textarea name="description" required rows="3" maxlength="3000">{{ old('description', $service->description) }}</textarea>
        </label>
        <div class="grid grid-2">
            <label class="field">Kategori layanan
                <input name="category" value="{{ old('category', $service->category) }}" required maxlength="120">
            </label>
            <label class="field">Pengesahan administratif
                <select name="approval_role">
                    <option value="">Tanpa pengesahan</option>
                    @foreach(['petugas' => 'Petugas', 'lurah' => 'Lurah'] as $role => $label)
                        <option value="{{ $role }}" @selected(old('approval_role', $service->approval_role) === $role)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mg-choices">
            @foreach(['physical' => 'Hasil diserahkan secara fisik', 'requires_signature' => 'Wajib tanda tangan di luar aplikasi', 'active' => 'Layanan aktif di katalog'] as $key => $label)
                <input type="hidden" name="{{ $key }}" value="0">
                <label class="mg-check"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $service->$key))>{{ $label }}</label>
            @endforeach
        </div>
    </section>
    @foreach(['fields' => 'Isian formulir', 'requirements' => 'Persyaratan'] as $group => $heading)
        @php
            $isField = $group === 'fields';
            $rows = old($group, session()->hasOldInput('code') ? [] : ($service->$group ?? ($isField ? [[]] : [])));
            $rows = is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
        @endphp
        <section class="card stack" id="mg-{{ $group }}" data-group="{{ $group }}">
            <div class="mg-head">
                <h2>{{ $heading }}</h2>
                <button class="btn btn-secondary" type="button" data-add>+ Tambah {{ $isField ? 'isian' : 'persyaratan' }}</button>
            </div>
            <p class="muted">{{ $isField ? 'Tambahkan minimal satu isian untuk warga.' : 'Tambahkan berkas yang perlu diunggah warga. Kosongkan jika tidak perlu berkas.' }} Gunakan kode yang berbeda untuk setiap baris.</p>
            <div class="stack" data-rows>
                @foreach($rows as $index => $row)
                    @include('management.service-row')
                @endforeach
            </div>
            <template>@include('management.service-row', ['index' => 0, 'row' => []])</template>
        </section>
    @endforeach
    <div class="actions mg-end">
        <a class="btn btn-secondary" href="/kelola/layanan">Batal</a>
        <button type="submit" class="btn btn-primary">Simpan layanan</button>
    </div>
</form>
@endsection
@push('scripts')
<script>
for (const group of document.querySelectorAll('#mg-service [data-group]')) {
    const list = group.querySelector('[data-rows]');
    const add = group.querySelector('[data-add]');
    function refresh() {
        add.disabled = list.children.length >= 50;
        Array.from(list.children).forEach((row, index) => {
            row.querySelector('[data-number]').textContent = index + 1;
            row.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(/\[\d+\]/, `[${index}]`);
            });
            const type = row.querySelector('[data-type]');
            if (type) row.querySelector('[data-options]').hidden = type.value !== 'select';
        });
    }
    add.addEventListener('click', () => {
        list.append(group.querySelector('template').content.cloneNode(true));
        refresh();
        list.lastElementChild.querySelector('input').focus();
    });
    list.addEventListener('click', event => {
        const remove = event.target.closest('[data-remove]');
        if (!remove) return;
        const row = remove.closest('fieldset');
        if (row.querySelector('input').value && !confirm('Hapus baris ini dari formulir? Perubahan berlaku setelah disimpan.')) return;
        const next = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        refresh();
        (next?.querySelector('input') || add).focus();
    });
    list.addEventListener('change', event => {
        if (event.target.matches('[data-type]')) refresh();
    });
    refresh();
}
</script>
@endpush
