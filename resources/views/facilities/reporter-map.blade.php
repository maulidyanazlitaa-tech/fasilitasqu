@extends('layouts.fasilitasqu')

@section('title', 'PEL-03 Peta Fasilitas — FasilitasQu')
@section('page-code', 'PEL-03')

@section('content')
@php
    $conditionLabels = ['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan'];
    $conditionClasses = ['baik' => 'condition--good', 'rusak' => 'condition--broken', 'dalam_perbaikan' => 'condition--repair'];
    $latitude = $selectedFacility?->latitude;
    $longitude = $selectedFacility?->longitude;
    $mapUrl = $selectedFacility && $latitude !== null && $longitude !== null
        ? 'https://www.openstreetmap.org/export/embed.html?bbox='
            .((float) $longitude - 0.003).','.((float) $latitude - 0.003).','
            .((float) $longitude + 0.003).','.((float) $latitude + 0.003)
            .'&layer=mapnik&marker='.$latitude.','.$longitude
        : 'https://www.openstreetmap.org/export/embed.html?bbox=103.510856,-1.622250,103.530856,-1.602250&layer=mapnik';
@endphp
<div class="reporter-app">
    @include('layouts.partials.navbar-pelapor')

    <main class="reporter-main" data-layer="Konten/Halaman Pelapor" data-layer-id="PEL-03-layer-3">
        <div class="page-enter">
            <div class="page-heading" data-layer="Header/Judul Halaman" data-layer-id="PEL-03-layer-4">
                <div>
                    <h1 class="title title--1">Peta Fasilitas</h1>
                    <p class="muted">Jelajahi lokasi dan kondisi fasilitas di kampus.</p>
                </div>
                <div class="page-heading-actions">
                    <div class="view-toggle">
                        <a class="button button--ghost button--sm" href="{{ route('facilities.public.index') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"></rect><rect width="7" height="7" x="14" y="3" rx="1"></rect><rect width="7" height="7" x="14" y="14" rx="1"></rect><rect width="7" height="7" x="3" y="14" rx="1"></rect></svg>
                            Daftar
                        </a>
                        <a class="button button--primary button--sm" href="{{ route('facilities.public.map') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"></path><path d="M15 5.764v15"></path><path d="M9 3.236v15"></path></svg>
                            Peta
                        </a>
                    </div>
                </div>
            </div>

            <div class="map-layout">
                <aside class="map-list-panel" data-layer="Peta/Daftar Fasilitas" data-layer-id="PEL-03-layer-6">
                    <form method="GET" action="{{ route('facilities.public.map') }}" data-auto-submit-filter>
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
                                <select aria-label="Kategori" name="category_id">
                                    <option value="">Semua Kategori</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                            </div>
                        </div>
                        <div class="map-filters-row">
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
                                    <select aria-label="Kondisi" name="condition_status">
                                        <option value="">Semua Kondisi</option>
                                        <option value="baik" @selected(request('condition_status') === 'baik')>Baik</option>
                                        <option value="dalam_perbaikan" @selected(request('condition_status') === 'dalam_perbaikan')>Dalam Perbaikan</option>
                                        <option value="rusak" @selected(request('condition_status') === 'rusak')>Rusak</option>
                                    </select>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
                                </div>
                            </div>
                        </div>
                        <button class="visually-hidden" type="submit">Terapkan filter fasilitas</button>
                    </form>

                    <div class="map-list-count">{{ $facilities->count() }} fasilitas di sekitar kampus</div>
                    <div class="map-facility-list">
                        @forelse ($facilities as $facility)
                            <a class="map-facility-item {{ $selectedFacility?->id === $facility->id ? 'is-selected' : '' }}" href="{{ route('facilities.public.map', array_merge(request()->except('facility_id'), ['facility_id' => $facility->id])) }}">
                                <img alt="" src="{{ asset('fotokampus/unja-fasilitas.jpg') }}">
                                <span>
                                    <strong>{{ $facility->name }}</strong>
                                    <small>
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle></svg>
                                        {{ $facility->building }}
                                    </small>
                                    <span class="badge condition {{ $conditionClasses[$facility->condition_status] ?? 'condition--good' }}">
                                        <span class="badge-dot"></span>{{ $conditionLabels[$facility->condition_status] ?? $facility->condition_status }}
                                    </span>
                                </span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                            </a>
                        @empty
                            <div class="empty-state">
                                <p class="muted">Belum ada fasilitas untuk ditampilkan.</p>
                            </div>
                        @endforelse
                    </div>
                    <div class="map-legend">
                        <span><i></i>Baik</span><span><i class="broken"></i>Rusak / dalam perbaikan</span>
                    </div>
                </aside>

                <section class="campus-map" data-layer="Peta/Kanvas" data-layer-id="PEL-03-layer-11" aria-label="Peta lokasi kampus">
                    <iframe id="facility-map-frame" title="Peta fasilitas kampus" src="{{ $mapUrl }}" data-default-src="{{ $mapUrl }}" loading="lazy" style="width: 100%; height: 100%; min-height: 500px; border: 0;"></iframe>
                    <div class="map-location-tag">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 12h4"></path><path d="M10 8h4"></path><path d="M14 21v-3a2 2 0 0 0-4 0v3"></path><path d="M6 10H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-2"></path><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16"></path></svg>
                        Kampus Mendalo
                    </div>
                    <div class="map-controls" role="group" aria-label="Kontrol peta">
                        <button class="button button--ghost button--sm" type="button" data-map-action="zoom-in" aria-label="Perbesar peta">+</button>
                        <button class="button button--ghost button--sm" type="button" data-map-action="zoom-out" aria-label="Perkecil peta">−</button>
                        <button class="button button--ghost button--sm" type="button" data-map-action="reset" aria-label="Pusatkan peta kampus">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="M12 2v2"></path><path d="M12 20v2"></path><path d="m4.93 4.93 1.42 1.42"></path><path d="m17.65 17.65 1.42 1.42"></path><path d="M2 12h2"></path><path d="M20 12h2"></path><path d="m6.35 17.65-1.42 1.42"></path><path d="m19.07 4.93-1.42 1.42"></path></svg>
                        </button>
                    </div>
                    @if ($selectedFacility)
                        <div class="map-popup">
                            <span class="badge condition {{ $conditionClasses[$selectedFacility->condition_status] ?? 'condition--good' }}">
                                <span class="badge-dot"></span>{{ $conditionLabels[$selectedFacility->condition_status] ?? $selectedFacility->condition_status }}
                            </span>
                            <h2 class="title title--4">{{ $selectedFacility->name }}</h2>
                            <p class="muted">{{ $selectedFacility->building }}</p>
                            @if ($selectedFacility->latitude === null || $selectedFacility->longitude === null)
                                <p class="muted">Koordinat fasilitas ini belum diatur.</p>
                            @endif
                            <div class="button-row">
                                <a class="button button--outline button--sm" href="{{ route('facilities.public.show', $selectedFacility) }}">Detail</a>
                                @if (auth()->user()->canSubmitReports())
                                    <a class="button button--primary button--sm" href="{{ route('reports.create', ['facility_id' => $selectedFacility->id]) }}">Laporkan</a>
                                @endif
                            </div>
                        </div>
                    @endif
                    <div class="map-attribution">Peta OpenStreetMap · Lokasi fasilitas ditandai jika koordinat tersedia</div>
                </section>
            </div>
        </div>
    </main>

    @include('layouts.partials.footer-pelapor')
    @include('layouts.partials.navigasi-mobile')
</div>
<script>
    (() => {
        const filterForm = document.querySelector("[data-auto-submit-filter]");
        if (filterForm) {
            filterForm.querySelectorAll("select").forEach((select) => {
                select.addEventListener("change", () => filterForm.requestSubmit());
            });
            filterForm.querySelector('input[type="search"]')?.addEventListener("search", () => filterForm.requestSubmit());
        }

        const frame = document.querySelector("#facility-map-frame");
        if (!frame) return;

        document.querySelectorAll("[data-map-action]").forEach((button) => {
            button.addEventListener("click", () => {
                if (button.dataset.mapAction === "reset") {
                    frame.src = frame.dataset.defaultSrc;
                    return;
                }

                const url = new URL(frame.src);
                const bounds = (url.searchParams.get("bbox") || "").split(",").map(Number);
                if (bounds.length !== 4 || bounds.some(Number.isNaN)) return;

                const factor = button.dataset.mapAction === "zoom-in" ? 0.6 : 1.6;
                const centerLongitude = (bounds[0] + bounds[2]) / 2;
                const centerLatitude = (bounds[1] + bounds[3]) / 2;
                const halfWidth = ((bounds[2] - bounds[0]) * factor) / 2;
                const halfHeight = ((bounds[3] - bounds[1]) * factor) / 2;

                url.searchParams.set("bbox", [
                    centerLongitude - halfWidth,
                    centerLatitude - halfHeight,
                    centerLongitude + halfWidth,
                    centerLatitude + halfHeight,
                ].join(","));
                frame.src = url.toString();
            });
        });
    })();
</script>
@endsection
