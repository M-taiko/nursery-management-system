<?php

namespace App\Models;

use App\Auditing\Auditable;
use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use HasFactory, SoftDeletes, TenantScoped, Auditable;

    protected $fillable = [
        'number',
        'category',
        'amount',
        'expense_date',
        'paid_to',
        'payment_method',
        'reference',
        'description',
        'attachment_path',
        'recorded_by',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public static function generateNumber(): string
    {
        $latest = static::allTenants()->withTrashed()->latest('id')->first();
        $number = $latest ? intval(substr($latest->number, 4)) + 1 : 1;

        return 'EXP-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }
}
