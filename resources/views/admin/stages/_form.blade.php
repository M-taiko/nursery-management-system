@php($editing = $stage->exists ?? false)

<form method="POST" action="{{ $editing ? route('admin.stages.update', $stage) : route('admin.stages.store') }}" class="app-form-grid">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="app-col-span-2">
        <x-z.field label="اسم المرحلة" name="name" :value="old('name', $stage->name ?? '')" placeholder="مثال: مرحلة الحضانة" required />
    </div>
    <x-z.field label="من عمر (سنة)" name="age_from" type="number" :value="old('age_from', $stage->age_from ?? 1)" required min="0" max="18" />
    <x-z.field label="إلى عمر (سنة)" name="age_to" type="number" :value="old('age_to', $stage->age_to ?? 3)" required min="0" max="18" />
    <div class="app-col-span-2">
        <x-z.field label="الرسوم الشهرية (ج.م)" name="monthly_fee" type="number" icon="pi-money-bill" :value="old('monthly_fee', $stage->monthly_fee ?? 0)" required min="0" step="0.01" />
    </div>
    <div class="app-col-span-2">
        <x-z.textarea label="الوصف" name="description" :value="old('description', $stage->description ?? '')" placeholder="وصف المرحلة وأهدافها…" />
    </div>

    @if (($subjects ?? null)?->count() > 0)
        <div class="app-field app-col-span-2">
            <span class="app-field-label">المواد الدراسية</span>
            <div class="app-item-checks">
                @php($selected = old('subjects', $stage->subjects->pluck('id')->all()))
                @foreach ($subjects as $subject)
                    <label class="z-check">
                        <input type="checkbox" name="subjects[]" value="{{ $subject->id }}" @checked(in_array($subject->id, $selected))>
                        <span>{{ $subject->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    <div class="app-col-span-2">
    <x-z.switch :label="$editing ? 'مرحلة نشطة' : 'تفعيل هذه المرحلة'" name="is_active" :checked="old('is_active', $stage->is_active ?? true)" />

    <div class="app-form-actions app-col-span-2">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'حفظ المرحلة' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.stages.index') }}"><span>إلغاء</span></a>
    </div>
</form>
