@extends('layouts.app')

@section('title', $child->name)

@section('content')
    <x-z.page-head title="{{ $child->name }}" desc="{{ $child->stage->name }} — {{ $child->classroom->name }} · {{ $child->age_label }}">
        <x-slot:actions>
            @if (! $child->trashed())
                <a class="z-btn z-btn-text" href="{{ route('admin.children.qr-card', $child) }}"><i class="pi pi-qrcode"></i><span>بطاقة QR</span></a>
            @endif
            @if (! $child->trashed() && auth()->user()->can('manage children'))
                <a class="z-btn z-btn-secondary" href="{{ route('admin.children.edit', $child) }}"><i class="pi pi-pencil"></i><span>تعديل</span></a>
            @endif
        </x-slot:actions>
    </x-z.page-head>

    @include('admin.parents._credentials')

    <div class="app-grid app-grid-main">
        {{-- Profile --}}
        <x-z.card>
            <div class="app-child-card-head">
                <img class="app-avatar" src="{{ $child->photo_url }}" width="42" height="42" alt="{{ $child->name }}">
                <div>
                    <h3 style="margin:0">{{ $child->name }}</h3>
                    <div style="display:flex;gap:.5rem;align-items:center">
                        <x-z.status :value="$child->status" />
                        @if ($child->blood_type && $sees['allergies'])<span class="z-tag">فصيلة {{ $child->blood_type }}</span>@endif
                    </div>
                </div>
            </div>

            {{-- The record's facts in the kit's list: record text keeps its own reading direction, codes and phone numbers stay left-to-right. --}}
            <dl class="z-fact-list" style="margin-top:1rem">
                <div class="z-fact"><dt class="z-fact-term">تاريخ الميلاد</dt><dd class="z-fact-value z-num">{{ $child->birth_date->format('Y-m-d') }}</dd></div>
                <div class="z-fact"><dt class="z-fact-term">الجنس</dt><dd class="z-fact-value">{{ label($child->gender) }}</dd></div>
                <div class="z-fact"><dt class="z-fact-term">تاريخ الالتحاق</dt><dd class="z-fact-value z-num">{{ $child->enrollment_date->format('Y-m-d') }}</dd></div>
                <div class="z-fact"><dt class="z-fact-term">الفرع</dt><dd class="z-fact-value z-bidi-text" dir="auto">{{ $child->branch?->name ?? '—' }}</dd></div>
                <div class="z-fact">
                    <dt class="z-fact-term">ولي الأمر</dt>
                    <dd class="z-fact-value"><span class="z-bidi-text" dir="auto">{{ $child->parent?->name ?? '—' }}</span> — <span class="z-num z-ltr-text">{{ $child->parent?->phone ?? '—' }}</span></dd>
                </div>
                <div class="z-fact">
                    <dt class="z-fact-term">جهة الطوارئ</dt>
                    <dd class="z-fact-value"><span class="z-bidi-text" dir="auto">{{ $child->emergency_contact ?? '—' }}</span> @if ($child->emergency_phone)<span class="z-num z-ltr-text">({{ $child->emergency_phone }})</span>@endif</dd>
                </div>
                @if ($sees['allergies'])
                    <div class="z-fact"><dt class="z-fact-term">الحساسية</dt><dd class="z-fact-value z-bidi-text" dir="auto">{{ $child->allergies ?? 'لا يوجد' }}</dd></div>
                @endif
                @if ($sees['care'])
                    <div class="z-fact"><dt class="z-fact-term">ملاحظات طبية</dt><dd class="z-fact-value z-bidi-text" dir="auto">{{ $child->medical_notes ?? '—' }}</dd></div>
                @endif
                <div class="z-fact">
                    <dt class="z-fact-term">موافقة التصوير</dt>
                    <dd class="z-fact-value">@if ($child->photo_consent)<span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>موافق</span>@else<span class="z-tag z-tag-warn"><i class="pi pi-times-circle"></i>غير موافق</span>@endif</dd>
                </div>
                @if ($child->pickup_code)
                    <div class="z-fact"><dt class="z-fact-term">رمز الاستلام</dt><dd class="z-fact-value z-num z-ltr-text">{{ $child->pickup_code }}</dd></div>
                @endif
                @if (($routeAssignment?->busRoute && $sees['transport']) || auth()->user()->can('manage transport'))
                    <div class="z-fact">
                        <dt class="z-fact-term">خط الباص</dt>
                        <dd class="z-fact-value">
                            @if ($routeAssignment?->busRoute)
                                <span class="z-bidi-text" dir="auto">{{ $routeAssignment->busRoute->name }}</span> · <span class="z-bidi-text" dir="auto">{{ $routeAssignment->stop?->name ?? '—' }}</span> ({{ label($routeAssignment->direction) }})
                            @else
                                <span class="app-muted">غير مسجل</span>
                            @endif
                            @if (! $child->trashed() && auth()->user()->can('manage transport'))
                                <button type="button" class="z-link" data-zad-dialog-open="dlg-transport"><i class="pi pi-truck"></i>{{ $routeAssignment?->busRoute ? 'تغيير' : 'إسناد لخط' }}</button>
                            @endif
                        </dd>
                    </div>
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
                            <small class="app-muted">{{ $pickup->relation }}@if ($pickup->phone) · <span class="z-num" class="z-ltr-text" dir="ltr">{{ $pickup->phone }}</span>@endif</small>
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

            @if ($sees['care'])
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
            @endif
        </div>
    </div>

    {{-- Timeline: attendance, evaluations, invoices, photos, behavior --}}
    <div class="app-grid app-grid-2" style="margin-top:1rem">
        @if ($sees['attendance'])
        <x-z.card title="حضور آخر 10 أيام">
            @forelse ($child->attendances()->latest('attendance_date')->take(10)->get() as $attendance)
                <div class="app-timeline-row">
                    <span class="app-timeline-time z-num">{{ $attendance->attendance_date->format('m-d') }}</span>
                    <x-z.status :value="$attendance->status" />
                    <span class="app-muted z-num" class="z-ltr-text" dir="ltr">
                        {{ $attendance->check_in_at?->format('H:i') ?? '—' }} ← {{ $attendance->check_out_at?->format('H:i') ?? '—' }}
                    </span>
                    @if ($attendance->released_to)<small class="app-muted">استلمه: {{ $attendance->released_to }}</small>@endif
                </div>
            @empty
                <x-z.empty icon="pi-verified" title="لا سجلات حضور بعد" />
            @endforelse
        </x-z.card>
        @endif

        @if ($sees['evaluations'])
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
        @endif

        @can('view invoices')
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
        @endcan

        @if ($sees['photos'])
        <x-z.card title="آخر الصور">
            @if ($child->photo_consent && auth()->user()->can('manage child photos'))
                <x-slot:actions>
                    <a class="z-link" href="{{ route('admin.photos.create', ['classroom_id' => $child->classroom_id, 'child_id' => $child->id]) }}"><i class="pi pi-plus"></i>{{ __('photos.add_for_child') }}</a>
                </x-slot:actions>
            @endif
            @forelse ($child->photos()->latest('photo_date')->take(8)->get() as $photo)
                <a href="{{ $photo->photo_url }}" target="_blank" rel="noopener" class="app-photo-tile" aria-label="{{ __('عرض الصورة في نافذة جديدة') }}" style="display:inline-block;width:6.5rem">
                    <x-z.media :photo="$photo" :alt="$photo->activity ?? $child->name" />
                </a>
            @empty
                <x-z.empty icon="pi-camera" title="لا صور بعد" />
            @endforelse
        </x-z.card>
        @endif
    </div>

    @can('manage children')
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
    @endcan

    @can('manage transport')
        {{-- Bus place dialog --}}
        <div class="z-dialog-mask" id="dlg-transport">
            <div class="z-dialog" role="dialog" aria-modal="true">
                <div class="z-dialog-head">
                    <span class="z-dialog-title">خط الباص — {{ $child->name }}</span>
                    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only" data-zad-dialog-close aria-label="إغلاق"><i class="pi pi-times"></i></button>
                </div>
                @if ($busPlaces === [])
                    <div class="z-dialog-body"><x-z.empty icon="pi-truck" title="لا خطوط باص" hint="أضف خطاً من صفحة خطوط المواصلات أولاً" /></div>
                @else
                    <form method="POST" action="{{ route('admin.children.transport.update', $child) }}" id="transport-form">
                        @csrf
                        @method('PUT')
                        <div class="z-dialog-body app-form-grid">
                            <x-z.select class="app-col-span-2" label="الخط والمحطة" name="place" :options="$busPlaces" :selected="$routeAssignment ? implode(':', array_filter([$routeAssignment->bus_route_id, $routeAssignment->route_stop_id])) : null" placeholder="اختر الخط" required />
                            <x-z.select class="app-col-span-2" label="الاتجاه" name="direction" :options="['both' => 'ذهاب وعودة', 'morning' => 'صباحاً فقط', 'evening' => 'مساءً فقط']" :selected="$routeAssignment?->direction ?? 'both'" required />
                        </div>
                    </form>
                    <div class="z-dialog-foot">
                        @if ($routeAssignment)
                            <form method="POST" action="{{ route('admin.children.transport.destroy', $child) }}" class="app-inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="z-btn z-btn-outlined"><i class="pi pi-times"></i><span>إلغاء الاشتراك</span></button>
                            </form>
                        @endif
                        <button type="submit" form="transport-form" class="z-btn"><i class="pi pi-check"></i><span>حفظ</span></button>
                    </div>
                @endif
            </div>
        </div>
    @endcan
@endsection
