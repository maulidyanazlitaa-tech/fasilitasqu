@extends('layouts.fasilitasqu')

@section('title', 'PEL-04 Detail Fasilitas — FasilitasQu')
@section('page-code', 'PEL-04')

@section('content')
@php
    $conditionLabels = ['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan'];
    $conditionClasses = ['baik' => 'condition--good', 'rusak' => 'condition--broken', 'dalam_perbaikan' => 'condition--repair'];
    $statusLabels = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'terverifikasi' => 'Terverifikasi',
        'dalam_penanganan' => 'Dalam Penanganan',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];
    $statusClasses = [
        'menunggu_verifikasi' => 'badge--waiting',
        'terverifikasi' => 'badge--verified',
        'dalam_penanganan' => 'badge--progress',
        'selesai' => 'badge--done',
        'ditolak' => 'badge--rejected',
    ];
    $hasCoordinates = $facility->latitude !== null && $facility->longitude !== null;
    $mapUrl = $hasCoordinates
        ? 'https://www.openstreetmap.org/export/embed.html?bbox='
            .((float) $facility->longitude - 0.003).','.((float) $facility->latitude - 0.003).','
            .((float) $facility->longitude + 0.003).','.((float) $facility->latitude + 0.003)
            .'&layer=mapnik&marker='.$facility->latitude.','.$facility->longitude
        : null;
@endphp
<div class="reporter-app">
    @include('layouts.partials.navbar-pelapor')

    <main class="reporter-main" data-layer="Konten/Halaman Pelapor" data-layer-id="PEL-04-layer-3">
        <div class="page-enter">
            <div class="breadcrumb" data-layer="Navigasi/Breadcrumb" data-layer-id="PEL-04-layer-4">
                <span><a class="text-link" href="{{ route('dashboard.masyarakat') }}">Beranda</a></span>
                <span> / <a class="text-link" href="{{ route('facilities.public.index') }}">Fasilitas</a></span>
                <span> / {{ $facility->name }}</span>
            </div>

            <div class="facility-detail-layout">
                <div class="facility-detail-photo">
                    <img alt="Area kampus untuk {{ $facility->name }}" src="{{ asset('fotokampus/unja-fasilitas.jpg') }}">
                    <span class="photo-label">Area kampus</span>
                </div>
                <div class="facility-detail-info">
                    <div class="eyebrow">{{ $facility->kategori->name ?? 'Fasilitas kampus' }}</div>
                    <h1 class="title title--1">{{ $facility->name }}</h1>
                    <span class="badge condition {{ $conditionClasses[$facility->condition_status] ?? 'condition--good' }}">
                        <span class="badge-dot"></span>{{ $conditionLabels[$facility->condition_status] ?? $facility->condition_status }}
                    </span>
                    <p class="muted">{{ $facility->description ?: 'Belum ada deskripsi fasilitas.' }}</p>
                    <div class="info-list">
                        <div><span>Gedung</span><strong>{{ $facility->building }}</strong></div>
                        <div><span>Kategori</span><strong>{{ $facility->kategori->name ?? 'Tanpa kategori' }}</strong></div>
                        <div>
                            <span>Koordinat</span>
                            <strong>{{ $hasCoordinates ? $facility->latitude.', '.$facility->longitude : 'Belum tersedia' }}</strong>
                        </div>
                    </div>
                    @if (auth()->user()->canSubmitReports())
                        <a class="button button--primary button--lg" href="{{ route('reports.create', ['facility_id' => $facility->id]) }}">
                            <span aria-hidden="true">＋</span> Laporkan Kerusakan
                        </a>
                    @endif
                </div>
            </div>

            <div class="two-columns app-section">
                <section class="panel" data-layer="Panel/Konten" data-layer-id="PEL-04-layer-6">
                    <div class="panel-heading">
                        <h2 class="title title--4">Riwayat Laporan Saya</h2>
                        <span class="subtle-count">{{ $reports->count() }} laporan</span>
                    </div>
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr><th>No. Laporan</th><th>Fasilitas</th><th>Tanggal</th><th>Status</th><th class="text-right">Aksi</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($reports as $report)
                                    <tr>
                                        <td><span class="report-id">#{{ $report->id }}</span></td>
                                        <td>
                                            <strong>{{ $facility->name }}</strong>
                                            <span class="table-sub">{{ \Illuminate\Support\Str::limit($report->description, 70) }}</span>
                                        </td>
                                        <td class="no-wrap">{{ $report->created_at?->format('d M Y') ?? '—' }}</td>
                                        <td><span class="badge {{ $statusClasses[$report->status] ?? 'badge--waiting' }}">{{ $statusLabels[$report->status] ?? ucwords(str_replace('_', ' ', $report->status)) }}</span></td>
                                        <td class="text-right"><a class="button button--outline button--sm" href="{{ route('reports.show', $report) }}">Detail</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="muted">Kamu belum membuat laporan untuk fasilitas ini.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel location-panel" data-layer="Panel/Konten" data-layer-id="PEL-04-layer-10">
                    <div class="panel-heading">
                        <h2 class="title title--4">Lokasi Fasilitas</h2>
                        <span aria-hidden="true">⌖</span>
                    </div>
                    <div class="campus-map campus-map--mini" data-layer="Peta/Kanvas" data-layer-id="PEL-04-layer-13">
                        @if ($hasCoordinates)
                            <iframe title="Peta lokasi {{ $facility->name }}" src="{{ $mapUrl }}" loading="lazy" style="width: 100%; height: 100%; min-height: 230px; border: 0;"></iframe>
                            <div class="map-attribution">Peta OpenStreetMap</div>
                        @else
                            <div class="empty-state">
                                <div class="empty-icon"><span aria-hidden="true">⌖</span></div>
                                <p class="muted">Koordinat lokasi belum diatur admin.</p>
                            </div>
                        @endif
                    </div>
                    <div class="location-coordinates">
                        <span>{{ $facility->building }} · Universitas Jambi</span>
                        <span>{{ $hasCoordinates ? $facility->latitude.', '.$facility->longitude : 'Koordinat belum tersedia' }}</span>
                    </div>
                </section>
            </div>
        </div>
    </main>

    @include('layouts.partials.footer-pelapor')
    @include('layouts.partials.navigasi-mobile')
</div>
@endsection
