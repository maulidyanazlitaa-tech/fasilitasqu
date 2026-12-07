<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Prioritas;
use InvalidArgumentException;

/**
 * Perhitungan skor prioritas laporan kerusakan.
 *
 * Skor = 0,346K + 0,325D + 0,200F + 0,129U  (semua komponen skala 1-5)
 *
 * K = tingkat kerusakan   -> reports.damage_level (diisi admin saat verifikasi)
 * D = dampak kategori     -> categories.severity_weight
 * F = frekuensi laporan   -> jumlah laporan terverifikasi pada fasilitas yang sama
 *                            dalam 30 hari terakhir (maks 5)
 * U = umur laporan        -> lama laporan sejak dibuat (skala di ageScore())
 */
class PriorityService
{
    // Bobot rumus, jumlahnya 1,000.
    public const WEIGHT_K = 0.346;
    public const WEIGHT_D = 0.325;
    public const WEIGHT_F = 0.200;
    public const WEIGHT_U = 0.129;

    // Batas level: skor >= 4 tinggi, skor >= 2,5 sedang, selain itu rendah.
    public const LEVEL_HIGH = 4.0;
    public const LEVEL_MEDIUM = 2.5;

    // Rentang hari untuk menghitung frekuensi (F).
    public const FREQUENCY_DAYS = 30;

    /**
     * Rumus murni, tanpa database (mudah diuji).
     */
    public static function computeScore(
        float $k,
        float $d,
        float $f,
        float $u
    ): float {
        return round(
            self::WEIGHT_K * $k
            + self::WEIGHT_D * $d
            + self::WEIGHT_F * $f
            + self::WEIGHT_U * $u,
            3
        );
    }

    /**
     * Level prioritas: tinggi, sedang, atau rendah.
     */
    public static function levelFor(float $score): string
    {
        if ($score >= self::LEVEL_HIGH) {
            return 'tinggi';
        }

        if ($score >= self::LEVEL_MEDIUM) {
            return 'sedang';
        }

        return 'rendah';
    }

    /**
     * Mengubah umur laporan (hari) menjadi nilai U skala 1-5.
     * Sesuaikan batas hari di sini jika ada ketentuan dari kelompok/dosen.
     */
    public static function ageScore(int $days): int
    {
        return match (true) {
            $days >= 30 => 5,
            $days >= 14 => 4,
            $days >= 7 => 3,
            $days >= 3 => 2,
            default => 1,
        };
    }

    /**
     * Nilai F: jumlah laporan terverifikasi pada fasilitas yang sama
     * dalam 30 hari terakhir, dibatasi 1-5.
     */
    public function frequencyScore(Laporan $report): int
    {
        $count = Laporan::where('facility_id', $report->facility_id)
            ->whereNotNull('verified_at')
            ->where('status', '!=', 'ditolak')
            ->where('verified_at', '>=', now()->subDays(self::FREQUENCY_DAYS))
            ->count();

        return max(1, min(5, $count));
    }

    /**
     * Nilai U dari umur laporan sejak dibuat.
     */
    public function reportAgeScore(Laporan $report): int
    {
        $days = (int) $report->created_at
            ->copy()
            ->startOfDay()
            ->diffInDays(now()->startOfDay(), true);

        return self::ageScore($days);
    }

    /**
     * Menghitung lalu menyimpan (atau memperbarui) skor prioritas satu laporan.
     * Laporan harus sudah diverifikasi (damage_level terisi).
     */
    public function calculateForReport(Laporan $report): Prioritas
    {
        if ($report->damage_level === null) {
            throw new InvalidArgumentException(
                'Skor prioritas hanya dapat dihitung untuk laporan yang sudah diverifikasi.'
            );
        }

        $report->loadMissing('fasilitas.kategori');

        $k = (float) max(1, min(5, (int) $report->damage_level));
        $d = (float) max(1, min(5, (float) $report->fasilitas->kategori->severity_weight));
        $f = (float) $this->frequencyScore($report);
        $u = (float) $this->reportAgeScore($report);

        $score = self::computeScore($k, $d, $f, $u);

        return Prioritas::updateOrCreate(
            ['report_id' => $report->id],
            [
                'k_score' => $k,
                'd_score' => $d,
                'f_score' => $f,
                'u_score' => $u,
                'score' => $score,
                'level' => self::levelFor($score),
                'calculated_at' => now(),
            ]
        );
    }

    /**
     * Hitung ulang skor semua laporan yang belum selesai.
     * Dipakai tombol "Hitung Ulang Skor" karena F dan U berubah seiring waktu.
     * Laporan berstatus selesai tidak dihitung ulang agar skor akhirnya tetap.
     *
     * @return int jumlah laporan yang dihitung ulang
     */
    public function recalculateActive(): int
    {
        $reports = Laporan::with('fasilitas.kategori')
            ->whereIn('status', ['terverifikasi', 'dalam_penanganan'])
            ->whereNotNull('damage_level')
            ->get();

        foreach ($reports as $report) {
            $this->calculateForReport($report);
        }

        return $reports->count();
    }
}
use App\Models\PriorityChangeLog;
use Illuminate\Support\Facades\DB;

class PriorityService
{
    public function assign(Laporan $report, string $level, string $reason, int $adminId): Prioritas
    {
        return DB::transaction(function () use ($report, $level, $reason, $adminId): Prioritas {
            $priority = Prioritas::firstOrNew(['report_id' => $report->id]);
            $priority->priority_level = $level;
            $priority->priority_reason = $reason;
            $priority->assigned_by = $adminId;
            $priority->save();

            PriorityChangeLog::create([
                'priority_id' => $priority->id,
                'changed_by' => $adminId,
                'old_level' => null,
                'new_level' => $level,
                'reason' => $reason,
                'changed_at' => now(),
            ]);

            return $priority;
        });
    }

    public function change(Prioritas $priority, string $level, string $reason, int $adminId): void
    {
        DB::transaction(function () use ($priority, $level, $reason, $adminId) {
            $locked = Prioritas::whereKey($priority->id)->lockForUpdate()->firstOrFail();
            $oldLevel = $locked->priority_level;
            $locked->priority_level = $level;
            $locked->priority_reason = $reason;
            $locked->assigned_by = $adminId;
            $locked->save();

            PriorityChangeLog::create([
                'priority_id' => $locked->id,
                'changed_by' => $adminId,
                'old_level' => $oldLevel,
                'new_level' => $level,
                'reason' => $reason,
                'changed_at' => now(),
            ]);
        });
    }
}