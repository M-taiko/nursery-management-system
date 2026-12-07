<?php

namespace App\Models;

use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Stage extends Model
{
    use HasFactory, SoftDeletes, TenantScoped;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'age_from',
        'age_to',
        'monthly_fee',
        'is_active',
        'tenant_id',
    ];

    protected function casts(): array
    {
        return [
            'monthly_fee' => 'decimal:2',
            'is_active' => 'boolean',
            'age_from' => 'integer',
            'age_to' => 'integer',
        ];
    }

    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class);
    }

    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'stage_subject')->withTimestamps();
    }

    public function feePlans(): HasMany
    {
        return $this->hasMany(FeePlan::class);
    }

    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getAgeRangeAttribute(): string
    {
        return __('stages.age_range', ['from' => $this->age_from, 'to' => $this->age_to]);
    }
}
