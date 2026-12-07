<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Prioritas extends Model
{
    use HasFactory;

    protected $table = 'priorities';

    protected $fillable = [
        'report_id',
        'priority_level',
        'priority_reason',
        'assigned_by',
    ];

    public function report()
    {
        return $this->belongsTo(Laporan::class);
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function changeLogs()
    {
        return $this->hasMany(PriorityChangeLog::class, 'priority_id')->latest('changed_at');
    }
}
