@extends('layouts.app')

@section('title', 'فصولي')

@section('content')
    <x-z.page-head title="فصولي" desc="الفصول التي أعلم فيها وعدد أطفالها اليوم" />

    <section class="z-section">
        @if ($classrooms->isEmpty())
            <x-z.empty icon="pi-objects-column" title="لا فصول مسندة" hint="اسأل الإدارة لإسناد فصول لك" />
        @else
            <div class="app-cards-grid">
                @foreach ($classrooms as $classroom)
                    <x-z.card>
                        <div class="app-child-card-head">
                            <span class="app-avatar">{{ mb_substr($classroom->name, 0, 1) }}</span>
                            <div>
                                <span>{{ $classroom->name }}</span>
                                <small class="app-muted">{{ $classroom->stage?->name }}</small>
                            </div>
                        </div>
                        <div class="z-kpi-grid" style="grid-template-columns:repeat(2,minmax(0,1fr));margin-top:12px">
                            <x-z.kpi label="أطفالي" :value="$classroom->children_count" tone="blue" icon="pi-users" />
                            <x-z.kpi label="حاضرون اليوم" :value="$classroom->present_count" tone="emerald" icon="pi-check-circle" />
                        </div>
                        <div class="z-card-actions">
                            <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('teacher.attendance.index') }}"><i class="pi pi-verified"></i><span>الحضور</span></a>
                            <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('teacher.children.index') }}"><i class="pi pi-users"></i><span>الأطفال</span></a>
                        </div>
                    </x-z.card>
                @endforeach
            </div>
        @endif
    </section>
@endsection
