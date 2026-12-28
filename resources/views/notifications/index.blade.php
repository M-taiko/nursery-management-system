@extends('layouts.app')

@section('title', 'الإشعارات')

@section('content')
    <x-z.page-head title="الإشعارات" desc="كل التنبيهات التي وصلتك من الروضة">
        <x-slot:actions>
            @if (auth()->user()->unreadNotifications->count() > 0)
                <form method="POST" action="{{ route('notifications.readAll') }}" class="app-inline-form">
                    @csrf
                    <button class="z-btn z-btn-outlined" type="submit"><i class="pi pi-check-all"></i><span>تعليم الكل كمقروء</span></button>
                </form>
            @endif
        </x-slot:actions>
    </x-z.page-head>

    <section class="z-section">
        <div class="z-table-wrap">
            @if ($notifications->isEmpty())
                <x-z.empty icon="pi-bell" title="لا إشعارات" hint="ستجد هنا تقييمات أبنائك وصورهم وفواتيرك" />
            @else
                                <table class="z-table">
                    <tbody>
                        @foreach ($notifications as $notification)
                            @php($data = $notification->data)
                            <tr @unless($notification->read_at) style="background:color-mix(in srgb, var(--z-primary) 6%, transparent)" @endunless>
                                <td style="width:3rem">
                                    <div class="z-cell">
                                        <span class="z-attention-chip tone-{{ \App\Support\NotificationIcons::tone($data['kind'] ?? '') }}">
                                            <i class="pi {{ \App\Support\NotificationIcons::for($data['kind'] ?? '') }}"></i>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        <div>{{ \App\Support\NotificationText::for($notification) }}</div>
                                        <small class="app-muted z-num">{{ $notification->created_at->diffForHumans() }}</small>
                                    </div>
                                </td>
                                <td class="is-actions">
                                    <div class="z-cell">
                                        @unless ($notification->read_at)
                                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="app-inline-form">
                                                @csrf
                                                <button class="z-btn z-btn-sm z-btn-outlined" type="submit"><i class="pi pi-check"></i><span>مقروء</span></button>
                                            </form>
                                        @endunless
                                        @if (! empty($data['route']))
                                            <a class="z-btn z-btn-sm z-btn-outlined" href="{{ $data['route'] }}" data-zad-tooltip="{{ __('عرض') }}"><i class="pi pi-arrow-left"></i></a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $notifications->links() }}
            @endif
        </div>
    </section>
@endsection
