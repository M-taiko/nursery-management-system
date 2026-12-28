<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The branch's money: what families are billed and paid, what the branch spent, and what it paid its staff. */
final class FinanceSeeder extends BulkTableSeeder
{
    private const INVOICE_MONTHS = 6;

    private const PAYROLL_MONTHS = 6;

    private const EXPENSES_PER_BRANCH = 150;

    private const PAYMENT_VOUCHERS_PER_BRANCH = 20;

    private const RECEIPT_VOUCHER_PERCENT = 30;

    private const REGISTRATION_FEE = 150000;

    private const PAYMENT_METHODS = ['cash', 'cash', 'bank_transfer', 'card', 'online'];

    private const EXPENSE_CATEGORIES = ['rent', 'utilities', 'salaries', 'supplies', 'supplies', 'maintenance', 'marketing', 'transport', 'other'];

    private const SUPPLIERS = ['مورد الألعاب', 'شركة الكهرباء', 'خدمات النظافة', 'مطبعة الكتب', 'ورشة الصيانة', 'شركة الاتصالات', 'مزرعة الخضار', 'معرض الأثاث المدرسي'];

    private const EXPENSE_NOTES = [
        'rent' => 'إيجار الشهر',
        'utilities' => 'فاتورة الخدمات',
        'salaries' => 'مساعدة نهاية الشهر',
        'supplies' => 'أدوات وأنشطة',
        'maintenance' => 'صيانة دورية',
        'marketing' => 'حملة إعلانية',
        'transport' => 'وقود وصيانة الحافلة',
        'other' => 'مصروف تشغيلي',
    ];

    public function seed(SeededBranch $branch): void
    {
        $this->seedInvoices($branch);
        $this->seedExpenses($branch);
        $this->seedPayroll($branch);
    }

    private function seedInvoices(SeededBranch $branch): void
    {
        $invoiceId = $this->nextId('fee_invoices');
        $lineId = $this->nextId('fee_invoice_lines');
        $paymentId = $this->nextId('payments');
        $voucherId = $this->nextId('vouchers');

        $invoiceNumber = $this->sequence('fee_invoices', 'invoice_number', 'INV-');
        $receiptNumber = $this->sequence('payments', 'receipt_number', 'RCP-');
        $voucherNumber = $this->sequence('vouchers', 'number', 'VCH-');

        $invoices = [];
        $lines = [];
        $payments = [];
        $vouchers = [];
        $parents = $this->parentsByChild($branch);

        foreach ($this->billableSubscriptions($branch) as $subscription) {
            $addOns = $this->addOnsOf($subscription->id);
            $firstBilled = max($subscription->start_date, $subscription->enrollment_date);

            // The registration fee is billed once, in the month the fee plan started.
            $firstBilledMonthsAgo = $this->monthsAgo($firstBilled);

            if ($firstBilledMonthsAgo < self::INVOICE_MONTHS) {
                $registration = $this->invoice($invoiceId++, $invoiceNumber, $branch, $subscription->child_id, $subscription->fee_plan_id, $firstBilled, self::REGISTRATION_FEE, 0, self::REGISTRATION_FEE, $this->pastMonthStatus());
                $item = $this->nursery->feeItems['registration'];

                $invoices[] = $registration;
                $lines[] = $this->line($lineId++, $registration['id'], $item['name'], 'addon', self::REGISTRATION_FEE, $registration['created_at']);

                $settled = $this->settle($registration, $paymentId, $receiptNumber);
                $payments = [...$payments, ...$settled];
                $vouchers = [...$vouchers, ...$this->receiptVouchers($registration, $settled, $voucherId, $voucherNumber, $branch, $parents)];
            }

            // Every child is billed for the last six months, whether they joined this month or two years ago.
            $oldest = min(self::INVOICE_MONTHS - 1, max(0, $firstBilledMonthsAgo));

            for ($monthsAgo = $oldest; $monthsAgo >= 0; $monthsAgo--) {
                $month = now()->startOfMonth()->subMonths($monthsAgo);
                $issuedAt = $month->copy()->setTime(9, Lottery::int(0, 59));
                $amount = $this->cents($subscription->plan_amount);

                $thisInvoice = $invoiceId++;
                $linesOfInvoice = [$this->line($lineId++, $thisInvoice, $subscription->plan_name, 'plan', $this->cents($subscription->plan_amount), $issuedAt)];

                foreach ($addOns as $addOn) {
                    $linesOfInvoice[] = $this->line($lineId++, $thisInvoice, $addOn->name, 'addon', $this->cents($addOn->amount), $issuedAt);
                    $amount += $this->cents($addOn->amount);
                }

                $discount = $subscription->discount_percent > 0 ? (int) round($amount * $subscription->discount_percent / 100) : 0;

                if ($discount > 0) {
                    $linesOfInvoice[] = $this->line($lineId++, $thisInvoice, 'خصم '.$this->percentLabel($subscription->discount_percent), 'discount', -$discount, $issuedAt);
                }

                // One invoice in ten carries a correction: a refund or a late fee.
                $adjustment = Lottery::percent(10) ? Lottery::pick([-10000, -5000, 5000, 7500]) : 0;

                if ($adjustment !== 0) {
                    $linesOfInvoice[] = $this->line($lineId++, $thisInvoice, $adjustment < 0 ? 'خصم تعويض عن أيام غياب' : 'رسوم تأخير', 'adjustment', $adjustment, $issuedAt);
                }

                $invoice = $this->invoice(
                    $thisInvoice,
                    $invoiceNumber,
                    $branch,
                    $subscription->child_id,
                    $subscription->fee_plan_id,
                    $month->format('Y-m-d'),
                    $amount,
                    $discount,
                    $amount - $discount + $adjustment,
                    // This month's invoice is still waiting; earlier ones mostly were settled.
                    $monthsAgo === 0 ? 'pending' : $this->pastMonthStatus(),
                );

                $invoices[] = $invoice;
                $lines = [...$lines, ...$linesOfInvoice];

                $settled = $this->settle($invoice, $paymentId, $receiptNumber);
                $payments = [...$payments, ...$settled];
                $vouchers = [...$vouchers, ...$this->receiptVouchers($invoice, $settled, $voucherId, $voucherNumber, $branch, $parents)];
            }
        }

        $this->paymentVouchers($branch, $voucherId, $voucherNumber, $vouchers);

        $this->insert('fee_invoices', $invoices);
        $this->insert('fee_invoice_lines', $lines);
        $this->insert('payments', $payments);
        $this->insert('vouchers', $vouchers);
    }

    /** Subscriptions still billed every month, with the plan they follow. */
    private function billableSubscriptions(SeededBranch $branch): Collection
    {
        return DB::table('child_subscriptions as s')
            ->join('fee_plans as p', 'p.id', '=', 's.fee_plan_id')
            ->join('children as c', 'c.id', '=', 's.child_id')
            ->where('s.branch_id', $branch->id())
            ->whereIn('s.status', ['active', 'paused'])
            ->whereNull('s.deleted_at')
            ->orderBy('s.id')
            ->get([
                's.id',
                's.child_id',
                's.fee_plan_id',
                's.start_date',
                's.discount_percent',
                'p.name as plan_name',
                'p.amount as plan_amount',
                'c.enrollment_date',
            ]);
    }

    private function addOnsOf(int $subscriptionId): array
    {
        return DB::table('child_subscription_items as i')
            ->join('fee_items as f', 'f.id', '=', 'i.fee_item_id')
            ->where('i.child_subscription_id', $subscriptionId)
            ->orderBy('i.id')
            ->get(['f.name', 'i.amount'])
            ->all();
    }

    /** @return array<int, SeededChild> */
    private function parentsByChild(SeededBranch $branch): array
    {
        $byChild = [];

        foreach ($branch->children as $child) {
            $byChild[$child->id] = $child;
        }

        return $byChild;
    }

    private function invoice(int $id, Closure $number, SeededBranch $branch, int $childId, int $planId, string $periodStart, int $amount, int $discount, int $total, string $status): array
    {
        $month = Carbon::parse($periodStart)->startOfMonth();
        $issuedAt = $month->copy()->setTime(9, Lottery::int(0, 59));

        return $this->entered([
            'id' => $id,
            'tenant_id' => $this->tenantId(),
            'branch_id' => $branch->id(),
            'invoice_number' => $number(),
            'child_id' => $childId,
            'fee_plan_id' => $planId,
            'period' => $month->format('Y-m'),
            'amount' => $this->money($amount),
            'discount' => $this->money($discount),
            'total' => $this->money($total),
            'due_date' => $month->copy()->endOfMonth()->toDateString(),
            'status' => $status,
            'notes' => match ($status) {
                'pending' => Lottery::percent(40) ? 'يُرجى السداد قبل نهاية الشهر' : null,
                'overdue' => 'متأخر — تتم المتابعة مع ولي الأمر',
                'partial' => 'اتفق مع ولي الأمر على تقسيط المبلغ على دفعتين',
                'cancelled' => 'أُلغيت لعدم تكرار رسوم الوجبات',
                default => null,
            },
        ], $issuedAt);
    }

    private function line(int $id, int $invoiceId, string $label, string $kind, int $amount, Carbon $issuedAt): array
    {
        return $this->entered([
            'id' => $id,
            'fee_invoice_id' => $invoiceId,
            'label' => $label,
            'kind' => $kind,
            'amount' => $this->money($amount),
            'quantity' => 1,
        ], $issuedAt);
    }

    /** Invoices of months gone by: almost all paid, the rest overdue, part-paid or cancelled. */
    private function pastMonthStatus(): string
    {
        return match (Lottery::int(1, 100)) {
            96, 97, 98, 99 => 'overdue',
            95 => 'partial',
            100 => 'cancelled',
            default => 'paid',
        };
    }

    /** The payments an invoice's status implies: a paid one in full, a partial one in half. */
    private function settle(array $invoice, int &$paymentId, Closure $receiptNumber): array
    {
        $cents = $this->cents($invoice['total']);
        $due = Carbon::parse($invoice['due_date']);
        $shares = match ($invoice['status']) {
            'paid' => [$cents],
            'partial' => [intdiv($cents, 2)],
            default => [],
        };
        $payments = [];

        foreach ($shares as $share) {
            // A bill paid "recently" is never paid in the future.
            $paidOn = $due->copy()->subDays(Lottery::int(0, 6))->setTime(Lottery::int(10, 15), Lottery::int(0, 59));

            if ($paidOn->isFuture()) {
                $paidOn = now()->copy()->setTime(Lottery::int(9, 18), Lottery::int(0, 59));
            }

            $method = Lottery::pick(self::PAYMENT_METHODS);

            $payments[] = $this->entered([
                'id' => $paymentId++,
                'tenant_id' => $this->tenantId(),
                'receipt_number' => $receiptNumber(),
                'fee_invoice_id' => $invoice['id'],
                'amount' => $this->money($share),
                'payment_method' => $method,
                'payment_date' => $paidOn->toDateString(),
                'reference' => $method === 'cash' ? null : 'TRX-'.Str::upper(Str::random(10)),
                'notes' => match ($invoice['status']) {
                    'partial' => 'الدفعة الأولى من دفعتين — المتبقي '.$this->money($cents - $share).' جنيه',
                    default => Lottery::percent(15) ? 'سُدد عبر تطبيق المحفظة' : null,
                },
                'received_by' => $this->nursery->accountantId,
            ], $paidOn);
        }

        return $payments;
    }

    private function receiptVouchers(array $invoice, array $payments, int &$voucherId, Closure $number, SeededBranch $branch, array $parents): array
    {
        if ($payments === [] || ! Lottery::percent(self::RECEIPT_VOUCHER_PERCENT)) {
            return [];
        }

        $payment = $payments[0];
        $parent = $parents[$invoice['child_id']] ?? null;

        return [$this->entered([
            'id' => $voucherId++,
            'tenant_id' => $this->tenantId(),
            'branch_id' => $branch->id(),
            'number' => $number(),
            'type' => 'receipt',
            'amount' => $payment['amount'],
            'voucher_date' => $payment['payment_date'],
            'party_name' => $parent?->parentName ?? 'ولي أمر مجهول',
            'payment_method' => $payment['payment_method'],
            'reference' => 'سند قبض مقابل الإيصال '.$payment['receipt_number'],
            'description' => 'تحصيل قسط عن شهر '.$invoice['period'],
            'fee_invoice_id' => $invoice['id'],
            'recorded_by' => $this->nursery->accountantId,
            'deleted_at' => null,
        ], Carbon::parse($payment['payment_date'])->setTime(12, 0))];
    }

    /** What the branch paid out: rent, suppliers, utilities. */
    private function paymentVouchers(SeededBranch $branch, int &$voucherId, Closure $number, array &$vouchers): void
    {
        for ($n = 0; $n < self::PAYMENT_VOUCHERS_PER_BRANCH; $n++) {
            $supplier = Lottery::pick(self::SUPPLIERS);
            $day = Lottery::dayBetween(now()->subMonths(12), now());

            $vouchers[] = $this->entered([
                'id' => $voucherId++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'number' => $number(),
                'type' => 'payment',
                'amount' => Lottery::money(800, 7500),
                'voucher_date' => $day->toDateString(),
                'party_name' => $supplier,
                'payment_method' => Lottery::pick(['cash', 'bank_transfer', 'card', 'online']),
                'reference' => 'INV-'.str_pad((string) Lottery::int(7100, 9899), 5, '0', STR_PAD_LEFT),
                'description' => 'سند صرف مقابل فاتورة '.$supplier,
                'fee_invoice_id' => null,
                'recorded_by' => $this->nursery->accountantId,
                'deleted_at' => null,
            ], $day->copy()->setTime(12, 0));
        }
    }

    private function seedExpenses(SeededBranch $branch): void
    {
        $id = $this->nextId('expenses');
        $number = $this->sequence('expenses', 'number', 'EXP-');
        $attachment = PlaceholderImage::receipt();
        $rows = [];

        for ($n = 0; $n < self::EXPENSES_PER_BRANCH; $n++) {
            $category = Lottery::pick(self::EXPENSE_CATEGORIES);
            $day = Lottery::dayBetween(now()->subYear(), now());

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'number' => $number(),
                'category' => $category,
                'amount' => Lottery::money(300, 12000),
                'expense_date' => $day->toDateString(),
                'paid_to' => Lottery::pick(self::SUPPLIERS),
                'payment_method' => Lottery::pick(self::PAYMENT_METHODS),
                'reference' => Lottery::percent(60) ? 'RECEIPT-'.str_pad((string) Lottery::int(1, 999999), 6, '0', STR_PAD_LEFT) : null,
                'description' => self::EXPENSE_NOTES[$category],
                'attachment_path' => Lottery::percent(40) ? $attachment : null,
                'recorded_by' => $this->nursery->accountantId,
                'deleted_at' => Lottery::percent(3) ? $day->copy()->addDays(5) : null,
            ], $day->copy()->setTime(11, 0));
        }

        $this->insert('expenses', $rows);
    }

    private function seedPayroll(SeededBranch $branch): void
    {
        $id = $this->nextId('payroll_payments');
        $staff = array_values(array_filter($branch->staff, fn (SeededStaff $member) => $member->stillWorking));
        $rows = [];

        if ($branch->hostsCentralStaff) {
            foreach ([$this->nursery->adminId, $this->nursery->accountantId] as $centralId) {
                $account = DB::table('users')->where('id', $centralId)->first(['id', 'base_salary', 'hire_date']);
                $staff[] = new SeededStaff($account->id, '', 'Admin', $account->base_salary, Carbon::parse($account->hire_date), true);
            }
        }

        foreach ($staff as $member) {
            foreach ($this->payrollPeriods() as $monthsAgo => $period) {
                $month = now()->startOfMonth()->subMonths($monthsAgo);
                $salary = $this->cents($member->salary);

                if ($month->lt($member->hiredAt->startOfDay())) {
                    continue;
                }

                $bonuses = Lottery::percent(15) ? Lottery::int(300, 800) * 100 : 0;
                $penalties = Lottery::percent(10) ? Lottery::int(100, 400) * 100 : 0;
                $absence = Lottery::percent(8) ? Lottery::int(1, 3) * intdiv($salary, 26) : 0;
                $status = $monthsAgo === 0 ? (Lottery::percent(30) ? 'approved' : 'draft') : 'paid';

                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'branch_id' => $branch->id(),
                    'user_id' => $member->id,
                    'period' => $period,
                    'base_salary' => $this->money($salary),
                    'bonuses' => $this->money($bonuses),
                    'penalties' => $this->money($penalties),
                    'absence_deduction' => $this->money($absence),
                    'net_salary' => $this->money(max(0, $salary + $bonuses - $penalties - $absence)),
                    'status' => $status,
                    'paid_on' => $status === 'paid' ? $month->copy()->endOfMonth()->toDateString() : null,
                    'payment_method' => $status === 'paid' ? Lottery::pick(['cash', 'bank_transfer', 'online']) : null,
                    'notes' => match (true) {
                        $bonuses > 0 => 'مكافأة نهاية الشهر',
                        $penalties > 0 => 'خصم مخالفات مسجلة',
                        $status === 'draft' => null,
                        default => Lottery::percent(20) ? 'تم الصرف من خزينة الفرع' : null,
                    },
                    'recorded_by' => $this->nursery->adminId,
                    'deleted_at' => null,
                ], $month->copy()->endOfMonth()->setTime(17, 0));
            }
        }

        // A draft the accountant drew up twice by mistake and removed.
        if ($staff !== []) {
            $member = $staff[0];
            $month = now()->startOfMonth()->subMonths(self::PAYROLL_MONTHS);

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'user_id' => $member->id,
                'period' => $month->format('Y-m'),
                'base_salary' => $member->salary,
                'bonuses' => '0.00',
                'penalties' => '0.00',
                'absence_deduction' => '0.00',
                'net_salary' => $member->salary,
                'status' => 'paid',
                'paid_on' => $month->copy()->endOfMonth()->toDateString(),
                'payment_method' => 'cash',
                'notes' => 'أُلغيت: مسجلة مرتين بالخطأ',
                'recorded_by' => $this->nursery->adminId,
                'deleted_at' => $month->copy()->endOfMonth()->addDays(3),
            ], $month->copy()->endOfMonth()->setTime(17, 0));
        }

        $this->insert('payroll_payments', $rows);
    }

    /** @return array<int, string> months ago => period */
    private function payrollPeriods(): array
    {
        $periods = [];

        for ($monthsAgo = 0; $monthsAgo < self::PAYROLL_MONTHS; $monthsAgo++) {
            $periods[$monthsAgo] = now()->startOfMonth()->subMonths($monthsAgo)->format('Y-m');
        }

        return $periods;
    }

    /** How many months back a date falls, 0 for the current month. */
    private function monthsAgo(string $date): int
    {
        $month = Carbon::parse($date);

        return (now()->year - $month->year) * 12 + now()->month - $month->month;
    }

    private function percentLabel(string $percent): string
    {
        return rtrim(rtrim($percent, '0'), '.').'%';
    }

    private function cents(string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
