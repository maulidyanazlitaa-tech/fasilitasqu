<?php

namespace Tests\Unit;

use App\Services\PriorityService;
use PHPUnit\Framework\TestCase;

class PriorityScoreTest extends TestCase
{
    public function test_bobot_berjumlah_satu(): void
    {
        $total = PriorityService::WEIGHT_K
            + PriorityService::WEIGHT_D
            + PriorityService::WEIGHT_F
            + PriorityService::WEIGHT_U;

        $this->assertEqualsWithDelta(1.0, $total, 0.00001);
    }

    public function test_contoh_prototipe_k5_d4_f3_u3_menghasilkan_4_017(): void
    {
        $score = PriorityService::computeScore(5, 4, 3, 3);

        $this->assertEqualsWithDelta(4.017, $score, 0.0001);
        $this->assertSame('tinggi', PriorityService::levelFor($score));
    }

    public function test_batas_skor_minimum_dan_maksimum(): void
    {
        $this->assertEqualsWithDelta(1.0, PriorityService::computeScore(1, 1, 1, 1), 0.0001);
        $this->assertEqualsWithDelta(5.0, PriorityService::computeScore(5, 5, 5, 5), 0.0001);
    }

    public function test_level_prioritas(): void
    {
        $this->assertSame('tinggi', PriorityService::levelFor(4.0));
        $this->assertSame('sedang', PriorityService::levelFor(3.999));
        $this->assertSame('sedang', PriorityService::levelFor(2.5));
        $this->assertSame('rendah', PriorityService::levelFor(2.499));
    }

    public function test_skala_umur_laporan(): void
    {
        $this->assertSame(1, PriorityService::ageScore(0));
        $this->assertSame(1, PriorityService::ageScore(2));
        $this->assertSame(2, PriorityService::ageScore(3));
        $this->assertSame(3, PriorityService::ageScore(7));
        $this->assertSame(4, PriorityService::ageScore(14));
        $this->assertSame(5, PriorityService::ageScore(30));
        $this->assertSame(5, PriorityService::ageScore(90));
    }
}