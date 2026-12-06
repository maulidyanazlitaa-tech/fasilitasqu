@extends('layouts.fasilitasqu')

@section('title', 'Beranda Pelapor — FasilitasQu')
@section('page-code', 'PEL-01')

@section('content')
@php
    $reportStatusLabels = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'terverifikasi' => 'Terverifikasi',
        'dalam_penanganan' => 'Dalam Penanganan',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];
    $reportStatusClasses = [
        'menunggu_verifikasi' => 'badge--waiting',
        'terverifikasi' => 'badge--verified',
        'dalam_penanganan' => 'badge--progress',
        'selesai' => 'badge--done',
        'ditolak' => 'badge--rejected',
    ];
    $conditionLabels = ['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan'];
    $conditionClasses = ['baik' => 'condition--good', 'rusak' => 'condition--broken', 'dalam_perbaikan' => 'condition--repair'];
@endphp
<div class="reporter-app">
    @include('layouts.partials.navbar-pelapor')

    <main class="reporter-main">
        <div class="page-enter">
            <section class="reporter-welcome">
                <div>
                    <div class="eyebrow">RUANG PEDULI KAMPUS</div>
                    <h1 class="title title--1">Halo, {{ $user->name }}<span class="greeting-dot">.</span></h1>
                    <p>Senang melihatmu kembali. Mari jaga fasilitas kampus bersama.</p>
                </div>
                @if ($user->canSubmitReports())
                    <a class="button button--primary button--lg" href="{{ route('reports.create') }}">Laporkan Kerusakan</a>
                @endif
            </section>

            @php
                $accountStatusLabel = match ($user->account_status) {
                    'approved' => 'Sudah Terverifikasi',
                    'rejected' => 'Verifikasi Ditolak',
                    default => 'Menunggu Verifikasi',
                };
                $accountStatusClass = match ($user->account_status) {
                    'approved' => 'badge--verified',
                    'rejected' => 'badge--rejected',
                    default => 'badge--waiting',
                };
            @endphp
            <section class="panel account-verification-panel" role="status">
                <div class="account-verification-panel__heading">
                    <div>
                        <div class="eyebrow">STATUS AKUN</div>
                        <h2 class="title title--3">Status Verifikasi Akun</h2>
                    </div>
                    <div class="account-verification-panel__status">
                        <span>Status akun</span>
                        <span class="badge {{ $accountStatusClass }}">
                            <span class="badge-dot"></span>
                            {{ $accountStatusLabel }}
                        </span>
                    </div>
                </div>
                @if ($user->account_status === 'approved')
                    <p class="account-verification-panel__message">
                        Akun telah disetujui admin. Kamu sudah dapat membuat laporan.
                    </p>
                @elseif ($user->account_status === 'rejected')
                    @if ($user->account_rejection_reason)
                        <p class="account-verification-panel__message">
                            Alasan penolakan: {{ $user->account_rejection_reason }}
                        </p>
                    @endif
                @else
                    <p class="account-verification-panel__message">
                        Menunggu pemeriksaan NIM oleh admin.
                    </p>
                @endif
            </section>

            <div class="kpi-grid kpi-grid--3">
                <div class="kpi-card kpi-card--accent">
                    <div class="kpi-top"><span>Menunggu Verifikasi</span></div>
                    <div class="kpi-value">{{ $pendingReports }}</div>
                    <p>Laporanmu sedang menunggu pemeriksaan</p>
                </div>
                <div class="kpi-card">
                    <div class="kpi-top"><span>Dalam Penanganan</span></div>
                    <div class="kpi-value">{{ $inProgressReports }}</div>
                    <p>Petugas sedang melakukan perbaikan</p>
                </div>
                <div class="kpi-card">
                    <div class="kpi-top"><span>Selesai</span></div>
                    <div class="kpi-value">{{ $completedReports }}</div>
                    <p>Terima kasih sudah ikut peduli</p>
                </div>
            </div>

            <section class="app-section">
                <div class="section-bar">
                    <div>
                        <h2 class="title title--3">Laporan Terbaru</h2>
                        <p class="muted">Laporan yang dikirim dari akun {{ $user->name }}.</p>
                    </div>
                    <a class="text-link" href="{{ route('reports.index') }}">Lihat Semua</a>
                </div>
                <div class="card-grid">
                    @forelse ($reports as $report)
                        <article class="report-card">
                            <div class="report-card-top">
                                <span class="report-id">#{{ $report->id }}</span>
                                <span class="badge {{ $reportStatusClasses[$report->status] ?? 'badge--waiting' }}">
                                    {{ $reportStatusLabels[$report->status] ?? ucwords(str_replace('_', ' ', $report->status)) }}
                                </span>
                            </div>
                            <h3 class="title title--4">
                                <a class="text-link" href="{{ route('reports.show', $report) }}">{{ $report->fasilitas->name ?? 'Fasilitas tidak tersedia' }}</a>
                            </h3>
                            <p class="muted">{{ \Illuminate\Support\Str::limit($report->description, 100) }}</p>
                            <div class="report-card-footer">
                                <span>{{ $report->created_at?->format('d M Y') ?? '—' }}</span>
                                <a class="text-link" href="{{ route('reports.show', $report) }}">Lihat Detail</a>
                            </div>
                        </article>
                    @empty
                        <div class="panel muted">Kamu belum mengirim laporan.</div>
                    @endforelse
                </div>
            </section>

            <section class="app-section">
                <div class="section-bar">
                    <div>
                        <h2 class="title title--3">Fasilitas yang Perlu Perhatian</h2>
                        <p class="muted">Kondisi fasilitas terkini dari data kampus.</p>
                    </div>
                    <a class="text-link" href="{{ route('facilities.public.index') }}">Lihat Fasilitas</a>
                </div>
                <div class="card-grid">
                    @forelse ($facilities as $facility)
                        <article class="facility-card">
                            <div class="facility-card-body">
                                <div class="facility-card-category">{{ $facility->kategori->name ?? 'Tanpa kategori' }}</div>
                                <h3 class="title title--4">
                                    <a class="text-link" href="{{ route('facilities.public.show', $facility) }}">{{ $facility->name }}</a>
                                </h3>
                                <p class="facility-card-location">{{ $facility->building }}</p>
                                <span class="badge condition {{ $conditionClasses[$facility->condition_status] ?? 'condition--good' }}">
                                    <span class="badge-dot"></span>{{ $conditionLabels[$facility->condition_status] ?? $facility->condition_status }}
                                </span>
                                <div class="facility-card-actions">
                                    <a class="button button--outline button--sm" href="{{ route('facilities.public.show', $facility) }}">Detail</a>
                                    @if ($user->canSubmitReports())
                                        <a class="button button--primary button--sm" href="{{ route('reports.create', ['facility_id' => $facility->id]) }}">Laporkan</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="panel muted">Belum ada fasilitas yang memerlukan perhatian.</div>
                    @endforelse
                </div>
            </section>
                <a class="text-link" href="{{ route('reports.index') }}">Lihat Semua<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right" aria-hidden="true">
                    <path d="M5 12h14"></path>
                    <path d="m12 5 7 7-7 7"></path></svg></a>
              </div>
              <div class="card-grid" data-layer="Grid/Kartu" data-layer-id="PEL-01-layer-11">
                @forelse ($reports as $report)
                  @php
                    $statusLabels = ['menunggu_verifikasi' => 'Menunggu Verifikasi', 'terverifikasi' => 'Terverifikasi', 'dalam_penanganan' => 'Dalam Penanganan', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];
                    $statusClasses = ['menunggu_verifikasi' => 'badge--waiting', 'terverifikasi' => 'badge--verified', 'dalam_penanganan' => 'badge--verified', 'selesai' => 'badge--verified', 'ditolak' => 'badge--rejected'];
                  @endphp
                  <article class="report-card">
                    <div class="report-card-top"><span class="report-id">#{{ $report->id }}</span><span class="badge {{ $statusClasses[$report->status] ?? 'badge--waiting' }}">{{ $statusLabels[$report->status] ?? $report->status }}</span></div>
                    <h4 class="title title--4"><a class="text-link" href="{{ route('reports.show', $report) }}">{{ $report->fasilitas?->name ?? 'Fasilitas tidak tersedia' }}</a></h4>
                    <p class="muted">{{ \Illuminate\Support\Str::limit($report->description, 100) }}</p>
                    <div class="report-card-footer"><span>{{ $report->created_at?->format('d M Y') }}</span><a class="text-link" href="{{ route('reports.show', $report) }}">Lihat Detail</a></div>
                  </article>
                @empty
                  <p class="muted">Kamu belum mengirim laporan. Laporan yang dibuat akan tampil di sini.</p>
                @endforelse
              </div></section>
            <section class="app-section" data-layer="Section" data-layer-id="PEL-01-layer-18">
              <div class="section-bar">
                <div>
                  <h3 class="title title--3" data-layer="Teks/Subjudul — Fasilitas yang Perlu Perhatian" data-layer-id="PEL-01-layer-19">
                    Fasilitas yang Perlu Perhatian
                  </h3>
                  <p class="muted">Bantu kami mengenali kerusakan di sekitarmu.</p>
                </div>
                <a class="text-link" href="{{ asset('fasilitasqu/pages/PEL-02.html') }}">Lihat Fasilitas<svg xmlns="http://www.w3.org/2000/svg" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right" aria-hidden="true">
                    <path d="M5 12h14"></path>
                    <path d="m12 5 7 7-7 7"></path></svg></a>
              </div>
              <div class="card-grid" data-layer="Grid/Kartu" data-layer-id="PEL-01-layer-20">
                @forelse ($facilities as $facility)
                  @php
                    $conditionLabel = ['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan'][$facility->condition_status] ?? $facility->condition_status;
                    $conditionClass = $facility->condition_status === 'rusak' ? 'condition--broken' : 'condition--repair';
                  @endphp
                  <article class="facility-card">
                    <div class="facility-card-photo"><img alt="{{ $facility->name }}" loading="lazy" src="{{ asset('fasilitasqu/assets/images/classroom.jpg') }}"><span class="badge condition {{ $conditionClass }}"><span class="badge-dot"></span>{{ $conditionLabel }}</span></div>
                    <div class="facility-card-body">
                      <div class="facility-card-category">{{ $facility->kategori?->name ?? 'Tanpa kategori' }}</div>
                      <h4 class="title title--4"><a class="text-link" href="{{ asset('fasilitasqu/pages/PEL-02.html') }}">{{ $facility->name }}</a></h4>
                      <p class="facility-card-location">{{ $facility->building }}</p>
                      <div class="facility-card-actions"><a class="button button--outline button--sm" href="{{ asset('fasilitasqu/pages/PEL-02.html') }}">Detail</a><a class="button button--primary button--sm" href="{{ route('reports.create', ['facility_id' => $facility->id]) }}">Laporkan</a></div>
                    </div>
                  </article>
                @empty
                  <p class="muted">Belum ada fasilitas yang memerlukan perhatian.</p>
                @endforelse
              </div></section>
          </div>
        </div>
    </main>

    @include('layouts.partials.footer-pelapor')
    @include('layouts.partials.navigasi-mobile')
</div>
@endsection
