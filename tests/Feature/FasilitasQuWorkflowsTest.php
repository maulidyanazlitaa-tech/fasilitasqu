<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FasilitasQuWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'password' => 'password',
        ]);
    }

    private function category(): Kategori
    {
        return Kategori::create([
            'name' => 'Fasilitas Umum',
            'severity_weight' => 3,
        ]);
    }

    private function facility(?Kategori $category = null): Fasilitas
    {
        $category ??= $this->category();

        return Fasilitas::create([
            'category_id' => $category->id,
            'name' => 'Lampu Koridor',
            'building' => 'Gedung A',
            'condition_status' => 'rusak',
        ]);
    }

    private function report(User $owner, Fasilitas $facility, array $attributes = []): Laporan
    {
        return Laporan::create(array_merge([
            'user_id' => $owner->id,
            'facility_id' => $facility->id,
            'description' => 'Lampu koridor tidak menyala.',
            'status' => 'menunggu_verifikasi',
        ], $attributes));
    }

    public function test_landing_page_uses_facility_photo_behind_category_grid_only(): void
    {
        $response = $this->get(route('landing'))->assertOk();
        $response->assertSee('class="category-section section-space container"', false)
            ->assertSeeInOrder([
                '<header class="public-navbar"',
                'class="hero-logo"',
                '</header>',
                'class="hero-content"',
            ], false)
            ->assertSeeInOrder([
                'Pantau Status',
                'class="category-section section-space container"',
                'category-heading-panel',
                'FASILITAS KAMPUS',
                'Kategori Fasilitas yang Dapat Dilaporkan',
                'class="category-grid"',
                'unja-fasilitas.jpg',
                'Toilet &amp; Saluran Air',
                'Kursi &amp; Meja Kelas',
                'Jaringan Internet / Wi-Fi',
                'AC &amp; Pendingin Udara',
                'Proyektor &amp; Perangkat Kelas',
                'Lampu &amp; Kelistrikan',
            ], false);
        $response->assertDontSee('category-divider-photo');
    }

    public function test_login_page_only_renders_the_laravel_login_form(): void
    {
        $response = $this->get(route('login'))->assertOk();
        $content = $response->getContent();

        $this->assertSame(1, substr_count($content, '<h1'));
        $this->assertSame(1, substr_count($content, '<form'));
        $response->assertSee('action="'.route('login.process').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('name="remember"', false)
            ->assertSee(route('register'))
            ->assertDontSee('Khusus demo prototype')
            ->assertDontSee('Masuk sebagai Pelapor')
            ->assertDontSee('Masuk sebagai Admin')
            ->assertDontSee('Masuk sebagai Petugas')
            ->assertDontSee('Masuk sebagai Koordinator');
    }

    public function test_facility_seeder_uses_the_kategori_model(): void
    {
        $this->seed([CategorySeeder::class, FacilitySeeder::class]);

        $this->assertDatabaseHas('facilities', [
            'name' => 'Toilet Contoh',
            'building' => 'Gedung Contoh',
        ]);
    }

    public function test_login_page_hides_prototype_navigation_outside_local_environment(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('action="' . route('login.process') . '"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertDontSee('Masuk sebagai Pelapor')
            ->assertDontSee('Khusus demo prototype');
    }

    public function test_login_checks_role_and_logout_invalidates_session(): void
    {
        foreach (['PUB-02', 'PUB-02b'] as $prototypeLoginPage) {
            $this->get("/{$prototypeLoginPage}.html")
                ->assertRedirect(route('login'));
        }
        $this->get('/ADM-01.html')
            ->assertRedirect(route('login'));
        $this->actingAs($this->user('admin'))->get('/ADM-01.html')
            ->assertRedirect(route('dashboard.admin'));
        $this->post(route('logout'));

        foreach (['masyarakat', 'admin', 'petugas', 'koordinator'] as $role) {
            $user = $this->user($role);

            $this->post(route('login.process'), [
                'email' => $user->email,
                'password' => 'password',
                'login_as' => $role,
            ])->assertRedirect(route('dashboard'));

            $this->assertAuthenticatedAs($user);
            $this->get(route('dashboard'))->assertRedirect(route('dashboard.'.$role));
            $this->post(route('logout'))->assertRedirect(route('landing'));
            $this->assertGuest();
            $this->get(route('landing'))
                ->assertOk()
                ->assertSee('fotokampus/unja-logo.png');
        }

        $user = $this->user('admin');
        $this->from(route('login'))->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'password',
            'login_as' => 'petugas',
        ])->assertSessionHasErrors('email');
    }

    public function test_public_registration_creates_a_citizen_account_that_can_log_in(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar sebagai Pelapor')
            ->assertSee('name="nim"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertDontSee('name="role"', false)
            ->assertDontSee('fasilitasqu/assets/app.js');

        $this->post(route('register.process'), [
            'name' => 'Masyarakat Baru',
            'email' => 'masyarakat.baru@example.com',
            'nim' => 'f1e324020',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas(
                'success',
                'Registrasi berhasil. Akun Anda menunggu pemeriksaan NIM oleh admin.'
            );

        $user = User::where('email', 'masyarakat.baru@example.com')->firstOrFail();
        $this->assertSame('masyarakat', $user->role);
        $this->assertSame('F1E324020', $user->nim);
        $this->assertSame('pending', $user->account_status);
        $this->assertTrue(Hash::check('password123', $user->password));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Registrasi berhasil. Akun Anda menunggu pemeriksaan NIM oleh admin.')
            ->assertSee('Daftar sebagai Pelapor')
            ->assertDontSee('fasilitasqu/assets/app.js');

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertRedirect(route('dashboard.masyarakat'));
        $this->get(route('dashboard.masyarakat'))
            ->assertOk()
            ->assertSee('Halo, Masyarakat Baru')
            ->assertDontSee('Aulia Rahman')
            ->assertSee('Status Verifikasi Akun')
            ->assertSee('Menunggu pemeriksaan NIM oleh admin')
            ->assertDontSee('Laporkan Kerusakan');
    }

    public function test_reports_require_admin_approval_of_nim(): void
    {
        $user = $this->user('masyarakat');
        $user->update([
            'account_status' => 'pending',
            'nim' => 'F1E324020',
        ]);

        $this->actingAs($user->fresh())
            ->get(route('reports.create'))
            ->assertRedirect(route('dashboard.masyarakat'))
            ->assertSessionHas('status', 'account-pending');

        $this->actingAs($user->fresh())
            ->post(route('reports.store'), [])
            ->assertRedirect(route('dashboard.masyarakat'));

        $user->update(['account_status' => 'rejected']);
        $this->actingAs($user->fresh())
            ->get(route('reports.create'))
            ->assertRedirect(route('dashboard.masyarakat'))
            ->assertSessionHas('status', 'account-rejected');

        $user->update(['account_status' => 'approved']);
        $this->actingAs($user->fresh())
            ->get(route('reports.create'))
            ->assertOk();
    }

    public function test_admin_can_approve_or_reject_pending_accounts(): void
    {
        $admin = $this->user('admin');
        $approvedUser = $this->user('masyarakat');
        $approvedUser->update([
            'nim' => 'F1E324020',
            'account_status' => 'pending',
        ]);
        $approvedUser->email_verified_at = null;
        $approvedUser->save();
        $facility = $this->facility();
        $pendingReport = $this->report($approvedUser, $facility, [
            'description' => 'Kursi kelas rusak.',
        ]);
        $verifiedReport = $this->report(
            $approvedUser,
            $facility,
            ['status' => 'terverifikasi', 'description' => 'Laporan yang sudah diproses.']
        );

        $rejectedUser = $this->user('masyarakat');
        $rejectedUser->update([
            'nim' => 'F1E324021',
            'account_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.account-verifications.index'))
            ->assertOk()
            ->assertSee('F1E324020')
            ->assertSee('F1E324021')
            ->assertSee('href="'.route('admin.account-verifications.index').'"', false)
            ->assertSee('<span>Antrian Verifikasi</span>', false)
            ->assertDontSee('Antrian Verifikasi Akun')
            ->assertSee('href="'.route('admin.reports.index').'"', false)
            ->assertSee('href="'.route('reports.show', $pendingReport).'"', false)
            ->assertSee('Antrian Verifikasi Laporan Fasilitas')
            ->assertSee('Kursi kelas rusak.')
            ->assertDontSee('Laporan yang sudah diproses.')
            ->assertDontSee('fasilitasqu/assets/app.js');
        $response->assertViewHas(
            'pendingReports',
            fn ($reports) => $reports->pluck('id')->all() === [$pendingReport->id]
        );

        $this->get(route('admin.account-verifications.index', [
            'search' => 'Lampu Koridor',
            'category_id' => $facility->category_id,
            'report_date' => $pendingReport->created_at->format('Y-m-d'),
        ]))
            ->assertOk()
            ->assertSee('Kursi kelas rusak.')
            ->assertDontSee('Laporan yang sudah diproses.');

        $this->get(route('admin.reports.index', [
            'status' => 'menunggu_verifikasi',
            'report_id' => $pendingReport->id,
        ]))
            ->assertOk()
            ->assertSee('Kursi kelas rusak.')
            ->assertDontSee('Laporan yang sudah diproses.');

        $this->post(route('admin.account-verifications.decide', $approvedUser), [
            'decision' => 'approved',
        ])->assertRedirect(route('admin.account-verifications.index'));

        $this->assertDatabaseHas('users', [
            'id' => $approvedUser->id,
            'account_status' => 'approved',
            'account_reviewed_by' => $admin->id,
        ]);
        $this->assertTrue($approvedUser->fresh()->canSubmitReports());
        $this->actingAs($approvedUser->fresh())
            ->get(route('dashboard.masyarakat'))
            ->assertOk()
            ->assertSee('Sudah Terverifikasi')
            ->assertSee('Akun telah disetujui admin. Kamu sudah dapat membuat laporan.')
            ->assertDontSee('NIM telah disetujui admin.')
            ->assertSee('account-verification-panel')
            ->assertSee('Laporkan Kerusakan');
        $this->get(route('reports.create'))->assertOk();

        $this->actingAs($admin);
        $this->post(route('admin.account-verifications.decide', $rejectedUser), [
            'decision' => 'rejected',
            'rejection_reason' => 'NIM tidak ditemukan.',
        ])->assertRedirect(route('admin.account-verifications.index'));

        $this->assertDatabaseHas('users', [
            'id' => $rejectedUser->id,
            'account_status' => 'rejected',
            'account_rejection_reason' => 'NIM tidak ditemukan.',
        ]);
    }

    public function test_registration_rejects_invalid_input_and_role_assignment(): void
    {
        $this->post(route('register.process'), [
            'name' => 'Pengguna Baru',
            'email' => 'tanpa.nim@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('nim');

        $this->from(route('register'))->post(route('register.process'), [
            'name' => 'A',
            'email' => 'bukan-email',
            'nim' => 'F1E 324020',
            'password' => 'pendek',
            'password_confirmation' => 'tidak-sama',
            'role' => 'admin',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors(['name', 'email', 'nim', 'password', 'role']);

        $this->assertDatabaseMissing('users', [
            'email' => 'bukan-email',
        ]);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        $existingUser = $this->user('masyarakat');

        $this->post(route('register.process'), [
            'name' => 'Pengguna Baru',
            'email' => $existingUser->email,
            'nim' => 'F1E324021',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_registration_rejects_duplicate_nim(): void
    {
        $existingUser = $this->user('masyarakat');
        $existingUser->update(['nim' => 'F1E324020']);

        $this->post(route('register.process'), [
            'name' => 'Pengguna Baru',
            'email' => 'pengguna.baru@example.com',
            'nim' => 'f1e324020',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('nim');
    }

    public function test_authenticated_users_cannot_access_registration(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->get(route('register'))
            ->assertRedirect();

        $this->post(route('register.process'), [
            'name' => 'Pengguna Baru',
            'email' => 'terlarang@example.com',
            'nim' => 'F1E324022',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect();

        $this->assertDatabaseMissing('users', [
            'email' => 'terlarang@example.com',
        ]);
    }

    public function test_category_crud_validation_and_in_use_protection(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Toilet', 'severity_weight' => 4,
        ])->assertRedirect(route('admin.categories.index'));

        $category = Kategori::where('name', 'Toilet')->firstOrFail();
        $this->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('dashboard-sidebar')
            ->assertSee('data-table')
            ->assertSee('Toilet');
        $this->get(route('admin.categories.edit', $category))
            ->assertOk()
            ->assertSee('Simpan Perubahan')
            ->assertSee('name="severity_weight"', false);

        $this->put(route('admin.categories.update', $category), [
            'name' => 'Sanitasi', 'severity_weight' => 5,
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Sanitasi']);

        $facility = $this->facility($category);
        $unusedCategory = Kategori::create([
            'name' => 'Kategori Kosong',
            'severity_weight' => 2,
        ]);
        $this->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $this->delete(route('admin.categories.destroy', $unusedCategory));
        $this->assertDatabaseMissing('categories', ['id' => $unusedCategory->id]);
        $this->assertDatabaseHas('facilities', ['id' => $facility->id]);
    }

    public function test_admin_facility_index_uses_admin_layout_and_database_records(): void
    {
        $admin = $this->user('admin');
        $facility = $this->facility();

        $this->actingAs($admin)
            ->get(route('admin.facilities.index'))
            ->assertOk()
            ->assertSee('dashboard-sidebar', false)
            ->assertSee('Kelola Fasilitas')
            ->assertSee($facility->name)
            ->assertSee($facility->kategori->name)
            ->assertSee('href="'.route('admin.facilities.create').'"', false)
            ->assertSee('href="'.route('admin.facilities.edit', $facility).'"', false)
            ->assertDontSee('reporter-navbar')
            ->assertDontSee('Fasilitas Kampus');
    }

    public function test_facility_crud_rejects_unknown_condition_and_protects_reported_facility(): void
    {
        $admin = $this->user('admin');
        $category = $this->category();
        $payload = [
            'category_id' => $category->id,
            'name' => 'Kursi Kelas',
            'building' => 'Gedung B',
            'condition_status' => 'rusak',
        ];

        $this->actingAs($admin)->post(route('admin.facilities.store'), $payload)
            ->assertRedirect(route('admin.facilities.index'));
        $facility = Fasilitas::where('name', 'Kursi Kelas')->firstOrFail();

        $this->put(route('admin.facilities.update', $facility), array_merge($payload, [
            'name' => 'Kursi Ruang Kelas', 'condition_status' => 'perlu dicek',
        ]))->assertSessionHasErrors('condition_status');

        $this->report($this->user('masyarakat'), $facility);
        $this->delete(route('admin.facilities.destroy', $facility))
            ->assertSessionHasErrors('facility');
        $this->assertDatabaseHas('facilities', ['id' => $facility->id]);
    }

    public function test_citizen_report_creation_stores_private_photo_and_initial_log(): void
    {
        Storage::fake('private');
        $citizen = $this->user('masyarakat');
        $facility = $this->facility();

        $response = $this->actingAs($citizen)->post(route('reports.store'), [
            'facility_id' => $facility->id,
            'description' => 'Kran air bocor di dekat pintu.',
            'photos' => [UploadedFile::fake()->image('bukti.jpg')],
        ]);
        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseCount('reports', 1);

        $report = Laporan::firstOrFail();
        $photo = $report->photos()->firstOrFail();
        $response->assertRedirect(route('reports.show', $report));
        $this->assertSame('menunggu_verifikasi', $report->status);
        $this->assertTrue(Storage::disk('private')->exists($photo->file_path));
        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id,
            'old_status' => null,
            'new_status' => 'menunggu_verifikasi',
            'changed_by' => $citizen->id,
        ]);
    }

    public function test_report_form_handles_empty_facilities_and_prefills_requested_facility(): void
    {
        $citizen = $this->user('masyarakat');
        $this->actingAs($citizen)->get(route('reports.create'))
            ->assertOk()
            ->assertSee('Belum ada fasilitas yang tersedia untuk dilaporkan.')
            ->assertSee('hubungi admin atau tunggu fasilitas ditambahkan')
            ->assertSee('class="form-layout"', false)
            ->assertSee('class="form-aside"', false)
            ->assertSee('disabled', false);

        $facility = $this->facility();
        $this->get(route('reports.create', ['facility_id' => $facility->id]))
            ->assertOk()
            ->assertSee($facility->kategori->name . ' — ' . $facility->name . ' (' . $facility->building . ')')
            ->assertSee('value="'.$facility->id.'" selected', false);
    }

    public function test_report_creation_validates_description_and_photo_count_format_and_size(): void
    {
        Storage::fake('private');
        $citizen = $this->user('masyarakat');
        $facility = $this->facility();
        $base = ['facility_id' => $facility->id];

        $this->actingAs($citizen)->from('/reports/create')->post(route('reports.store'), array_merge($base, [
            'description' => 'pendek',
        ]))->assertSessionHasErrors('description');
        $this->post(route('reports.store'), array_merge($base, [
            'description' => str_repeat('a', 1001),
        ]))->assertSessionHasErrors('description');

        $valid = ['description' => 'Kondisi fasilitas perlu segera diperiksa.'];
        $tooManyPhotos = array_fill(0, 6, UploadedFile::fake()->image('photo.jpg'));
        $this->post(route('reports.store'), array_merge($base, $valid, ['photos' => $tooManyPhotos]))
            ->assertSessionHasErrors('photos');

        $this->post(route('reports.store'), array_merge($base, $valid, [
            'photos' => [UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf')],
        ]))->assertSessionHasErrors('photos.0');
        $this->post(route('reports.store'), array_merge($base, $valid, [
            'photos' => [UploadedFile::fake()->image('besar.jpg')->size(5121)],
        ]))->assertSessionHasErrors('photos.0');

        $this->assertDatabaseCount('reports', 0);
        $this->assertDatabaseCount('photos', 0);
    }

    public function test_admin_can_reject_report_with_reason_and_rejection_cannot_be_assigned_or_progressed(): void
    {
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $petugas = $this->user('petugas');
        $report = $this->report($citizen, $this->facility());

        $this->actingAs($admin)->post(route('admin.reports.verify', $report), [
            'decision' => 'ditolak', 'rejection_reason' => 'Bukti tidak menunjukkan kerusakan.',
        ])->assertRedirect(route('reports.show', $report));

        $report->refresh();
        $this->assertSame('ditolak', $report->status);
        $this->assertSame('Bukti tidak menunjukkan kerusakan.', $report->rejection_reason);
        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id, 'changed_by' => $admin->id,
            'old_status' => 'menunggu_verifikasi', 'new_status' => 'ditolak',
            'note' => $report->rejection_reason,
        ]);

        $this->post(route('admin.reports.assign', $report), ['assigned_to' => $petugas->id])
            ->assertSessionHasErrors('assigned_to');
        $this->actingAs($petugas)->post(route('reports.progress', $report), [
            'note' => 'Perbaikan telah dilakukan.',
        ])->assertForbidden();

        $report->refresh();
        $this->assertSame('ditolak', $report->status);
        $this->assertNull($report->assigned_to);
        $this->assertSame(1, $report->statusLogs()->count());
    }

    public function test_admin_rejection_requires_a_valid_reason_and_report_can_only_be_verified_once(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'), $this->facility());

        $this->actingAs($admin)->post(route('admin.reports.verify', $report), [
            'decision' => 'ditolak',
        ])->assertSessionHasErrors('rejection_reason');
        $this->post(route('admin.reports.verify', $report), [
            'decision' => 'ditolak', 'rejection_reason' => 'no',
        ])->assertSessionHasErrors('rejection_reason');
        $this->assertSame('menunggu_verifikasi', $report->fresh()->status);
        $this->assertSame(0, $report->statusLogs()->count());

        $this->post(route('admin.reports.verify', $report), [
            'decision' => 'terverifikasi', 'damage_level' => 3, 'priority_level' => 'sedang', 'priority_reason' => 'Kerusakan memengaruhi kegiatan rutin.',
        ])->assertRedirect(route('reports.show', $report));
        $this->post(route('admin.reports.verify', $report), [
            'decision' => 'ditolak', 'rejection_reason' => 'Alasan penolakan yang valid',
        ])->assertSessionHasErrors('decision');
        $this->assertSame('terverifikasi', $report->fresh()->status);
        $this->assertSame(1, $report->statusLogs()->count());
    }

    public function test_only_assigned_petugas_can_update_progress_and_unauthorized_roles_cannot_run_workflow_actions(): void
    {
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $assigned = $this->user('petugas');
        $otherPetugas = $this->user('petugas');
        $report = $this->report($citizen, $this->facility(), [
            'status' => 'dalam_penanganan', 'assigned_to' => $assigned->id,
        ]);

        $this->actingAs($otherPetugas)->post(route('reports.progress', $report), [
            'note' => 'Pekerjaan sudah diselesaikan.',
        ])->assertForbidden();
        $this->assertSame('dalam_penanganan', $report->fresh()->status);
        $this->assertSame(0, $report->statusLogs()->count());

        foreach ([$citizen, $assigned, $this->user('koordinator')] as $notAdmin) {
            $this->actingAs($notAdmin)->post(route('admin.reports.verify', $report), [
                'decision' => 'terverifikasi', 'damage_level' => 3, 'priority_level' => 'sedang', 'priority_reason' => 'Kerusakan memengaruhi kegiatan rutin.',
            ])->assertForbidden();
            $this->post(route('admin.reports.assign', $report), ['assigned_to' => $assigned->id])
                ->assertForbidden();
        }

        $this->post(route('reports.store'), [
            'facility_id' => $report->facility_id,
            'description' => 'Pelaporan sebagai petugas tidak diperbolehkan.',
        ])->assertForbidden();

        $this->app['auth']->logout();
        $this->post(route('admin.reports.verify', $report), [
            'decision' => 'terverifikasi', 'damage_level' => 3, 'priority_level' => 'sedang', 'priority_reason' => 'Kerusakan memengaruhi kegiatan rutin.',
        ])->assertRedirect(route('login'));
        $this->post(route('reports.progress', $report), ['note' => 'Selesai dilakukan.'])
            ->assertRedirect(route('login'));
        $this->assertSame('dalam_penanganan', $report->fresh()->status);
        $this->assertSame(0, $report->statusLogs()->count());
    }

    public function test_citizen_cannot_view_another_users_report(): void
    {
        $owner = $this->user('masyarakat');
        $otherCitizen = $this->user('masyarakat');
        $report = $this->report($owner, $this->facility());

        $this->actingAs($otherCitizen)->get(route('reports.show', $report))->assertForbidden();
        $this->assertDatabaseHas('reports', ['id' => $report->id, 'user_id' => $owner->id]);
    }

    public function test_admin_verification_assignment_and_assigned_petugas_completion_are_logged(): void
    {
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $petugas = $this->user('petugas');
        $report = $this->report($citizen, $this->facility());

        $this->actingAs($admin)->get(route('admin.account-verifications.index'))
            ->assertOk()
            ->assertSee('href="'.route('reports.show', $report).'"', false);
        $this->actingAs($admin)->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('dashboard-sidebar')
            ->assertSee('Semua Laporan')
            ->assertSee('Belum ditugaskan')
            ->assertDontSee('fasilitasqu/assets/app.js');
        $this->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Verifikasi Laporan')
            ->assertSee(route('admin.reports.verify', $report), false)
            ->assertDontSee('fasilitasqu/assets/app.js');

        $this->actingAs($admin)->post(route('admin.reports.verify', $report), [
            'decision' => 'terverifikasi', 'damage_level' => 3, 'priority_level' => 'sedang', 'priority_reason' => 'Kerusakan memengaruhi kegiatan rutin.',
        ])->assertRedirect(route('reports.show', $report));
        $this->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee($petugas->name)
            ->assertSee('Pilih petugas');
        $this->post(route('admin.reports.assign', $report), [
            'assigned_to' => $petugas->id,
        ])->assertRedirect(route('admin.reports.index'));

        $this->actingAs($petugas)->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Penyelesaian Penanganan')
            ->assertSee(route('reports.progress', $report), false)
            ->assertDontSee('fasilitasqu/assets/app.js');
        $this->actingAs($petugas)->post(route('reports.progress', $report), [
            'note' => 'Lampu sudah diganti dan menyala normal.',
        ])->assertRedirect(route('reports.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'assigned_to' => $petugas->id,
            'status' => 'selesai',
        ]);
        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id,
            'changed_by' => $admin->id,
            'old_status' => 'menunggu_verifikasi',
            'new_status' => 'terverifikasi',
        ]);
        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id,
            'changed_by' => $admin->id,
            'old_status' => 'terverifikasi',
            'new_status' => 'dalam_penanganan',
        ]);
        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id,
            'changed_by' => $petugas->id,
            'old_status' => 'dalam_penanganan',
            'new_status' => 'selesai',
        ]);
    }

    public function test_admin_all_reports_lists_database_records_and_manual_priority_for_every_status(): void
    {
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $citizen->update(['name' => 'Aulia Database']);
        $petugas = $this->user('petugas');
        $petugas->update(['name' => 'Petugas Database']);
        $facility = $this->facility();
        $facility->update(['name' => 'Ruang Komputer']);

        $statuses = [
            'menunggu_verifikasi',
            'terverifikasi',
            'dalam_penanganan',
            'selesai',
            'ditolak',
        ];
        $reports = [];

        foreach ($statuses as $status) {
            $attributes = ['status' => $status];
            if (in_array($status, ['dalam_penanganan', 'selesai'], true)) {
                $attributes['assigned_to'] = $petugas->id;
            }

            $reports[] = $this->report($citizen, $facility, $attributes);
        }

        $reports[1]->priority()->create([
            'priority_level' => 'tinggi',
            'priority_reason' => 'Perlu segera diperbaiki.',
            'assigned_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Aulia Database')
            ->assertSee('Ruang Komputer')
            ->assertSee('Petugas Database')
            ->assertSee('Tinggi')
            ->assertSee('Perlu segera diperbaiki.')
            ->assertDontSee('fasilitasqu/assets/app.js');

        $this->assertSame(count($statuses), $response->viewData('reports')->total());
        foreach ([
            'Menunggu Verifikasi',
            'Terverifikasi',
            'Dalam Penanganan',
            'Selesai',
            'Ditolak',
        ] as $statusLabel) {
            $response->assertSee($statusLabel);
        }
    }

    public function test_admin_all_reports_searches_database_fields_with_status_filter(): void
    {
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $citizen->update(['name' => 'Wulan Pelapor']);
        $facility = $this->facility();
        $facility->update(['name' => 'Laboratorium Filter']);
        $target = $this->report($citizen, $facility, [
            'status' => 'selesai',
            'description' => 'Laporan yang harus ditemukan.',
        ]);

        $sameCitizenOtherStatus = $this->report($citizen, $facility, [
            'status' => 'ditolak',
            'description' => 'Laporan berstatus berbeda.',
        ]);

        $otherCitizen = $this->user('masyarakat');
        $otherCitizen->update(['name' => 'Pengguna Lain']);
        $otherFacility = $this->facility($facility->kategori);
        $otherFacility->update(['name' => 'Gedung Berbeda']);
        $otherReport = $this->report($otherCitizen, $otherFacility, [
            'status' => 'selesai',
            'description' => 'Laporan milik pengguna lain.',
        ]);

        foreach (['Wulan Pelapor', 'Laboratorium Filter', '#' . $target->id] as $search) {
            $response = $this->actingAs($admin)
                ->get(route('admin.reports.index', [
                    'search' => $search,
                    'status' => 'selesai',
                ]))
                ->assertOk()
                ->assertSee('#' . $target->id)
                ->assertSee('Laporan yang harus ditemukan.')
                ->assertDontSee('Laporan berstatus berbeda.')
                ->assertDontSee('Laporan milik pengguna lain.');

            $this->assertSame(1, $response->viewData('reports')->total());
        }

        $this->assertDatabaseHas('reports', ['id' => $sameCitizenOtherStatus->id]);
        $this->assertDatabaseHas('reports', ['id' => $otherReport->id]);
    }

    public function test_admin_all_reports_pagination_keeps_search_and_status_filters(): void
    {
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $facility = $this->facility();
        $facility->update(['name' => 'Pagination Facility']);

        for ($index = 0; $index < 11; $index++) {
            $this->report($citizen, $facility, [
                'status' => 'selesai',
                'description' => 'Pagination report ' . $index,
            ]);
        }

        $response = $this->actingAs($admin)
            ->get(route('admin.reports.index', [
                'search' => 'Pagination Facility',
                'status' => 'selesai',
            ]))
            ->assertOk();
        $reports = $response->viewData('reports');

        $this->assertSame(11, $reports->total());
        $this->assertSame(10, $reports->count());

        $query = [];
        parse_str(parse_url($reports->nextPageUrl(), PHP_URL_QUERY), $query);
        $this->assertSame('Pagination Facility', $query['search']);
        $this->assertSame('selesai', $query['status']);

        $secondPage = $this->get($reports->nextPageUrl())->assertOk()->viewData('reports');
        $this->assertSame(2, $secondPage->currentPage());
        $this->assertSame(11, $secondPage->total());
    }

    public function test_private_photo_access_follows_report_roles_and_denies_guests_and_other_users(): void
    {
        Storage::fake('private');
        $owner = $this->user('masyarakat');
        $assigned = $this->user('petugas');
        $facility = $this->facility();
        $report = $this->report($owner, $facility, ['assigned_to' => $assigned->id]);
        $path = UploadedFile::fake()->image('evidence.jpg')->store('reports', 'private');
        $photo = $report->photos()->create(['file_path' => $path]);
        $url = route('reports.photos.show', [$report, $photo]);

        $this->actingAs($owner)->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('report-detail-layout')
            ->assertSee('Foto bukti')
            ->assertDontSee('container-fluid');

        $this->post(route('logout'));
        $this->get($url)->assertRedirect(route('login'));
        foreach ([$owner, $this->user('admin'), $assigned, $this->user('koordinator')] as $allowed) {
            $response = $this->actingAs($allowed)->get($url)->assertOk();
            $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('max-age=0', $response->headers->get('Cache-Control'));
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        $this->actingAs($this->user('masyarakat'))->get($url)->assertForbidden();
        $this->actingAs($this->user('petugas'))->get($url)->assertForbidden();
    }

    public function test_private_report_photo_is_not_available_at_public_storage_url_or_exposes_its_path(): void
    {
        Storage::fake('private');
        Storage::fake('public');
        $owner = $this->user('masyarakat');
        $report = $this->report($owner, $this->facility());
        $path = UploadedFile::fake()->image('private-evidence.jpg')->store('reports', 'private');
        $photo = $report->photos()->create(['file_path' => $path]);
        $publicUrl = '/storage/'.$path;

        $this->assertTrue(Storage::disk('private')->exists($path));
        $this->assertFalse(Storage::disk('public')->exists($path));
        $this->get($publicUrl)->assertClientError();

        $detail = $this->actingAs($owner)->get(route('reports.show', $report))->assertOk();
        $detail->assertDontSee($path);
        $detail->assertDontSee(Storage::disk('private')->path($path));

        $photoResponse = $this->get(route('reports.photos.show', [$report, $photo]))->assertOk();
        $responseText = $photoResponse->getContent().json_encode($photoResponse->headers->all());
        $this->assertStringNotContainsString($path, $responseText);
        $this->assertStringNotContainsString(Storage::disk('private')->path($path), $responseText);
    }

    public function test_missing_or_mismatched_report_photo_resources_return_not_found(): void
    {
        Storage::fake('private');
        $owner = $this->user('masyarakat');
        $category = $this->category();
        $report = $this->report($owner, $this->facility($category));
        $otherReport = $this->report($owner, $this->facility($category));
        $path = UploadedFile::fake()->image('evidence.jpg')->store('reports', 'private');
        $photo = $report->photos()->create(['file_path' => $path]);
        $missingFilePhoto = $otherReport->photos()->create(['file_path' => 'reports/missing.jpg']);

        $this->actingAs($owner)->get(route('reports.photos.show', [$report, 999999]))->assertNotFound();
        $this->get(route('reports.photos.show', [$otherReport, $photo]))->assertNotFound();
        $this->get(route('reports.photos.show', [$otherReport, $missingFilePhoto]))->assertNotFound();
    }

    public function test_non_admin_cannot_open_admin_routes_and_citizen_dashboard_uses_database_content(): void
    {
        $citizen = $this->user('masyarakat');
        $facility = $this->facility();
        $report = $this->report($citizen, $facility);

        $this->actingAs($citizen)->get(route('admin.categories.index'))->assertForbidden();
        $this->get(route('dashboard.masyarakat'))
            ->assertOk()
            ->assertSee($facility->name)
            ->assertSee('#'.$report->id)
            ->assertDontSee('LP-2026-0008');
    }

    public function test_citizen_dashboard_shows_only_own_reports_and_own_status_statistics(): void
    {
        $citizen = $this->user('masyarakat');
        $otherCitizen = $this->user('masyarakat');
        $facility = $this->facility();
        $this->report($citizen, $facility, ['description' => 'Laporan warga menunggu verifikasi.', 'status' => 'menunggu_verifikasi']);
        $this->report($citizen, $facility, ['description' => 'Laporan warga dalam penanganan.', 'status' => 'dalam_penanganan']);
        $this->report($citizen, $facility, ['description' => 'Laporan warga sudah selesai.', 'status' => 'selesai']);
        $this->report($otherCitizen, $facility, ['description' => 'Rahasia laporan warga lain.', 'status' => 'menunggu_verifikasi']);

        $response = $this->actingAs($citizen)->get(route('dashboard.masyarakat'))->assertOk();
        $response->assertViewHas('totalReports', 3);
        $response->assertViewHas('pendingReports', 1);
        $response->assertViewHas('inProgressReports', 1);
        $response->assertViewHas('completedReports', 1);
        $response->assertSee('Laporan warga menunggu verifikasi.')
            ->assertSee('Laporan warga dalam penanganan.')
            ->assertSee('Laporan warga sudah selesai.')
            ->assertDontSee('Rahasia laporan warga lain.');
    }

    public function test_reporter_pages_use_the_authenticated_accounts_data(): void
    {
        $citizen = $this->user('masyarakat');
        $citizen->update(['name' => 'Artika Sari Kosasih']);
        $otherCitizen = $this->user('masyarakat');
        $otherCitizen->update(['name' => 'Aulia Rahman']);
        $facility = $this->facility();
        $ownReport = $this->report($citizen, $facility, [
            'description' => 'Laporan pribadi Artika.',
        ]);
        $otherReport = $this->report($otherCitizen, $facility, [
            'description' => 'Laporan pribadi Aulia.',
        ]);

        $this->actingAs($citizen)
            ->get(route('dashboard.masyarakat'))
            ->assertOk()
            ->assertSee('Artika Sari Kosasih')
            ->assertSee('Laporan pribadi Artika.')
            ->assertDontSee('Aulia Rahman')
            ->assertDontSee('Laporan pribadi Aulia.');

        $this->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Artika Sari Kosasih')
            ->assertSee('Laporan pribadi Artika.')
            ->assertDontSee('Aulia Rahman')
            ->assertDontSee('Laporan pribadi Aulia.');

        $this->get(route('reports.show', $ownReport))
            ->assertOk()
            ->assertSee('class="report-detail-layout"', false)
            ->assertSee('Laporan pribadi Artika.')
            ->assertDontSee('Aulia Rahman')
            ->assertDontSee('Laporan pribadi Aulia.');

        $this->get(route('reports.show', $otherReport))->assertForbidden();

        $this->get(route('facilities.public.index'))
            ->assertOk()
            ->assertSee('Artika Sari Kosasih')
            ->assertSee($facility->name)
            ->assertDontSee('Aulia Rahman');

        $this->get(route('facilities.public.map', ['facility_id' => $facility->id]))
            ->assertOk()
            ->assertSee('Artika Sari Kosasih')
            ->assertSee($facility->name)
            ->assertDontSee('Aulia Rahman');

        $this->get(route('facilities.public.show', $facility))
            ->assertOk()
            ->assertSee('class="facility-detail-layout"', false)
            ->assertSee('Laporan pribadi Artika.')
            ->assertDontSee('Laporan pribadi Aulia.');

        $this->get(route('reports.create', ['facility_id' => $facility->id]))
            ->assertOk()
            ->assertSee('Artika Sari Kosasih')
            ->assertSee('aria-label="Menu akun Artika Sari Kosasih"', false)
            ->assertSee('class="form-layout"', false)
            ->assertSee('name="facility_id"', false)
            ->assertSee('value="'.$facility->id.'" selected', false);

        $this->get('/PEL-02.html')->assertRedirect(route('facilities.public.index'));
        $this->get('/PEL-03.html')->assertRedirect(route('facilities.public.map'));
        $this->get('/PEL-04.html?facility='.$facility->id)
            ->assertRedirect(route('facilities.public.show', $facility));
        $this->get('/PEL-05.html?facility='.$facility->id)
            ->assertRedirect(route('reports.create', ['facility_id' => $facility->id]));
        $this->get('/PEL-07.html')->assertRedirect(route('reports.index'));
    }

    public function test_reporter_facility_pages_are_not_available_to_other_roles(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)
            ->get(route('facilities.public.index'))
            ->assertForbidden();
    }

    public function test_empty_reporter_pages_keep_the_demo_layout_and_show_empty_states(): void
    {
        $citizen = $this->user('masyarakat');

        $this->actingAs($citizen)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('class="tabs"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('class="empty-state"', false)
            ->assertSee('Belum ada laporan');

        $this->get(route('facilities.public.index'))
            ->assertOk()
            ->assertSee('class="filter-bar"', false)
            ->assertSee('class="card-grid"', false)
            ->assertSee('Belum ada fasilitas');

        $this->get(route('facilities.public.map'))
            ->assertOk()
            ->assertSee('class="map-layout"', false)
            ->assertSee('class="map-list-panel"', false)
            ->assertSee('class="campus-map"', false)
            ->assertSee('class="map-controls"', false)
            ->assertSee('data-map-action="zoom-in"', false)
            ->assertSee('Belum ada fasilitas untuk ditampilkan.');
    }

    public function test_admin_dashboard_shows_database_report_and_facility_totals_and_status_counts(): void
    {
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $category = $this->category();
        $facility = $this->facility($category);
        $secondFacility = Fasilitas::create([
            'category_id' => $category->id,
            'name' => 'Pintu Gedung B',
            'building' => 'Gedung B',
            'condition_status' => 'baik',
        ]);

        foreach (['menunggu_verifikasi', 'terverifikasi', 'dalam_penanganan', 'selesai', 'ditolak'] as $status) {
            $this->report($citizen, $facility, ['status' => $status]);
        }

        $response = $this->actingAs($admin)->get(route('dashboard.admin'))->assertOk();
        $response->assertViewHas('totalReports', 5);
        $response->assertViewHas('totalFacilities', 2);
        $response->assertViewHas('pendingReports', 1);
        $response->assertViewHas('verifiedReports', 1);
        $response->assertViewHas('inProgressReports', 1);
        $response->assertViewHas('completedReports', 1);
        $response->assertViewHas('rejectedReports', 1);
        $response->assertSee('id="top-priorities"', false)
            ->assertSee('href="'.route('dashboard.admin').'#top-priorities"', false)
            ->assertDontSee('fasilitasqu/pages/ADM-06.html');
        $response->assertSeeText('Saat ini terdapat 5 laporan dan 2 fasilitas terdaftar.');
        $this->assertSame('Pintu Gedung B', $secondFacility->fresh()->name);
    }

    public function test_petugas_dashboard_shows_only_assigned_tasks_and_own_status_counts(): void
    {
        $petugas = $this->user('petugas');
        $otherPetugas = $this->user('petugas');
        $citizen = $this->user('masyarakat');
        $facility = $this->facility();

        $newTask = $this->report($citizen, $facility, ['description' => 'Tugas baru petugas ini.', 'status' => 'terverifikasi', 'assigned_to' => $petugas->id]);
        $this->report($citizen, $facility, ['description' => 'Tugas aktif petugas ini.', 'status' => 'dalam_penanganan', 'assigned_to' => $petugas->id]);
        $this->report($citizen, $facility, ['description' => 'Tugas selesai petugas ini.', 'status' => 'selesai', 'assigned_to' => $petugas->id]);
        $this->report($citizen, $facility, ['description' => 'Tugas milik petugas lain.', 'status' => 'dalam_penanganan', 'assigned_to' => $otherPetugas->id]);
        $this->report($citizen, $facility, ['description' => 'Laporan tanpa penugasan.', 'status' => 'menunggu_verifikasi']);

        $response = $this->actingAs($petugas)->get(route('dashboard.petugas'))->assertOk();
        $response->assertViewHas('totalAssignedReports', 3);
        $response->assertViewHas('verifiedReports', 1);
        $response->assertViewHas('inProgressReports', 1);
        $response->assertViewHas('completedReports', 1);
        $response->assertSee('Tugas baru petugas ini.')
            ->assertSee('Tugas aktif petugas ini.')
            ->assertSee('href="'.route('reports.show', $newTask).'"', false)
            ->assertSee('Detail')
            ->assertDontSee('Tugas milik petugas lain.')
            ->assertDontSee('Laporan tanpa penugasan.');
    }

    public function test_petugas_history_shows_only_their_completed_reports(): void
    {
        $petugas = $this->user('petugas');
        $otherPetugas = $this->user('petugas');
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $facility = $this->facility();

        $completedReport = $this->report($citizen, $facility, [
            'description' => 'Tugas selesai petugas ini.',
            'status' => 'selesai',
            'assigned_to' => $petugas->id,
        ]);
        app(\App\Services\PriorityService::class)->assign(
            $completedReport,
            'sedang',
            'Penanganan telah selesai sesuai rencana.',
            $admin->id
        );
        $this->report($citizen, $facility, [
            'description' => 'Tugas selesai petugas lain.',
            'status' => 'selesai',
            'assigned_to' => $otherPetugas->id,
        ]);
        $this->report($citizen, $facility, [
            'description' => 'Tugas aktif petugas ini.',
            'status' => 'dalam_penanganan',
            'assigned_to' => $petugas->id,
        ]);

        $response = $this->actingAs($petugas)
            ->get(route('dashboard.petugas.history'))
            ->assertOk();

        $this->get('/PTG-01b.html')
            ->assertRedirect(route('dashboard.petugas.history'));

        $response->assertViewHas('completedReports', 1)
            ->assertSee('Riwayat Selesai')
            ->assertSee('<th>Prioritas</th>', false)
            ->assertSee('<th>Fasilitas</th>', false)
            ->assertSee('<th>Lokasi</th>', false)
            ->assertSee('<th>Status</th>', false)
            ->assertSee('<th>Aksi</th>', false)
            ->assertSee('Sedang')
            ->assertDontSee('fasilitasqu/assets/app.js')
            ->assertSee('Tugas selesai petugas ini.')
            ->assertSee('href="'.route('reports.show', $completedReport).'"', false)
            ->assertDontSee('Tugas selesai petugas lain.')
            ->assertDontSee('Tugas aktif petugas ini.')
            ->assertDontSee('3,10')
            ->assertDontSee('#1')
            ->assertDontSee('AC Ruang A.101');

        $this->assertSame(5, substr_count($response->getContent(), '<th>'));
        $this->assertSame(5, substr_count($response->getContent(), '<td'));
    }

    public function test_coordinator_dashboard_monitoring_statistics_match_database(): void
    {
        $coordinator = $this->user('koordinator');
        $citizen = $this->user('masyarakat');
        $category = $this->category();
        $broken = $this->facility($category);
        Fasilitas::create([
            'category_id' => $category->id,
            'name' => 'Meja Perpustakaan',
            'building' => 'Perpustakaan',
            'condition_status' => 'baik',
        ]);
        Fasilitas::create([
            'category_id' => $category->id,
            'name' => 'Toilet Gedung C',
            'building' => 'Gedung C',
            'condition_status' => 'dalam_perbaikan',
        ]);
        $this->report($citizen, $broken, ['status' => 'menunggu_verifikasi']);
        $this->report($citizen, $broken, ['status' => 'terverifikasi']);
        $this->report($citizen, $broken, ['status' => 'dalam_penanganan']);
        $this->report($citizen, $broken, ['status' => 'selesai']);
        $this->report($citizen, $broken, ['status' => 'ditolak']);

        $response = $this->actingAs($coordinator)->get(route('dashboard.koordinator'))->assertOk();
        $response->assertViewHas('totalReports', 5);
        $response->assertViewHas('totalFacilities', 3);
        $response->assertViewHas('pendingReports', 1);
        $response->assertViewHas('verifiedReports', 1);
        $response->assertViewHas('inProgressReports', 1);
        $response->assertViewHas('completedReports', 1);
        $response->assertViewHas('rejectedReports', 1);
        $response->assertViewHas('facilityConditionCounts', function ($counts): bool {
            return (int) $counts['baik'] === 1
                && (int) $counts['rusak'] === 1
                && (int) $counts['dalam_perbaikan'] === 1;
        });
        $response->assertSeeText('Saat ini terdapat 5 laporan');
        $response->assertSee('donut-chart')
            ->assertSee('donut-segment--0')
            ->assertSee('bar-fill')
            ->assertSee('bar-fill--accent');
        $response->assertSee('Top 5 Prioritas Perbaikan')
            ->assertDontSee('aria-label="Jumlah laporan per prioritas"', false);
        $response->assertSee('3 fasilitas terdata');
    }

    public function test_all_role_dashboards_render_when_reports_and_facilities_are_empty(): void
    {
        foreach ([
            ['masyarakat', 'dashboard.masyarakat'],
            ['admin', 'dashboard.admin'],
            ['petugas', 'dashboard.petugas'],
            ['koordinator', 'dashboard.koordinator'],
        ] as [$role, $routeName]) {
            $response = $this->actingAs($this->user($role))->get(route($routeName))->assertOk();
            $response->assertViewHas('reports', fn ($reports) => $reports->isEmpty());
        }

        $this->assertDatabaseCount('reports', 0);
        $this->assertDatabaseCount('facilities', 0);
    }
}
