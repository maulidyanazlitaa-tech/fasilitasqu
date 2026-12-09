@extends('layouts.fasilitasqu')

@section('title', 'PTG-01b Riwayat Selesai â€” FasilitasQu')
@section('page-code', 'PTG-01b')

@section('content')

    <!-- PTG-01b Riwayat Selesai â€” setiap data-layer adalah layer HTML yang dapat diperiksa. -->
    <div class="dashboard-app">
@include('layouts.partials.sidebar-petugas')

      <div class="dashboard-body">
@include('layouts.partials.topbar-petugas')

        <main class="dashboard-main" data-layer="Konten/Halaman Dashboard" data-layer-id="PTG-01b-layer-6">
          <div class="page-enter">
            <div data-screen="PTG-01b Riwayat Selesai â€” Desktop">
              <div class="page-heading" data-layer="Header/Judul Halaman" data-layer-id="PTG-01b-layer-7">
                <div>
                  <div class="eyebrow">RUANG KERJA PETUGAS</div>
                  <h1 class="title title--1" data-layer="Teks/Judul Utama â€” Riwayat Selesai" data-layer-id="PTG-01b-layer-8">
                    Riwayat Selesai
                  </h1>
                  <p class="muted">Daftar perbaikan fasilitas yang telah diselesaikan.</p>
                </div>
              </div>
              <div class="kpi-grid kpi-grid--3" data-layer="Grid/KPI" data-layer-id="PTG-01b-layer-9">
                <div class="kpi-card kpi-card--accent" data-layer="Card/KPI" data-layer-id="PTG-01b-layer-10">
                  <div class="kpi-top">
                    <span>Tugas Baru</span>
                    <div class="icon-box">
                      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-list-checks" aria-hidden="true">
                        <path d="M13 5h8"></path>
                        <path d="M13 12h8"></path>
                        <path d="M13 19h8"></path>
                        <path d="m3 17 2 2 4-4"></path>
                        <path d="m3 7 2 2 4-4"></path>
                      </svg>
                    </div>
                  </div>
                  <div class="kpi-value">{{ $verifiedReports }}</div>
                  <p>Siap diambil dan ditangani</p>
                </div>
                <div class="kpi-card" data-layer="Card/KPI" data-layer-id="PTG-01b-layer-11">
                  <div class="kpi-top">
                    <span>Dalam Penanganan</span>
                    <div class="icon-box">
                      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-wrench" aria-hidden="true">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.106-3.105c.32-.322.863-.22.983.218a6 6 0 0 1-8.259 7.057l-7.91 7.91a1 1 0 0 1-2.999-3l7.91-7.91a6 6 0 0 1 7.057-8.259c.438.12.54.662.219.984z"></path>
                      </svg>
                    </div>
                  </div>
                  <div class="kpi-value">{{ $inProgressReports }}</div>
                  <p>Perbaikan yang sedang dikerjakan</p>
                </div>
                <div class="kpi-card" data-layer="Card/KPI" data-layer-id="PTG-01b-layer-12">
                  <div class="kpi-top">
                    <span>Selesai</span>
                    <div class="icon-box">
                      <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check-check" aria-hidden="true">
                        <path d="M18 6 7 17l-5-5"></path>
                        <path d="m22 10-7.5 7.5L13 16"></path>
                      </svg>
                    </div>
                  </div>
                  <div class="kpi-value">{{ $completedReports }}</div>
                  <p>Fasilitas sudah kembali berfungsi</p>
                </div>
              </div>
              <section class="panel app-section" data-layer="Panel/Konten" data-layer-id="PTG-01b-layer-13">
                <div class="panel-heading" data-layer="Panel/Judul" data-layer-id="PTG-01b-layer-14">
                  <div>
                    <h4 class="title title--4" data-layer="Teks/Judul Kartu â€” Tugas yang Telah Selesai" data-layer-id="PTG-01b-layer-15">
                      Tugas yang Telah Selesai
                    </h4>
                    <p class="muted">Riwayat penanganan tercatat dan dapat ditelusuri.</p>
                  </div>
                  <span class="subtle-count">{{ $reports->total() }} tugas</span>
                </div>
                <div class="table-scroll" data-layer="Tabel" data-layer-id="PTG-01b-layer-18">
                  <table class="data-table task-table">
                    <thead>
                      <tr>


                        <th>Prioritas</th>
                        <th>Fasilitas</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                      </tr>
                    </thead>
                    <tbody>
                      @forelse ($reports as $report)
                        @php
                          $level = strtolower($report->priority?->priority_level ?? '');
                          $levelClass = in_array($level, ['tinggi', 'sedang', 'rendah'], true)
                            ? $level
                            : '';
                        @endphp
                        <tr>
                          <td>
                            @if ($levelClass)
                              <span class="badge priority priority--{{ $levelClass }}">
                                <span class="badge-dot"></span>{{ ucfirst($levelClass) }}
                              </span>
                            @else
                              <span class="badge">Belum ditentukan</span>
                            @endif
                          </td>
                          <td>
                            <strong>{{ $report->fasilitas?->name ?? 'Fasilitas tidak tersedia' }}</strong>
                            <span class="table-sub">LP-{{ str_pad((string) $report->id, 4, '0', STR_PAD_LEFT) }} · {{ $report->description }}</span>
                          </td>
                          <td><span class="location-inline">{{ $report->fasilitas?->building ?? '-' }}</span></td>
                          <td><span class="badge badge--done">Selesai</span></td>
                          <td><a class="button button--outline button--sm" href="{{ route('reports.show', $report) }}">Detail</a></td>
                        </tr>
                      @empty
                        <tr>
                          <td colspan="5" class="text-center">Belum ada tugas yang selesai.</td>
                        </tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
                <div class="table-summary">{{ $reports->count() }} dari {{ $reports->total() }} tugas ditampilkan</div>
                @if ($reports->hasPages())
                  <div class="pagination">
                    <span>Halaman {{ $reports->currentPage() }} / {{ $reports->lastPage() }}</span>
                    <div>
                      @if ($reports->previousPageUrl())<a class="button button--outline button--sm" href="{{ $reports->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
                      @if ($reports->nextPageUrl())<a class="button button--outline button--sm" href="{{ $reports->nextPageUrl() }}" rel="next">Berikutnya</a>@endif
                    </div>
                  </div>
                @endif
              </section>
            </div>
          </div>
        </main>
@include('layouts.partials.footer-petugas')
      </div>
    </div>
@endsection
