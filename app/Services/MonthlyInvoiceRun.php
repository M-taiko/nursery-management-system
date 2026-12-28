<?php

namespace App\Services;

use App\Models\Child;
use Illuminate\Support\Collection;

/** What one monthly billing run did in a nursery. */
readonly class MonthlyInvoiceRun
{
    /** @param  Collection<int, Child>  $childrenWithoutSubscription  active children the run could not bill */
    public function __construct(
        public int $created,
        public int $skipped,
        public Collection $childrenWithoutSubscription,
    ) {}
}
