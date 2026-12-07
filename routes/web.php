<?php

use App\Http\Controllers\AccountVerificationController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PriorityController;
use App\Http\Controllers\WebAuthController;
use App\Http\Middleware\EnsureAccountCanSubmitReports;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/COV-00.html', '/');
Route::redirect('/fasilitasqu/pages/COV-00.html', '/');

// Resolve legacy prototype links to the current Laravel pages where available.
// Older relevant static prototypes remain available only when they contain no retired scoring UI.
Route::get('/{prototypePage}.html', function (Request $request, string $prototypePage) {
    if ($prototypePage === 'PUB-01') {
        return redirect()->route('landing');
    }

    if (in_array($prototypePage, ['ADM-01', 'ADM-02', 'ADM-03a', 'ADM-03b', 'ADM-03c', 'ADM-04'], true)) {
        if (!$request->user()) {
            return redirect()->route('login');
        }

        return redirect()->route($request->user()->role === 'admin'
            ? ($prototypePage === 'ADM-01' ? 'dashboard.admin' : 'admin.reports.index')
            : 'dashboard');
    }

    if ($prototypePage === 'KRD-01') {
        return redirect()->route($request->user()?->role === 'koordinator'
            ? 'dashboard.koordinator'
            : ($request->user() ? 'dashboard' : 'login'));
    }

    if (in_array($prototypePage, ['PTG-01', 'PTG-01b', 'PTG-02', 'PTG-03a', 'PTG-03b', 'PTG-04'], true)) {
        return redirect()->route($request->user()?->role === 'petugas'
            ? 'dashboard.petugas'
            : ($request->user() ? 'dashboard' : 'login'));
    }

    if (in_array($prototypePage, ['PUB-02', 'PUB-02b'], true)) {
        return redirect()->route('login');
    }

    if ($request->user() && $request->user()->role === 'masyarakat') {
        $reporterRoute = match ($prototypePage) {
            'PEL-01' => 'dashboard.masyarakat',
            'PEL-02' => 'facilities.public.index',
            'PEL-03' => 'facilities.public.map',
            'PEL-05' => 'reports.create',
            'PEL-07', 'PEL-07b', 'PEL-08b' => 'reports.index',
            default => null,
        };

        if ($prototypePage === 'PEL-04') {
            $facilityId = $request->query('facility');

            return ctype_digit((string) $facilityId)
                ? redirect()->route('facilities.public.show', $facilityId)
                : redirect()->route('facilities.public.index');
        }

        if ($reporterRoute) {
            $facilityId = $request->query(
                'facility_id',
                $request->query('facility')
            );

            return redirect()->route(
                $reporterRoute,
                $prototypePage === 'PEL-05' && ctype_digit((string) $facilityId)
                    ? ['facility_id' => $facilityId]
                    : []
            );
        }

        if ($prototypePage === 'PEL-08') {
            $reportId = $request->query('report');

            return ctype_digit((string) $reportId)
                ? redirect()->route('reports.show', $reportId)
                : redirect()->route('reports.index');
        }
    }

    if (in_array($prototypePage, ['ADM-06', 'KRD-02'], true) && !$request->user()) {
        return redirect()->route('login');
    }

    if ($request->user() && in_array($prototypePage, ['ADM-06', 'KRD-02'], true)) {
        $priorityRoute = match ($request->user()->role) {
            'admin' => 'admin.priorities.index',
            'koordinator' => 'koordinator.priorities.index',
            default => 'dashboard',
        };

        return redirect()->route($priorityRoute);
    }
    $prototypePath = public_path("fasilitasqu/pages/{$prototypePage}.html");

    abort_unless(is_file($prototypePath), 404);

    return redirect("/fasilitasqu/pages/{$prototypePage}.html");
})->where('prototypePage', '[A-Za-z]+-[A-Za-z0-9]+');

// Alihkan hanya URL login prototype lama ke autentikasi Laravel.
Route::redirect('/PUB-02.html', '/login');
Route::redirect('/PUB-02b.html', '/login');
Route::redirect('/fasilitasqu/pages/PUB-02.html', '/login');
Route::redirect('/fasilitasqu/pages/PUB-02b.html', '/login');

Route::get('/', function () {
  feature/reporter-dashboard-priorities
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route('dashboard');
});
    return view('auth.landing');
})->name('landing');

// AUTENTIKASI TAMU
Route::middleware('guest')->group(function () {
    Route::get('/login', [WebAuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [WebAuthController::class, 'login'])
        ->name('login.process');

    Route::get('/register', [WebAuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [WebAuthController::class, 'register'])
        ->name('register.process');
});

// SEMUA ROUTE PENGGUNA LOGIN
Route::middleware('auth')->group(function () {

    // LOGOUT
    Route::post('/logout', [WebAuthController::class, 'logout'])
        ->name('logout');

    // DASHBOARD UTAMA
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // DASHBOARD MASYARAKAT
    Route::middleware('role:masyarakat')->group(function () {
        Route::get('/masyarakat/dashboard', [DashboardController::class, 'masyarakat'])
            ->name('dashboard.masyarakat');

        Route::get('/fasilitas', [FacilityController::class, 'reporterIndex'])
            ->name('facilities.public.index');

        Route::get('/fasilitas/peta', [FacilityController::class, 'reporterMap'])
            ->name('facilities.public.map');

        Route::get('/fasilitas/{facility}', [FacilityController::class, 'reporterShow'])
            ->name('facilities.public.show');
    });

    // DASHBOARD ADMIN
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
            ->name('dashboard.admin');
    });

    // DASHBOARD PETUGAS
    Route::middleware('role:petugas')->group(function () {
        Route::get('/petugas/dashboard', [DashboardController::class, 'petugas'])
            ->name('dashboard.petugas');
    });

    // DASHBOARD KOORDINATOR
    Route::middleware('role:koordinator')->group(function () {
        Route::get('/koordinator/dashboard', [DashboardController::class, 'koordinator'])
            ->name('dashboard.koordinator');

        Route::get('/koordinator/priorities', [PriorityController::class, 'index'])
            ->name('koordinator.priorities.index');
    });

    // KELOLA KATEGORI, FASILITAS, DAN LAPORAN - ADMIN
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get('/account-verifications', [AccountVerificationController::class, 'index'])
                ->name('account-verifications.index');

            Route::post('/account-verifications/{user}/decision', [AccountVerificationController::class, 'decide'])
                ->name('account-verifications.decide');

            // KELOLA KATEGORI
            Route::resource('categories', CategoryController::class)
                ->except(['show', 'destroy']);

            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
                ->name('categories.destroy');

            // KELOLA FASILITAS
            Route::resource('facilities', FacilityController::class)
                ->except(['show']);

            // DAFTAR LAPORAN ADMIN
            Route::get('/reports', [ReportController::class, 'adminIndex'])
                ->name('reports.index');

            // VERIFIKASI DAN PENOLAKAN LAPORAN
            Route::post('/reports/{report}/verify', [ReportController::class, 'verify'])
                ->name('reports.verify');

            Route::get('/priorities', [PriorityController::class, 'index'])
                ->name('priorities.index');

            Route::patch('/reports/{report}/priority', [ReportController::class, 'updatePriority'])
                ->name('reports.priority.update');

            // PENUGASAN LAPORAN KEPADA PETUGAS
            Route::post('/reports/{report}/assign', [ReportController::class, 'assign'])
                ->name('reports.assign');

            // HITUNG ULANG SKOR PRIORITAS
            Route::post('/priorities/recalculate', [PriorityController::class, 'recalculate'])
                ->name('priorities.recalculate');
        });

    // PELAPORAN MASYARAKAT
    Route::middleware('role:masyarakat')->group(function () {
        // DAFTAR DAN DETAIL FASILITAS UNTUK MASYARAKAT
        Route::get('/facilities', [FacilityController::class, 'index'])
            ->name('facilities.index');

        Route::get('/facilities/{facility}', [FacilityController::class, 'show'])
            ->name('facilities.show');

        // DAFTAR LAPORAN MASYARAKAT
        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');

        // FORM BUAT LAPORAN
        Route::get('/reports/create', [ReportController::class, 'create'])
            ->middleware(EnsureAccountCanSubmitReports::class)
            ->name('reports.create');

        // SIMPAN LAPORAN
        Route::post('/reports', [ReportController::class, 'store'])
            ->middleware(EnsureAccountCanSubmitReports::class)
            ->name('reports.store');
    });

    // PROGRES PENANGANAN LAPORAN - PETUGAS
    Route::post('/reports/{report}/progress', [ReportController::class, 'updateProgress'])
        ->middleware('role:petugas')
        ->name('reports.progress');

    // FOTO LAPORAN PRIVAT - mengikuti hak akses detail laporan
    Route::get('/reports/{report}/photos/{photo}', [ReportController::class, 'showPhoto'])
        ->middleware('role:masyarakat,admin,petugas,koordinator')
        ->name('reports.photos.show');

    // DETAIL LAPORAN UNTUK SEMUA ROLE
    Route::get('/reports/{report}', [ReportController::class, 'show'])
        ->middleware('role:masyarakat,admin,petugas,koordinator')
        ->name('reports.show');
});
