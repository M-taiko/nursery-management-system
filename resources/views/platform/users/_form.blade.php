@php($editing = $user->exists)
@php($action = $editing ? route('platform.users.update', $user) : route('platform.users.store'))
@php($value = fn (string $key, mixed $default = null) => old($key, $default))

<form method="POST" action="{{ $action }}">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="app-grid app-grid-2">
        <x-z.card title="الحساب">
            <div class="app-form-grid">
                <x-z.field class="app-col-span-2" label="الاسم" name="name" :value="$value('name', $user->name)" required hint="لحساب جديد فقط" />
                <x-z.field class="app-col-span-2" label="البريد الإلكتروني" name="email" type="email" :value="$value('email', $user->email)" autocomplete="email" required hint="إن كان لحساب موجود، يُستكمل ببياناته بدلاً من إنشاء حساب ثانٍ" />
                <x-z.field class="app-col-span-2" label="الهاتف" name="phone" :value="$value('phone', $user->phone)" />
                @if ($editing)
                    <x-z.field label="كلمة مرور جديدة" name="password" type="password" :value="old('password')" autocomplete="new-password" hint="اتركها فارغة للاحتفاظ بالحالية" />
                    <x-z.field label="تأكيد كلمة المرور" name="password_confirmation" type="password" autocomplete="new-password" />
                @else
                    <x-z.field label="كلمة المرور" name="password" type="password" :value="old('password')" autocomplete="new-password" hint="لحساب جديد فقط" />
                    <x-z.field label="تأكيد كلمة المرور" name="password_confirmation" type="password" autocomplete="new-password" />
                @endif
            </div>
        </x-z.card>

        <x-z.card title="الصلاحية">
            <div class="app-form-grid">
                <x-z.switch class="app-col-span-2" label="مشرف منصة — يتحكم في كل الحضانات" name="is_super_admin" :checked="$value('is_super_admin', $user->is_super_admin)" />
                @if ($editing)
                    <x-z.switch class="app-col-span-2" label="الحساب نشط" name="is_active" :checked="$value('is_active', $user->is_active)" hint="الحساب الموقوف يُخرج ولا يستطيع الدخول" />
                @endif
            </div>
        </x-z.card>
    </div>

    <x-z.card title="الحضانات والأدوار" hint="يعمل داخل كل روضة بدورها — وبيانات كل روضة معزولة عن الأخرى. الصفوف الفارغة تُترك كما هي">
        <div class="app-membership-grid">
            @foreach ($membershipRows as $index => $row)
                <x-z.select name="memberships[{{ $index }}][tenant_id]" label="الروضة" :options="$nurseryOptions" :selected="$row['tenant_id'] ?? null" placeholder="—" />
                <x-z.select name="memberships[{{ $index }}][role]" label="الدور فيها" :options="$roleOptions" :selected="$row['role'] ?? null" placeholder="—" />
            @endforeach
        </div>
    </x-z.card>

    <div class="app-form-actions" style="margin-top:1.25rem">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'إضافة المستخدم' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('platform.users.index') }}"><span>إلغاء</span></a>
    </div>
</form>
