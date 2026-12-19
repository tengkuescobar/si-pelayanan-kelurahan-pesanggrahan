<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi pelayanan dan pengaduan</title>
    <style>
        @page { margin: 38pt 44pt 48pt; }
        body { font: 10pt/1.4 "DejaVu Sans", sans-serif; color: #243a48; }
        h1 { font-size: 16pt; margin: 2pt 0 7pt; }
        h2 { font-size: 12pt; margin: 14pt 0 3pt; page-break-after: avoid; }
        p { margin: 2pt 0; }
        header { padding-bottom: 8pt; border-bottom: 2pt solid #405f70; }
        .scope { font-size: 9pt; margin: 8pt 0; }
        .monitoring-total { page-break-after: avoid; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { padding: 4pt 6pt; border-bottom: 0.5pt solid #dee3e4; text-align: left; overflow-wrap: break-word; }
        thead th { background: #eef2f3; }
        tbody th { font-weight: normal; }
        td, th:last-child { text-align: right; width: 16%; }
        footer { position: fixed; bottom: -27pt; font-size: 8pt; color: #405f70; }
        .page:after { content: counter(page); }
    </style>
</head>
<body>
    <footer>Kelurahan Pesanggrahan · Rekapitulasi · Halaman <span class="page"></span></footer>
    <header>
        <p>Kelurahan Pesanggrahan</p>
        <h1>Rekapitulasi pelayanan dan pengaduan</h1>
        <p>{{ $period }} · Dibuat {{ $updatedAt->format('d/m/Y H:i') }} WIB</p>
    </header>
    <div class="scope">
        <p>Status pengajuan: {{ $applicationLabels[$filters['application_status'] ?? ''] ?? 'Semua' }}</p>
        <p>Status pengaduan: {{ $complaintLabels[$filters['complaint_status'] ?? ''] ?? 'Semua' }} · RT: {{ $filters['rt'] ?? 'Semua' }} · RW: {{ $filters['rw'] ?? 'Semua' }}</p>
        <p>Periode berdasarkan tanggal kirim pertama, termasuk hari terakhir. Status saat laporan dibuat. Draf tidak dihitung.</p>
    </div>
    @include('monitoring.summary')
</body>
</html>
