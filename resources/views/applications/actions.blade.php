<section class="card stack"><h2>Tindakan petugas</h2>
@php($cfg=$a->snapshot)
@php($endpoint='/petugas/pengajuan/'.$a->id.'/tindakan')
@if(in_array($a->status,['verified','processing']))
<details><summary>Jadwalkan kunjungan jika diperlukan</summary><form class="stack" method="post" action="{{$endpoint}}">@csrf<input type="hidden" name="sequence" value="{{$a->sequence}}"><label>Jadwal (WIB)<input name="appointment" type="datetime-local" required></label><label>Keperluan atau dokumen asli yang perlu dibawa<textarea name="note" required maxlength="500"></textarea></label><button class="btn btn-secondary" name="action" value="schedule">Simpan jadwal</button></form></details>
@endif
<form action="{{$endpoint}}" method="post" enctype="multipart/form-data" class="stack">@csrf<input type="hidden" name="sequence" value="{{$a->sequence}}">
@if($a->status==='submitted')<button class="btn btn-primary" name="action" value="review">Mulai verifikasi</button>
@elseif($a->status==='under_review')<label>Catatan untuk warga (wajib untuk revisi atau penolakan)<textarea name="note" maxlength="2000">{{old('note')}}</textarea></label><div class="actions"><button name="action" value="verify" class="btn btn-primary">Terima berkas</button><button name="action" value="revise" class="btn btn-secondary">Minta revisi</button><button class="btn btn-danger" name="action" value="reject">Tolak</button></div>
@elseif($a->status==='verified')<button class="btn btn-primary" name="action" value="process">Proses layanan</button>
@elseif(in_array($a->status,['processing','returned'])&&$cfg['approval_role'])
<p>Ajukan kepada <strong>{{ucfirst($cfg['approval_role'])}}</strong> untuk keputusan internal. Unggah versi baru bila dokumen dikembalikan.</p><label>Dokumen pengesahan (PDF, maks. 2 MB)<input type="file" name="file" accept=".pdf" required data-limit="2097152"></label><button class="btn btn-primary" name="action" value="request">Ajukan pengesahan</button>
@elseif($a->status==='awaiting_approval')<p>Dokumen sedang menunggu pengesahan {{ucfirst($cfg['approval_role'])}}.</p>
@if($cfg['approval_role']==='petugas')<a class="btn btn-primary" href="/pengesahan/{{$a->decisions->last()->id}}">Tinjau dokumen</a>@endif
@elseif(in_array($a->status,['processing','finalizing']))
<label>Hasil layanan atau catatan proses instansi terkait<textarea name="result" maxlength="2000" required>{{old('result')}}</textarea></label><label>Salinan hasil untuk warga (PDF, opsional, maks. 2 MB)<input type="file" name="file" accept=".pdf" data-limit="2097152"></label>
@if($cfg['requires_signature'])<label class="check"><input name="signed" type="checkbox" value="1" required>Penandatanganan resmi yang diwajibkan telah dilakukan di luar aplikasi.</label>@endif
<label class="check"><input name="processed" type="checkbox" value="1" required>Seluruh proses pelayanan sudah tuntas.</label>
<label class="check"><input name="ready" type="checkbox" value="1" required>{{$cfg['physical']?'Dokumen siap diserahkan.':'Hasil pendampingan siap disampaikan.'}}</label><button name="action" value="complete" class="btn btn-primary">Tandai selesai</button>
@elseif($a->status==='completed' && $cfg['physical'])<label>Nama penerima<input name="receiver" required maxlength="150"></label><label class="check"><input type="checkbox" name="confirmation" value="1" required>Dokumen sudah diserahkan kepada penerima.</label><button name="action" value="receive" class="btn btn-primary">Catat serah terima</button>
@else<p class="muted">Tidak ada tindakan yang perlu dilakukan pada tahap ini.</p>@endif
</form></section>