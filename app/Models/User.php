<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'nim',
        'password',
        'role',
        'account_status',
        'account_rejection_reason',
        'account_reviewed_at',
        'account_reviewed_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'account_reviewed_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canSubmitReports(): bool
    {
        return $this->role === 'masyarakat'
            && $this->account_status === 'approved';
    }

    // Laporan yang dibuat pengguna
    public function reports()
    {
        return $this->hasMany(Laporan::class);
    }

    // Laporan yang ditugaskan kepada petugas
    public function assignedReports()
    {
        return $this->hasMany(Laporan::class, 'assigned_to');
    }

    // Laporan yang diverifikasi admin
    public function verifiedReports()
    {
        return $this->hasMany(Laporan::class, 'verified_by');
    }

    // Riwayat perubahan status yang dilakukan pengguna
    public function statusLogs()
    {
        return $this->hasMany(ReportStatusLog::class, 'changed_by');
    }

    // Memeriksa role pengguna
    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    public function scopeEligibleForAssignment(Builder $query): Builder
    {
        return $query
            ->where('role', 'petugas')
            ->where('account_status', 'approved');
    }
}
