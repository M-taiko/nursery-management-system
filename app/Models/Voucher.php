<?php

namespace App\Models;

use App\Auditing\Auditable;
use App\Tenancy\TenantScoped;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use HasFactory, SoftDeletes, TenantScoped, Auditable;

    protected $fillable = [
        'number',
        'type',
        'amount',
        'voucher_date',
        'party_name',
        'payment_method',
        'reference',
        'description',
        'fee_invoice_id',
        'recorded_by',
        'tenant_id',
        'branch_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'voucher_date' => 'date',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public static function generateNumber(): string
    {
        $latest = static::allTenants()->withTrashed()->latest('id')->first();
        $number = $latest ? intval(substr($latest->number, 4)) + 1 : 1;

        return 'VCH-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }
}
