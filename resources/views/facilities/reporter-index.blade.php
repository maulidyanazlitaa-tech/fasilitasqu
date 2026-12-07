@extends('layouts.fasilitasqu')

@section('title', 'PEL-02 Daftar Fasilitas — FasilitasQu')
@section('page-code', 'PEL-02')

@section('content')
@php
    $conditionLabels = ['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan'];
    $conditionClasses = ['baik' => 'condition--good', 'rusak' => 'condition--broken', 'dalam_perbaikan' => 'condition--repair'];
@endphp
<div class="reporter-app">
    @include('layouts.partials.navbar-pelapor')

    <main class="reporter-main" data-layer="Konten/Halaman Pelapor" data-layer-id="PEL-02-layer-3">
        <div class="page-enter">
            <div class="page-heading" data-layer="Header/Judul Halaman" data-layer-id="PEL-02-layer-4">
                <div>
                    <div class="eyebrow">KENALI KAMPUSMU</div>
                    <h1 class="title title--1">Fasilitas Kampus</h1>
                    <p class="muted">Temukan fasilitas, lihat kondisinya, dan laporkan jika ada kerusakan.</p>
                </div>
                <div class="page-heading-actions">
                    <div class="view-toggle">
                        <a class="button button--primary button--sm" href="{{ route('facilities.public.index') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"></rect><rect width="7" height="7" x="14" y="3" rx="1"></rect><rect width="7" height="7" x="14" y="14" rx="1"></rect><rect width="7" height="7" x="3" y="14" rx="1"></rect></svg>
                            Daftar
                        </a>
                        <a class="button button--ghost button--sm" href="{{ route('facilities.public.map') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"></path><path d="M15 5.764v15"></path><path d="M9 3.236v15"></path></svg>
                            Peta
                        </a>
                    </div>
                </div>
            </div>

            <form method="GET" action="{{ route('facilities.public.index') }}" class="filter-bar" data-auto-submit-filter data-layer="Kontrol/Pencarian &amp; Filter" data-layer-id="PEL-02-layer-6">
                <div class="field search-field">
                    <div class="input-wrap">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-search field-icon" aria-hidden="true">
                            <path d="m21 21-4.34-4.34"></path><circle cx="11" cy="11" r="8"></circle>
                        </svg>
                        <input aria-label="Cari fasilitas" placeholder="Cari fasilitas..." name="search" type="search" value="{{ request('search') }}" class="has-icon">
                    </div>
                </div>
                <div class="field">
                    <div class="select-wrap">
                        <select aria-label="Kategori fasilitas" name="category_id">
                            <option value="">Semua Kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                    </div>
                </div>
                <div class="field">
                    <div class="select-wrap">
                        <select aria-label="Gedung" name="building">
                            <option value="">Semua Gedung</option>
                            @foreach ($buildings as $building)
                                <option value="{{ $building }}" @selected(request('building') === $building)>{{ $building }}</option>
                            @endforeach
                        </select>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                    </div>
                </div>
                <div class="field">
                    <div class="select-wrap">
                        <select aria-label="Kondisi fasilitas" name="condition_status">
                            <option value="">Semua Kondisi</option>
                            <option value="baik" @selected(request('condition_status') === 'baik')>Baik</option>
                            <option value="dalam_perbaikan" @selected(request('condition_status') === 'dalam_perbaikan')>Dalam Perbaikan</option>
                            <option value="rusak" @selected(request('condition_status') === 'rusak')>Rusak</option>
                        </select>
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                    </div>
                </div>
                <button class="visually-hidden" type="submit">Terapkan filter fasilitas</button>
            </form>

            <div class="results-label">{{ $facilities->total() }} fasilitas ditemukan</div>
            <div class="card-grid" data-layer="Grid/Kartu" data-layer-id="PEL-02-layer-11">
                @forelse ($facilities as $facility)
                    <article class="facility-card" data-layer="Card/Fasilitas">
                        <div class="facility-card-photo">
                            <img alt="Area kampus untuk {{ $facility->name }}" loading="lazy" src="{{ asset('fotokampus/unja-fasilitas.jpg') }}">
                            <span class="badge condition {{ $conditionClasses[$facility->condition_status] ?? 'condition--good' }}">
                                <span class="badge-dot"></span>{{ $conditionLabels[$facility->condition_status] ?? $facility->condition_status }}
                            </span>
                        </div>
                        <div class="facility-card-body">
                            <div class="facility-card-category">{{ $facility->kategori->name ?? 'Tanpa kategori' }}</div>
                            <h2 class="title title--4"><a class="text-link" href="{{ route('facilities.public.show', $facility) }}">{{ $facility->name }}</a></h2>
                            <p class="facility-card-location">
                                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-map-pin" aria-hidden="true">
                                    <path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle>
                                </svg>{{ $facility->building }}
                            </p>
                            <div class="facility-card-actions">
                                <a class="button button--outline button--sm" href="{{ route('facilities.public.show', $facility) }}">
                                    Detail
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h10v10"></path><path d="M7 17 17 7"></path></svg>
                                </a>
                                @if (auth()->user()->canSubmitReports())
                                    <a class="button button--primary button--sm" href="{{ route('reports.create', ['facility_id' => $facility->id]) }}">
                                        Laporkan
                                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="panel empty-state">
                        <div class="empty-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 21h18"></path><path d="M5 21V7l8-4v18"></path><path d="M19 21V11l-6-4"></path>
                            </svg>
                        </div>
                        <h2 class="title title--3">Belum ada fasilitas</h2>
                        <p class="muted">Fasilitas kampus akan tampil di sini setelah ditambahkan oleh admin.</p>
                    </div>
                @endforelse
            </div>

            @if ($facilities->hasPages())
                <div class="pagination" data-layer="Navigasi/Pagination" data-layer-id="PEL-02-layer-24">
                    <span class="muted">Menampilkan {{ $facilities->firstItem() }}–{{ $facilities->lastItem() }} dari {{ $facilities->total() }} data</span>
                    <div>
                        @if ($facilities->previousPageUrl())<a class="button button--outline button--sm" href="{{ $facilities->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
                        @if ($facilities->nextPageUrl())<a class="button button--outline button--sm" href="{{ $facilities->nextPageUrl() }}" rel="next">Berikutnya</a>@endif
                    </div>
                </div>
            @endif
        </div>
    </main>

    @include('layouts.partials.footer-pelapor')
    @include('layouts.partials.navigasi-mobile')
</div>
<script>
    (() => {
        const form = document.querySelector("[data-auto-submit-filter]");
        if (!form) return;

        form.querySelectorAll("select").forEach((select) => {
            select.addEventListener("change", () => form.requestSubmit());
        });

        const search = form.querySelector('input[type="search"]');
        search?.addEventListener("search", () => form.requestSubmit());
    })();
</script>
@endsection
