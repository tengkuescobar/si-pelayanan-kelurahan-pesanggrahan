<div class="grid grid-2 monitoring-summary">
    <div class="stack">
        <section class="card">
            <h2>Pengajuan layanan</h2>
            <p class="monitoring-total"><strong>{{ number_format(array_sum($applications), 0, ',', '.') }}</strong> terkirim</p>
            @if ($applications)
                @include('monitoring.counts', ['heading' => 'Status pengajuan', 'rows' => $applications, 'labels' => $applicationLabels])
            @else
                <p class="empty">Belum ada pengajuan yang sesuai. Coba perluas periode atau ubah status pengajuan.</p>
            @endif
        </section>
        @if ($services)
            <section class="card">
                <h2>Jenis layanan</h2>
                @include('monitoring.counts', ['heading' => 'Layanan', 'rows' => $services])
            </section>
        @endif
    </div>
    <div class="stack">
        <section class="card">
            <h2>Pengaduan warga</h2>
            <p class="monitoring-total"><strong>{{ number_format(array_sum($complaints), 0, ',', '.') }}</strong> terkirim</p>
            @if ($complaints)
                @include('monitoring.counts', ['heading' => 'Status pengaduan', 'rows' => $complaints, 'labels' => $complaintLabels])
            @else
                <p class="empty">Belum ada pengaduan yang sesuai. Periksa periode, status, atau wilayah pengaduan.</p>
            @endif
        </section>
        @if ($categories)
            <section class="card">
                <h2>Kategori pengaduan</h2>
                @include('monitoring.counts', ['heading' => 'Kategori', 'rows' => $categories])
            </section>
            <section class="card">
                <h2>Wilayah pengaduan</h2>
                @include('monitoring.counts', ['heading' => 'RT / RW', 'rows' => $regions])
            </section>
        @endif
    </div>
</div>
