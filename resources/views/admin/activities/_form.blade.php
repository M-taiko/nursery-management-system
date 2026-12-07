@php($editing = $activity->exists ?? false)

<form method="POST" action="{{ $editing ? route('admin.activities.update', $activity) : route('admin.activities.store') }}" class="app-form-grid">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <x-z.field label="عنوان النشاط" name="title" :value="old('title', $activity->title ?? '')" required />
    <x-z.field label="تاريخ النشاط" name="activity_date" type="date" :value="old('activity_date', $activity->activity_date?->format('Y-m-d') ?? now()->toDateString())" required />
    <x-z.select label="الفصل" name="classroom_id" :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('classroom_id', $activity->classroom_id ?? null)" required />
    <x-z.select label="المادة (اختياري)" name="subject_id" :options="$subjects->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="old('subject_id', $activity->subject_id ?? null)" placeholder="بدون مادة" />
    <div class="app-col-span-2">
        <x-z.textarea label="الوصف" name="description" :value="old('description', $activity->description ?? '')" />
    </div>

    <div class="app-form-actions app-col-span-2">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'تسجيل النشاط' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.activities.index') }}"><span>إلغاء</span></a>
    </div>
</form>
