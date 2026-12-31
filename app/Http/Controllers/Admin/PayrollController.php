<?php

namespace App\Http\Controllers\Admin;

use App\Support\DocumentNumbers;
use App\Http\Controllers\Controller;
use App\Http\Requests\PaySalaryRequest;
use App\Models\PayrollPayment;
use App\Models\User;
use App\Models\Voucher;
use App\Services\PayrollService;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function __construct(private PayrollService $payrollService) {}

    public function index(Request $request)
    {
        $validated = $request->validate(['period' => 'nullable|date_format:Y-m']);
        $period = $validated['period'] ?? now()->format('Y-m');

        $payments = PayrollPayment::period($period)
            ->with(['user.roles', 'recorder'])
            ->orderBy('net_salary', 'desc')
            ->get();

        $draftTotal = (float) $payments->where('status', '!=', 'paid')->sum('net_salary');
        $paidTotal = (float) $payments->where('status', 'paid')->sum('net_salary');

        return view('admin.payroll.index', [
            'payments' => $payments,
            'period' => $period,
            'draftTotal' => $draftTotal,
            'paidTotal' => $paidTotal,
        ]);
    }

    public function generate(Request $request)
    {
        $validated = $request->validate(['period' => 'required|date_format:Y-m']);
        $period = $validated['period'];

        $count = $this->payrollService->generateForPeriod($period);

        $message = $count > 0
            ? "تم توليد مسير {$count} موظف لشهر {$period}"
            : "لا يوجد موظفون جدد يحتاجون مسيراً لشهر {$period} (الجميع محسوب أو مسدد)";

        return redirect()->route('admin.payroll.index', ['period' => $period])
            ->with('success', $message);
    }

    /** Marks a payroll row paid and issues the matching payment voucher. */
    public function pay(PaySalaryRequest $request, PayrollPayment $payment)
    {
        $validated = $request->validated();

        $paid = DocumentNumbers::inTurn(function () use ($request, $payment, $validated) {
            // A second click or a stale page must not pay the same month twice.
            if ($payment->newQuery()->whereKey($payment->getKey())->lockForUpdate()->value('status') === 'paid') {
                return false;
            }

            $payment->update([
                'status' => 'paid',
                'paid_on' => $validated['paid_on'],
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            Voucher::create([
                'number' => Voucher::generateNumber(),
                'type' => 'payment',
                'amount' => $payment->net_salary,
                'voucher_date' => $payment->paid_on,
                'party_name' => $payment->user?->name ?? '—',
                'payment_method' => $payment->payment_method,
                'reference' => 'PAYROLL-' . $payment->period,
                'description' => 'صرف راتب شهر ' . $payment->period,
                'recorded_by' => $request->user()->id,
                'tenant_id' => $payment->tenant_id,
                'branch_id' => $payment->branch_id,
            ]);

            return true;
        });

        if (! $paid) {
            return redirect()->route('admin.payroll.index', ['period' => $payment->period])
                ->with('error', 'تم صرف هذا الراتب من قبل');
        }

        return redirect()->route('admin.payroll.index', ['period' => $payment->period])
            ->with('success', 'تم صرف راتب ' . $payment->user?->name . ' لشهر ' . $payment->period);
    }
}
