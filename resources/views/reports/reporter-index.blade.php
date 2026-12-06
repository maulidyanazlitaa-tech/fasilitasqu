@extends('layouts.fasilitasqu')

@section('title', 'PEL-07 Laporan Saya — FasilitasQu')
@section('page-code', 'PEL-07')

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
    $activeStatus = request('status');
    $filteredTotal = $reports->total();
@endphp
<div class="reporter-app">
    @include('layouts.partials.navbar-pelapor')

    <main class="reporter-main" data-layer="Konten/Halaman Pelapor" data-layer-id="PEL-07-layer-3">
        <div class="page-enter">
            <div class="page-heading" data-layer="Header/Judul Halaman" data-layer-id="PEL-07-layer-4">
                <div>
                    <h1 class="title title--1" data-layer="Teks/Judul Utama — Laporan Saya" data-layer-id="PEL-07-layer-5">Laporan Saya</h1>
                    <p class="muted">Setiap laporanmu adalah langkah kecil untuk kampus yang lebih nyaman.</p>
                </div>
                @if (auth()->user()->canSubmitReports())
                    <div class="page-heading-actions">
                        <a class="button button--primary button--md" href="{{ route('reports.create') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="M12 5v14"></path></svg>
                            Laporkan Kerusakan
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h10v10"></path><path d="M7 17 17 7"></path></svg>
                        </a>
                    </div>
                @endif
            </div>

            @if (session('success'))
                <div class="panel" role="status">{{ session('success') }}</div>
            @endif

            <div class="panel" data-layer="Panel/Konten" data-layer-id="PEL-07-layer-6">
                <nav class="tabs" aria-label="Filter status laporan" data-layer="Navigasi/Tabs" data-layer-id="PEL-07-layer-7">
                    <a class="text-link {{ !$activeStatus ? 'is-active' : '' }}" href="{{ route('reports.index', request()->except(['status', 'page'])) }}" @if (!$activeStatus) aria-current="page" @endif>
                        Semua<span>{{ $reportCounts->sum() }}</span>
                    </a>
                    @foreach ($statusLabels as $status => $label)
                        <a class="text-link {{ $activeStatus === $status ? 'is-active' : '' }}" href="{{ route('reports.index', array_merge(request()->except('page'), ['status' => $status])) }}" @if ($activeStatus === $status) aria-current="page" @endif>
                            {{ $label }}<span>{{ $reportCounts->get($status, 0) }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="panel-search">
                    <form method="GET" action="{{ route('reports.index') }}" class="field search-field">
                        @if ($activeStatus)
                            <input type="hidden" name="status" value="{{ $activeStatus }}">
                        @endif
                        <div class="input-wrap">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search field-icon" aria-hidden="true">
                                <path d="m21 21-4.34-4.34"></path><circle cx="11" cy="11" r="8"></circle>
                            </svg>
                            <input aria-label="Cari nomor atau deskripsi laporan" placeholder="Cari nomor atau deskripsi laporan..." name="search" type="search" value="{{ request('search') }}" class="has-icon">
                        </div>
                    </form>
                </div>

                @if ($reports->isEmpty())
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline>
                                <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path>
                            </svg>
                        </div>
                        <h2 class="title title--3">{{ $totalReports === 0 ? 'Belum ada laporan' : 'Laporan tidak ditemukan' }}</h2>
                        <p class="muted">
                            @if ($totalReports === 0)
                                Temukan kerusakan? Buat laporan pertamamu dan pantau perkembangannya.
                            @else
                                Coba ubah kata pencarian atau pilih status lainnya.
                            @endif
                        </p>
                        @if ($totalReports === 0 && auth()->user()->canSubmitReports())
                            <a class="button button--primary button--md" href="{{ route('reports.create') }}">Laporkan Kerusakan</a>
                        @endif
                    </div>
                @else
                    <div class="desktop-table">
                        <div class="table-scroll" data-layer="Tabel" data-layer-id="PEL-07-layer-9">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No. Laporan</th>
                                        <th>Fasilitas</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($reports as $report)
                                        <tr>
                                            <td><span class="report-id">#{{ $report->id }}</span></td>
                                            <td>
                                                <strong>{{ $report->fasilitas->name ?? 'Fasilitas tidak tersedia' }}</strong>
                                                <span class="table-sub">{{ \Illuminate\Support\Str::limit($report->description, 90) }}</span>
                                            </td>
                                            <td class="no-wrap">{{ $report->created_at?->format('d M Y') ?? '—' }}</td>
                                            <td><span class="badge {{ $statusClasses[$report->status] ?? 'badge--waiting' }}">{{ $statusLabels[$report->status] ?? ucwords(str_replace('_', ' ', $report->status)) }}</span></td>
                                            <td class="text-right">
                                                <a class="button button--outline button--sm" href="{{ route('reports.show', $report) }}">Detail</a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mobile-report-list">
                        @foreach ($reports as $report)
                            <article class="report-card">
                                <div class="report-card-top">
                                    <span class="report-id">#{{ $report->id }}</span>
                                    <span class="badge {{ $statusClasses[$report->status] ?? 'badge--waiting' }}">{{ $statusLabels[$report->status] ?? ucwords(str_replace('_', ' ', $report->status)) }}</span>
                                </div>
                                <h2 class="title title--4"><a class="text-link" href="{{ route('reports.show', $report) }}">{{ $report->fasilitas->name ?? 'Fasilitas tidak tersedia' }}</a></h2>
                                <p class="muted">{{ \Illuminate\Support\Str::limit($report->description, 120) }}</p>
                                <div class="report-card-footer">
                                    <span>{{ $report->created_at?->format('d M Y') ?? '—' }}</span>
                                    <a class="text-link" href="{{ route('reports.show', $report) }}">Lihat Detail</a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                @if ($reports->hasPages())
                    <div class="pagination" data-layer="Navigasi/Pagination" data-layer-id="PEL-07-layer-22">
                        <span class="muted">Menampilkan {{ $reports->firstItem() }}–{{ $reports->lastItem() }} dari {{ $filteredTotal }} data</span>
                        <div>
                            @if ($reports->previousPageUrl())
                                <a class="button button--outline button--sm" href="{{ $reports->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                            @endif
                            @if ($reports->nextPageUrl())
                                <a class="button button--outline button--sm" href="{{ $reports->nextPageUrl() }}" rel="next">Berikutnya</a>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </main>

    @include('layouts.partials.footer-pelapor')
    @include('layouts.partials.navigasi-mobile')
</div>
@endsection
