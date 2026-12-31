<?php

namespace App\Models;

use App\Support\PhoneNumber;
use App\Auditing\Auditable;
use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use App\Notifications\ResetPasswordNotification;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, TenantScoped, Auditable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'avatar',
        'password',
        'is_active',
        'tenant_id',
        'branch_id',
        'is_super_admin',
        'job_title',
        'hire_date',
        'base_salary',
        'national_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_super_admin' => 'boolean',
            'hire_date' => 'date',
            'base_salary' => 'decimal:2',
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

    /** Every nursery the account holds a role in: one account may belong to several. */
    public function nurseries(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, config('permission.table_names.model_has_roles'), 'model_id', 'tenant_id')
            ->wherePivot('model_type', $this->getMorphClass())
            ->distinct();
    }

    protected static function isMembershipScoped(): bool
    {
        return true;
    }

    // Parent: children
    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'parent_id');
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'guardian_id');
    }

    // Teacher: evaluations
    public function evaluations(): HasMany
    {
        return $this->hasMany(DailyEvaluation::class, 'teacher_id');
    }

    // Teacher: uploaded photos
    public function uploadedPhotos(): HasMany
    {
        return $this->hasMany(ChildPhoto::class, 'uploaded_by');
    }

    // Teacher: behavior records
    public function behaviorRecords(): HasMany
    {
        return $this->hasMany(BehaviorRecord::class, 'teacher_id');
    }

    // Teacher: assigned subjects with classrooms
    public function teacherSubjects()
    {
        return $this->belongsToMany(Subject::class, 'teacher_subject', 'teacher_id', 'subject_id')
            ->withPivot('classroom_id')
            ->withTimestamps();
    }

    // Teacher: assigned classrooms
    public function teacherClassrooms()
    {
        return $this->belongsToMany(Classroom::class, 'teacher_subject', 'teacher_id', 'classroom_id')
            ->withPivot('subject_id')
            ->withTimestamps();
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    public function staffAttendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class);
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class);
    }

    public function payrollPayments(): HasMany
    {
        return $this->hasMany(PayrollPayment::class);
    }

    /** Accounts holding a phone number however either was typed; an answer to "abc" is nobody. */
    public function scopeWithPhone($query, ?string $phone)
    {
        $digits = PhoneNumber::digits($phone);

        return $digits === '' ? $query->whereRaw('1 = 0') : $query->whereRaw(
            strlen($digits) < 10 ? "REGEXP_REPLACE(phone, '[^0-9]', '') = ?" : "RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10) = ?",
            [substr($digits, -10)],
        );
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getIsStaffAttribute(): bool
    {
        return $this->job_title !== null
            || $this->hasAnyRole(['Admin', 'Teacher', 'Supervisor', 'Accountant', 'Nurse', 'Driver']);
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return Storage::disk('public')->url($this->avatar);
        }

        return initials_avatar($this->initials, '#1d4ed8');
    }

    /** The reset mail goes out in the nursery's language, not the framework default. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function getInitialsAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }
}
