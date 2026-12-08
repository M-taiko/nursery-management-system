@props(['action', 'name' => 'هذا العنصر', 'icon' => 'pi-trash', 'small' => true])

@php
    $dialogId = 'del-dlg-' . uniqid();
@endphp

<button type="button" {{ $attributes->class([$small ? 'z-btn z-btn-sm z-btn-danger' : 'z-btn z-btn-danger']) }}
        data-zad-dialog-open="{{ $dialogId }}" data-zad-tooltip="{{ __('حذف') }}" aria-label="{{ __('حذف') }}">
    <i class="pi {{ $icon }}"></i>
    @isset($slot){{ $slot }}@endisset
</button>

<div class="z-dialog-mask" id="{{ $dialogId }}">
    <div class="z-dialog" role="dialog" aria-modal="true">
        <div class="z-dialog-head">
            <span class="z-dialog-title">{{ __('تأكيد الحذف') }}</span>
            <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
        </div>
        <div class="z-dialog-body">{{ __('سيتم حذف :name نهائياً. لا يمكن التراجع عن هذه الخطوة.', ['name' => $name]) }}</div>
        <div class="z-dialog-foot">
            <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>{{ __('إلغاء') }}</span></button>
            <form method="POST" action="{{ $action }}" class="app-inline-form">
                @csrf
                @method('DELETE')
                <button type="submit" class="z-btn z-btn-danger"><i class="pi pi-trash"></i><span>{{ __('حذف') }}</span></button>
            </form>
        </div>
    </div>
</div>
