@php($expense = $expense ?? null)
@php($action = $expense ? route('admin.expenses.update', $expense) : route('admin.expenses.store'))

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($expense) @method('PUT') @endif

    <section class="z-section">
        <x-z.card>
            <div class="app-form-grid">
                <x-z.select label="البند" name="category" :options="['rent' => 'إيجار', 'utilities' => 'مرافق', 'salaries' => 'رواتب', 'supplies' => 'مستلزمات', 'maintenance' => 'صيانة', 'marketing' => 'تسويق', 'transport' => 'نقل', 'other' => 'أخرى']" :selected="$expense?->category" required />
                <x-z.field label="المبلغ" name="amount" type="number" step="0.01" min="0" :value="$expense?->amount ?? old('amount')" required />
                <x-z.field label="التاريخ" name="expense_date" type="date" :value="$expense?->expense_date?->toDateString() ?? old('expense_date', now()->toDateString())" required />
                <x-z.select label="طريقة الدفع" name="payment_method" :options="['cash' => 'نقدي', 'bank_transfer' => 'تحويل بنكي', 'card' => 'بطاقة', 'online' => 'إلكتروني']" :selected="$expense?->payment_method ?? 'cash'" required />
                <x-z.field label="الجهة / المستفيد" name="paid_to" :value="$expense?->paid_to ?? old('paid_to')" placeholder="شركة الكهرباء، مورد الألعاب…" />
                <x-z.field label="مرجع" name="reference" :value="$expense?->reference ?? old('reference')" hint="رقم الشيك أو الفاتورة إن وجد" />
                <x-z.textarea label="الوصف" name="description" :value="$expense?->description ?? old('description')" class="app-col-span-2" />
            </div>
            <p class="app-muted" style="margin:.75rem 0 0">يُنشأ مع كل مصروف سند صرف مطابق تلقائياً.</p>
        </x-z.card>
    </section>

    <div class="app-form-actions" style="margin-top:1.25rem">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $expense ? 'حفظ التعديلات' : 'تسجيل المصروف' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.expenses.index') }}"><span>إلغاء</span></a>
    </div>
</form>
