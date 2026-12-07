<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penalty extends Model
{
    use HasFactory, SoftDeletes, TenantScoped;

    protected $fillable = [
        'user_id',
        'penalty_date',
        'reason',
        'amount',
        'notes',
        'recorded_by',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'penalty_date' => 'date',
            'amount' => 'decimal:2',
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
}
