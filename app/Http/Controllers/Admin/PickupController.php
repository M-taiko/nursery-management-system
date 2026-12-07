<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePickupRequest;
use App\Models\Child;
use App\Models\AuthorizedPickup;
use Illuminate\Http\RedirectResponse;

class PickupController extends Controller
{
    public function store(StorePickupRequest $request, Child $child): RedirectResponse
    {
        $child->authorizedPickups()->create($request->validated());

        return back()->with('success', 'تمت إضافة شخص استلام جديد');
    }

    public function destroy(AuthorizedPickup $pickup): RedirectResponse
    {
        $pickup->delete();

        return back()->with('success', 'تم حذف شخص الاستلام');
    }
}
