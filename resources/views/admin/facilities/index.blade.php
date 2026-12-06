@extends('layouts.fasilitasqu')

@section('title', 'Kelola Fasilitas — FasilitasQu')
@section('page-code', 'ADM-07')

@section('content')
<div class="dashboard-app">
    @include('layouts.partials.sidebar-admin')

    <div class="dashboard-body">
        @include('layouts.partials.topbar-admin')

        <main class="dashboard-main">
            <div class="page-enter">
                <div class="page-heading">
                    <div>
                        <div class="eyebrow">PENGELOLAAN FASILITAS</div>
                        <h1 class="title title--1">Kelola Fasilitas</h1>
                        <p class="muted">Kelola data dan kondisi fasilitas kampus.</p>
                    </div>
                    <div class="page-heading-actions">
                        <a class="button button--primary button--md" href="{{ route('admin.facilities.create') }}">
                            Tambah Fasilitas
                        </a>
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
                    <form class="filter-bar" method="GET" action="{{ route('admin.facilities.index') }}">
                        <div class="field search-field">
                            <label class="visually-hidden" for="facility-search">Cari nama atau gedung fasilitas</label>
                            <input
                                id="facility-search"
                                type="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Cari fasilitas atau gedung..."
                            >
                        </div>
                        <div class="field">
                            <label class="visually-hidden" for="facility-category">Kategori</label>
                            <select id="facility-category" name="category_id">
                                <option value="">Semua Kategori</option>
                                @foreach ($categories as $category)
                                    <option
                                        value="{{ $category->id }}"
                                        @selected((string) request('category_id') === (string) $category->id)
                                    >
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label class="visually-hidden" for="facility-condition">Kondisi</label>
                            <select id="facility-condition" name="condition_status">
                                <option value="">Semua Kondisi</option>
                                @foreach (['baik' => 'Baik', 'rusak' => 'Rusak', 'dalam_perbaikan' => 'Dalam Perbaikan'] as $value => $label)
                                    <option value="{{ $value }}" @selected(request('condition_status') === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button class="button button--outline button--sm" type="submit">Filter</button>
                        @if (request()->hasAny(['search', 'category_id', 'condition_status']))
                            <a class="button button--ghost button--sm" href="{{ route('admin.facilities.index') }}">Reset</a>
                        @endif
                        <span class="filter-total">{{ $facilities->total() }} fasilitas</span>
                    </form>

                    <div class="table-scroll">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nama Fasilitas</th>
                                    <th>Kategori</th>
                                    <th>Gedung</th>
                                    <th>Koordinat</th>
                                    <th>Kondisi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($facilities as $facility)
                                    @php
                                        $conditionLabels = [
                                            'baik' => 'Baik',
                                            'rusak' => 'Rusak',
                                            'dalam_perbaikan' => 'Dalam Perbaikan',
                                        ];
                                        $conditionClasses = [
                                            'baik' => 'condition--good',
                                            'rusak' => 'condition--broken',
                                            'dalam_perbaikan' => 'condition--repair',
                                        ];
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $facility->name }}</strong></td>
                                        <td>{{ $facility->kategori?->name ?? 'Tanpa kategori' }}</td>
                                        <td>{{ $facility->building }}</td>
                                        <td>
                                            @if ($facility->latitude !== null && $facility->longitude !== null)
                                                <span class="coordinate-value">{{ $facility->latitude }}<br>{{ $facility->longitude }}</span>
                                            @else
                                                <span class="muted">Belum diatur</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge condition {{ $conditionClasses[$facility->condition_status] ?? '' }}">
                                                <span class="badge-dot"></span>
                                                {{ $conditionLabels[$facility->condition_status] ?? ucwords(str_replace('_', ' ', $facility->condition_status)) }}
                                            </span>
                                        </td>
                                        <td>
                                            <a
                                                class="button button--outline button--sm"
                                                href="{{ route('admin.facilities.edit', $facility) }}"
                                            >
                                                Edit
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center">Belum ada fasilitas yang sesuai.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{ $facilities->links() }}
                </div>
            </div>
        </main>

        @include('layouts.partials.footer-admin')
    </div>
</div>
@endsection
