@extends('layouts.app')

@section('title', 'نظرة عامة على المنصة')

@section('content')
    <x-z.page-head title="المنصة" desc="كل الحضانات على المنصة في نظرة واحدة">
        <x-slot:actions>
            <a class="z-btn" href="{{ route('platform.nurseries.create') }}"><i class="pi pi-plus"></i><span>حضانة جديدة</span></a>
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div><h2>{{ __('الحضانات') }}</h2><p class="z-section-hint">{{ __('عدد الروضات وحساباتها على المنصة') }}</p></div>
        <div class="z-kpi-grid">
            <x-z.kpi label="حضانات على المنصة" :value="$nurseryCount" tone="blue" icon="pi-building" :foot="$nurseryCount - $suspendedCount . ' تعمل الآن'" />
            <x-z.kpi label="حضانات موقوفة" :value="$suspendedCount" tone="rose" icon="pi-pause-circle" />
            <x-z.kpi label="حسابات داخل الحضانات" :value="$memberCount" tone="emerald" icon="pi-users" />
            <x-z.kpi label="حسابات بلا روضة" :value="$unassignedCount" tone="amber" icon="pi-user-minus" :foot="'تُعيَّن مديراً عند إنشاء روضة ببريدها'" />
        </div>
    </section>

    <div class="app-grid app-grid-2">
        <section class="z-section">
            <x-z.card title="أحدث الحضانات" hint="آخر ما أُضيف إلى المنصة">
                <x-slot:actions>
                    <a class="z-link" href="{{ route('platform.nurseries.index') }}">كل الحضانات</a>
                </x-slot:actions>
                @forelse ($latestNurseries as $nursery)
                    <a class="z-attention" href="{{ route('platform.nurseries.show', $nursery) }}">
                        <span class="z-attention-chip"><i class="pi pi-building"></i></span>
                        <span class="z-attention-body">
                            <span class="z-attention-label">{{ $nursery->name }}<span class="z-num">· {{ $nursery->users_count }} حساباً</span></span>
                            <span class="z-attention-value">{{ $nursery->created_at?->translatedFormat('d M Y') }}</span>
                        </span>
                        <i class="pi pi-arrow-left z-attention-arrow"></i>
                    </a>
                @empty
                    <x-z.empty icon="pi-building" title="لا حضانات بعد" />
                @endforelse
            </x-z.card>
        </section>

        <section class="z-section">
            <x-z.card title="حسابات بلا روضة" hint="أحدث الحسابات التي لم تُربط بأي حضانة">
                <x-slot:actions>
                    <a class="z-link" href="{{ route('platform.users.index', ['nursery' => 'none']) }}">كل الحسابات</a>
                </x-slot:actions>
                @forelse ($unassignedAccounts as $account)
                    <div class="app-pickup-row">
                        <div>
                            <span>{{ $account->name }}</span>
                            <small class="app-muted z-num">{{ $account->email }}</small>
                        </div>
                        <a class="z-btn z-btn-sm z-btn-outlined" href="{{ route('platform.nurseries.create', ['email' => $account->email]) }}"><i class="pi pi-plus"></i><span>روضة بها</span></a>
                    </div>
                @empty
                    <x-z.empty icon="pi-user-minus" title="كل الحسابات مرتبطة بروضة" />
                @endforelse
            </x-z.card>
        </section>
    </div>
@endsection
