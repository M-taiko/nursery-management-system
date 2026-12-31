@php($subscription = $subscription ?? null)
@php($action = $subscription ? route('admin.subscriptions.update', $subscription) : route('admin.subscriptions.store'))
@php($feeItems = $feeItems ?? collect())
@php($activeItems = $activeItems ?? collect())

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($subscription) @method('PUT') @endif

    <div class="app-grid app-grid-2">
        <x-z.card title="الاشتراك">
            <div class="app-form-grid">
                @if ($subscription)
                    <x-z.field label="الطفل" name="child_display" :value="$subscription->child->name" disabled />
                    <input type="hidden" name="child_id" value="{{ $subscription->child_id }}">
                @else
                    <x-z.select label="الطفل" name="child_id" :options="$children->mapWithKeys(fn ($c) => [$c->id => $c->name . ' — ' . $c->stage?->name])->all()" :selected="$child?->id" placeholder="اختر الطفل" required />
                @endif
                <x-z.select class="app-col-span-2" label="الباقة" name="fee_plan_id" :options="$plans->mapWithKeys(fn ($p) => [$p->id => $p->name . ' (' . money($p->amount) . ' ' . label($p->frequency) . ')'])->all()" :selected="$subscription?->fee_plan_id" placeholder="اختر الباقة" required />
                <x-z.field label="بداية الاشتراك" name="start_date" type="date" :value="$subscription?->start_date?->toDateString() ?? old('start_date', now()->toDateString())" required />
                <x-z.field label="نهاية الاشتراك" name="end_date" type="date" :value="$subscription?->end_date?->toDateString() ?? old('end_date')" hint="اتركه فارغاً لاشتراك مفتوح" />
                <x-z.select label="الحالة" name="status" :options="['active' => 'نشط', 'paused' => 'موقوف', 'expired' => 'منتهي', 'cancelled' => 'ملغي']" :selected="$subscription?->status ?? old('status', 'active')" required />
            </div>
        </x-z.card>

        <x-z.card title="الخدمات الإضافية والخصم" hint="تُضاف لبنود الفاتورة الشهرية">
            <div class="app-item-checks">
                @foreach ($feeItems as $feeItem)
                    @php($picked = in_array($feeItem->id, old('fee_items', session()->hasOldInput() ? [] : $activeItems->keys()->all())))
                    <label class="z-check">
                        <input type="checkbox" name="fee_items[]" value="{{ $feeItem->id }}" @checked($picked)>
                        <span>{{ $feeItem->name }} — <span class="z-num">{{ money($feeItem->amount) }}</span> ({{ label($feeItem->frequency) }})</span>
                    </label>
                @endforeach
                @if ($feeItems->isEmpty())
                    <x-z.empty icon="pi-list" title="لا خدمات إضافية" hint="أضفها من صفحة الخدمات الإضافية" />
                @endif
            </div>

            <div class="app-form-grid" style="margin-top:1rem">
                <x-z.field label="خصم إضافي %" name="discount_percent" type="number" step="0.01" min="0" max="100" :value="$subscription?->discount_percent ?? old('discount_percent', 0)" hint="خصم الأخوة ({{ tenant()->sibling_discount_percent }}%) يُطبق تلقائياً على الأخ الأصغر" />
                <x-z.field label="سبب الخصم" name="discount_reason" :value="$subscription?->discount_reason ?? old('discount_reason')" placeholder="عرض خاص، أخ ثالث…" />
            </div>
        </x-z.card>
    </div>

    <div class="app-form-actions" style="margin-top:1.25rem">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $subscription ? 'حفظ التعديلات' : 'إنشاء الاشتراك' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.subscriptions.index') }}"><span>إلغاء</span></a>
    </div>
</form>
