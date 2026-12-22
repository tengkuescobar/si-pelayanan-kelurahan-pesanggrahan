<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Complaint;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    public function index(Request $request): View
    {
        return view('monitoring.index', $this->report($request) + ['recap' => $request->routeIs('rekap')]);
    }

    public function pdf(Request $request): Response
    {
        $report = $this->report($request);
        $filters = $report['filters'];
        $period = isset($filters['from']) ? $filters['from'].'-'.$filters['to'] : 'semua-periode';

        $pdf = new Dompdf(new Options([
            'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
        ]));
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('monitoring.pdf', $report)->render(), 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="rekap-'.$period.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function report(Request $request): array
    {
        $applicationLabels = array_diff_key(Application::LABELS, ['draft' => true]);
        $complaintLabels = Complaint::LABELS;
        $region = ['nullable', 'regex:/^(?!0+$)[0-9]{1,3}$/D'];
        try {
            $filters = $request->validate([
                'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
                'to' => ['bail', 'nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
                'application_status' => ['nullable', Rule::in(array_keys($applicationLabels))],
                'complaint_status' => ['nullable', Rule::in(array_keys($complaintLabels))],
                'rt' => $region, 'rw' => $region,
            ], [
                'required_with' => 'Isi tanggal mulai dan tanggal akhir sekaligus.',
                'date_format' => 'Masukkan tanggal yang valid dengan format tahun-bulan-tanggal.',
                'to.after_or_equal' => 'Tanggal akhir tidak boleh mendahului tanggal mulai.',
                'in' => 'Pilihan status tidak valid.',
                'regex' => ':attribute harus berupa angka 1 sampai 999.',
            ], ['rt' => 'RT', 'rw' => 'RW']);
        } catch (ValidationException $error) {
            throw $error->redirectTo($request->routeIs('monitoring') ? '/monitoring' : '/rekap');
        }

        $filters = array_filter($filters);

        // Satu pengiriman pertama per pengajuan, meski draf dibuat lebih awal atau ada revisi.
        $firstSent = DB::table('application_events')->where('status', 'submitted')
            ->select('application_id')->selectRaw('MIN(created_at) AS sent_at')->groupBy('application_id');
        // Gunakan ekstraksi teks JSON sesuai mesin database agar nama tidak memuat tanda kutip tambahan.
        $snapshotName = DB::connection()->getQueryGrammar()->wrap('a.snapshot->name');
        $applications = DB::table('applications as a')
            ->join('services as s', 's.id', '=', 'a.service_id')
            ->leftJoinSub($firstSent, 'sent', 'sent.application_id', '=', 'a.id')
            ->where('a.status', '!=', 'draft')
            ->select('a.status')->selectRaw("COALESCE(NULLIF({$snapshotName}, ''), s.name) AS service, COUNT(*) AS total")
            ->groupBy('service', 'a.status')->orderBy('service');
        $complaints = DB::table('complaints as c')
            ->join('complaint_categories as k', 'k.id', '=', 'c.complaint_category_id')
            ->select('k.name as category', 'c.status', 'c.rt', 'c.rw')->selectRaw('COUNT(*) AS total')
            ->groupBy('k.name', 'c.status', 'c.rt', 'c.rw')->orderBy('c.rw')->orderBy('c.rt');

        if (! empty($filters['from'])) {
            $from = $filters['from'].' 00:00:00';
            $until = $request->date('to')->addDay()->startOfDay();
            $sentAt = DB::raw('COALESCE(sent.sent_at, a.created_at)');
            $applications->where($sentAt, '>=', $from)->where($sentAt, '<', $until);
            $complaints->where('c.created_at', '>=', $from)->where('c.created_at', '<', $until);
        }

        if (isset($filters['application_status'])) {
            $applications->where('a.status', $filters['application_status']);
        }
        if (isset($filters['complaint_status'])) {
            $complaints->where('c.status', $filters['complaint_status']);
        }
        foreach (['rt', 'rw'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = str_pad($filters[$key], 3, '0', STR_PAD_LEFT);
                $complaints->where('c.'.$key, $filters[$key]);
            }
        }

        $applications = $applications->get();
        $complaints = $complaints->get();

        return [
            'filters' => $filters,
            'period' => isset($filters['from'])
                ? $request->date('from')->format('d/m/Y').' – '.$request->date('to')->format('d/m/Y')
                : 'Semua tanggal pengiriman',
            'updatedAt' => now(),
            'applicationLabels' => $applicationLabels,
            'complaintLabels' => $complaintLabels,
            'applications' => $applications->groupBy('status')->map->sum('total')->all(),
            'complaints' => $complaints->groupBy('status')->map->sum('total')->all(),
            'services' => $applications->groupBy('service')->map->sum('total')->sortDesc()->all(),
            'categories' => $complaints->groupBy('category')->map->sum('total')->sortDesc()->all(),
            'regions' => $complaints->groupBy(fn ($row) => "RT {$row->rt} / RW {$row->rw}")->map->sum('total')->all(),
        ];
    }
}
