<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Incident extends Model
{
    use HasFactory, SoftDeletes, TenantScoped;

    protected $fillable = [
        'child_id',
        'incident_date',
        'type',
        'severity',
        'location',
        'description',
        'action_taken',
        'parent_notified',
        'recorded_by',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'parent_notified' => 'boolean',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
