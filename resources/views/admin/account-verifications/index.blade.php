@extends('layouts.fasilitasqu')

@section('title', 'Verifikasi Akun Pelapor — FasilitasQu')
@section('page-code', 'ADM-VERIFIKASI')

@section('content')
<div class="dashboard-app">
    @include('layouts.partials.sidebar-admin')

    <div class="dashboard-body">
        @include('layouts.partials.topbar-admin')

        <main class="dashboard-main">
            <div class="page-enter">
                <div class="page-heading">
                    <div>
                        <div class="eyebrow">PENGELOLAAN AKUN</div>
                        <h1 class="title title--1">Verifikasi Akun Pelapor</h1>
                        <p class="muted">Periksa NIM melalui sumber resmi UNJA sebelum menyetujui akun.</p>
                    </div>
                </div>

                @if (session('success'))
                    <p role="status">{{ session('success') }}</p>
                @endif

                @if ($errors->any())
                    <div role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="panel">
                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>NIM</th>
                                    <th>Email</th>
                                    <th>Status Akun</th>
                                    <th>Keputusan Admin</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $user)
                                    <tr>
                                        <td>{{ $user->name }}</td>
                                        <td>{{ $user->nim }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>Menunggu pemeriksaan NIM</td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.account-verifications.decide', $user) }}">
                                                @csrf
                                                <label>
                                                    Alasan jika ditolak
                                                    <input
                                                        type="text"
                                                        name="rejection_reason"
                                                        maxlength="1000"
                                                        placeholder="Minimal 5 karakter"
                                                    >
                                                </label>
                                                <button
                                                    class="button button--primary button--sm"
                                                    type="submit"
                                                    name="decision"
                                                    value="approved"
                                                >
                                                    Setujui
                                                </button>
                                                <button
                                                    class="button button--outline button--sm"
                                                    type="submit"
                                                    name="decision"
                                                    value="rejected"
                                                >
                                                    Tolak
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5">Tidak ada akun yang menunggu verifikasi NIM.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $users->links() }}
                </div>

                <section class="app-section">
                    <div class="section-bar">
                        <div>
                            <h2 class="title title--3">Antrian Verifikasi Laporan Fasilitas</h2>
                            <p class="muted">
                                Periksa kelengkapan dan validitas laporan sebelum ditindaklanjuti.
                            </p>
                        </div>
                        <span class="queue-count">
                            <span class="accent-dot"></span>
                            {{ $pendingReportCount }} laporan menunggu
                        </span>
                    </div>

                    <div class="panel">
                        <form
                            class="filter-bar"
                            method="GET"
                            action="{{ route('admin.account-verifications.index') }}"
                        >
                            <div class="field search-field">
                                <label class="visually-hidden" for="report-search">
                                    Cari nomor laporan, pelapor, atau fasilitas
                                </label>
                                <div class="input-wrap">
                                    <input
                                        id="report-search"
                                        class="has-icon"
                                        type="search"
                                        name="search"
                                        value="{{ $search }}"
                                        placeholder="Cari nomor, pelapor, atau fasilitas..."
                                    >
                                </div>
                            </div>
                            <div class="field">
                                <label class="visually-hidden" for="report-category">Kategori</label>
                                <div class="select-wrap">
                                    <select id="report-category" name="category_id">
                                        <option value="">Semua Kategori</option>
                                        @foreach ($categories as $category)
                                            <option
                                                value="{{ $category->id }}"
                                                @selected((string) $categoryId === (string) $category->id)
                                            >
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="field">
                                <label class="visually-hidden" for="report-date">Tanggal laporan</label>
                                <div class="select-wrap">
                                    <select id="report-date" name="report_date">
                                        <option value="">Semua Tanggal</option>
                                        @foreach ($reportDates as $date)
                                            <option
                                                value="{{ $date }}"
                                                @selected($reportDate === $date)
                                            >
                                                {{ \Illuminate\Support\Carbon::parse($date)->format('d M Y') }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <button class="button button--outline button--sm" type="submit">Filter</button>
                            @if ($search !== '' || $categoryId || $reportDate)
                                <a
                                    class="button button--ghost button--sm"
                                    href="{{ route('admin.account-verifications.index') }}"
                                >
                                    Reset
                                </a>
                            @endif
                        </form>

                        <div class="table-scroll">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>No. Laporan</th>
                                        <th>Pelapor</th>
                                        <th>Fasilitas</th>
                                        <th>Kategori</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($pendingReports as $report)
                                        <tr>
                                            <td>#{{ $report->id }}</td>
                                            <td>
                                                <div class="table-person">
                                                    <span class="avatar avatar--small">
                                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($report->user?->name ?? '?', 0, 1)) }}
                                                    </span>
                                                    {{ $report->user?->name ?? 'Pelapor tidak tersedia' }}
                                                </div>
                                            </td>
                                            <td>
                                                <strong>{{ $report->fasilitas?->name ?? 'Fasilitas tidak tersedia' }}</strong>
                                                <span class="table-sub">
                                                    {{ $report->fasilitas?->building ?? '' }}
                                                    @if ($report->description)
                                                        {{ \Illuminate\Support\Str::limit($report->description, 70) }}
                                                    @endif
                                                </span>
                                            </td>
                                            <td>{{ $report->fasilitas?->kategori?->name ?? '—' }}</td>
                                            <td>{{ $report->created_at?->format('d M Y') ?? '—' }}</td>
                                            <td>
                                                <span class="badge badge--waiting">
                                                    Menunggu Verifikasi
                                                </span>
                                            </td>
                                            <td class="text-right">
                                                <a
                                                    class="button button--outline button--sm"
                                                    href="{{ route('admin.reports.index', ['status' => 'menunggu_verifikasi', 'report_id' => $report->id]) }}"
                                                >
                                                    Periksa
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M7 7h10v10"></path>
                                                        <path d="M7 17 17 7"></path>
                                                    </svg>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="muted">
                                                Tidak ada laporan fasilitas yang menunggu verifikasi.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="pagination">
                            <span>
                                {{ $pendingReports->total() }} laporan dalam antrean verifikasi
                            </span>
                            <div>
                                <span>
                                    Halaman {{ $pendingReports->currentPage() }} /
                                    {{ max(1, $pendingReports->lastPage()) }}
                                </span>
                                @if ($pendingReports->previousPageUrl())
                                    <a class="button button--outline button--sm" href="{{ $pendingReports->previousPageUrl() }}" rel="prev">
                                        Sebelumnya
                                    </a>
                                @endif
                                @if ($pendingReports->nextPageUrl())
                                    <a class="button button--outline button--sm" href="{{ $pendingReports->nextPageUrl() }}" rel="next">
                                        Berikutnya
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </main>
    </div>
</div>
@endsection
