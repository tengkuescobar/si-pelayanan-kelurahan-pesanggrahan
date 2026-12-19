<div class="field">
    <label for="evidence">{{ $label }} {{ ($handling ?? false) ? '(wajib saat menyelesaikan pengaduan)' : '(opsional)' }}</label>
    <input type="file" id="evidence" name="evidence" accept=".jpg,.jpeg,.png,.pdf" aria-describedby="evidence-help">
    <small id="evidence-help" class="muted">Satu berkas JPG, PNG, atau PDF, maksimal 2 MiB. Jangan unggah data pribadi.</small>
</div>