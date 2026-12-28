<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeeInvoiceRequest;
use App\Http\Requests\StoreFeePlanRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Child;
use App\Models\FeeInvoice;
use App\Models\FeePlan;
use App\Services\FeeService;
use App\Services\InvoicePdfRenderer;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    public function __construct(private FeeService $feeService) {}

    public function index(Request $request)
    {
        return view('admin.fees.index', [
            'invoices' => $this->feeService->getInvoices($request->only(['status', 'child_id', 'search', 'from_date', 'to_date'])),
            'children' => Child::active()->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.fees.create', [
            'children' => Child::active()->with('stage')->orderBy('name')->get(),
            'feePlans' => FeePlan::where('is_active', true)->with('stage')->get(),
        ]);
    }

    public function store(StoreFeeInvoiceRequest $request)
    {
        $invoice = $this->feeService->createInvoice($request->validated());

        return redirect()->route('admin.fees.show', $invoice)->with('success', 'تم إنشاء الفاتورة ' . $invoice->invoice_number);
    }

    public function show(FeeInvoice $invoice)
    {
        $invoice->load(['child.parent', 'feePlan', 'payments.receiver', 'lines', 'vouchers']);

        return view('admin.fees.show', ['invoice' => $invoice]);
    }

    public function print(FeeInvoice $invoice)
    {
        $invoice->load(['child.parent', 'feePlan', 'payments.receiver', 'lines']);

        return view('admin.fees.print', ['invoice' => $invoice]);
    }

    public function destroy(FeeInvoice $invoice)
    {
        $this->feeService->deleteInvoice($invoice);

        return redirect()->route('admin.fees.index')->with('success', 'تم حذف الفاتورة');
    }

    public function addPayment(StorePaymentRequest $request)
    {
        $payment = $this->feeService->recordPayment($request->validated(), $request->user()->id);

        return redirect()->route('admin.fees.show', $payment->fee_invoice_id)->with('success', 'تم تسجيل الدفعة وسند القبض ' . $payment->receipt_number);
    }

    public function overdue()
    {
        return view('admin.fees.overdue', ['invoices' => $this->feeService->getOverdueInvoices()]);
    }

    public function sendOverdueReminders()
    {
        $count = $this->feeService->sendOverdueReminders();

        return back()->with('success', "تم إرسال {$count} تذكير");
    }

    public function generate(Request $request)
    {
        $validated = $request->validate(['month' => 'required|date_format:Y-m']);

        $run = $this->feeService->generateMonthlyInvoices($validated['month']);

        return back()->with('success', implode(' · ', array_filter([
            "تم إنشاء {$run->created} فاتورة",
            $run->skipped > 0 ? "تخطي {$run->skipped} اشتراك (فواتيرها موجودة أو موقوفة)" : null,
            $run->childrenWithoutSubscription->isNotEmpty()
                ? $run->childrenWithoutSubscription->count() . ' طفل نشط بدون اشتراك: ' . $run->childrenWithoutSubscription->pluck('name')->take(5)->implode('، ')
                : null,
        ])));
    }

    /** The invoice as a PDF file, for printing or sending. */
    public function pdf(FeeInvoice $invoice, InvoicePdfRenderer $renderer)
    {
        return response()->streamDownload(
            fn () => print $renderer->render($invoice),
            $invoice->invoice_number . '.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    // ---- Fee plans ----

    public function feePlans()
    {
        return view('admin.fees.plans', [
            'feePlans' => FeePlan::with('stage')->latest()->paginate(15),
            'stages' => \App\Models\Stage::active()->get(),
        ]);
    }

    public function storeFeePlan(StoreFeePlanRequest $request)
    {
        FeePlan::create($request->validated());

        return redirect()->route('admin.fee-plans.index')->with('success', 'تمت إضافة الباقة');
    }

    public function updateFeePlan(StoreFeePlanRequest $request, FeePlan $feePlan)
    {
        $feePlan->update($request->validated());

        return redirect()->route('admin.fee-plans.index')->with('success', 'تم تحديث الباقة');
    }

    public function destroyFeePlan(FeePlan $feePlan)
    {
        $feePlan->delete();

        return redirect()->route('admin.fee-plans.index')->with('success', 'تم حذف الباقة');
    }
}
