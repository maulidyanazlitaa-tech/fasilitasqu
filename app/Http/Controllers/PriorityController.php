<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\User;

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

        $petugas = auth()->user()->role === 'admin'
            ? User::eligibleForAssignment()->orderBy('name')->get(['id', 'name'])
            : collect();

        $template = auth()->user()->role === 'admin'
            ? 'priorities.admin_index'
            : 'priorities.coordinator_index';

        return view($template, compact('reports', 'petugas'));
    }
}
