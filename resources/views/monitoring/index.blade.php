@extends('layout')
@section('title', $recap ? 'Rekapitulasi' : 'Monitoring pelayanan')
@section('content')
<div class="monitoring stack">
    <div class="page-head">
        <div>
            <h1>{{ $recap ? 'Rekapitulasi' : 'Monitoring pelayanan' }}</h1>
            <p class="muted">Jumlah pengajuan layanan dan pengaduan warga menurut status terkini.</p>
        </div>
        @if (! $recap)
            <div class="actions">
                <a class="btn btn-secondary" href="{{ route('monitoring', $filters) }}">Muat ulang</a>
                @if (auth()->user()->role === 'lurah')
                    <a class="btn btn-secondary" href="{{ route('rekap', $filters) }}">Buka rekap</a>
                @endif
            </div>
        @endif
    </div>
    <form method="get" action="{{ url()->current() }}" class="card stack">
        <div class="monitoring-filters">
            <label class="field">Tanggal kirim mulai
                <input name="from" type="date" value="{{ $filters['from'] ?? '' }}">
            </label>
            <label class="field">Sampai dengan
                <input name="to" type="date" value="{{ $filters['to'] ?? '' }}">
            </label>
            <label class="field">Status pengajuan
                <select name="application_status">
                    <option value="">Semua status</option>
                    @foreach ($applicationLabels as $key => $name)
                        <option value="{{ $key }}" @selected(($filters['application_status'] ?? '') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="field">Status pengaduan
                <select name="complaint_status">
                    <option value="">Semua status</option>
                    @foreach ($complaintLabels as $key => $name)
                        <option value="{{ $key }}" @selected(($filters['complaint_status'] ?? '') === $key)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            @foreach (['rt', 'rw'] as $key)
                <label class="field">{{ strtoupper($key) }} pengaduan
                    <input name="{{ $key }}" inputmode="numeric" maxlength="3" pattern="[0-9]{1,3}"
                           value="{{ $filters[$key] ?? '' }}" placeholder="Semua">
                </label>
            @endforeach
        </div>
        <div class="actions">
            <button class="btn btn-primary" type="submit">{{ $recap ? 'Tampilkan rekap' : 'Terapkan filter' }}</button>
            @if ($recap)
                <button class="btn btn-secondary" type="submit" formaction="{{ route('rekap.pdf') }}">Unduh PDF</button>
            @endif
            <a href="{{ url()->current() }}" class="btn btn-secondary">Atur ulang</a>
        </div>
    </form>
    <div class="monitoring-note muted">
        <p><strong>{{ $period }}</strong> · Diperbarui {{ $updatedAt->format('d/m/Y H:i') }} WIB</p>
        <p>Periode mengikuti tanggal kirim pertama, termasuk hari terakhir. Draf tidak dihitung. RT dan RW hanya berlaku untuk pengaduan.</p>
    </div>
    @include('monitoring.summary')
</div>
@endsection
