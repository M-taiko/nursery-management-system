<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DailyCareLog extends Model
{
    use HasFactory, SoftDeletes, TenantScoped;

    protected $fillable = [
        'child_id',
        'care_date',
        'breakfast',
        'breakfast_rating',
        'lunch',
        'lunch_rating',
        'snack',
        'snack_rating',
        'nap_start',
        'nap_end',
        'nap_quality',
        'notes',
        'recorded_by',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'care_date' => 'date',
            'nap_start' => 'datetime:H:i',
            'nap_end' => 'datetime:H:i',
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

    public function getNapMinutesAttribute(): ?int
    {
        if (! $this->nap_start || ! $this->nap_end) {
            return null;
        }

        return $this->nap_start->diffInMinutes($this->nap_end);
    }
}
