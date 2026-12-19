<?php

namespace App\Services;

use App\Models\Application;
use App\Models\ApplicationFile;
use App\Models\Decision;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Workflow
{
    private array $written = [];

    private function check($valid, string $message, string $field = 'status'): void
    {
        if (! $valid) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    private function change(Request $request, ?Application $target, callable $fn): Application
    {
        $this->written = [];
        try {
            return DB::transaction(function () use ($request, $target, $fn) {
                $actor = User::lockForUpdate()->findOrFail($request->user()->id);
                abort_unless($actor->is_active && $actor->role === $request->user()->role, 403);
                $a = $target ? Application::lockForUpdate()->findOrFail($target->id) : null;
                if ($a) {
                    $request->validate(['sequence' => 'required|integer|min:0']);
                    $this->check($a->sequence === (int) $request->input('sequence'), 'Data sudah berubah. Muat ulang sebelum melanjutkan.');
                }

                return $fn($a, $actor);
            });
        } catch (\Throwable $e) {
            if ($this->written) {
                Storage::disk('local')->delete($this->written);
            }
            throw $e;
        }
    }

    private function record(Application $a, User $actor, string $status, string $action, ?string $note = null, array $context = []): Application
    {
        $a->status = $status;
        $a->sequence++;
        $a->save();
        $a->events()->create(['actor_id' => $actor->id, 'actor_name' => $actor->name, 'action' => $action, 'status' => $status, 'note' => $note, 'context' => ['revision' => $a->revision, 'sequence' => $a->sequence] + $context]);
        if ($actor->id !== $a->user_id && ! in_array($status, ['returned', 'awaiting_approval', 'finalizing'], true)) {
            $message = match ($status) {
                'completed' => $a->snapshot['physical'] ? 'Proses pengajuan Anda telah selesai. Dokumen siap diambil.' : 'Pendampingan selesai. Lihat hasil pada detail pengajuan.', 'received' => 'Penyerahan hasil telah dicatat.', 'revision' => 'Ada berkas atau data yang perlu diperbaiki.', 'rejected' => 'Pengajuan ditolak. Lihat alasan pada detail pengajuan.', default => $action === 'Kunjungan dijadwalkan' ? 'Jadwal kunjungan tersedia di detail pengajuan.' : 'Status pengajuan: '.$a->label().'.'
            };
            Inbox::send($a->user_id, $a->reference, $message, '/pengajuan/'.$a->id);
        }

        return $a;
    }

    private function upload(Application $a, User $actor, UploadedFile $file, string $kind, string $slot): ApplicationFile
    {
        $query = $a->files()->where('kind', $kind)->where('slot', $slot);
        $version = (int) $query->max('version') + 1;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $hash = hash_file('sha256', $file->getRealPath());
        $this->check(in_array($mime, $kind === 'requirement' ? ['image/jpeg', 'image/png', 'application/pdf'] : ['application/pdf'], true), 'Isi berkas tidak sesuai dengan format yang diminta.', 'file');
        if ($kind === 'approval') {
            $this->check(! (clone $query)->where('hash', $hash)->exists(), 'Unggah PDF yang telah diperbaiki. Versi ini sudah pernah diajukan.', 'file');
        }
        $path = $file->store('pengajuan/'.$a->id, ['disk' => 'local', 'visibility' => 'private']);
        $this->check((bool) $path, 'Gagal menyimpan berkas. Ulangi unggahan.', 'file');
        $this->written[] = $path;
        $query->where('current', true)->update(['current' => false]);

        return $a->files()->create(compact('path', 'kind', 'slot', 'version', 'mime', 'hash') + ['name' => Str::limit(basename($file->getClientOriginalName()), 190, ''), 'actor_id' => $actor->id, 'revision' => $a->revision, 'current' => true]);
    }

    public function bytes(ApplicationFile $f): string
    {
        $bytes = Storage::disk('local')->get($f->path);
        abort_if(! is_string($bytes), 404);
        abort_unless(hash_equals($f->hash, hash('sha256', $bytes)), 409, 'Integritas dokumen tidak sesuai.');

        return $bytes;
    }

    public function submit(Request $r, ?Service $service, ?Application $target = null): Application
    {
        if ($target) {
            abort_unless($target->user_id === $r->user()->id, 403);
        }

        return $this->change($r, $target, function ($a, $actor) use ($service, $r) {
            abort_unless($actor->role === 'warga', 403);
            if (! $a) {
                $s = Service::lockForUpdate()->where('active', true)->findOrFail($service->id);
                $this->check((int) $r->input('version') === $s->version, 'Persyaratan telah berubah. Muat ulang layanan.');
                $a = new Application(['user_id' => $actor->id, 'service_id' => $s->id, 'reference' => 'PSG-'.strtoupper(bin2hex(random_bytes(8))), 'revision' => 1, 'sequence' => 0, 'status' => 'draft', 'snapshot' => $s->toArray()]);
            }
            $this->check($a->editable(), 'Pengajuan ini tidak dapat diubah.');
            $config = $a->snapshot;
            $send = $r->input('intent') === 'submit';
            $required = $send ? 'required' : 'nullable';
            $rules = ['intent' => 'required|in:draft,submit', 'data' => 'nullable|array', 'files' => 'nullable|array'];
            $labels = [];
            foreach ($config['fields'] as $field) {
                $key = 'data.'.$field['key'];
                $labels[$key] = $field['label'];
                $type = $field['type'];
                $rules[$key] = [($field['required'] ?? false) ? $required : 'nullable', 'string', $type === 'textarea' ? 'max:2000' : 'max:255'];
                if ($type === 'nik') {
                    $rules[$key][] = 'regex:/^[0-9]{16}$/D';
                }
                if ($type === 'date') {
                    $rules[$key][] = 'date_format:Y-m-d';
                    if ($field['key'] === 'wafat') {
                        $rules[$key][] = 'before_or_equal:today';
                    }
                }
                if ($type === 'select') {
                    $rules[$key][] = Rule::in($field['options'] ?? []);
                }
                if ($type === 'tel') {
                    $rules[$key][] = 'regex:/^\+?[0-9]{9,15}$/D';
                }
            }
            $existing = $a->exists ? $a->files()->where('kind', 'requirement')->where('current', true)->get()->keyBy('slot') : collect();
            foreach ($config['requirements'] as $req) {
                $key = 'files.'.$req['key'];
                $labels[$key] = $req['label'];
                $rules[$key] = [($req['required'] ?? false) && ! $existing->has($req['key']) ? $required : 'nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:2048'];
            }
            $values = Validator::make($r->all(), $rules, [], $labels)->validate();
            $data = array_intersect_key($values['data'] ?? [], array_flip(array_column($config['fields'], 'key')));
            if ($send && $config['code'] === 'kk') {
                $this->check(($data['lama'] ?? null) !== ($data['baru'] ?? null), 'Data baru harus berbeda dari data semula.', 'data.baru');
            }
            if ($a->exists) {
                $a->revision++;
            }$a->data = $data;
            $a->save();
            foreach ($config['requirements'] as $req) {
                $slot = $req['key'];
                if ($file = $r->file('files.'.$slot)) {
                    $this->upload($a, $actor, $file, 'requirement', $slot);
                } elseif ($send && $existing->has($slot)) {
                    $this->bytes($existing[$slot]);
                }
            }
            $this->record($a, $actor, $send ? 'submitted' : $a->status, $send ? 'Pengajuan dikirim' : 'Draf disimpan', null, ['data' => $data, 'files' => $a->files()->where('current', true)->pluck('id')]);
            if ($send) {
                foreach (User::where(['role' => 'petugas', 'is_active' => true])->pluck('id') as $uid) {
                    Inbox::send($uid, 'Pengajuan masuk', $a->reference.' siap diperiksa.', '/pengajuan/'.$a->id);
                }
            }

            return $a;
        });
    }

    public function act(Request $r, Application $target): Application
    {
        return $this->change($r, $target, function (Application $a, User $actor) use ($r) {
            abort_unless($actor->role === 'petugas', 403);
            $action = $r->validate(['action' => 'required|string|max:40'])['action'];
            $cfg = $a->snapshot;
            $allowed = match ($a->status) {
                'submitted' => ['review'], 'under_review' => ['verify', 'revise', 'reject'], 'verified' => ['process', 'schedule'],
                'processing' => ['schedule', $cfg['approval_role'] ? 'request' : 'complete'], 'returned' => ['request'],'finalizing' => ['complete'],
                'completed' => $cfg['physical'] ? ['receive'] : [],default => []
            };
            $this->check(in_array($action, $allowed, true), 'Tindakan tidak tersedia untuk tahap pengajuan ini.');
            if ($action === 'review') {
                return $this->record($a, $actor, 'under_review', 'Pemeriksaan dimulai');
            }
            if ($action === 'revise' || $action === 'reject') {
                $note = $r->validate(['note' => 'required|string|max:2000'])['note'];

                return $this->record($a, $actor, $action === 'revise' ? 'revision' : 'rejected', $action === 'revise' ? 'Perbaikan diminta' : 'Pengajuan ditolak', $note);
            }
            if ($action === 'verify') {
                $files = $a->files()->where('kind', 'requirement')->where('current', true)->get()->keyBy('slot');
                foreach ($cfg['requirements'] as $req) {
                    $f = $files->get($req['key']);
                    $this->check($f || ! $req['required'], 'Berkas persyaratan belum lengkap.');
                    if ($f) {
                        $this->bytes($f);
                    }
                }

                return $this->record($a, $actor, 'verified', 'Berkas terverifikasi', null, ['file_ids' => $files->pluck('id')]);
            }
            if ($action === 'schedule') {
                $v = $r->validate(['appointment' => 'required|date|after:now', 'note' => 'required|string|max:500']);
                $a->appointment = $v['appointment'];
                $a->visit_note = $v['note'];

                return $this->record($a, $actor, $a->status, 'Kunjungan dijadwalkan', $a->appointment->format('d/m/Y H:i').' WIB · '.$v['note']);
            }
            if ($action === 'process') {
                return $this->record($a, $actor, 'processing', 'Layanan sedang diproses');
            }
            if ($action === 'request') {
                $role = $cfg['approval_role'];
                $this->check(in_array($role, ['petugas', 'lurah'], true), 'Kewenangan belum ditetapkan.');
                $r->validate(['file' => 'required|file|mimes:pdf|max:2048']);
                $file = $this->upload($a, $actor, $r->file('file'), 'approval', 'review');
                $d = $a->decisions()->create(['role' => $role, 'application_file_id' => $file->id, 'status' => 'pending']);
                $this->record($a, $actor, 'awaiting_approval', 'Menunggu pengesahan internal', null, ['file_id' => $file->id, 'version' => $file->version, 'role' => $role]);
                foreach (User::where(['role' => $role, 'is_active' => true])->pluck('id') as $uid) {
                    Inbox::send($uid, 'Menunggu pengesahan', $a->reference.' · Dokumen v'.$file->version, '/pengesahan/'.$d->id);
                }

                return $a;
            }
            if ($action === 'complete') {
                if ($cfg['approval_role']) {
                    $this->check($a->status === 'finalizing', 'Dokumen wajib memperoleh pengesahan internal lebih dahulu.');
                    $d = $a->decisions()->latest('id')->first();
                    $this->check($d && $d->status === 'approved' && $d->decided_at && $d->actor_id && $d->role === $cfg['approval_role'] && $d->document->current && $d->document->revision === $a->revision, 'Pengesahan versi terkini belum terpenuhi.');
                    $this->bytes($d->document);
                }
                $v = $r->validate(['result' => 'required|string|max:2000', 'processed' => 'required|accepted', 'ready' => 'required|accepted', 'file' => 'nullable|file|mimes:pdf|max:2048']);
                if ($cfg['requires_signature']) {
                    $r->validate(['signed' => 'accepted']);
                }
                if ($file = $r->file('file')) {
                    $this->upload($a, $actor, $file, 'result', 'hasil');
                }
                $a->result = $v['result'];
                $a->completed_at = now();

                return $this->record($a, $actor, 'completed', 'Pemrosesan selesai', null, ['ready' => true, 'processed' => true, 'signature_confirmed' => $cfg['requires_signature'] ? $r->boolean('signed') : null]);
            }
            if ($action === 'receive') {
                $v = $r->validate(['receiver' => 'required|string|max:150', 'confirmation' => 'required|accepted']);
                $a->received_at = now();

                return $this->record($a, $actor, 'received', 'Diterima Warga', null, ['receiver' => $v['receiver']]);
            }
            throw ValidationException::withMessages(['action' => 'Tindakan tidak dikenali.']);
        });
    }

    public function decide(Request $r, Decision $target): Application
    {
        abort_unless($target->role === $r->user()->role, 403);

        return $this->change($r, $target->application, function (Application $a, User $actor) use ($r, $target) {
            $d = $a->decisions()->lockForUpdate()->findOrFail($target->id);
            $f = $d->document;
            abort_unless($d->role === $actor->role && $a->snapshot['approval_role'] === $actor->role, 403);
            $this->check($d->status === 'pending' && $a->status === 'awaiting_approval' && $f->current && $f->kind === 'approval' && $f->application_id === $a->id && $f->revision === $a->revision, 'Keputusan hanya untuk versi terkini yang menunggu pengesahan.');
            $v = $r->validate(['decision' => 'required|in:approved,returned', 'note' => 'nullable|required_if:decision,returned|string|max:2000']);
            $approved = $v['decision'] === 'approved';
            $note = Str::trim($v['note'] ?? '');
            $this->check($approved || $note !== '', 'Catatan perbaikan wajib diisi.', 'note');
            $this->bytes($f);
            $d->update(['actor_id' => $actor->id, 'actor_name' => $actor->name, 'decided_at' => now(), 'note' => $note ?: null, 'status' => $v['decision']]);
            $this->record($a, $actor, $approved ? 'finalizing' : 'returned', $approved ? 'Disahkan secara administratif' : 'Dikembalikan kepada petugas', $note, ['decision_id' => $d->id, 'version' => $f->version, 'file_id' => $f->id]);
            $ids = User::where(['role' => 'petugas', 'is_active' => true])->where('id', $f->actor_id)->pluck('id');
            if ($ids->isEmpty()) {
                $ids = User::where(['role' => 'petugas', 'is_active' => true])->pluck('id');
            }
            foreach ($ids as $id) {
                Inbox::send($id, $approved ? 'Dokumen disahkan' : 'Perbaiki dokumen pelayanan', $a->reference.($approved ? ' · Lanjutkan finalisasi.' : ' · Baca catatan pengesah.'), '/pengajuan/'.$a->id);
            }

            return $a;
        });
    }
}
