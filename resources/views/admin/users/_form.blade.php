@php
    $editing = $user->exists;
    $isTeacher = $editing && $user->hasRole('Teacher');
    $assignments = $isTeacher ? $user->teacherSubjects->values() : collect();
    // Every assignment keeps a row: one left off the form would be removed by the next save.
    $assignmentRows = max(3, $assignments->count() + 1);
@endphp

<form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="app-form-grid">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <x-z.field label="الاسم" name="name" :value="old('name', $user->name)" required />
    <x-z.field label="البريد الإلكتروني" name="email" type="email" :value="old('email', $user->email)" required />
    <x-z.field label="رقم الهاتف" name="phone" :value="old('phone', $user->phone)" icon="pi-phone" />
    <x-z.field label="{{ $editing ? 'كلمة مرور جديدة (اتركها فارغة للاحتفاظ بالحالية)' : 'كلمة المرور' }}" name="password" type="password" :required="!$editing" autocomplete="new-password" />
    <x-z.select label="الدور الوظيفي" name="role" :options="$roles->mapWithKeys(fn ($r) => [$r => __($r)])->all()" :selected="old('role', $editing ? $user->roles->first()?->name : 'Teacher')" required />
    <x-z.select label="الفرع" name="branch_id" :options="$branches->mapWithKeys(fn ($b) => [$b->id => $b->name])->all()" :selected="old('branch_id', $user->branch_id)" placeholder="مقر عام (كل الفروع)" />

    <x-z.field label="المسمى الوظيفي" name="job_title" :value="old('job_title', $user->job_title)" />
    <x-z.field label="تاريخ التعيين" name="hire_date" type="date" :value="old('hire_date', $user->hire_date?->format('Y-m-d'))" />
    <x-z.field label="الراتب الأساسي" name="base_salary" type="number" step="0.01" min="0" :value="old('base_salary', $user->base_salary)" hint="يدخل في حساب مسير الرواتب" />
    <x-z.field label="الرقم القومي" name="national_id" :value="old('national_id', $user->national_id)" />

    @if ($editing)
        <x-z.switch label="الحساب نشط" name="is_active" :checked="old('is_active', $user->is_active)" />
    @endif

    @if ($isTeacher)
        <div class="app-col-span-2">
            <x-z.card title="جدول التدريس" hint="المواد والفصول المسندة للمعلم/ة">
                @for ($i = 0; $i < $assignmentRows; $i++)
                    @php($assignment = $assignments->get($i))
                    <div class="app-form-grid">
                        <x-z.select label="المادة {{ $i + 1 }}" name="assignments[{{ $i }}][subject_id]"
                                    :options="$subjects->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()"
                                    :selected="old('assignments.' . $i . '.subject_id', $assignment?->id)" placeholder="بدون" />
                        <x-z.select label="الفصل {{ $i + 1 }}" name="assignments[{{ $i }}][classroom_id]"
                                    :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()"
                                    :selected="old('assignments.' . $i . '.classroom_id', $assignment?->pivot?->classroom_id)" placeholder="بدون" />
                    </div>
                @endfor
            </x-z.card>
        </div>
    @endif

    <div class="app-form-actions app-col-span-2">
        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>{{ $editing ? 'حفظ التعديلات' : 'إضافة الموظف' }}</span></button>
        <a class="z-btn z-btn-outlined" href="{{ route('admin.users.index') }}"><span>إلغاء</span></a>
    </div>
</form>
