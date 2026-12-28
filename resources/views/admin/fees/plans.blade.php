@extends('layouts.app')

@section('title', 'الباقات')

@section('content')
    <x-z.page-head title="باقات الاشتراك" desc="اشتراكات شهرية وأسبوعية ويومية — يوم كامل أو نصف يوم">
        <x-slot:actions>
            <button type="button" class="z-link" data-zad-dialog-open="dlg-plan"><i class="pi pi-plus"></i>إضافة باقة</button>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
                        <table class="z-table">
                <thead>
                    <tr>
                        <th>{{ __('الباقة') }}</th>
                        <th>{{ __('المرحلة') }}</th>
                        <th>{{ __('الدورية') }}</th>
                        <th>{{ __('اليوم') }}</th>
                        <th class="is-num">{{ __('المبلغ') }}</th>
                        <th>{{ __('الحالة') }}</th>
                        <th class="is-actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($feePlans as $plan)
                        <tr>
                            <td><div class="z-cell"><b>{{ $plan->name }}</b></div></td>
                            <td><div class="z-cell">{{ $plan->stage?->name ?? 'كل المراحل' }}</div></td>
                            <td><div class="z-cell"><span class="z-tag">{{ label($plan->frequency) }}</span></div></td>
                            <td><div class="z-cell"><span class="z-tag">{{ label($plan->attendance_type) }}</span></div></td>
                            <td class="is-num z-num"><div class="z-cell">{{ money($plan->amount) }}</div></td>
                            <td><div class="z-cell"><x-z.status :value="$plan->is_active ? 'active' : 'inactive'" /></div></td>
                            <td class="is-actions">
                                <div class="z-cell">
                                    <button type="button" class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-open="dlg-plan-{{ $plan->id }}" data-zad-tooltip="تعديل"><i class="pi pi-pencil"></i></button>
                                    @can('manage plans')
                                        <x-z.delete :action="route('admin.fee-plans.destroy', $plan)" :name="'الباقة ' . $plan->name" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="z-cell"><x-z.empty icon="pi-wallet" title="لا باقات" hint="أضف أول باقة اشتراك" /></div></td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $feePlans->links() }}
        </div>
    </section>

    {{-- Create dialog --}}
    <div class="z-dialog-mask" id="dlg-plan">
        <div class="z-dialog" role="dialog" aria-modal="true">
            <div class="z-dialog-head">
                <span class="z-dialog-title">إضافة باقة</span>
                <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
            </div>
            <form method="POST" action="{{ route('admin.fee-plans.store') }}">
                @csrf
                <div class="z-dialog-body app-form-grid">
                    <x-z.field label="الاسم" name="name" required />
                    <x-z.select label="المرحلة (اختياري)" name="stage_id" :options="$stages->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" placeholder="كل المراحل" />
                    <x-z.field label="المبلغ" name="amount" type="number" step="0.01" min="0" required />
                    <x-z.select label="الدورية" name="frequency" :options="['monthly' => 'شهري', 'weekly' => 'أسبوعي', 'daily' => 'يومي', 'quarterly' => 'ربع سنوي', 'semi_annual' => 'نصف سنوي', 'annual' => 'سنوي']" selected="monthly" required />
                    <x-z.select label="نوع اليوم" name="attendance_type" :options="['full_day' => 'يوم كامل', 'half_day' => 'نصف يوم']" selected="full_day" required />
                    <x-z.switch label="مفعّلة" name="is_active" checked />
                    <x-z.textarea label="الوصف" name="description" class="app-col-span-2" />
                </div>
                <div class="z-dialog-foot">
                    <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إضافة</span></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit dialogs --}}
    @foreach ($feePlans as $plan)
        <div class="z-dialog-mask" id="dlg-plan-{{ $plan->id }}">
            <div class="z-dialog" role="dialog" aria-modal="true">
                <div class="z-dialog-head">
                    <span class="z-dialog-title">تعديل {{ $plan->name }}</span>
                    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
                </div>
                <form method="POST" action="{{ route('admin.fee-plans.update', $plan) }}">
                    @csrf
                    @method('PUT')
                    <div class="z-dialog-body app-form-grid">
                        <x-z.field label="الاسم" name="name" :value="$plan->name" required />
                        <x-z.select label="المرحلة (اختياري)" name="stage_id" :options="$stages->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="$plan->stage_id" placeholder="كل المراحل" />
                        <x-z.field label="المبلغ" name="amount" type="number" step="0.01" min="0" :value="$plan->amount" required />
                        <x-z.select label="الدورية" name="frequency" :options="['monthly' => 'شهري', 'weekly' => 'أسبوعي', 'daily' => 'يومي', 'quarterly' => 'ربع سنوي', 'semi_annual' => 'نصف سنوي', 'annual' => 'سنوي']" :selected="$plan->frequency" required />
                        <x-z.select label="نوع اليوم" name="attendance_type" :options="['full_day' => 'يوم كامل', 'half_day' => 'نصف يوم']" :selected="$plan->attendance_type" required />
                        <x-z.switch label="مفعّلة" name="is_active" :checked="$plan->is_active" />
                        <x-z.textarea label="الوصف" name="description" :value="$plan->description" class="app-col-span-2" />
                    </div>
                    <div class="z-dialog-foot">
                        <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ</span></button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
