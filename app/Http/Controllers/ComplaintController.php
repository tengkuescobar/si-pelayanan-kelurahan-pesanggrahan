<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\User;
use App\Services\Inbox;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ComplaintController extends Controller
{
    private const FILE_RULES = 'bail|nullable|file|max:2048|mimes:jpg,jpeg,png,pdf|extensions:jpg,jpeg,png,pdf';

    private const FILE_ERROR = 'Pilih bukti berupa JPG, PNG, atau PDF berukuran maksimal 2 MiB.';

    public function create(Request $request)
    {
        $categories = $request->user()?->role === 'warga'
            ? ComplaintCategory::where('active', true)->orderBy('name')->get()
            : collect();

        return view('complaints.create', compact('categories'));
    }

    public function index(Request $request)
    {
        $staff = $request->user()->role === 'petugas';
        try {
            $status = $request->validate(['status' => ['nullable', 'string', Rule::in(array_keys(Complaint::LABELS))]])['status'] ?? null;
        } catch (ValidationException $error) {
            throw $error->redirectTo($staff ? '/petugas/pengaduan' : '/warga/pengaduan');
        }

        $tickets = Complaint::visibleTo($request->user())->with('category')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(10)->withQueryString();

        return response()->view('complaints.index', compact('tickets', 'staff', 'status'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $id)
    {
        $staff = $request->user()->role === 'petugas';
        $ticket = Complaint::visibleTo($request->user())->with(['category', 'events', 'assignee'])->findOrFail($id);

        $actions = $ticket->actionsFor($request->user());
        $officers = array_intersect(['valid', 'reassign'], $actions)
            ? User::where('role', 'petugas')->where('is_active', true)->orderBy('name')->get(['id', 'name'])
            : collect();

        return response()->view('complaints.show', compact('ticket', 'staff', 'actions', 'officers'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function download(Request $request, int $id, int $event)
    {
        $ticket = Complaint::visibleTo($request->user())->findOrFail($id);
        $entry = $ticket->events()->whereNotNull('file_path')->findOrFail($event);
        $bytes = Storage::disk('local')->get($entry->file_path);
        abort_if($bytes === null, 404);
        abort_unless(hash_equals($entry->file_hash, hash('sha256', $bytes)), 409, 'Isi berkas telah berubah.');
        $filename = 'bukti-'.$ticket->reference.'-'.$entry->sequence.'.'.pathinfo($entry->file_path, PATHINFO_EXTENSION);

        return response()->streamDownload(static function () use ($bytes) {
            echo $bytes;
        }, $filename, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function store(Request $request)
    {
        $region = ['required', 'regex:/^(?!0+$)[0-9]{1,3}$/D'];
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'location' => 'required|string|max:255',
            'complaint_category_id' => 'required|integer|min:1',
            'rt' => $region, 'rw' => $region,
            'description' => 'required|string|max:5000',
            'evidence' => self::FILE_RULES,
        ], [
            'evidence.*' => self::FILE_ERROR,
            'required' => ':attribute wajib diisi.', 'max' => ':attribute maksimal :max karakter.',
            'regex' => ':attribute harus berupa angka 1 sampai 999.',
        ], ['title' => 'Judul', 'location' => 'Lokasi', 'complaint_category_id' => 'Kategori', 'rt' => 'RT', 'rw' => 'RW', 'description' => 'Uraian']);

        $file = $data['evidence'] ?? null;
        unset($data['evidence']);
        $ticket = $this->withEvidence($file, function (array $evidence) use ($data, $request) {
            $actor = $this->actor($request, 'warga');
            $category = ComplaintCategory::where('active', true)->lockForUpdate()->find($data['complaint_category_id']);
            if (! $category) {
                throw ValidationException::withMessages(['complaint_category_id' => 'Pilih kategori pengaduan yang masih aktif.']);
            }
            foreach (['rt', 'rw'] as $key) {
                $data[$key] = str_pad($data[$key], 3, '0', STR_PAD_LEFT);
            }
            $ticket = Complaint::create($data + [
                'reference' => 'ADU-'.strtoupper(bin2hex(random_bytes(10))),
                'user_id' => $actor->id, 'status' => 'submitted', 'sequence' => 1,
            ]);
            $this->record($ticket, $actor, 'Pengaduan diterima dan menunggu verifikasi petugas.', $evidence);

            return $ticket;
        });

        return redirect('/warga/pengaduan/'.$ticket->id)->with('success', 'Pengaduan terkirim. Simpan nomor tiket '.$ticket->reference.'.');
    }

    private function actor(Request $request, string $role): User
    {
        $actor = User::lockForUpdate()->find($request->user()->id);
        abort_unless($actor?->is_active && $actor->role === $role, 403);

        return $actor;
    }

    private function withEvidence(?UploadedFile $file, callable $save): Complaint
    {
        $evidence = [];
        if ($file) {
            $hash = hash_file('sha256', $file->getRealPath());
            $path = $file->store('complaints', 'local');
            if (! $path) {
                throw ValidationException::withMessages(['evidence' => 'Bukti gagal disimpan. Silakan coba lagi.']);
            }
            $evidence = ['file_path' => $path, 'file_hash' => $hash];
        }

        try {
            return DB::transaction(fn () => $save($evidence));
        } catch (\Throwable $exception) {
            if ($evidence) {
                Storage::disk('local')->delete($evidence['file_path']);
            }
            throw $exception;
        }
    }

    public function update(Request $request, int $id)
    {
        $assign = in_array($request->input('action'), ['valid', 'reassign'], true);
        $data = $request->validate([
            'sequence' => 'required|integer|min:1',
            'action' => ['required', 'string', Rule::in(array_keys(Complaint::ACTIONS))],
            'note' => 'required|string|max:2000',
            'internal_note' => 'nullable|string|max:2000',
            'guidance' => 'exclude_unless:action,outside|required|string|max:1000',
            'evidence' => 'required_if:action,resolve|prohibited_unless:action,progress,resolve|'.self::FILE_RULES,
        ] + ($assign ? [
            'priority' => ['required', 'string', Rule::in(array_keys(Complaint::PRIORITIES))],
            'due_at' => 'required|date_format:Y-m-d\TH:i|after:now',
            'assignee_id' => ['bail', 'required', 'integer', Rule::exists('users', 'id')->where('role', 'petugas')->where('is_active', true)],
        ] : []), [
            'sequence.*' => 'Muat ulang pengaduan sebelum menyimpan.',
            'action.*' => 'Pilih tindakan yang tersedia.',
            'note.*' => 'Isi catatan untuk warga, maksimal 2.000 karakter.',
            'internal_note.*' => 'Catatan internal maksimal 2.000 karakter.',
            'guidance.*' => 'Tuliskan arahan kanal atau instansi yang sesuai, maksimal 1.000 karakter.',
            'priority.*' => 'Pilih prioritas penanganan.',
            'due_at.*' => 'Pilih tanggal dan jam tenggat setelah waktu sekarang (WIB).',
            'assignee_id.*' => 'Pilih petugas aktif sebagai penanggung jawab.',
            'evidence.required_if' => 'Lampirkan bukti hasil sebelum menyelesaikan pengaduan.',
            'evidence.*' => self::FILE_ERROR,
        ]);

        $this->withEvidence($data['evidence'] ?? null, function (array $evidence) use ($id, $request, $data, $assign) {
            $actor = $this->actor($request, 'petugas');
            $ticket = Complaint::visibleTo($actor)->lockForUpdate()->findOrFail($id);
            if ($ticket->sequence !== (int) $data['sequence']) {
                throw ValidationException::withMessages(['sequence' => 'Pengaduan sudah berubah. Periksa riwayat terbaru.']);
            }
            $action = $data['action'];
            $allowed = $ticket->actionsFor($actor);
            abort_if(! $allowed && ! $ticket->completed_at, 403);
            if (! in_array($action, $allowed, true)) {
                throw ValidationException::withMessages(['action' => 'Tindakan tidak sesuai dengan status pengaduan.']);
            }

            $note = $data['note'];
            $internal = $data['internal_note'] ?? null;
            if ($ticket->status === 'submitted') {
                $ticket->verifier_id = $actor->id;
            }
            if ($assign) {
                $assignee = User::where('role', 'petugas')->where('is_active', true)->lockForUpdate()->find($data['assignee_id']);
                if (! $assignee) {
                    throw ValidationException::withMessages(['assignee_id' => 'Petugas tidak lagi aktif.']);
                }
                $ticket->assignee_id = $assignee->id;
                $ticket->priority = $data['priority'];
                $ticket->due_at = $data['due_at'];
                $ticket->status = 'assigned';
                $internal = trim('Penanggung jawab: '.$assignee->name.'. '.Complaint::PRIORITIES[$ticket->priority].
                    ', tenggat '.$ticket->due_at->format('d/m/Y H:i')." WIB.\n".$internal);
            } elseif ($action === 'progress') {
                $ticket->status = 'in_progress';
            } else {
                $ticket->status = $action === 'resolve' ? 'resolved' : $action;
                $ticket->completed_at = now();
                if ($action === 'outside') {
                    $note .= "\nArahan: ".$data['guidance'];
                }
            }

            $ticket->sequence++;
            $ticket->save();
            $this->record($ticket, $actor, $note, $evidence, $internal);
            if ($assign) {
                Inbox::send($ticket->assignee_id, 'Penugasan pengaduan', 'Tiket '.$ticket->reference.' ditugaskan kepada Anda.', '/petugas/pengaduan/'.$ticket->id);
            }

            return $ticket;
        });

        return redirect('/petugas/pengaduan/'.$id)->with('success', 'Tindak lanjut pengaduan tersimpan.');
    }

    private function record(Complaint $ticket, User $actor, string $note, array $evidence, ?string $internal = null): void
    {
        $ticket->events()->create([
            'sequence' => $ticket->sequence, 'actor_id' => $actor->id, 'actor_name' => $actor->name,
            'status' => $ticket->status, 'note' => $note, 'internal_note' => $internal,
        ] + $evidence);
        Inbox::send($ticket->user_id, 'Pengaduan '.$ticket->reference, Complaint::LABELS[$ticket->status], '/warga/pengaduan/'.$ticket->id);
    }
}
