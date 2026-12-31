@php($editing = $classroom->exists ?? false)

<form method="POST" action="{{ $editing ? route('admin.classrooms.update', $classroom) : route('admin.classrooms.store') }}" class="app-form-grid">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="app-col-span-2">
        <x-z.field label="اسم الفصل" name="name" :value="old('name', $classroom->name ?? '')" placeholder="مثال: فصل النجوم" required />
    </div>
    <x-z.select label="المرحلة الدراسية" name="stage_id" :options="$stages->mapWithKeys(fn ($stage) => [$stage->id => $stage->name])->all()" :selected="old('stage_id', $classroom->stage_id ?? null)" placeholder="اختر المرحلة…" required />
    <x-z.field label="السعة الاستيعابية (طفل)" name="capacity" type="number" :value="old('capacity', $classroom->capacity ?? 20)" required min="1" max="50" />
    @if (count($branches) > 1)
        <x-z.select label="الفرع" name="branch_id" :options="$branches" :selected="old('branch_id', $editing ? $classroom->branch_id : $currentBranchId)" placeholder="كل الفروع" hint="أطفال الفصل يتبعون فرعه" />
    @endif
    <div class="app-col-span-2">
        <x-z.switch :label="$editing ? 'فصل نشط' : 'تفعيل هذا الفصل'" name="is_active" :checked="old('is_active', $classroom->is_active ?? true)" />
    </div>

    <div class="app-form-actions app-col-span-2">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'حفظ الفصل' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.classrooms.index') }}"><span>إلغاء</span></a>
    </div>
</form>
