@extends('layouts.app')

@section('title', $tenant->name)

@php($newUserDialog = 'member-dlg')

@php($managerEmail = $tenant->admin?->email)

@section('content')
    <x-z.page-head title="{{ $tenant->name }}" :desc="($managerEmail !== null ? 'المدير: ' . $managerEmail : 'بدون مدير بعد') . ($tenant->phone ? ' · ' . $tenant->phone : '')">
        <x-slot:actions>
            @if ($isEntered)
                <span class="z-tag z-tag-info"><i class="pi pi-sign-in"></i>أنت داخل هذه الروضة</span>
            @else
                <form method="POST" action="{{ route('platform.nurseries.enter', $tenant) }}" class="app-inline-form">
                    @csrf
                    <button type="submit" class="z-btn"><i class="pi pi-sign-in"></i><span>الدخول إلى الروضة</span></button>
                </form>
            @endif
            <a class="z-btn z-btn-outlined" href="{{ route('platform.nurseries.edit', $tenant) }}"><i class="pi pi-pencil"></i><span>تعديل</span></a>
            <form method="POST" action="{{ route('platform.nurseries.active', $tenant) }}" class="app-inline-form">
                @csrf
                <button type="submit" class="z-btn z-btn-outlined">
                    <i class="pi {{ $tenant->is_active ? 'pi-pause' : 'pi-play' }}"></i>
                    <span>{{ $tenant->is_active ? 'إيقاف الروضة' : 'تفعيل الروضة' }}</span>
                </button>
            </form>
        </x-slot:actions>
    </x-z.page-head>

    @unless ($tenant->is_active)
        <section class="z-section">
            <div class="z-empty">
                <i class="pi pi-pause-circle"></i>
                <b>هذه الروضة موقوفة</b>
                <span>فريقها لا يستطيع الدخول ومن كان داخلها يُخرج، حتى يتم تفعيلها</span>
            </div>
        </section>
    @endunless

    <section class="z-section">
        <x-z.card title="فريق العمل" hint="{{ $members->count() }} حساباً داخل الروضة">
            <x-slot:actions>
                <button type="button" class="z-btn z-btn-sm" data-zad-dialog-open="{{ $newUserDialog }}"><i class="pi pi-plus"></i><span>مستخدم جديد</span></button>
            </x-slot:actions>

            <div class="z-table-wrap">
                @if ($members->isEmpty())
                    <x-z.empty icon="pi-users" title="لا مستخدمين بعد" hint="أضف مديراً أو موظفاً ليستطيع الدخول إلى الروضة" />
                @else
                                        <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('الاسم') }}</th>
                                <th>{{ __('البريد') }}</th>
                                <th>{{ __('الدور') }}</th>
                                <th>{{ __('الفرع') }}</th>
                                <th>{{ __('الحالة') }}</th>
                                <th class="is-actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $member)
                                <tr>
                                    <td>
                                        <div class="z-cell">
                                            <div class="app-person-cell">
                                                <span class="app-avatar-sm">{{ $member->initials }}</span>
                                                <div>{{ $member->name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="z-num"><div class="z-cell">{{ $member->email }}</div></td>
                                    <td>
                                        <div class="z-cell">
                                            @if ($member->is($tenant->admin))
                                                <span class="z-tag z-tag-primary"><i class="pi pi-shield"></i>مدير الروضة</span>
                                            @else
                                                {{ $roleNames[$member->id] ?? 'بدون دور' }}
                                            @endif
                                        </div>
                                    </td>
                                    <td><div class="z-cell">{{ $member->branch?->name ?? 'كل الفروع' }}</div></td>
                                    <td>
                                        <div class="z-cell">
                                            @if ($member->is_active)
                                                <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>نشط</span>
                                            @else
                                                <span class="z-tag"><i class="pi pi-minus-circle"></i>موقوف</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="is-actions">
                                        <div class="z-cell">
                                            @unless ($member->is($tenant->admin))
                                                <form method="POST" action="{{ route('platform.nurseries.users.manager', [$tenant, $member->id]) }}" class="app-inline-form">
                                                    @csrf
                                                    <button type="submit" class="z-btn z-btn-sm z-btn-text" data-zad-tooltip="تعيينه مديراً للروضة" aria-label="تعيين {{ $member->name }} مديراً"><i class="pi pi-shield"></i></button>
                                                </form>
                                            @endunless
                                            <button type="button" class="z-btn z-btn-sm z-btn-text" data-zad-dialog-open="password-dlg-{{ $member->id }}" data-zad-tooltip="تغيير كلمة المرور" aria-label="تغيير كلمة مرور {{ $member->name }}"><i class="pi pi-key"></i></button>
                                            @unless ($member->is($tenant->admin))
                                                <button type="button" class="z-btn z-btn-sm z-btn-text" data-zad-dialog-open="remove-dlg-{{ $member->id }}" data-zad-tooltip="إخراجه من الروضة" aria-label="إخراج {{ $member->name }} من الروضة"><i class="pi pi-user-minus"></i></button>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </x-z.card>
    </section>

    @php($dialog = old('dialog'))
    @php($memberFields = ['name', 'email', 'phone', 'role', 'branch_id', 'password'])

    <div class="z-dialog-mask" id="{{ $newUserDialog }}" @class(['is-open' => $errors->hasAny($memberFields) && $dialog === 'new'])>
        <div class="z-dialog" role="dialog" aria-modal="true">
            <div class="z-dialog-head">
                <span class="z-dialog-title">مستخدم جديد في {{ $tenant->name }}</span>
                <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
            </div>
            <form method="POST" action="{{ route('platform.nurseries.users.store', $tenant) }}">
                @csrf
                <input type="hidden" name="dialog" value="new">
                <div class="z-dialog-body app-form-grid">
                    <x-z.field label="الاسم" name="name" :value="old('name')" hint="لحساب جديد فقط" />
                    <x-z.field label="البريد الإلكتروني" name="email" type="email" :value="old('email')" autocomplete="email" required hint="إن كان لحساب موجود وليس داخل روضة، يُضاف هو بلا كلمة مرور" />
                    <x-z.field label="الهاتف" name="phone" :value="old('phone')" />
                    <x-z.select label="الدور" name="role" :options="$roles->mapWithKeys(fn ($role) => [$role => $role === 'Admin' ? 'مدير الروضة (Admin)' : $role])->all()" :selected="old('role')" required hint="مدير الروضة يدير الحسابات وبقية الموظفين" />
                    <x-z.select label="الفرع" name="branch_id" :options="$branches->mapWithKeys(fn ($branch) => [$branch->id => $branch->name])->all()" :selected="old('branch_id')" placeholder="كل الفروع" />
                    <x-z.field label="كلمة المرور" name="password" type="password" :value="old('password')" autocomplete="new-password" hint="لحساب جديد فقط" />
                    <x-z.field label="تأكيد كلمة المرور" name="password_confirmation" type="password" autocomplete="new-password" required />
                </div>
                <div class="z-dialog-foot">
                    <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إضافة المستخدم</span></button>
                </div>
            </form>
        </div>
    </div>

    {{-- Each member's password dialog sits outside the table and reopens on its own validation failure. --}}
    @foreach ($members as $member)
        <div class="z-dialog-mask" id="password-dlg-{{ $member->id }}" @class(['is-open' => $errors->has('password') && $dialog === (string) $member->id])>
            <div class="z-dialog" role="dialog" aria-modal="true">
                <div class="z-dialog-head">
                    <span class="z-dialog-title">كلمة مرور جديدة لـ {{ $member->name }}</span>
                    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                </div>
                <form method="POST" action="{{ route('platform.nurseries.users.password', [$tenant, $member->id]) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="dialog" value="{{ $member->id }}">
                    <div class="z-dialog-body app-form-grid">
                        <x-z.field class="app-col-span-2" label="كلمة المرور الجديدة" name="password" type="password" autocomplete="new-password" required hint="على الأقل 8 أحرف — أنشئها وسلّمها له" />
                        <x-z.field class="app-col-span-2" label="تأكيد كلمة المرور" name="password_confirmation" type="password" autocomplete="new-password" required />
                    </div>
                    <div class="z-dialog-foot">
                        <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ كلمة المرور</span></button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    {{-- Removing a member asks first: their access to this nursery ends at once. --}}
    @foreach ($members as $member)
        @unless ($member->is($tenant->admin))
            <div class="z-dialog-mask" id="remove-dlg-{{ $member->id }}">
                <div class="z-dialog" role="dialog" aria-modal="true">
                    <div class="z-dialog-head">
                        <span class="z-dialog-title">إخراج {{ $member->name }} من {{ $tenant->name }}؟</span>
                        <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="{{ __('إغلاق') }}"><i class="pi pi-times"></i></button>
                    </div>
                    <div class="z-dialog-body">
                        لن يصل بعدها إلى بيانات هذه الروضة. يبقى حسابه، وتبقى أدواره في حضاناته الأخرى إن كانت له.
                    </div>
                    <div class="z-dialog-foot">
                        <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إبقاؤه</span></button>
                        <form method="POST" action="{{ route('platform.nurseries.users.destroy', [$tenant, $member->id]) }}" class="app-inline-form">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="z-btn z-btn-danger"><i class="pi pi-user-minus"></i><span>إخراجه من الروضة</span></button>
                        </form>
                    </div>
                </div>
            </div>
        @endunless
    @endforeach
@endsection
