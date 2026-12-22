<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ApplicationFile;
use App\Models\Decision;
use App\Models\Service;
use App\Services\Workflow;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ApplicationController extends Controller
{
    public function __construct(private Workflow $workflow) {}

    private function viewable(Application $a): void
    {
        $actor = auth()->user();
        abort_unless(($actor->role === 'warga' && $a->user_id === $actor->id) || ($actor->role === 'petugas' && $a->status !== 'draft'), 403);
    }

    public function form(Service $service)
    {
        abort_unless($service->active, 404);

        return view('applications.form', ['cfg' => $service->toArray(), 'a' => null, 'current' => collect()]);
    }

    public function edit(Application $application)
    {
        $this->viewable($application);
        abort_unless($application->editable(), 403);

        return view('applications.form', ['cfg' => $application->snapshot, 'a' => $application, 'current' => $application->files()->where('current', true)->get()->keyBy('slot')]);
    }

    public function store(Request $r, Service $service)
    {
        return $this->saved($r, $this->workflow->submit($r, $service));
    }

    public function update(Request $r, Application $application)
    {
        return $this->saved($r, $this->workflow->submit($r, null, $application));
    }

    private function saved(Request $r, Application $a)
    {
        return redirect('/pengajuan/'.$a->id)->with('success', $r->input('intent') === 'submit' ? 'Pengajuan berhasil dikirim. Nomor Anda: '.$a->reference : 'Draf disimpan. Anda dapat mencetak atau melengkapinya sebelum mengirim.');
    }

    public function index(Request $r)
    {
        $staff = $r->user()->role === 'petugas';
        try {
            $q = $r->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|string|max:40']);
        } catch (ValidationException $error) {
            throw $error->redirectTo($staff ? '/petugas/pengajuan' : '/warga/pengajuan');
        }
        $items = Application::with('applicant')->when(! $staff, fn ($b) => $b->where('user_id', auth()->id()), fn ($b) => $b->where('status', '!=', 'draft'))
            ->when($q['q'] ?? null, fn ($b, $text) => $b->where(fn ($t) => $t->where('reference', 'like', '%'.$text.'%')->orWhere('snapshot->name', 'like', '%'.$text.'%')))
            ->when($q['status'] ?? null, fn ($b, $s) => $b->where('status', $s))->latest('updated_at')->orderByDesc('id')->paginate(12)->withQueryString();

        return view('applications.index', compact('items', 'staff'));
    }

    public function show(Application $application)
    {
        $this->viewable($application);
        $application->load(['events' => fn ($q) => $q->latest('id'), 'files' => fn ($q) => $q->latest('id'), 'applicant', 'decisions.document']);

        return view('applications.show', ['a' => $application, 'staff' => auth()->user()->role === 'petugas']);
    }

    public function download(Application $application, ApplicationFile $file)
    {
        abort_unless($application->id === $file->application_id, 404);
        $actor = auth()->user();
        if ($file->kind === 'approval') {
            $decision = $application->decisions()->where('application_file_id', $file->id)->firstOrFail();
            abort_unless($actor->role === 'petugas' || ($actor->role === 'lurah' && $decision->role === 'lurah'), 403);
        } else {
            $this->viewable($application);
            if ($file->kind === 'result') {
                abort_unless($actor->role === 'petugas' || in_array($application->status, ['completed', 'received']), 403);
            }
        }
        $ext = match ($file->mime) {
            'image/jpeg' => 'jpg','image/png' => 'png',default => 'pdf'
        };

        return response($this->workflow->bytes($file), 200, ['Content-Type' => $file->mime, 'Content-Disposition' => 'inline; filename="berkas-'.$file->id.'.'.$ext.'"', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function pdf(Application $application)
    {
        $this->viewable($application);
        $pdf = new Dompdf(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false]);
        $pdf->loadHtml(view('applications.pdf', ['a' => $application])->render(), 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="draf-'.$application->reference.'.pdf"', 'Cache-Control' => 'private, no-store']);
    }

    public function act(Request $r, Application $application)
    {
        $this->workflow->act($r, $application);

        return redirect('/pengajuan/'.$application->id)->with('success', 'Tindakan tercatat pada riwayat pengajuan.');
    }

    public function queue(Request $r, string $role)
    {
        abort_unless($r->user()->role === $role, 403);
        try {
            $params = $r->validate(['status' => 'nullable|in:all,pending,returned,approved', 'q' => 'nullable|string|max:80']);
        } catch (ValidationException $error) {
            // The previous URL may contain the same invalid query.
            throw $error->redirectTo('/'.$role.'/pengesahan');
        }
        $status = $params['status'] ?? 'pending';
        $q = $params['q'] ?? '';
        $items = Decision::with(['document', 'application.applicant'])->where('role', $role)->when($status !== 'all', fn ($b) => $b->where('status', $status))->when($q !== '', fn ($b) => $b->whereHas('application', fn ($a) => $a->where('reference', 'like', '%'.$q.'%')))->latest('id')->paginate(12)->withQueryString();

        return view('applications.queue', compact('items', 'status', 'q'));
    }

    public function review(Decision $decision)
    {
        abort_unless($decision->role === auth()->user()->role, 403);

        return view('applications.review', ['d' => $decision, 'a' => $decision->application, 'f' => $decision->document]);
    }

    public function decide(Request $r,Decision $decision)
    {
        $this->workflow->decide($r,$decision);

        return redirect('/pengesahan/'.$decision->id)->with('success','Keputusan pengesahan tersimpan.');
    }
}
