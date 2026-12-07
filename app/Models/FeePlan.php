<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeePlan extends Model
{
    use HasFactory, SoftDeletes, TenantScoped;

    protected $fillable = [
        'name',
        'stage_id',
        'amount',
        'frequency',
        'attendance_type',
        'description',
        'is_active',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ChildSubscription::class);
    }
}
