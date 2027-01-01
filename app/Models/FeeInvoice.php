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
    use Auditable, HasFactory, SoftDeletes, TenantScoped;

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
        return $this->belongsTo(Child::class)->withTrashed()->withoutGlobalScope('branch');
    }

    public function feePlan(): BelongsTo
    {
        return $this->belongsTo(FeePlan::class)->withTrashed();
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
        // A list loads its payments once; a single invoice asks for the sum.
        return (float) ($this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount'));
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

        return 'INV-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    /**
     * The months the invoice covers: its billing month, widened by the plan's
     * frequency (a quarterly plan bills three months at once). Monthly when the plan is unknown.
     *
     * @return array{0: \Illuminate\Support\Carbon, 1: \Illuminate\Support\Carbon}|null
     */
    public function periodRange(): ?array
    {
        if ($this->period === null) {
            return null;
        }

        $months = $this->feePlan?->billing_months ?? 1;

        $from = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $this->period)->startOfMonth();

        return [$from, $from->copy()->addMonths($months)->subDay()];
    }

    /** The month's name for a monthly invoice, else the first and last day it covers. */
    public function getPeriodLabelAttribute(): ?string
    {
        if ($this->periodRange() === null) {
            return null;
        }

        [$from, $to] = $this->periodRange();

        return $from->isSameMonth($to)
            ? $from->translatedFormat('F Y')
            : $from->translatedFormat('d/m/Y').' — '.$to->translatedFormat('d/m/Y');
    }

    public function scopeOverdue($query)
    {
        return $query->whereNotIn('status', ['paid', 'cancelled'])
            ->where('due_date', '<', today());
    }

    /**
     * Sums every invoice's remaining (total − payments) into one "remaining"
     * column. A single query joining a per-invoice payments aggregate — the
     * previous correlated-subquery form mixed an aggregate with a bare
     * column, which MySQL rejects (SQLite tolerated it).
     */
    public function scopeRemainingSum($query)
    {
        return $query
            ->selectRaw('COALESCE(SUM(fee_invoices.total - COALESCE(p.paid, 0)), 0) as remaining')
            ->leftJoinSub(
                Payment::selectRaw('fee_invoice_id, SUM(amount) as paid')->groupBy('fee_invoice_id'),
                'p',
                'p.fee_invoice_id',
                '=',
                'fee_invoices.id',
            );
    }

    /** Lists show an unpaid invoice past its date as overdue, whatever its stored status: the filter must agree. */
    public function scopeWithStatus($query, string $status)
    {
        return $status === 'overdue' ? $query->overdue() : $query->where('status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function isOverdue(): bool
    {
        return ! in_array($this->status, ['paid', 'cancelled'], strict: true)
            && $this->due_date->lt(today());
    }

    /** Refresh status from the payments actually recorded against this invoice. */
    public function recalculateStatus(): void
    {
        $paid = (float) $this->payments()->sum('amount');

        $this->update([
            'status' => $paid >= (float) $this->total
                ? 'paid'
                : ($paid > 0 ? 'partial' : 'pending'),
        ]);
    }
}
