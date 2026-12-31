<a class="z-btn z-btn-text z-btn-rounded z-btn-icon-only app-chat-back" href="{{ route('admin.chat.index') }}" aria-label="{{ __('chat.back') }}"><i class="pi pi-arrow-right"></i></a>
<x-person-avatar :name="$guardian->name" />
<div>
    <b>{{ $guardian->name }}</b>
    <small class="app-muted">{{ $guardian->children->pluck('name')->implode(' · ') }}</small>
</div>
@if ($guardian->phone)
    <a class="z-btn z-btn-sm z-btn-outlined app-chat-call" href="tel:{{ $guardian->phone }}"><i class="pi pi-phone"></i><span class="z-num" dir="ltr">{{ $guardian->phone }}</span></a>
@endif
