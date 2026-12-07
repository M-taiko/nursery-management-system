<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFeeItemRequest;
use App\Models\FeeItem;
use Illuminate\Http\RedirectResponse;

class FeeItemController extends Controller
{
    public function index()
    {
        return view('admin.fees.items', ['feeItems' => FeeItem::latest()->paginate(15)]);
    }

    public function store(StoreFeeItemRequest $request): RedirectResponse
    {
        FeeItem::create($request->validated());

        return back()->with('success', 'تمت إضافة الخدمة الإضافية');
    }

    public function update(StoreFeeItemRequest $request, FeeItem $feeItem): RedirectResponse
    {
        $feeItem->update($request->validated());

        return back()->with('success', 'تم تحديث الخدمة');
    }

    public function destroy(FeeItem $feeItem): RedirectResponse
    {
        $feeItem->delete();

        return back()->with('success', 'تم حذف الخدمة');
    }
}
