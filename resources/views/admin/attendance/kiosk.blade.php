@extends('layouts.app')

@section('title', 'بوابة QR')

@section('content')
    <x-z.page-head title="بوابة QR" desc="امسح بطاقة الطفل بالماسح أو اكتب الرمز يدوياً — الحضور ثم الانصراف" />

    <section class="z-section">
        <div class="app-kiosk-grid">
            <x-z.card title="تسجيل عبر الرمز">
                <form method="POST" action="{{ route('admin.attendance.kiosk-action') }}" class="app-form-actions app-kiosk-form">
                    @csrf
                    <div class="z-field app-kiosk-field">
                        <i class="pi pi-qrcode"></i>
                        <input class="z-input z-input-lg app-kiosk-input" type="text" name="code" autofocus autocomplete="off"
                               placeholder="أدخل الرمز" aria-label="رمز الطفل" style="text-transform:uppercase">
                    </div>
                    <input type="hidden" name="released_to" value="">
                    <button type="submit" class="z-btn z-btn-lg"><i class="pi pi-check"></i><span>تنفيذ</span></button>
                </form>
                <p class="app-muted" style="margin:.75rem 0 0">
                    الحضور يُسجل تلقائياً للمرة الأولى، والانصراف عند المسح مرة ثانية.
                    لإذن الانصراف لشخص محدد اكتب اسمه مع الرمز في خانة «المستلم».
                </p>
            </x-z.card>

            <x-z.card title="آخر العمليات">
                @php($recent = \App\Models\ChildAttendance::whereDate('attendance_date', today())->with('child')->latest('updated_at')->take(12)->get())
                @forelse ($recent as $attendance)
                    <div class="app-timeline-row">
                        <span class="app-timeline-time z-num" class="z-ltr-text" dir="ltr">
                            {{ $attendance->check_out_at?->format('H:i') ?? $attendance->check_in_at?->format('H:i') ?? '—' }}
                        </span>
                        <b>{{ $attendance->child->name }}</b>
                        @if ($attendance->check_out_at)
                            <span class="z-tag"><i class="pi pi-arrow-circle-left"></i>انصراف</span>
                        @else
                            <span class="z-tag z-tag-good"><i class="pi pi-arrow-circle-right"></i>حضور</span>
                        @endif
                        @if ($attendance->released_to)<small class="app-muted">استلمه: {{ $attendance->released_to }}</small>@endif
                    </div>
                @empty
                    <x-z.empty icon="pi-verified" title="لا عمليات اليوم بعد" hint="العمليات تظهر هنا لحظة تنفيذها" />
                @endforelse
            </x-z.card>
        </div>
    </section>
@endsection

@push('styles')
    <style>
        .app-kiosk-grid { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 1rem; align-items: start; }
        .app-kiosk-form { flex-direction: column; align-items: stretch; }
        .app-kiosk-field { margin: 0; }
        .app-kiosk-form .z-btn { justify-content: center; }
        @media (max-width: 900px) { .app-kiosk-grid { grid-template-columns: minmax(0, 1fr); } }
    </style>
@endpush
