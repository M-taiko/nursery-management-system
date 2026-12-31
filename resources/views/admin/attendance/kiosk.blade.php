@extends('layouts.app')

@section('title', __('attendance.kiosk'))

@section('content')
    <x-z.page-head :title="__('attendance.kiosk')" :desc="__('attendance.kiosk_description')" />

    <section class="z-section">
        <div class="app-kiosk-grid">
            <x-z.card :title="__('attendance.kiosk_card')" :hint="__('attendance.kiosk_hint')">
                <form method="POST" action="{{ route('admin.attendance.kiosk-action') }}" class="app-kiosk-form">
                    @csrf
                    <div class="z-field app-kiosk-field">
                        <i class="pi pi-qrcode"></i>
                        <input class="z-input z-input-lg app-kiosk-input" type="text" name="code" autofocus autocomplete="off"
                               placeholder="{{ __('attendance.kiosk_placeholder') }}" aria-label="{{ __('attendance.kiosk_placeholder') }}" value="{{ $search }}" required>
                    </div>
                    <button type="submit" class="z-btn z-btn-lg"><i class="pi pi-check"></i><span>{{ __('attendance.submit') }}</span></button>
                </form>
                @error('code')<p class="z-field-error" role="alert">{{ $message }}</p>@enderror

                @if ($matches !== null)
                    <div class="app-kiosk-matches">
                        @forelse ($matches as $child)
                            @php($attendance = $child->todayAttendance)
                            <div class="app-kiosk-match">
                                <x-person-avatar :name="$child->name" :photo="$child->photo ? $child->photo_url : null" />
                                <div>
                                    <b>{{ $child->name }}</b>
                                    <small class="app-muted">{{ $child->classroom?->name }}</small>
                                </div>
                                @if ($attendance?->check_out_at)
                                    <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>{{ __('attendance.left') }}</span>
                                @else
                                    <form method="POST" action="{{ route('admin.attendance.kiosk-action') }}" class="app-inline-form">
                                        @csrf
                                        <input type="hidden" name="child_id" value="{{ $child->id }}">
                                        @if ($attendance?->check_in_at)
                                            <button type="submit" class="z-btn z-btn-sm z-btn-secondary"><i class="pi pi-arrow-circle-left"></i><span>{{ __('attendance.out') }}</span></button>
                                        @else
                                            <button type="submit" class="z-btn z-btn-sm"><i class="pi pi-arrow-circle-right"></i><span>{{ __('attendance.in') }}</span></button>
                                        @endif
                                    </form>
                                @endif
                            </div>
                        @empty
                            <x-z.empty icon="pi-search" :title="__('attendance.no_match')" :hint="__('attendance.no_match_hint')" />
                        @endforelse
                    </div>
                @endif
            </x-z.card>

            <x-z.card :title="__('attendance.recent')">
                @php($recent = \App\Models\ChildAttendance::whereDate('attendance_date', today())->with('child')->latest('updated_at')->take(12)->get())
                @forelse ($recent as $attendance)
                    <div class="app-timeline-row">
                        <span class="app-timeline-time z-num" dir="ltr">{{ $attendance->check_out_at?->format('H:i') ?? $attendance->check_in_at?->format('H:i') ?? '—' }}</span>
                        <b>{{ $attendance->child->name }}</b>
                        @if ($attendance->check_out_at)
                            <span class="z-tag"><i class="pi pi-arrow-circle-left"></i>{{ __('attendance.out') }}</span>
                        @else
                            <span class="z-tag z-tag-good"><i class="pi pi-arrow-circle-right"></i>{{ __('attendance.in') }}</span>
                        @endif
                        @if ($attendance->released_to)<small class="app-muted">{{ __('attendance.picked_up_by', ['name' => $attendance->released_to]) }}</small>@endif
                    </div>
                @empty
                    <x-z.empty icon="pi-verified" :title="__('attendance.recent_empty')" :hint="__('attendance.recent_hint')" />
                @endforelse
            </x-z.card>
        </div>
    </section>
@endsection
