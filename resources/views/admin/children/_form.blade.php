@php($child = $child ?? null)
@php($action = $child ? route('admin.children.update', $child) : route('admin.children.store'))
@php($bloodTypes = array_combine(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']))

<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($child) @method('PUT') @endif

    <div class="app-grid app-grid-2">
        <x-z.card title="البيانات الأساسية">
            <div class="app-form-grid">
                <x-z.field label="الاسم" name="name" :value="$child?->name ?? old('name')" required />
                <x-z.field label="الاسم بالعربية (اختياري)" name="name_ar" :value="$child?->name_ar ?? old('name_ar')" />
                <x-z.field label="تاريخ الميلاد" name="birth_date" type="date" :value="$child?->birth_date?->toDateString() ?? old('birth_date')" required />
                <x-z.select label="الجنس" name="gender" :options="['male' => 'ذكر', 'female' => 'أنثى']" :selected="$child?->gender ?? old('gender')" required />
                <x-z.field label="الرقم القومي" name="national_id" :value="$child?->national_id ?? old('national_id')" hint="إن وجد" />
                <x-z.select label="فصيلة الدم" name="blood_type" :options="$bloodTypes" :selected="$child?->blood_type ?? old('blood_type')" placeholder="—" />
                <x-z.field label="تاريخ الالتحاق" name="enrollment_date" type="date" :value="$child?->enrollment_date?->toDateString() ?? old('enrollment_date', now()->toDateString())" required />
                <x-z.select label="الحالة" name="status" :options="['active' => 'نشط', 'inactive' => 'غير نشط', 'graduated' => 'متخرج', 'withdrawn' => 'منسحب']" :selected="$child?->status ?? old('status', 'active')" required />
            </div>
        </x-z.card>

        <x-z.card title="البيانات التعليمية">
            <div class="app-form-grid">
                @php($typingGuardian = old('guardian.mode') === 'new')
                @php($guardianLabel = fn ($p) => $p->name . ' — ' . ($p->phone ?? $p->email ?? ''))
                @php($guardianFields = [
                    'name' => ['label' => 'اسم ولي الأمر', 'type' => 'text', 'value' => old('guardian.name')],
                    'phone' => ['label' => 'رقم الهاتف', 'type' => 'tel', 'value' => old('guardian.phone')],
                    'email' => ['label' => 'البريد الإلكتروني (اختياري)', 'type' => 'email', 'value' => old('guardian.email')],
                    'password' => ['label' => 'كلمة المرور (اتركها فارغة لتُنشأ تلقائياً)', 'type' => 'password', 'value' => old('guardian.password')],
                ])
                <div class="app-field app-col-span-2" x-data="{ typing: {{ $typingGuardian ? 'true' : 'false' }} }">
                    <span class="app-field-label">ولي الأمر<span class="app-req">*</span></span>
                    <div class="app-guardian-picker">
                        <nav class="z-seg" aria-label="ولي الأمر">
                            <button type="button" class="z-seg-item" :class="typing ? '' : 'is-checked'" :aria-pressed="typing ? 'false' : 'true'" @click="typing = false"><span><i class="pi pi-user"></i>ولي أمر موجود</span></button>
                            <button type="button" class="z-seg-item" :class="typing ? 'is-checked' : ''" :aria-pressed="typing ? 'true' : 'false'" @click="typing = true"><span><i class="pi pi-user-plus"></i>إنشاء ولي أمر جديد</span></button>
                        </nav>
                        <select class="z-input z-input-fluid @error('parent_id') is-invalid @enderror" name="parent_id" x-show="!typing" :disabled="typing" aria-invalid="@error('parent_id') true @else false @enderror">
                            <option value="" @if (blank($child?->parent_id ?? old('parent_id'))) selected @endif>اختر ولي الأمر</option>
                            @foreach ($parents as $p)
                                <option value="{{ $p->id }}" @selected((string) ($child?->parent_id ?? old('parent_id')) === (string) $p->id)>{{ $guardianLabel($p) }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('parent_id')<p class="z-field-error" role="alert"><i class="pi pi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</p>@endif
                    <div class="app-form-grid app-guardian-fields" x-show="typing" x-cloak>
                        <input type="hidden" name="guardian[mode]" value="new" :disabled="!typing">
                        @foreach ($guardianFields as $field => $meta)
                            <div class="app-field">
                                <label class="app-field-label" for="f-guardian-{{ $field }}">{{ $meta['label'] }}@if (in_array($field, ['name', 'phone']))<span class="app-req">*</span>@endif</label>
                                <input id="f-guardian-{{ $field }}" class="z-input z-input-fluid @error("guardian.$field") is-invalid @enderror" type="{{ $meta['type'] }}" name="guardian[{{ $field }}]" value="{{ $meta['value'] }}" x-bind:disabled="!typing" @if ($field === 'password') autocomplete="new-password" @endif @error("guardian.$field") aria-invalid="true" @enderror>
                                @error("guardian.$field")<p class="z-field-error" role="alert"><i class="pi pi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </div>
                <x-z.select class="app-col-span-2" label="المرحلة" name="stage_id" :options="$stages->mapWithKeys(fn ($s) => [$s->id => $s->name . ' (' . $s->age_range . ')'])->all()" :selected="$child?->stage_id ?? old('stage_id')" required placeholder="اختر المرحلة" />
                <x-z.select class="app-col-span-2" label="الفصل" name="classroom_id" :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="$child?->classroom_id ?? old('classroom_id')" required placeholder="اختر الفصل" />
                <x-z.file label="صورة الطفل" name="photo" accept="image/*" hint="PNG أو JPG، بحد أقصى 2 ميجابايت" />
                <x-z.field label="رمز بطاقة الاستلام" name="pickup_code" :value="$child?->pickup_code ?? old('pickup_code', strtoupper(\Illuminate\Support\Str::random(8)))" hint="يُطبع كـ QR على بطاقة الطفل" />
                <x-z.switch label="موافقة ولي الأمر على التصوير" name="photo_consent" :checked="$child?->photo_consent ?? old('photo_consent')" />
            </div>
        </x-z.card>

        <x-z.card title="الصحة والطوارئ" class="app-col-span-2">
            <div class="app-form-grid">
                <x-z.textarea label="ملاحظات طبية" name="medical_notes" :value="$child?->medical_notes ?? old('medical_notes')" class="app-col-span-2" />
                <x-z.field label="الحساسية" name="allergies" :value="$child?->allergies ?? old('allergies')" placeholder="مثال: حساسية من الفول السوداني" />
                <x-z.field label="جهة الاتصال للطوارئ" name="emergency_contact" :value="$child?->emergency_contact ?? old('emergency_contact')" />
                <x-z.field label="هاتف الطوارئ" name="emergency_phone" :value="$child?->emergency_phone ?? old('emergency_phone')" />
            </div>
        </x-z.card>

        @unless ($child)
            @include('admin.children._pickups')
        @endunless
    </div>

    <div class="app-form-actions" style="margin-top:1.25rem">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $child ? 'حفظ التعديلات' : 'إضافة الطفل' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ $child ? route('admin.children.show', $child) : route('admin.children.index') }}"><span>إلغاء</span></a>
    </div>
</form>
