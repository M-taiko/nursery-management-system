<?php

namespace App\Models;

use App\Auditing\Auditable;
use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Child extends Model
{
    use HasFactory, SoftDeletes, TenantScoped, Auditable;

    protected $fillable = [
        'name',
        'name_ar',
        'birth_date',
        'gender',
        'photo',
        'national_id',
        'medical_notes',
        'allergies',
        'blood_type',
        'emergency_contact',
        'emergency_phone',
        'photo_consent',
        'pickup_code',
        'parent_id',
        'stage_id',
        'classroom_id',
        'enrollment_date',
        'status',
        'tenant_id',
        'branch_id',
    ];

    /** A child sits in its classroom's branch: moving to a classroom elsewhere moves the file with it. */
    protected static function booted(): void
    {
        static::saving(function (Child $child) {
            $branch = $child->classroom_id === null ? null
                : Classroom::query()->withoutGlobalScopes()->whereKey($child->classroom_id)->value('branch_id');

            if ($branch !== null) {
                $child->branch_id = $branch;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'enrollment_date' => 'date',
            'photo_consent' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class)->withTrashed()->withoutGlobalScope('branch');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class)->withTrashed()->withoutGlobalScope('branch');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(DailyEvaluation::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ChildPhoto::class);
    }

    public function behaviorRecords(): HasMany
    {
        return $this->hasMany(BehaviorRecord::class);
    }

    public function feeInvoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ChildAttendance::class);
    }

    public function authorizedPickups(): HasMany
    {
        return $this->hasMany(AuthorizedPickup::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(ChildSubscription::class);
    }

    public function activeSubscription()
    {
        return $this->hasOne(ChildSubscription::class)->where('status', 'active')->latestOfMany('start_date');
    }

    public function careLogs(): HasMany
    {
        return $this->hasMany(DailyCareLog::class);
    }

    public function todayCareLog(): HasMany
    {
        return $this->careLogs()->whereDate('care_date', today());
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    public function medications(): HasMany
    {
        return $this->hasMany(Medication::class);
    }

    public function routeAssignments(): HasMany
    {
        return $this->hasMany(ChildRouteAssignment::class);
    }

    public function skillAssessments(): HasMany
    {
        return $this->hasMany(SkillAssessment::class);
    }

    public function todayAttendance()
    {
        return $this->hasOne(ChildAttendance::class)
            ->whereDate('attendance_date', today())
            ->latestOfMany();
    }

    /** The letter shown in the avatar circle; mirrors User::getInitialsAttribute(). */
    public function getInitialsAttribute(): string
    {
        return mb_strtoupper(mb_substr(trim((string) $this->name), 0, 1));
    }

    public function getAgeLabelAttribute(): string
    {
        if (! $this->birth_date) {
            return '—';
        }

        $years = $this->birth_date->age;
        $months = $this->birth_date->diffInMonths(now()) % 12;

        if ($years < 1) {
            return __('children.months_only', ['months' => $months]);
        }

        return __('children.years_months', ['years' => $years, 'months' => $months]);
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            return Storage::disk('public')->url($this->photo);
        }

        return initials_avatar($this->initials, '#e11d48');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByStage($query, $stageId)
    {
        return $query->where('stage_id', $stageId);
    }

    public function scopeByClassroom($query, $classroomId)
    {
        return $query->where('classroom_id', $classroomId);
    }

    public function scopeSearch($query, ?string $term)
    {
        return $query->when($term, fn ($q) => $q->where(fn ($w) => $w
            ->where('name', 'like', "%{$term}%")
            ->orWhere('name_ar', 'like', "%{$term}%")
            ->orWhere('national_id', 'like', "%{$term}%")));
    }

    public function scopeByNameOrCode($query, ?string $term)
    {
        $term = trim((string) $term);

        return $query->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
            ->where('name', 'like', "%{$term}%")
            ->orWhere('name_ar', 'like', "%{$term}%")
            ->orWhere('pickup_code', 'like', "{$term}%")));
    }
}
