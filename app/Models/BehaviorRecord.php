<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BehaviorRecord extends Model
{
    use HasFactory, SoftDeletes, TenantScoped;

    protected $fillable = [
        'child_id',
        'teacher_id',
        'record_date',
        'type',
        'category',
        'description',
        'action_taken',
        'parent_notified',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'parent_notified' => 'boolean',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
