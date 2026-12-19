@php($base = $group.'['.$index.']')
<fieldset class="mg-row">
    <legend>{{ $isField ? 'Isian' : 'Berkas' }} <span data-number>{{ $index + 1 }}</span></legend>
    <div class="mg-columns">
        <label class="field">Kode {{ $isField ? 'isian' : 'berkas' }}
            <input name="{{ $base }}[key]" required maxlength="40" pattern="[a-z][a-z0-9_]{0,39}" aria-describedby="mg-key-note" value="{{ $row['key'] ?? '' }}" placeholder="{{ $isField ? 'nama_pemohon' : 'ktp' }}">
        </label>
        <label class="field">{{ $isField ? 'Nama isian' : 'Nama berkas' }}
            <input name="{{ $base }}[label]" required maxlength="{{ $isField ? 180 : 255 }}" value="{{ $row['label'] ?? '' }}">
        </label>
        @if($isField)
            <label class="field">Jenis isian
                <select name="{{ $base }}[type]" data-type required>
                    @foreach($types as $type => $text)
                        <option value="{{ $type }}" @selected(($row['type'] ?? 'text') === $type)>{{ $text }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field mg-options" data-options>Pilihan (satu per baris)
                <textarea rows="3" name="{{ $base }}[options]">{{ is_array($row['options'] ?? null) ? implode("\n", array_filter($row['options'], 'is_string')) : ($row['options'] ?? '') }}</textarea>
            </label>
        @else
            <label class="field">Formulir kosong
                <select name="{{ $base }}[template]">
                    <option value="">Tanpa formulir</option>
                    @foreach($templates as $file => $text)
                        <option value="{{ $file }}" @selected(($row['template'] ?? null) === $file)>{{ $text }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>
    <div class="mg-head">
        <input type="hidden" name="{{ $base }}[required]" value="0">
        <label class="mg-check"><input type="checkbox" name="{{ $base }}[required]" value="1" @checked($row['required'] ?? true)>{{ $isField ? 'Wajib diisi' : 'Wajib diunggah' }}</label>
        <button type="button" class="mg-link mg-remove" data-remove>Hapus {{ $isField ? 'isian' : 'persyaratan' }}</button>
    </div>
</fieldset>
