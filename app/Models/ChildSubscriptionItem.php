<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildSubscriptionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_subscription_id',
        'fee_item_id',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(ChildSubscription::class, 'child_subscription_id');
    }

    public function feeItem(): BelongsTo
    {
        return $this->belongsTo(FeeItem::class)->withTrashed();
    }
}
