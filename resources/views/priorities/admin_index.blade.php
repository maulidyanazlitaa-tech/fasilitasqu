@extends('layouts.fasilitasqu')
@section('title', 'Prioritas Perbaikan — FasilitasQu')
@section('content')
<div class="dashboard-app">
    @include('layouts.partials.sidebar-admin')
    <div class="dashboard-body">
        @include('layouts.partials.topbar-admin')
        <main class="dashboard-main">
            <div class="page-heading"><div><h1 class="title title--1">Prioritas Perbaikan</h1><p class="muted">Prioritas yang ditetapkan admin pada laporan terverifikasi.</p></div></div>
            @if (session('success'))<div class="alert" role="status">{{ session('success') }}</div>@endif
            @if ($errors->any())<div class="alert" role="alert"><div><strong>Penugasan tidak dapat diproses.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
            @include('priorities.table')
        </main>
        @include('layouts.partials.footer-admin')
    </div>
</div>
@endsection
