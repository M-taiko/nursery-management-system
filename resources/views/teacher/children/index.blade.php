@extends('layouts.app')

@section('title', 'أطفالي')

@section('content')
    <x-z.page-head title="أطفالي" desc="أطفال الفصول المسندة لي" />

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-search">
                    <div class="z-field">
                        <i class="pi pi-search"></i>
                        <input class="z-input z-input-sm" type="text" name="search" aria-label="{{ __('بحث') }}" value="{{ request('search') }}" placeholder="اسم الطفل…">
                    </div>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-search"></i><span>بحث</span></button>
                    <span class="z-badge">{{ $children->total() }}</span>
                </div>
            </form>

            @if ($children->isEmpty())
                <x-z.empty icon="pi-users" title="لا أطفال" hint="لا يوجد أطفال في فصولك بعد" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الطفل') }}</th>
                            <th>{{ __('الفصل') }}</th>
                            <th>{{ __('العمر') }}</th>
                            <th>{{ __('حضور اليوم') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($children as $child)
                            <tr>
                                <td>
                                    <div class="z-cell">
                                        <div class="app-person-cell">
                                            <span class="app-avatar-sm">{{ $child->initials }}</span>
                                            <div>
                                                <span>{{ $child->name }}</span>
                                                <small class="app-muted">{{ $child->stage?->name }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><div class="z-cell">{{ $child->classroom?->name }}</div></td>
                                <td><div class="z-cell">{{ $child->age_label }}</div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($child->todayAttendance)
                                            @if ($child->todayAttendance->check_in_at && ! $child->todayAttendance->check_out_at)
                                                <span class="z-tag z-tag-good"><i class="pi pi-check-circle"></i>داخل الروضة</span>
                                            @elseif ($child->todayAttendance->check_out_at)
                                                <span class="z-tag z-tag-info"><i class="pi pi-home"></i>غادر</span>
                                            @else
                                                <x-z.status :value="$child->todayAttendance->status" />
                                            @endif
                                        @else
                                            <span class="z-tag"><i class="pi pi-question-circle"></i>لم يُسجل</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $children->links() }}
            @endif
        </div>
    </section>
@endsection
