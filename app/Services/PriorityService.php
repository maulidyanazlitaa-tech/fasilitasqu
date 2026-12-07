<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Prioritas;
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
