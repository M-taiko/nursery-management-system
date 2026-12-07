@php($editing = $skill->exists ?? false)

<form method="POST" action="{{ $editing ? route('admin.skills.update', $skill) : route('admin.skills.store') }}" class="app-form-grid">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <x-z.field label="اسم المهارة" name="name" :value="old('name', $skill->name ?? '')" required />
    <x-z.select label="المجال" name="area" :options="['educational' => 'تعليمية', 'social' => 'اجتماعية', 'behavioral' => 'سلوكية', 'physical' => 'حركية', 'language' => 'لغوية']" :selected="old('area', $skill->area ?? 'educational')" required />
    <x-z.select label="المرحلة (اختياري)" name="stage_id" :options="$stages->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="old('stage_id', $skill->stage_id ?? null)" placeholder="كل المراحل" />
    <x-z.switch label="نشطة" name="is_active" :checked="old('is_active', $skill->is_active ?? true)" />
    <div class="app-col-span-2">
        <x-z.textarea label="الوصف" name="description" :value="old('description', $skill->description ?? '')" />
    </div>

    <div class="app-form-actions app-col-span-2">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'إضافة المهارة' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.skills.index') }}"><span>إلغاء</span></a>
    </div>
</form>
