@props(['parent'])

@php($editing = $parent->exists)
@php($action = $editing ? route('admin.parents.update', $parent) : route('admin.parents.store'))

<form method="POST" action="{{ $action }}" class="app-form-grid">
    @csrf
    @if ($editing) @method('PUT') @endif

    <x-z.field label="الاسم الكامل" name="name" :value="old('name', $parent->name)" required />
    <x-z.field label="رقم الهاتف" name="phone" :value="old('phone', $parent->phone)" icon="pi-phone" required hint="يُستخدم لتسجيل الدخول" />
    <x-z.field label="البريد الإلكتروني (اختياري)" name="email" type="email" :value="old('email', $parent->email)" autocomplete="off" />
    @unless ($editing)
        <x-z.field label="كلمة المرور (اتركها فارغة لتُنشأ تلقائياً)" name="password" type="password" autocomplete="new-password" hint="8 أحرف على الأقل — تُعرض مرة واحدة بعد الحفظ" />
    @else
        <div class="app-field">
            <span class="app-field-label">كلمة المرور</span>
            <button type="button" class="z-btn z-btn-outlined z-btn-sm" data-zad-dialog-open="dlg-reset-{{ $parent->id }}"><i class="pi pi-key"></i><span>تعيين كلمة مرور جديدة</span></button>
        </div>
    @endunless
    @if ($editing)
        <x-z.switch label="الحساب نشط" name="is_active" :checked="old('is_active', $parent->is_active)" />
    @endif

    <div class="app-form-actions app-col-span-2">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'إنشاء الحساب' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.parents.index') }}"><span>إلغاء</span></a>
    </div>
</form>

@if ($editing)
    <div class="z-dialog-mask" id="dlg-reset-{{ $parent->id }}">
        <div class="z-dialog" role="dialog" aria-modal="true" aria-labelledby="dlg-reset-{{ $parent->id }}-title">
            <div class="z-dialog-head">
                <span class="z-dialog-title" id="dlg-reset-{{ $parent->id }}-title">تعيين كلمة مرور جديدة</span>
                <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
            </div>
            <div class="z-dialog-body">تُستبدل كلمة المرور الحالية لـ {{ $parent->name }} بأخرى تُعرض لك مرة واحدة لتُرسلها لولي الأمر.</div>
            <div class="z-dialog-foot">
                <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                <form method="POST" action="{{ route('admin.parents.reset-password', $parent) }}" class="app-inline-form">
                    @csrf
                    <button type="submit" class="z-btn"><i class="pi pi-key"></i><span>تعيين</span></button>
                </form>
            </div>
        </div>
    </div>
@endif
