@extends('layouts.app')

@section('title', 'الخدمات الإضافية')

@section('content')
    <x-z.page-head title="الخدمات الإضافية" desc="رسوم التسجيل والأنشطة والباص والوجبات التي تُضاف للاشتراك">
        <x-slot:actions>
            <button type="button" class="z-link" data-zad-dialog-open="dlg-item"><i class="pi pi-plus"></i>إضافة خدمة</button>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
                        <table class="z-table">
                <thead>
                    <tr>
                        <th>{{ __('الخدمة') }}</th>
                        <th>{{ __('النوع') }}</th>
                        <th>{{ __('الدورية') }}</th>
                        <th class="is-num">{{ __('المبلغ') }}</th>
                        <th>{{ __('الحالة') }}</th>
                        <th class="is-actions"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($feeItems as $item)
                        <tr>
                            <td><div class="z-cell"><b>{{ $item->name }}</b>
                                @if ($item->description)<small class="app-muted">{{ $item->description }}</small>@endif</div></td>
                            <td><div class="z-cell"><span class="z-tag"><i class="pi pi-tag"></i>{{ label($item->kind) }}</span></div></td>
                            <td><div class="z-cell"><span class="z-tag">{{ label($item->frequency) }}</span></div></td>
                            <td class="is-num z-num"><div class="z-cell">{{ money($item->amount) }}</div></td>
                            <td><div class="z-cell"><x-z.status :value="$item->is_active ? 'active' : 'inactive'" /></div></td>
                            <td class="is-actions">
                                <div class="z-cell">
                                    <button type="button" class="z-btn z-btn-sm z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-open="dlg-item-{{ $item->id }}" data-zad-tooltip="تعديل"><i class="pi pi-pencil"></i></button>
                                    @can('manage plans')
                                        <x-z.delete :action="route('admin.fee-items.destroy', $item)" :name="'الخدمة ' . $item->name" />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="z-cell"><x-z.empty icon="pi-list" title="لا خدمات إضافية" hint="أضف رسوم التسجيل أو الباص أو الوجبات" /></div></td></tr>
                    @endforelse
                </tbody>
            </table>
            {{ $feeItems->links() }}
        </div>
    </section>

    {{-- Create dialog --}}
    <div class="z-dialog-mask" id="dlg-item">
        <div class="z-dialog" role="dialog" aria-modal="true">
            <div class="z-dialog-head">
                <span class="z-dialog-title">إضافة خدمة إضافية</span>
                <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
            </div>
            <form method="POST" action="{{ route('admin.fee-items.store') }}">
                @csrf
                <div class="z-dialog-body app-form-grid">
                    <x-z.field label="الاسم" name="name" required />
                    <x-z.select label="النوع" name="kind" :options="['registration' => 'تسجيل', 'activity' => 'أنشطة', 'bus' => 'باص', 'meal' => 'وجبات', 'other' => 'أخرى']" selected="other" required />
                    <x-z.field label="المبلغ" name="amount" type="number" step="0.01" min="0" required />
                    <x-z.select label="الدورية" name="frequency" :options="['one_time' => 'مرة واحدة', 'monthly' => 'شهري', 'weekly' => 'أسبوعي', 'daily' => 'يومي']" selected="monthly" required />
                    <x-z.textarea label="الوصف" name="description" class="app-col-span-2" />
                    <x-z.switch label="مفعّلة" name="is_active" checked />
                </div>
                <div class="z-dialog-foot">
                    <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إضافة</span></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit dialogs --}}
    @foreach ($feeItems as $item)
        <div class="z-dialog-mask" id="dlg-item-{{ $item->id }}">
            <div class="z-dialog" role="dialog" aria-modal="true">
                <div class="z-dialog-head">
                    <span class="z-dialog-title">تعديل {{ $item->name }}</span>
                    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
                </div>
                <form method="POST" action="{{ route('admin.fee-items.update', $item) }}">
                    @csrf
                    @method('PUT')
                    <div class="z-dialog-body app-form-grid">
                        <x-z.field label="الاسم" name="name" :value="$item->name" required />
                        <x-z.select label="النوع" name="kind" :options="['registration' => 'تسجيل', 'activity' => 'أنشطة', 'bus' => 'باص', 'meal' => 'وجبات', 'other' => 'أخرى']" :selected="$item->kind" required />
                        <x-z.field label="المبلغ" name="amount" type="number" step="0.01" min="0" :value="$item->amount" required />
                        <x-z.select label="الدورية" name="frequency" :options="['one_time' => 'مرة واحدة', 'monthly' => 'شهري', 'weekly' => 'أسبوعي', 'daily' => 'يومي']" :selected="$item->frequency" required />
                        <x-z.textarea label="الوصف" name="description" :value="$item->description" class="app-col-span-2" />
                        <x-z.switch label="مفعّلة" name="is_active" :checked="$item->is_active" />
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
