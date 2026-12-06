@extends('layouts.fasilitasqu')

@section('title', 'Daftar — FasilitasQu')
@section('page-code', 'PUB-03')

@section('content')
    <div class="login-page" data-screen="Registrasi Masyarakat">
        <aside class="login-brand-panel">
            <a class="text-link logo logo--light" href="{{ url('/') }}">
                <span>Fasilitas<span class="logo-qu">Qu</span><span class="logo-period">.</span></span>
            </a>
            <div class="login-brand-content">
                <div class="eyebrow">
                    <span class="accent-dot"></span>KAMPUS NYAMAN, DIMULAI DARI KITA
                </div>
                <h2 class="title title--2">Bergabung untuk<br>mengubah kampus.</h2>
                <p>Buat akun pelapor untuk melaporkan dan memantau fasilitas kampus.</p>
            </div>
            <div class="login-brand-footer">
                <span>Program Studi Informatika · Universitas Jambi</span>
            </div>
        </aside>

        <main class="login-form-panel">
            <a class="text-link login-back" href="{{ url('/') }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 19-7-7 7-7"></path>
                    <path d="M19 12H5"></path>
                </svg>
                Kembali ke Beranda
            </a>
            <div class="login-form-content">
                <div class="eyebrow">DAFTAR AKUN BARU</div>
                <h1 class="title title--1">Daftar sebagai Pelapor</h1>
                <p class="muted">Buat akun untuk mulai melaporkan kerusakan dan memantau laporan.</p>

                @if ($errors->any())
                    <div class="alert alert--error" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('register.process') }}" method="POST">
                    @csrf

                    <div class="field">
                        <label for="name">Nama Lengkap</label>
                        <div class="input-wrap">
                            <input
                                type="text"
                                id="name"
                                name="name"
                                value="{{ old('name') }}"
                                autocomplete="name"
                                placeholder="Nama lengkap Anda"
                                minlength="3"
                                maxlength="255"
                                required
                                autofocus
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="nim">NIM</label>
                        <div class="input-wrap">
                            <input
                                type="text"
                                id="nim"
                                name="nim"
                                value="{{ old('nim') }}"
                                autocomplete="off"
                                placeholder="Contoh: F1E324020"
                                maxlength="255"
                                pattern="[A-Za-z0-9]+"
                                required
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <div class="input-wrap">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                autocomplete="email"
                                placeholder="nama@unja.ac.id"
                                maxlength="255"
                                required
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                minlength="8"
                                required
                            >
                        </div>
                    </div>

                    <div class="field">
                        <label for="password_confirmation">Konfirmasi Password</label>
                        <div class="input-wrap">
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                autocomplete="new-password"
                                placeholder="Ulangi password"
                                minlength="8"
                                required
                            >
                        </div>
                    </div>

                    <button class="button button--primary button--lg login-submit" type="submit">
                        Daftar
                    </button>
                </form>

                <p class="login-demo-note">
                    Sudah punya akun?
                    <a class="text-link" href="{{ route('login') }}">Masuk sekarang</a>
                </p>
            </div>
            <div class="login-footer">
                <span>© {{ date('Y') }} FasilitasQu</span>
            </div>
        </main>
    </div>
@endsection
