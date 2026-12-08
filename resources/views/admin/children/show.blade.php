@extends('layouts.app')

@section('title', $child->name)

@section('content')
    <x-z.page-head title="{{ $child->name }}" desc="{{ $child->stage->name }} — {{ $child->classroom->name }} · {{ $child->age_label }}">
        <x-slot:actions>
            <a class="z-btn z-btn-text" href="{{ route('admin.children.qr-card', $child) }}"><i class="pi pi-qrcode"></i><span>بطاقة QR</span></a>
            <a class="z-btn z-btn-secondary" href="{{ route('admin.children.edit', $child) }}"><i class="pi pi-pencil"></i><span>تعديل</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <div class="app-grid app-grid-main">
        {{-- Profile --}}
        <x-z.card>
            <div class="app-child-card-head">
                <img class="app-avatar" src="{{ $child->photo_url }}" alt="{{ $child->name }}">
                <div>
                    <h3 style="margin:0">{{ $child->name }}</h3>
                    <div style="display:flex;gap:.5rem;align-items:center">
                        <x-z.status :value="$child->status" />
                        @if ($child->blood_type)<span class="z-tag">فصيلة {{ $child->blood_type }}</span>@endif
                    </div>
                </div>
            </div>

            <dl class="app-kv" style="margin-top:1rem">
                <dt>تاريخ الميلاد</dt><dd class="z-num">{{ $child->birth_date->format('Y-m-d') }}</dd>
                <dt>الجنس</dt><dd>{{ label($child->gender) }}</dd>
                <dt>تاريخ الالتحاق</dt><dd class="z-num">{{ $child->enrollment_date->format('Y-m-d') }}</dd>
                <dt>الفرع</dt><dd>{{ $child->branch?->name ?? '—' }}</dd>
                <dt>ولي الأمر</dt><dd>{{ $child->parent->name }} — <span class="z-num" dir="ltr">{{ $child->parent->phone ?? '—' }}</span></dd>
                <dt>جهة الطوارئ</dt><dd>{{ $child->emergency_contact ?? '—' }} @if ($child->emergency_phone)<span class="z-num" dir="ltr">({{ $child->emergency_phone }})</span>@endif</dd>
                <dt>الحساسية</dt><dd>{{ $child->allergies ?? 'لا يوجد' }}</dd>
                <dt>ملاحظات طبية</dt><dd>{{ $child->medical_notes ?? '—' }}</dd>
                <dt>موافقة التصوير</dt><dd>@if ($child->photo_consent)<span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>موافق</span>@else<span class="z-tag z-tag-warn"><i class="pi pi-times-circle"></i>غير موافق</span>@endif</dd>
                @if ($child->pickup_code)
                    <dt>رمز الاستلام</dt><dd class="z-num">{{ $child->pickup_code }}</dd>
                @endif
                @if ($routeAssignment)
                    <dt>خط الباص</dt><dd>{{ $routeAssignment->busRoute->name }} · {{ $routeAssignment->stop?->name ?? '—' }} ({{ label($routeAssignment->direction) }})</dd>
                @endif
            </dl>
        </x-z.card>

        {{-- Authorized pickups + medications --}}
        <div class="app-grid" style="align-content:start">
            <x-z.card title="أشخاص الاستلام" hint="المصرح لهم باستلام الطفل">
                <x-slot:actions>
                    @can('manage children')
                        <button type="button" class="z-link" data-zad-dialog-open="dlg-pickup"><i class="pi pi-plus"></i>إضافة</button>
                    @endcan
                </x-slot:actions>

                @forelse ($pickups as $pickup)
                    <div class="app-pickup-row">
                        <div>
                            <b>{{ $pickup->name }}</b>
                            <small class="app-muted">{{ $pickup->relation }}@if ($pickup->phone) · <span class="z-num" dir="ltr">{{ $pickup->phone }}</span>@endif</small>
                        </div>
                        @if ($pickup->is_active)
                            <x-z.status value="active" />
                        @else
                            <x-z.status value="inactive" />
                        @endif
                        @can('manage children')
                            <x-z.delete :action="route('admin.pickups.destroy', $pickup)" :name="$pickup->name" />
                        @endcan
                    </div>
                @empty
                    <x-z.empty icon="pi-users" title="لا يوجد" hint="أضف الأشخاص المصرح لهم بالاستلام" />
                @endforelse
            </x-z.card>

            <x-z.card title="الأدوية الحالية">
                @forelse ($medications as $medication)
                    <div class="app-pickup-row">
                        <div>
                            <b>{{ $medication->name }}</b>
                            <small class="app-muted">{{ $medication->dose }} · {{ $medication->times }} · حتى {{ $medication->end_date?->format('Y-m-d') ?? 'إشعار آخر' }}</small>
                        </div>
                        @if ($medication->is_active)<x-z.status value="active" />@else<x-z.status value="inactive" />@endif
                    </div>
                @empty
                    <x-z.empty icon="pi-wave-pulse" title="لا أدوية مسجلة" />
                @endforelse
            </x-z.card>
        </div>
    </div>

    {{-- Timeline: attendance, evaluations, invoices, photos, behavior --}}
    <div class="app-grid app-grid-2" style="margin-top:1rem">
        <x-z.card title="حضور آخر 10 أيام">
            @forelse ($child->attendances()->latest('attendance_date')->take(10)->get() as $attendance)
                <div class="app-timeline-row">
                    <span class="app-timeline-time z-num">{{ $attendance->attendance_date->format('m-d') }}</span>
                    <x-z.status :value="$attendance->status" />
                    <span class="app-muted z-num" dir="ltr">
                        {{ $attendance->check_in_at?->format('H:i') ?? '—' }} ← {{ $attendance->check_out_at?->format('H:i') ?? '—' }}
                    </span>
                    @if ($attendance->released_to)<small class="app-muted">استلمه: {{ $attendance->released_to }}</small>@endif
                </div>
            @empty
                <x-z.empty icon="pi-verified" title="لا سجلات حضور بعد" />
            @endforelse
        </x-z.card>

        <x-z.card title="التقييمات الأخيرة">
            @forelse ($child->evaluations()->latest('evaluation_date')->take(6)->with(['subject', 'teacher'])->get() as $evaluation)
                <div class="app-timeline-row">
                    <span class="app-timeline-time z-num">{{ $evaluation->evaluation_date->format('m-d') }}</span>
                    <b>{{ $evaluation->subject->name }}</b>
                    <span class="z-tag">{{ label($evaluation->understanding_level) }}</span>
                </div>
            @empty
                <x-z.empty icon="pi-clipboard" title="لا تقييمات بعد" />
            @endforelse
        </x-z.card>

        <x-z.card title="الفواتير">
            @forelse ($child->feeInvoices()->latest('due_date')->take(6)->get() as $invoice)
                <div class="app-timeline-row">
                    <a class="z-link z-num" href="{{ route('admin.fees.show', $invoice) }}">{{ $invoice->invoice_number }}</a>
                    <span class="z-num">{{ money($invoice->total) }}</span>
                    <x-z.status :value="$invoice->status" />
                </div>
            @empty
                <x-z.empty icon="pi-receipt" title="لا فواتير بعد" />
            @endforelse
        </x-z.card>

        <x-z.card title="آخر الصور">
            @forelse ($child->photos()->latest('photo_date')->take(8)->get() as $photo)
                <a href="{{ $photo->photo_url }}" target="_blank" rel="noopener" class="app-photo-tile" aria-label="{{ __('عرض الصورة في نافذة جديدة') }}" style="display:inline-block;width:6.5rem">
                    <img src="{{ $photo->thumbnail_url }}" alt="{{ $photo->activity ?? $child->name }}" loading="lazy">
                </a>
            @empty
                <x-z.empty icon="pi-camera" title="لا صور بعد" />
            @endforelse
        </x-z.card>
    </div>

    {{-- New pickup dialog --}}
    <div class="z-dialog-mask" id="dlg-pickup">
        <div class="z-dialog" role="dialog" aria-modal="true">
            <div class="z-dialog-head">
                <span class="z-dialog-title">إضافة شخص استلام</span>
                <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
            </div>
            <form method="POST" action="{{ route('admin.children.pickups.store', $child) }}">
                @csrf
                <div class="z-dialog-body app-form-grid">
                    <x-z.field label="الاسم" name="name" required />
                    <x-z.field label="درجة القرابة" name="relation" required placeholder="أم / عم / جدة…" />
                    <x-z.field label="الهاتف" name="phone" />
                    <x-z.field label="الرقم القومي" name="national_id" />
                </div>
                <div class="z-dialog-foot">
                    <button type="button" class="z-btn z-btn-outlined" data-zad-dialog-close><span>إلغاء</span></button>
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>إضافة</span></button>
                </div>
            </form>
        </div>
    </div>
@endsection
