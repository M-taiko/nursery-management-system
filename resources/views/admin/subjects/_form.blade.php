@php($editing = $subject->exists ?? false)

<form method="POST" action="{{ $editing ? route('admin.subjects.update', $subject) : route('admin.subjects.store') }}" class="app-form-grid">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="app-col-span-2">
        <x-z.field label="اسم المادة" name="name" :value="old('name', $subject->name ?? '')" placeholder="مثال: الرياضيات، الرسم…" required />
    </div>
    <div class="app-col-span-2">
        <x-z.textarea label="الوصف" name="description" :value="old('description', $subject->description ?? '')" placeholder="وصف المادة وأهدافها…" />
    </div>
    <div class="app-col-span-2">
        <x-z.switch :label="$editing ? 'مادة نشطة' : 'تفعيل هذه المادة'" name="is_active" :checked="old('is_active', $subject->is_active ?? true)" />
    </div>

    <div class="app-form-actions app-col-span-2">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'حفظ المادة' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.subjects.index') }}"><span>إلغاء</span></a>
    </div>
</form>
