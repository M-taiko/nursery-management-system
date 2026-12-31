<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChildSubscription extends Model
{
    use HasFactory, SoftDeletes, TenantScoped;

    protected $fillable = [
        'child_id',
        'fee_plan_id',
        'start_date',
        'end_date',
        'status',
        'discount_percent',
        'discount_reason',
        'notes',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'discount_percent' => 'decimal:2',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function feePlan(): BelongsTo
    {
        return $this->belongsTo(FeePlan::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(ChildSubscriptionItem::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active'
            && $this->start_date?->lte(today())
            && ($this->end_date === null || $this->end_date->gte(today()));
    }
}
