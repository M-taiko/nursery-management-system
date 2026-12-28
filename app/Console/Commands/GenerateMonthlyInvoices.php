<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\FeeService;
use App\Services\MonthlyInvoiceRun;
use App\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/** Bills the month for every nursery: one invoice per active subscription, run on the first of each month. */
class GenerateMonthlyInvoices extends Command
{
    protected $signature = 'fees:generate-monthly
        {--month= : The billing period as Y-m; the current month when omitted}
        {--tenant=* : Run only for these nursery ids}';

    protected $description = 'Issue the monthly invoice of every active subscription in every nursery';

    public function handle(FeeService $fees, TenantContext $context): int
    {
        $period = (string) ($this->option('month') ?? now()->format('Y-m'));

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) !== 1) {
            $this->error("The month must be written as Y-m, e.g. 2026-12; got \"{$period}\".");

            return self::FAILURE;
        }

        $ids = array_map('intval', $this->option('tenant'));

        $nurseries = Tenant::query()
            ->where('is_active', true)
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('name')
            ->get();

        $created = 0;

        foreach ($nurseries as $nursery) {
            /** @var MonthlyInvoiceRun $run */
            $run = $context->runFor($nursery, null, fn () => $fees->generateMonthlyInvoices($period));
            $created += $run->created;

            $this->line("{$nursery->name}: {$run->created} invoices created, {$run->skipped} subscriptions skipped"
                .($run->childrenWithoutSubscription->isEmpty() ? '' : ', '.$run->childrenWithoutSubscription->count().' active children without a subscription'));

            if ($run->childrenWithoutSubscription->isNotEmpty()) {
                Log::warning('Monthly billing left active children unbilled: they hold no active subscription.', [
                    'period' => $period,
                    'nursery' => $nursery->name,
                    'children' => $run->childrenWithoutSubscription->map(fn ($child) => $child->name)->all(),
                ]);
            }
        }

        $this->info("{$period}: {$created} invoices created across {$nurseries->count()} nurseries.");

        return self::SUCCESS;
    }
}
