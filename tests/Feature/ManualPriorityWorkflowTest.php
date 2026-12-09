<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Prioritas;
use App\Models\User;
use App\Services\PriorityService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ManualPriorityWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'password' => 'password']);
    }

    private function report(User $citizen): Laporan
    {
        $category = Kategori::create(['name' => 'Kelas '.uniqid(), 'severity_weight' => 3]);
        $facility = Fasilitas::create([
            'category_id' => $category->id,
            'name' => 'Ruang Kuliah 1',
            'building' => 'Gedung A',
            'condition_status' => 'rusak',
        ]);

        return Laporan::create([
            'user_id' => $citizen->id,
            'facility_id' => $facility->id,
            'description' => 'Kursi ruang kuliah patah.',
            'status' => 'menunggu_verifikasi',
        ]);
    }

    private function verify(Laporan $report, User $admin, string $level = 'tinggi')
    {
        return $this->actingAs($admin)->post(route('admin.reports.verify', $report), [
            'decision' => 'terverifikasi',
            'damage_level' => 3,
            'priority_level' => $level,
            'priority_reason' => 'Mengganggu kegiatan belajar.',
        ]);
    }

    public function test_legacy_computed_score_fields_are_not_mass_assignable(): void
    {
        $priority = new Prioritas([
            'report_id' => 1,
            'priority_level' => 'sedang',
            'priority_reason' => 'Manual review.',
            'k_score' => 1,
            'd_score' => 1,
            'f_score' => 1,
            'u_score' => 1,
            'score' => 1,
            'level' => 'high',
            'calculated_at' => now(),
        ]);

        $this->assertSame('sedang', $priority->priority_level);
        $this->assertSame('Manual review.', $priority->priority_reason);
        foreach (['k_score', 'd_score', 'f_score', 'u_score', 'score', 'level', 'calculated_at'] as $field) {
            $this->assertArrayNotHasKey($field, $priority->getAttributes());
        }
    }

    public function test_admin_can_assign_each_manual_level_and_reason_when_accepting(): void
    {
        $admin = $this->user('admin');
        foreach (['tinggi', 'sedang', 'rendah'] as $level) {
            $report = $this->report($this->user('masyarakat'));
            $this->verify($report, $admin, $level)->assertRedirect(route('reports.show', $report));
            $this->assertDatabaseHas('priorities', [
                'report_id' => $report->id,
                'priority_level' => $level,
                'priority_reason' => 'Mengganggu kegiatan belajar.',
                'assigned_by' => $admin->id,
                'score' => null,
            ]);
        }
    }

    public function test_assign_rolls_back_priority_creation_when_audit_logging_fails(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        DB::unprepared("CREATE TRIGGER fail_priority_audit BEFORE INSERT ON priority_change_logs
            WHEN NEW.reason = 'Audit rejected.'
            BEGIN SELECT RAISE(ABORT, 'Audit rejected.'); END");

        try {
            app(PriorityService::class)->assign($report, 'tinggi', 'Audit rejected.', $admin->id);
            $this->fail('Priority assignment must fail when its audit insert fails.');
        } catch (QueryException) {
            $this->assertDatabaseMissing('priorities', ['report_id' => $report->id]);
            $this->assertDatabaseCount('priority_change_logs', 0);
        }
    }

    public function test_assign_rolls_back_priority_update_when_audit_logging_fails(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        $service = app(PriorityService::class);
        $priority = $service->assign($report, 'tinggi', 'Initial assignment.', $admin->id);
        DB::unprepared("CREATE TRIGGER fail_priority_audit BEFORE INSERT ON priority_change_logs
            WHEN NEW.reason = 'Audit rejected.'
            BEGIN SELECT RAISE(ABORT, 'Audit rejected.'); END");

        try {
            $service->assign($report, 'rendah', 'Audit rejected.', $admin->id);
            $this->fail('Priority assignment must fail when its audit insert fails.');
        } catch (QueryException) {
            $this->assertDatabaseHas('priorities', [
                'id' => $priority->id,
                'priority_level' => 'tinggi',
                'priority_reason' => 'Initial assignment.',
            ]);
            $this->assertDatabaseCount('priority_change_logs', 1);
        }
    }

    public function test_priority_and_reason_are_required_on_acceptance_but_rejection_creates_no_priority(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        $this->actingAs($admin)->from(route('reports.show', $report))
            ->post(route('admin.reports.verify', $report), ['decision' => 'terverifikasi', 'damage_level' => 3])
            ->assertSessionHasErrors(['priority_level', 'priority_reason']);
        $this->assertSame('menunggu_verifikasi', $report->fresh()->status);

        $this->post(route('admin.reports.verify', $report), [
            'decision' => 'ditolak',
            'rejection_reason' => 'Bukti lokasi belum cukup jelas.',
        ])->assertRedirect(route('reports.show', $report));
        $this->assertDatabaseMissing('priorities', ['report_id' => $report->id, 'priority_level' => 'tinggi']);
    }

    public function test_only_admin_can_change_priority_and_change_history_records_both_values_and_actor(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        $this->verify($report, $admin)->assertRedirect();

        $this->actingAs($this->user('petugas'))->patch(route('admin.reports.priority.update', $report), [
            'priority_level' => 'rendah', 'reason' => 'Dampak sudah berkurang.',
        ])->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.reports.priority.update', $report), [
            'priority_level' => 'sedang', 'reason' => 'Kondisi telah dinilai ulang.',
        ])->assertRedirect();

        $priority = $report->priority()->firstOrFail();
        $this->assertSame('sedang', $priority->priority_level);
        $this->assertDatabaseHas('priority_change_logs', [
            'priority_id' => $priority->id,
            'changed_by' => $admin->id,
            'old_level' => 'tinggi',
            'new_level' => 'sedang',
            'reason' => 'Kondisi telah dinilai ulang.',
        ]);
        $this->assertDatabaseCount('priorities', 1);
    }

    public function test_coordinator_dashboard_displays_database_priorities_and_excludes_rejected_reports(): void
    {
        $admin = $this->user('admin');
        $coordinator = $this->user('koordinator');
        $high = $this->report($this->user('masyarakat'));
        $low = $this->report($this->user('masyarakat'));
        $rejected = $this->report($this->user('masyarakat'));
        $this->verify($high, $admin, 'tinggi');
        $this->verify($low, $admin, 'rendah');
        $this->actingAs($admin)->post(route('admin.reports.verify', $rejected), [
            'decision' => 'ditolak', 'rejection_reason' => 'Laporan bukan fasilitas kampus.',
        ]);

        $response = $this->actingAs($coordinator)->get(route('dashboard.koordinator'))->assertOk();
        $response->assertSee('Mengganggu kegiatan belajar.')
            ->assertSee('Tinggi')
            ->assertDontSee('Laporan bukan fasilitas kampus.');
        $response->assertDontSee('<div class="stats-grid"', false);
        $response->assertSeeInOrder(['Tinggi', 'Rendah']);
    }

    public function test_priority_remains_after_assignment_and_completion(): void
    {
        $admin = $this->user('admin');
        $petugas = $this->user('petugas');
        $report = $this->report($this->user('masyarakat'));
        $this->verify($report, $admin, 'sedang');
        $this->actingAs($admin)->post(route('admin.reports.assign', $report), ['assigned_to' => $petugas->id])->assertRedirect();
        $this->actingAs($petugas)->post(route('reports.progress', $report), ['note' => 'Kursi sudah diperbaiki dengan aman.'])->assertRedirect();

        $this->assertSame('selesai', $report->fresh()->status);
        $this->assertSame('sedang', $report->priority()->value('priority_level'));
        $this->assertDatabaseCount('priorities', 1);
    }

    public function test_admin_can_assign_from_priority_page_and_assignment_is_logged_without_changing_priority(): void
    {
        $admin = $this->user('admin');
        $petugas = $this->user('petugas');
        $unapprovedPetugas = $this->user('petugas');
        $unapprovedPetugas->update(['account_status' => 'pending']);
        $report = $this->report($this->user('masyarakat'));
        $this->verify($report, $admin, 'sedang');

        $this->actingAs($admin)->get(route('admin.priorities.index'))
            ->assertOk()
            ->assertSee(route('admin.reports.assign', $report), false)
            ->assertSee('Tugaskan')
            ->assertSee($petugas->name)
            ->assertDontSee($unapprovedPetugas->name);

        $this->post(route('admin.reports.assign', $report), [
            'assigned_to' => $petugas->id,
        ])->assertRedirect(route('admin.priorities.index'))
            ->assertSessionHas('success');

        $report->refresh();
        $this->assertSame($petugas->id, $report->assigned_to);
        $this->assertSame('dalam_penanganan', $report->status);
        $this->assertDatabaseHas('priorities', [
            'report_id' => $report->id,
            'priority_level' => 'sedang',
            'priority_reason' => 'Mengganggu kegiatan belajar.',
        ]);
        $this->assertDatabaseHas('report_status_logs', [
            'report_id' => $report->id,
            'changed_by' => $admin->id,
            'old_status' => 'terverifikasi',
            'new_status' => 'dalam_penanganan',
            'note' => 'Laporan ditugaskan kepada petugas '.$petugas->name.'.',
        ]);

        $this->get(route('admin.priorities.index'))
            ->assertOk()
            ->assertSee($petugas->name)
            ->assertSee('Sudah ditugaskan')
            ->assertDontSee('Tugaskan');
    }

    public function test_admin_cannot_assign_non_petugas_or_unapproved_petugas(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        $this->verify($report, $admin);
        $notPetugas = $this->user('masyarakat');
        $unapprovedPetugas = $this->user('petugas');
        $unapprovedPetugas->update(['account_status' => 'pending']);

        foreach ([$notPetugas, $unapprovedPetugas] as $ineligibleUser) {
            $this->actingAs($admin)->post(route('admin.reports.assign', $report), [
                'assigned_to' => $ineligibleUser->id,
            ])->assertSessionHasErrors('assigned_to');
        }

        $this->assertNull($report->fresh()->assigned_to);
        $this->assertSame('terverifikasi', $report->fresh()->status);
        $this->assertSame(1, $report->statusLogs()->count());
    }

    public function test_report_must_be_verified_before_assignment(): void
    {
        $admin = $this->user('admin');
        $petugas = $this->user('petugas');
        $report = $this->report($this->user('masyarakat'));

        $this->actingAs($admin)->post(route('admin.reports.assign', $report), [
            'assigned_to' => $petugas->id,
        ])->assertSessionHasErrors('assigned_to');

        $this->assertSame('menunggu_verifikasi', $report->fresh()->status);
        $this->assertNull($report->fresh()->assigned_to);
        $this->assertSame(0, $report->statusLogs()->count());
    }

    public function test_masyarakat_and_petugas_cannot_assign_from_admin_endpoint(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        $this->verify($report, $admin);
        $petugas = $this->user('petugas');

        foreach ([$this->user('masyarakat'), $petugas] as $notAdmin) {
            $this->actingAs($notAdmin)->post(route('admin.reports.assign', $report), [
                'assigned_to' => $petugas->id,
            ])->assertForbidden();
        }

        $this->assertNull($report->fresh()->assigned_to);
        $this->assertSame('terverifikasi', $report->fresh()->status);
    }

    public function test_priority_list_pages_are_role_restricted_and_show_manual_records(): void
    {
        $admin = $this->user('admin');
        $coordinator = $this->user('koordinator');
        $report = $this->report($this->user('masyarakat'));
        $this->verify($report, $admin);

        $this->actingAs($admin)->get(route('admin.priorities.index'))
            ->assertOk()
            ->assertSee('Mengganggu kegiatan belajar.')
            ->assertDontSee('Skor')
            ->assertDontSee('<div class="stats-grid"', false);
        $this->actingAs($coordinator)->get(route('koordinator.priorities.index'))
            ->assertOk()
            ->assertSee('Ruang Kuliah 1')
            ->assertSee('Tinggi')
            ->assertDontSee('<div class="stats-grid"', false);
        $this->actingAs($this->user('petugas'))->get(route('admin.priorities.index'))->assertForbidden();
    }

    public function test_obsolete_score_prototype_urls_resolve_to_laravel_pages(): void
    {
        $this->get('/ADM-04.html')->assertRedirect(route('login'));

        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/ADM-04.html')
            ->assertRedirect(route('admin.reports.index'));

        $coordinator = $this->user('koordinator');
        $this->actingAs($coordinator)->get('/KRD-01.html')
            ->assertRedirect(route('dashboard.koordinator'));

        $prototype = file_get_contents(public_path('fasilitasqu/pages/ADM-04.html'));
        $this->assertStringContainsString('/ADM-04.html', $prototype);
        $this->assertStringNotContainsString('calculation-table', $prototype);
    }

    public function test_public_landing_explains_admin_set_priority_without_sample_ranks(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Prioritas ditentukan')
            ->assertSee('Admin meninjau kondisi')
            ->assertDontSee('PRIORITAS 01');
    }

    public function test_admin_can_manually_assign_priority_to_an_already_verified_legacy_report(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        $report->update(['status' => 'terverifikasi']);

        $this->actingAs($admin)->patch(route('admin.reports.priority.update', $report), [
            'priority_level' => 'rendah',
            'reason' => 'Laporan lama ditinjau kembali.',
        ])->assertRedirect();

        $this->assertDatabaseHas('priorities', [
            'report_id' => $report->id,
            'priority_level' => 'rendah',
            'priority_reason' => 'Laporan lama ditinjau kembali.',
        ]);
        $this->assertDatabaseHas('priority_change_logs', [
            'old_level' => null,
            'new_level' => 'rendah',
            'changed_by' => $admin->id,
        ]);
    }

    public function test_priority_change_log_rejects_levels_outside_the_supported_set(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        $this->verify($report, $admin);
        $priority = $report->priority()->firstOrFail();

        try {
            DB::table('priority_change_logs')->insert([
                'priority_id' => $priority->id,
                'changed_by' => $admin->id,
                'old_level' => 'urgent',
                'new_level' => 'tinggi',
                'reason' => 'Invalid direct database write.',
                'changed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('The database must reject an invalid audit level.');
        } catch (QueryException) {
            $this->assertDatabaseCount('priority_change_logs', 1);
        }
    }

    public function test_audit_history_restricts_deletion_of_its_priority_parent(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'));
        $this->verify($report, $admin);
        $priority = $report->priority()->firstOrFail();

        try {
            $priority->delete();
            $this->fail('A priority with audit history must not be deleted.');
        } catch (QueryException) {
            $this->assertDatabaseHas('priorities', ['id' => $priority->id]);
            $this->assertDatabaseHas('priority_change_logs', ['priority_id' => $priority->id]);
        }
    }

    public function test_rollback_preserves_manual_priority_and_logs_when_legacy_score_is_null(): void
    {
        $originalDefault = DB::getDefaultConnection();
        config(['database.connections.priority_rollback_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::purge('priority_rollback_test');
        DB::setDefaultConnection('priority_rollback_test');

        try {
            $schema = DB::connection()->getSchemaBuilder();
            $schema->create('priorities', function ($table) {
                $table->id();
                $table->decimal('k_score', 3, 2)->nullable();
                $table->decimal('d_score', 3, 2)->nullable();
                $table->decimal('f_score', 3, 2)->nullable();
                $table->decimal('u_score', 3, 2)->nullable();
                $table->decimal('score', 5, 3)->nullable();
                $table->string('level', 20)->nullable();
                $table->timestamp('calculated_at')->nullable();
                $table->string('priority_level')->nullable();
                $table->text('priority_reason')->nullable();
                $table->unsignedBigInteger('assigned_by')->nullable();
            });
            $schema->create('priority_change_logs', function ($table) {
                $table->id();
                $table->unsignedBigInteger('priority_id');
                $table->unsignedBigInteger('changed_by');
                $table->string('old_level')->nullable();
                $table->string('new_level');
                $table->text('reason');
                $table->timestamp('changed_at');
            });

            DB::table('priorities')->insert([
                'k_score' => null,
                'd_score' => null,
                'f_score' => null,
                'u_score' => null,
                'score' => null,
                'level' => null,
                'calculated_at' => null,
                'priority_level' => 'tinggi',
                'priority_reason' => 'Manual review.',
                'assigned_by' => 12,
            ]);
            DB::table('priority_change_logs')->insert([
                'priority_id' => 1,
                'changed_by' => 12,
                'old_level' => null,
                'new_level' => 'tinggi',
                'reason' => 'Manual review.',
                'changed_at' => now(),
            ]);

            $migration = require database_path('migrations/2026_12_07_000001_add_manual_priority_fields.php');
            try {
                $migration->down();
                $this->fail('Rollback must refuse to discard manual decisions or audit rows.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('audit history exists', $exception->getMessage());
            }

            $this->assertSame(1, DB::table('priority_change_logs')->count());
            $this->assertSame('tinggi', DB::table('priorities')->value('priority_level'));
            $this->assertNull(DB::table('priorities')->value('score'));

            DB::table('priority_change_logs')->delete();
            DB::table('priorities')->update(['priority_level' => null]);
            try {
                $migration->down();
                $this->fail('Rollback must refuse to invent values for nullable legacy scores.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('legacy rows contain NULL', $exception->getMessage());
            }
            $this->assertSame(0, DB::table('priority_change_logs')->count());
            $this->assertTrue(DB::connection()->getSchemaBuilder()->hasColumn('priorities', 'priority_level'));
        } finally {
            DB::setDefaultConnection($originalDefault);
            DB::purge('priority_rollback_test');
        }
    }
}
