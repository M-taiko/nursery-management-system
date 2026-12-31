<?php

namespace App\Http\Controllers\Admin;

use App\Support\DocumentNumbers;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVoucherRequest;
use App\Models\FeeInvoice;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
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
            'invoices' => FeeInvoice::whereIn('status', ['pending', 'partial', 'overdue'])->with('child')->latest('due_date')->get(),
        ]);
    }

    public function store(StoreVoucherRequest $request)
    {
        $voucher = DocumentNumbers::inTurn(fn () => Voucher::create([
            ...$request->validated(),
            'number' => Voucher::generateNumber(),
            'recorded_by' => $request->user()->id,
        ]));

        return redirect()->route('admin.vouchers.index')->with('success', 'تم تسجيل السند ' . $voucher->number);
    }

    public function destroy(Voucher $voucher)
    {
        $voucher->delete();

        return redirect()->route('admin.vouchers.index')->with('success', 'تم حذف السند');
    }

    /** The printable receipt (سند قبض) or payment (سند صرف) voucher. */
    public function print(Voucher $voucher)
    {
        $voucher->loadMissing(['recorder', 'invoice.child']);

        return view('admin.vouchers.print', ['voucher' => $voucher]);
    }
}
