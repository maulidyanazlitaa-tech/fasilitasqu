<?php

namespace Tests\Feature;

use App\Models\Fasilitas;
use App\Models\Kategori;
use App\Models\Laporan;
use App\Models\Prioritas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriorityScoreFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function facility(float $weight = 4): Fasilitas
    {
        $category = Kategori::create([
            'name' => 'Kategori Uji ' . uniqid(),
            'severity_weight' => $weight,
        ]);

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

    public function test_verifikasi_laporan_menyimpan_skor_prioritas(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'), $this->facility(4));

        $this->actingAs($admin)->post(route('admin.reports.verify', $report), [
            'decision' => 'terverifikasi',
            'damage_level' => 5,
        ])->assertRedirect(route('reports.show', $report));

        $priority = Prioritas::where('report_id', $report->id)->firstOrFail();

        // K=5, D=4, F=1 (hanya laporan ini), U=1 (baru dibuat)
        // 0,346*5 + 0,325*4 + 0,2*1 + 0,129*1 = 3,359
        $this->assertEqualsWithDelta(5, (float) $priority->k_score, 0.001);
        $this->assertEqualsWithDelta(4, (float) $priority->d_score, 0.001);
        $this->assertEqualsWithDelta(1, (float) $priority->f_score, 0.001);
        $this->assertEqualsWithDelta(1, (float) $priority->u_score, 0.001);
        $this->assertEqualsWithDelta(3.359, (float) $priority->score, 0.0001);
        $this->assertSame('sedang', $priority->level);
    }

    public function test_laporan_ditolak_tidak_memiliki_skor(): void
    {
        $admin = $this->user('admin');
        $report = $this->report($this->user('masyarakat'), $this->facility());

        $this->actingAs($admin)->post(route('admin.reports.verify', $report), [
            'decision' => 'ditolak',
            'rejection_reason' => 'Laporan tidak sesuai kondisi lapangan.',
        ]);

        $this->assertDatabaseMissing('priorities', ['report_id' => $report->id]);
    }

    public function test_frekuensi_naik_jika_fasilitas_sama_dilaporkan_berulang(): void
    {
        $admin = $this->user('admin');
        $citizen = $this->user('masyarakat');
        $facility = $this->facility(3);

        foreach (range(1, 2) as $i) {
            $this->report($citizen, $facility, [
                'status' => 'terverifikasi',
                'damage_level' => 3,
                'verified_at' => now()->subDays($i),
            ]);
        }

        $report = $this->report($citizen, $facility);

        $this->actingAs($admin)->post(route('admin.reports.verify', $report), [
            'decision' => 'terverifikasi',
            'damage_level' => 3,
        ]);

        $priority = Prioritas::where('report_id', $report->id)->firstOrFail();

        // K=3, D=3, F=3, U=1 -> 1,038 + 0,975 + 0,6 + 0,129 = 2,742
        $this->assertEqualsWithDelta(3, (float) $priority->f_score, 0.001);
        $this->assertEqualsWithDelta(2.742, (float) $priority->score, 0.0001);
        $this->assertSame('sedang', $priority->level);
    }

    public function test_hitung_ulang_memperbarui_umur_laporan_dan_hanya_untuk_admin(): void
    {
        $report = $this->report($this->user('masyarakat'), $this->facility(3), [
            'status' => 'terverifikasi',
            'damage_level' => 3,
            'verified_at' => now(),
        ]);
        $report->forceFill(['created_at' => now()->subDays(40)])->save();

        $this->actingAs($this->user('koordinator'))
            ->post(route('admin.priorities.recalculate'))
            ->assertForbidden();
        $this->assertDatabaseMissing('priorities', ['report_id' => $report->id]);

        $this->actingAs($this->user('admin'))
            ->from(route('admin.reports.index'))
            ->post(route('admin.priorities.recalculate'))
            ->assertRedirect(route('admin.reports.index'));

        $priority = Prioritas::where('report_id', $report->id)->firstOrFail();

        // Umur 40 hari -> U=5. K=3, D=3, F=1 -> 1,038 + 0,975 + 0,2 + 0,645 = 2,858
        $this->assertEqualsWithDelta(5, (float) $priority->u_score, 0.001);
        $this->assertEqualsWithDelta(2.858, (float) $priority->score, 0.0001);
    }
}