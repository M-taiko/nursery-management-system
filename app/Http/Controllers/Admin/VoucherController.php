<?php

namespace App\Http\Controllers\Admin;

use App\Services\FeeService;
use App\Support\DocumentNumbers;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVoucherRequest;
use App\Models\FeeInvoice;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function __construct(private FeeService $fees) {}

    public function index(Request $request)
    {
        $vouchers = Voucher::with('recorder')
            ->when($request->input('type'), fn ($q, $type) => $q->where('type', $type))
            ->when($request->input('search'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('party_name', 'like', "%{$term}%")
                ->orWhere('number', 'like', "%{$term}%")))
            ->latest('voucher_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.vouchers.index', ['vouchers' => $vouchers]);
    }

    public function create()
    {
        return view('admin.vouchers.create', [
            'invoices' => FeeInvoice::whereIn('status', ['pending', 'partial', 'overdue'])->with(['child', 'payments'])->latest('due_date')->get(),
        ]);
    }

    public function store(StoreVoucherRequest $request)
    {
        // Money received against an invoice is a payment of that invoice, not a paper beside it.
        if ($request->validated('type') === 'receipt' && $request->validated('fee_invoice_id') !== null) {
            $payment = $this->fees->recordPayment([
                'fee_invoice_id' => $request->validated('fee_invoice_id'),
                'amount' => $request->validated('amount'),
                'payment_method' => $request->validated('payment_method'),
                'payment_date' => $request->validated('voucher_date'),
                'reference' => $request->validated('reference'),
                'notes' => $request->validated('description'),
            ], $request->user()->id, $request->validated('party_name'));

            return redirect()->route('admin.vouchers.index')->with('success', 'تم تسجيل سند القبض ' . $payment->receipt_number . ' وخُصم من المتبقي على الفاتورة');
        }

        $voucher = DocumentNumbers::inTurn(fn () => Voucher::create([
            ...$request->validated(),
            'number' => Voucher::generateNumber(),
            'recorded_by' => $request->user()->id,
        ]));

        return redirect()->route('admin.vouchers.index')->with('success', 'تم تسجيل السند ' . $voucher->number);
    }

    public function destroy(Voucher $voucher)
    {
        $reversed = $this->fees->deleteVoucher($voucher);

        return redirect()->route('admin.vouchers.index')->with('success', $reversed
            ? 'تم حذف السند وإلغاء الدفعة المرتبطة به — عاد مبلغها إلى المتبقي على الفاتورة'
            : 'تم حذف السند');
    }

    /** The printable receipt (سند قبض) or payment (سند صرف) voucher. */
    public function print(Voucher $voucher)
    {
        $voucher->loadMissing(['recorder', 'invoice.child']);

        return view('admin.vouchers.print', ['voucher' => $voucher]);
    }
}
