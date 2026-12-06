<?php

namespace App\Http\Controllers;

use App\Services\PriorityService;

class PriorityController extends Controller
{
    public function __construct(
        private readonly PriorityService $priorityService
    ) {}

    /**
     * Hitung ulang skor prioritas semua laporan yang belum selesai (Admin).
     */
    public function recalculate()
    {
        $total = $this->priorityService->recalculateActive();

        return back()->with(
            'success',
            "Skor prioritas {$total} laporan berhasil dihitung ulang."
        );
    }
}