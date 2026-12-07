<?php

namespace App\Models;

use App\Auditing\Auditable;
use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeInvoice extends Model
{
    use HasFactory, SoftDeletes, TenantScoped, Auditable;

    protected $fillable = [
        'invoice_number',
        'child_id',
        'fee_plan_id',
        'period',
        'amount',
        'discount',
        'total',
        'due_date',
        'status',
        'notes',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function feePlan(): BelongsTo
    {
        return $this->belongsTo(FeePlan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(FeeInvoiceLine::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments()->sum('amount');
    }

    public function getRemainingAmountAttribute(): float
    {
        return (float) $this->total - $this->paid_amount;
    }

    public static function generateInvoiceNumber(): string
    {
        // Numbers are global, so the lookup ignores the tenant/branch scopes.
        $latest = static::allTenants()->withTrashed()->latest('id')->first();
        $number = $latest ? intval(substr($latest->invoice_number, 4)) + 1 : 1;

        return 'INV-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotIn('status', ['paid', 'cancelled'])
            ->where('due_date', '<', today());
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function isOverdue(): bool
    {
        return ! in_array($this->status, ['paid', 'cancelled'], strict: true)
            && $this->due_date->isPast();
    }

    /** Refresh status from the payments actually recorded against this invoice. */
    public function recalculateStatus(): void
    {
        $paid = $this->paid_amount;

        $this->update([
            'status' => $paid >= (float) $this->total
                ? 'paid'
                : ($paid > 0 ? 'partial' : 'pending'),
        ]);
    }
}
