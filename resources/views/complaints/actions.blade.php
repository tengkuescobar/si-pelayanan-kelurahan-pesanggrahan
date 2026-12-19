<form class="card stack" id="adu-action" action="/petugas/pengaduan/{{ $ticket->id }}" method="post" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="sequence" value="{{ $ticket->sequence }}">
    <h2>{{ $ticket->status === 'submitted' ? 'Verifikasi pengaduan' : 'Tindak lanjut petugas' }}</h2>
    <div class="field">
        <label for="action">Tindakan</label>
        <select name="action" id="action" required>
            @foreach($actions as $key)
                <option value="{{ $key }}" @selected(old('action') === $key)>{{ $ticket::ACTIONS[$key] }}</option>
            @endforeach
        </select>
    </div>
    @if($officers->isNotEmpty())
        <div class="grid grid-3" data-actions="valid reassign">
            <div class="field">
                <label for="priority">Prioritas</label>
                <select name="priority" id="priority">
                    <option value="">Pilih prioritas</option>
                    @foreach($ticket::PRIORITIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('priority') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="assignee_id">Penanggung jawab</label>
                <select name="assignee_id" id="assignee_id">
                    <option value="">Pilih petugas</option>
                    @foreach($officers as $officer)
                        <option value="{{ $officer->id }}" @selected(old('assignee_id') == $officer->id)>{{ $officer->name }}{{ $officer->id === auth()->id() ? ' (Anda)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="due_at">Tenggat (WIB)</label>
                <input type="datetime-local" id="due_at" name="due_at" min="{{ now()->addMinute()->format('Y-m-d\TH:i') }}" value="{{ old('due_at') }}">
            </div>
        </div>
    @endif
    <div class="field">
        <label for="note">Catatan untuk warga</label>
        <textarea id="note" name="note" rows="3" maxlength="2000" required placeholder="Jelaskan alasan keputusan, perkembangan, atau hasil penanganan.">{{ old('note') }}</textarea>
    </div>
    @if(in_array('outside', $actions, true))
        <div class="field" data-actions="outside">
            <label for="guidance">Arahan jika di luar kewenangan</label>
            <textarea id="guidance" name="guidance" rows="2" maxlength="1000" placeholder="Sebutkan instansi atau kanal resmi yang bisa dihubungi.">{{ old('guidance') }}</textarea>
        </div>
    @endif
    @if(in_array('progress', $actions, true))
        @include('complaints.evidence', ['label' => 'Bukti penanganan', 'handling' => true])
    @endif
    <div class="field">
        <label for="internal_note">Catatan internal petugas (opsional)</label>
        <textarea id="internal_note" name="internal_note" rows="2" maxlength="2000" placeholder="Tidak ditampilkan kepada warga.">{{ old('internal_note') }}</textarea>
    </div>
    <div class="actions adu-end"><button type="submit" class="btn btn-primary">Simpan tindak lanjut</button></div>
</form>
@push('scripts')
<script>
(() => {
    const form = document.getElementById('adu-action');
    const choice = form.querySelector('#action');
    function sync() {
        for (const group of form.querySelectorAll('[data-actions]')) {
            group.hidden = !group.dataset.actions.split(' ').includes(choice.value);
            for (const field of group.querySelectorAll('input, select, textarea')) {
                field.disabled = group.hidden;
                field.required = !group.hidden;
            }
        }
        const evidence = form.querySelector('#evidence');
        if (evidence) evidence.required = choice.value === 'resolve';
    }
    choice.addEventListener('change', sync);
    sync();
})();
</script>
@endpush
