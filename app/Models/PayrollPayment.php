<?php

namespace App\Models;

use App\Auditing\Auditable;
use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayrollPayment extends Model
{
    use HasFactory, SoftDeletes, TenantScoped, Auditable;

    protected $fillable = [
        'user_id',
        'period',
        'base_salary',
        'bonuses',
        'penalties',
        'absence_deduction',
        'net_salary',
        'status',
        'paid_on',
        'payment_method',
        'notes',
        'recorded_by',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'bonuses' => 'decimal:2',
            'penalties' => 'decimal:2',
            'absence_deduction' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'paid_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function scopePeriod($query, string $period)
    {
        return $query->where('period', $period);
    }
}
