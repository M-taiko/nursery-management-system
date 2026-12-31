<?php

namespace App\Http\Controllers\Admin;

use App\Support\DocumentNumbers;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExpenseRequest;
use App\Models\Expense;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $expenses = Expense::with('recorder')
            ->when($request->input('category'), fn ($q, $category) => $q->where('category', $category))
            ->when($request->input('from'), fn ($q, $from) => $q->whereDate('expense_date', '>=', $from))
            ->when($request->input('to'), fn ($q, $to) => $q->whereDate('expense_date', '<=', $to))
            ->when($request->input('search'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('paid_to', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")))
            ->latest('expense_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // The total answers the same filter as the list under it.
        $total = Expense::when($request->input('category'), fn ($q, $category) => $q->where('category', $category))
            ->when($request->input('search'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('paid_to', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")))
            ->when($request->input('from'), fn ($q, $from) => $q->whereDate('expense_date', '>=', $from))
            ->when($request->input('to'), fn ($q, $to) => $q->whereDate('expense_date', '<=', $to))
            ->sum('amount');

        return view('admin.expenses.index', ['expenses' => $expenses, 'total' => $total]);
    }

    public function create()
    {
        return view('admin.expenses.create');
    }

    public function store(StoreExpenseRequest $request)
    {
        $expense = DocumentNumbers::inTurn(function () use ($request) {
            $expense = Expense::create([
                ...$request->validated(),
                'number' => Expense::generateNumber(),
                'recorded_by' => $request->user()->id,
            ]);

            // Matching payment voucher (سند صرف)
            \App\Models\Voucher::create([
                'number' => \App\Models\Voucher::generateNumber(),
                'type' => 'payment',
                'amount' => $expense->amount,
                'voucher_date' => $expense->expense_date,
                'party_name' => $expense->paid_to ?? '—',
                'payment_method' => $expense->payment_method,
                'reference' => $expense->number,
                'description' => 'سند صرف مقابل ' . label($expense->category),
                'recorded_by' => $request->user()->id,
                'tenant_id' => $expense->tenant_id,
                'branch_id' => $expense->branch_id,
            ]);

            return $expense;
        });

        return redirect()->route('admin.expenses.index')->with('success', 'تم تسجيل المصروف ' . $expense->number);
    }

    public function edit(Expense $expense)
    {
        return view('admin.expenses.edit', ['expense' => $expense]);
    }

    public function update(StoreExpenseRequest $request, Expense $expense)
    {
        $expense->update($request->validated());

        // The payment voucher issued with the expense states the same payment.
        $this->voucherOf($expense)->get()->each->update([
            'amount' => $expense->amount,
            'voucher_date' => $expense->expense_date,
            'party_name' => $expense->paid_to ?? '—',
            'payment_method' => $expense->payment_method,
            'description' => 'سند صرف مقابل ' . label($expense->category),
        ]);

        return redirect()->route('admin.expenses.index')->with('success', 'تم تحديث المصروف');
    }

    public function destroy(Expense $expense)
    {
        $this->voucherOf($expense)->get()->each->delete();
        $expense->delete();

        return redirect()->route('admin.expenses.index')->with('success', 'تم حذف المصروف');
    }

    private function voucherOf(Expense $expense)
    {
        return \App\Models\Voucher::where('type', 'payment')->where('reference', $expense->number);
    }
}
