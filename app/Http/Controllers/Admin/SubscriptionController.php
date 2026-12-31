<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubscriptionRequest;
use App\Models\Child;
use App\Models\ChildSubscription;
use App\Models\FeeItem;
use App\Models\FeePlan;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        // A subscription whose child is outside the active branch can't be shown or edited.
        $subscriptions = ChildSubscription::with(['child.parent', 'feePlan', 'items.feeItem'])
            ->whereHas('child')
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->input('search'), fn ($q, $term) => $q->whereHas('child', fn ($c) => $c
                ->where('name', 'like', "%{$term}%")
                ->orWhere('name_ar', 'like', "%{$term}%")))
            ->latest('start_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.subscriptions.index', compact('subscriptions'));
    }

    public function create(Request $request)
    {
        return view('admin.subscriptions.create', $this->formContext() + [
            'child' => Child::active()->with(['parent', 'stage'])->find($request->query('child')),
            'activeItems' => collect(),
        ]);
    }

    public function store(StoreSubscriptionRequest $request)
    {
        $subscription = ChildSubscription::create($request->safe()->except(['fee_items']));

        $this->syncItems($subscription, $request->integer('fee_plan_id'), (array) $request->input('fee_items', []));

        return redirect()->route('admin.subscriptions.index')->with('success', 'تم إنشاء الاشتراك');
    }

    public function edit(ChildSubscription $subscription)
    {
        $subscription->load(['child.parent', 'feePlan', 'items.feeItem']);

        return view('admin.subscriptions.edit', $this->formContext() + [
            'subscription' => $subscription,
            'child' => $subscription->child,
            'activeItems' => $subscription->items->keyBy('fee_item_id'),
        ]);
    }

    public function update(StoreSubscriptionRequest $request, ChildSubscription $subscription)
    {
        $subscription->update($request->safe()->except(['fee_items', 'child_id']));

        $subscription->items()->delete();
        $this->syncItems($subscription, $subscription->fee_plan_id, (array) $request->input('fee_items', []));

        return redirect()->route('admin.subscriptions.index')->with('success', 'تم تحديث الاشتراك');
    }

    public function destroy(ChildSubscription $subscription)
    {
        $subscription->delete();

        return redirect()->route('admin.subscriptions.index')->with('success', 'تم حذف الاشتراك');
    }

    private function syncItems(ChildSubscription $subscription, int $planId, array $itemIds): void
    {
        $items = FeeItem::active()->whereIn('id', $itemIds)->get();

        foreach ($items as $item) {
            $subscription->items()->create([
                'fee_item_id' => $item->id,
                'amount' => $item->amount,
            ]);
        }
    }

    private function formContext(): array
    {
        return [
            'children' => Child::active()->with('stage')->orderBy('name')->get(),
            'plans' => FeePlan::where('is_active', true)->with('stage')->get(),
            'feeItems' => FeeItem::active()->get(),
        ];
    }
}
