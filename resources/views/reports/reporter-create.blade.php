@extends('layouts.fasilitasqu')

@section('title', 'PEL-05 Form Laporan Kerusakan — FasilitasQu')
@section('page-code', 'PEL-05')

@section('content')
@php
    $selectedFacility = $facilities->firstWhere('id', old('facility_id', $selectedFacilityId));
@endphp
<div class="reporter-app">
    @include('layouts.partials.navbar-pelapor')

    <main class="reporter-main" data-layer="Konten/Halaman Pelapor" data-layer-id="PEL-05-layer-3">
        <div class="page-enter">
            <div class="breadcrumb" data-layer="Navigasi/Breadcrumb" data-layer-id="PEL-05-layer-4">
                <span><a class="text-link" href="{{ route('dashboard.masyarakat') }}">Beranda</a></span>
                <span> / Laporkan Kerusakan</span>
            </div>
            <div class="page-heading" data-layer="Header/Judul Halaman" data-layer-id="PEL-05-layer-5">
                <div>
                    <h1 class="title title--1">Laporkan Kerusakan</h1>
                    <p class="muted">Ceritakan kerusakan yang kamu temukan. Laporanmu membantu kampus menjadi lebih baik.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="panel" role="alert">
                    <strong>Periksa kembali isian berikut:</strong>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            @if ($facilities->isEmpty())
                <div class="panel" role="status">
                    <p><strong>Belum ada fasilitas yang tersedia untuk dilaporkan.</strong></p>
                    <p class="muted">Silakan hubungi admin atau tunggu fasilitas ditambahkan.</p>
                </div>
            @endif

            <form method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data" data-layer="Form" data-layer-id="PEL-05-layer-7">
                @csrf
                <div class="form-layout">
                    <div class="form-main panel" data-layer="Panel/Konten" data-layer-id="PEL-05-layer-8">
                        <section class="form-section" data-layer="Form/Bagian" data-layer-id="PEL-05-layer-9">
                            <div class="form-section-heading">
                                <span class="form-step">01</span>
                                <div>
                                    <h2 class="title title--4">Fasilitas</h2>
                                    <p class="muted">Pilih fasilitas yang ingin dilaporkan.</p>
                                </div>
                            </div>
                            <div class="form-section-content">
                                <div class="field">
                                    <label for="facility_id">Fasilitas kampus</label>
                                    <div class="select-wrap">
                                        <select id="facility_id" name="facility_id" required>
                                            <option value="">Pilih fasilitas kampus</option>
                                            @foreach ($facilities as $facility)
                                                <option value="{{ $facility->id }}" @selected((string) old('facility_id', $selectedFacilityId) === (string) $facility->id) data-name="{{ $facility->name }}" data-building="{{ $facility->building }}" data-category="{{ $facility->kategori->name ?? 'Tanpa kategori' }}">
                                                    {{ $facility->kategori->name ?? 'Tanpa kategori' }} — {{ $facility->name }} ({{ $facility->building }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error('facility_id')<small class="field-hint--error">{{ $message }}</small>@enderror
                                </div>
                            </div>
                        </section>

                        <section class="form-section" data-layer="Form/Bagian" data-layer-id="PEL-05-layer-12">
                            <div class="form-section-heading">
                                <span class="form-step">02</span>
                                <div>
                                    <h2 class="title title--4">Deskripsi kerusakan</h2>
                                    <p class="muted">Jelaskan kondisi dan bagian yang mengalami kerusakan.</p>
                                </div>
                            </div>
                            <div class="form-section-content">
                                <div class="field">
                                    <label for="description">Deskripsi</label>
                                    <textarea id="description" name="description" placeholder="Contoh: Pintu toilet tidak bisa ditutup karena engselnya rusak..." rows="4" maxlength="1000" required>{{ old('description') }}</textarea>
                                    @error('description')<small class="field-hint--error">{{ $message }}</small>@enderror
                                </div>
                                <div class="character-counter" aria-live="polite"><span id="description-count">{{ mb_strlen(old('description', '')) }}</span>/1.000 karakter</div>
                            </div>
                        </section>

                        <section class="form-section" data-layer="Form/Bagian" data-layer-id="PEL-05-layer-18">
                            <div class="form-section-heading">
                                <span class="form-step">03</span>
                                <div>
                                    <h2 class="title title--4">Foto bukti</h2>
                                    <p class="muted">Tambahkan foto yang menunjukkan kerusakan dengan jelas.</p>
                                </div>
                            </div>
                            <div class="form-section-content">
                                <label class="upload-dropzone" for="photos">
                                    <span class="upload-icon" aria-hidden="true">＋</span>
                                    <span class="button button--ghost button--md">Klik untuk unggah</span>
                                    <span class="muted">Format JPG/PNG/WEBP · Maksimal 5 foto, 5 MB per foto</span>
                                </label>
                                <input class="visually-hidden" id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                                @error('photos')<small class="field-hint--error">{{ $message }}</small>@enderror
                                @error('photos.*')<small class="field-hint--error">{{ $message }}</small>@enderror
                            </div>
                        </section>
                    </div>

                    <aside class="form-aside" data-layer="Panel/Samping" data-layer-id="PEL-05-layer-26">
                        <section class="panel form-summary" data-layer="Panel/Konten" data-layer-id="PEL-05-layer-27">
                            <div class="panel-heading">
                                <h2 class="title title--4">Ringkasan Fasilitas</h2>
                                <span aria-hidden="true">⌖</span>
                            </div>
                            <div class="panel-body" id="facility-summary-details" @if (!$selectedFacility) hidden @endif>
                                <strong id="facility-summary-name">{{ $selectedFacility?->name }}</strong>
                                <p class="muted" id="facility-summary-building">{{ $selectedFacility?->building }}</p>
                                <p class="muted" id="facility-summary-category">{{ $selectedFacility?->kategori->name ?? '' }}</p>
                            </div>
                            <div class="form-summary-placeholder" id="facility-summary-placeholder" @if ($selectedFacility) hidden @endif>
                                <span aria-hidden="true">⌖</span>
                                <p>Pilih fasilitas untuk melihat ringkasannya di sini.</p>
                            </div>
                        </section>
                        <div class="tips-card">
                            <span aria-hidden="true">ⓘ</span>
                            <h2 class="title title--4">Laporan yang baik, lebih cepat ditindaklanjuti.</h2>
                            <ul>
                                <li>Pastikan fasilitas yang dipilih sesuai.</li>
                                <li>Jelaskan kerusakan secara singkat dan jelas.</li>
                                <li>Gunakan foto yang terang dan fokus.</li>
                                <li>Hindari menyertakan data pribadi.</li>
                            </ul>
                        </div>
                        <p class="privacy-note">Laporan akan diperiksa admin sebelum ditindaklanjuti.</p>
                    </aside>
                </div>

                <div class="form-bottom" data-layer="Form/Aksi" data-layer-id="PEL-05-layer-32">
                    <span>Pastikan semua informasi sudah benar.</span>
                    <div class="button-row">
                        <a class="button button--ghost button--md" href="{{ route('dashboard.masyarakat') }}">Batal</a>
                        <button class="button button--primary button--lg" type="submit" @disabled($facilities->isEmpty())>Kirim Laporan</button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    @include('layouts.partials.footer-pelapor')
    @include('layouts.partials.navigasi-mobile')
</div>
<script>
    (() => {
        const facilitySelect = document.querySelector("#facility_id");
        const summary = document.querySelector("#facility-summary-details");
        const placeholder = document.querySelector("#facility-summary-placeholder");
        const description = document.querySelector("#description");
        const count = document.querySelector("#description-count");

        facilitySelect?.addEventListener("change", () => {
            const option = facilitySelect.selectedOptions[0];
            const selected = Boolean(option && option.value);
            summary.hidden = !selected;
            placeholder.hidden = selected;
            if (!selected) return;

            document.querySelector("#facility-summary-name").textContent = option.dataset.name;
            document.querySelector("#facility-summary-building").textContent = option.dataset.building;
            document.querySelector("#facility-summary-category").textContent = option.dataset.category;
        });

        description?.addEventListener("input", () => {
            count.textContent = description.value.length.toLocaleString("id-ID");
        });
    })();
</script>
@endsection
