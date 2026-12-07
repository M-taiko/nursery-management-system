<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AuthorizedPickup extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'child_id',
        'name',
        'relation',
        'phone',
        'national_id',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ChildAttendance::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
