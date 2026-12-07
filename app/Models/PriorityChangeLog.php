<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriorityChangeLog extends Model
{
    protected $fillable = ['priority_id', 'changed_by', 'old_level', 'new_level', 'reason', 'changed_at'];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime'];
    }

    public function priority()
    {
        return $this->belongsTo(Prioritas::class, 'priority_id');
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
