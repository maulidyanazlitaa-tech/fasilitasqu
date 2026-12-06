@extends('layouts.fasilitasqu')

@section('title', 'Detail Laporan — FasilitasQu')
@section('page-code', 'PEL-08')

@section('content')
@php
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
    $statusLogs = $report->statusLogs->sortBy('changed_at')->values();
    $facility = $report->fasilitas;
    $hasCoordinates = $facility && $facility->latitude !== null && $facility->longitude !== null;
    $mapUrl = $hasCoordinates
        ? 'https://www.openstreetmap.org/export/embed.html?bbox='
            .((float) $facility->longitude - 0.003).','.((float) $facility->latitude - 0.003).','
            .((float) $facility->longitude + 0.003).','.((float) $facility->latitude + 0.003)
            .'&layer=mapnik&marker='.$facility->latitude.','.$facility->longitude
        : null;
@endphp
<div class="reporter-app">
    @if (auth()->user()->role === 'masyarakat')
        @include('layouts.partials.navbar-pelapor')
    @else
        <header class="reporter-navbar">
            <a class="text-link logo" href="{{ route('dashboard') }}">FasilitasQu</a>
            <span class="avatar-text"><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="button button--ghost button--sm" type="submit">Keluar</button>
            </form>
        </header>
    @endif

    <main class="reporter-main">
        <div class="page-enter">
            <div class="breadcrumb">
                <a class="text-link" href="{{ route('dashboard') }}">Dashboard</a>
                <span> / </span>
                @if (auth()->user()->role === 'masyarakat')
                    <a class="text-link" href="{{ route('reports.index') }}">Laporan Saya</a>
                @elseif (auth()->user()->role === 'admin')
                    <a class="text-link" href="{{ route('admin.reports.index') }}">Semua Laporan</a>
                @endif
                <span> / #{{ $report->id }}</span>
            </div>
            <div class="page-heading">
                <div>
                    <h1 class="title title--1">Detail Laporan #{{ $report->id }}</h1>
                    <p class="muted">Informasi laporan dan perkembangan penanganannya.</p>
                </div>
                @if (auth()->user()->role === 'masyarakat')
                    <a class="button button--outline button--md" href="{{ route('reports.index') }}">Kembali ke Laporan</a>
                @elseif (auth()->user()->role === 'admin')
                    <a class="button button--outline button--md" href="{{ route('admin.reports.index') }}">Kembali ke Laporan</a>
                @else
                    <a class="button button--outline button--md" href="{{ route('dashboard') }}">Kembali ke Dashboard</a>
                @endif
            </div>

            <div class="report-detail-layout">
                <div>
                    <section class="panel report-info-panel">
                        <div class="panel-heading">
                            <h2 class="title title--3">Informasi Laporan</h2>
                            <span class="badge {{ $statusClasses[$report->status] ?? 'badge--waiting' }}">
                                {{ $statusLabels[$report->status] ?? ucwords(str_replace('_', ' ', $report->status)) }}
                            </span>
                        </div>
                        <div class="info-list">
                            <div><span>Fasilitas</span><strong>{{ $facility->name ?? 'Fasilitas tidak tersedia' }}</strong></div>
                            <div><span>Gedung</span><strong>{{ $facility->building ?? '—' }}</strong></div>
                            @if (auth()->user()->role !== 'masyarakat')
                                <div><span>Pelapor</span><strong>{{ $report->user->name ?? 'Pelapor tidak tersedia' }}</strong></div>
                            @endif
                            <div><span>Tanggal laporan</span><strong>{{ $report->created_at?->format('d M Y, H:i') ?? '—' }}</strong></div>
                            <div><span>Tingkat kerusakan</span><strong>{{ $report->damage_level ? $report->damage_level.' dari 5' : 'Belum dinilai' }}</strong></div>
                        </div>
                        <div class="description-block">
                            <strong>Deskripsi kerusakan</strong>
                            <p>{{ $report->description }}</p>
                        </div>
                        @if ($report->status === 'ditolak' && $report->rejection_reason)
                            <div class="description-block" role="alert">
                                <strong>Alasan penolakan</strong>
                                <p>{{ $report->rejection_reason }}</p>
                            </div>
                        @endif
                        @if ($report->photos->isNotEmpty())
                            <div class="description-block">
                                <strong>Foto bukti</strong>
                                <div class="report-photo-gallery">
                                    @foreach ($report->photos as $photo)
                                        <a href="{{ route('reports.photos.show', [$report, $photo]) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('reports.photos.show', [$report, $photo]) }}" alt="Foto bukti laporan #{{ $report->id }}">
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </section>

                    <section class="panel report-location-panel">
                        <div class="panel-heading">
                            <h2 class="title title--4">Lokasi Fasilitas</h2>
                            <span aria-hidden="true">⌖</span>
                        </div>
                        <div class="campus-map campus-map--mini">
                            @if ($hasCoordinates)
                                <iframe title="Peta lokasi {{ $facility->name }}" src="{{ $mapUrl }}" loading="lazy" style="width: 100%; height: 100%; min-height: 230px; border: 0;"></iframe>
                            @else
                                <div class="empty-state">
                                    <div class="empty-icon"><span aria-hidden="true">⌖</span></div>
                                    <p class="muted">Koordinat lokasi fasilitas belum tersedia.</p>
                                </div>
                            @endif
                        </div>
                        <div class="location-coordinates">
                            <span>{{ $facility->building ?? 'Gedung belum tersedia' }} · Universitas Jambi</span>
                            <span>{{ $hasCoordinates ? $facility->latitude.', '.$facility->longitude : 'Koordinat belum tersedia' }}</span>
                        </div>
                    </section>
                </div>

                <section class="panel">
                    <div class="panel-heading">
                        <h2 class="title title--3">Riwayat Status</h2>
                        <span class="subtle-count">{{ $statusLogs->count() + 1 }} aktivitas</span>
                    </div>
                    <ol class="timeline">
                        <li class="timeline-item {{ $statusLogs->isEmpty() ? 'is-current' : '' }}">
                            <span class="timeline-dot" aria-hidden="true">✓</span>
                            <div class="timeline-content">
                                <div class="timeline-date">{{ $report->created_at?->format('d M Y, H:i') ?? '—' }}</div>
                                <span class="badge badge--verified">Laporan dikirim</span>
                            </div>
                        </li>
                        @forelse ($statusLogs as $log)
                            <li class="timeline-item {{ $loop->last ? 'is-current' : '' }}">
                                <span class="timeline-dot" aria-hidden="true">{{ $loop->last ? '•' : '✓' }}</span>
                                <div class="timeline-content">
                                    <div class="timeline-date">{{ $log->changed_at?->format('d M Y, H:i') ?? '—' }}</div>
                                    <span class="badge {{ $statusClasses[$log->new_status] ?? 'badge--waiting' }}">
                                        {{ $statusLabels[$log->new_status] ?? ucwords(str_replace('_', ' ', $log->new_status)) }}
                                    </span>
                                    @if ($log->changedBy)
                                        <span class="muted">Diperbarui oleh {{ $log->changedBy->name }}</span>
                                    @endif
                                    @if ($log->note)<p>{{ $log->note }}</p>@endif
                                </div>
                            </li>
                        @empty
                            <li class="muted">Belum ada pembaruan setelah laporan dikirim.</li>
                        @endforelse
                    </ol>
                </section>
            </div>
        </div>
    </main>

    @if (auth()->user()->role === 'masyarakat')
        @include('layouts.partials.footer-pelapor')
        @include('layouts.partials.navigasi-mobile')
    @endif
</div>
@endsection
