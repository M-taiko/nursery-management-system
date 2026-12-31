<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Invoices, receipts, vouchers and expenses take the number after the last one saved.
 * Two people saving at the same moment would both read the same "last": they take turns
 * here, and the turn ends only once the new number is committed.
 */
final class DocumentNumbers
{
    /**
     * @template T
     *
     * @param  callable(): T  $save
     * @return T
     */
    public static function inTurn(callable $save): mixed
    {
        return Cache::lock('document-numbers', 30)->block(15, fn () => DB::transaction($save));
    }
}
