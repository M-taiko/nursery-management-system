<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildAttendance extends Model
{
    use HasFactory, TenantScoped;

    protected $fillable = [
        'child_id',
        'attendance_date',
        'status',
        'check_in_at',
        'check_out_at',
        'method',
        'released_to',
        'authorized_pickup_id',
        'recorded_by',
        'notes',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class)->withTrashed()->withoutGlobalScope('branch');
    }

    public function authorizedPickup(): BelongsTo
    {
        return $this->belongsTo(AuthorizedPickup::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('attendance_date', $date);
    }

    public function scopePresent($query)
    {
        return $query->whereIn('status', ['present', 'late']);
    }

    public function getIsCurrentlyInAttribute(): bool
    {
        return $this->check_in_at !== null && $this->check_out_at === null;
    }
}
