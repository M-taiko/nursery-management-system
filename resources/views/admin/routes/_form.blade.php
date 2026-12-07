@php($editing = $route->exists ?? false)

<form method="POST" action="{{ $editing ? route('admin.routes.update', $route) : route('admin.routes.store') }}" class="app-form-grid">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <x-z.field label="اسم الخط" name="name" :value="old('name', $route->name ?? '')" placeholder="مثال: خط التجمع الخامس" required />
    <x-z.field label="رقم المركبة" name="vehicle_plate" :value="old('vehicle_plate', $route->vehicle_plate ?? '')" placeholder="مثال: ط ن ص 1234" required />
    <x-z.field label="سعة المركبة" name="capacity" type="number" min="1" max="100" :value="old('capacity', $route->capacity ?? '')" required />
    <x-z.select label="السائق" name="driver_id" :options="$staff->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="old('driver_id', $route->driver_id ?? null)" placeholder="بدون" />
    <x-z.select label="مشرف الرحلة" name="supervisor_id" :options="$staff->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="old('supervisor_id', $route->supervisor_id ?? null)" placeholder="بدون" />
    <x-z.field label="هاتف السائق" name="driver_phone" :value="old('driver_phone', $route->driver_phone ?? '')" icon="pi-phone" />
    <x-z.field label="هاتف المشرف" name="supervisor_phone" :value="old('supervisor_phone', $route->supervisor_phone ?? '')" icon="pi-phone" />
    <x-z.switch label="الخط نشط" name="is_active" :checked="old('is_active', $route->is_active ?? true)" />
    <div class="app-col-span-2">
        <x-z.textarea label="ملاحظات" name="notes" :value="old('notes', $route->notes ?? '')" />
    </div>

    <div class="app-form-actions app-col-span-2">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'إنشاء الخط' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.routes.index') }}"><span>إلغاء</span></a>
    </div>
</form>
