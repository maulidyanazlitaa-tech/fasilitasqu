<?php

namespace App\Http\Controllers;

feature/reporter-dashboard-priorities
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
=======
use App\Models\Laporan;
use Illuminate\Support\Facades\DB;

class PriorityController extends Controller
{
    public function index()
    {
        $reports = Laporan::query()
            ->join('priorities', 'reports.id', '=', 'priorities.report_id')
            ->whereNotNull('priorities.priority_level')
            ->where('reports.status', '!=', 'ditolak')
            ->select('reports.*')
            ->with(['fasilitas.kategori', 'assignedTo', 'priority.assignedBy'])
            ->orderByRaw("CASE priorities.priority_level WHEN 'tinggi' THEN 1 WHEN 'sedang' THEN 2 WHEN 'rendah' THEN 3 ELSE 4 END")
            ->orderByDesc('reports.created_at')
            ->paginate(15);

        $counts = DB::table('priorities')
            ->join('reports', 'reports.id', '=', 'priorities.report_id')
            ->whereNotNull('priorities.priority_level')
            ->where('reports.status', '!=', 'ditolak')
            ->select('priorities.priority_level', DB::raw('COUNT(*) AS total'))
            ->groupBy('priorities.priority_level')
            ->pluck('total', 'priority_level');

        $template = auth()->user()->role === 'admin'
            ? 'priorities.admin_index'
            : 'priorities.coordinator_index';

        return view($template, compact('reports', 'counts'));
    }
}
