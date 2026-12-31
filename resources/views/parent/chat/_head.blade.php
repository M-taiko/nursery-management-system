<span class="app-face app-face-logo"><x-nursery-logo :nursery="tenant()" :size="44" alt="" /></span>
<div>
    <b>{{ tenant()?->name }}</b>
    <small class="app-muted">{{ __('chat.office_hint') }}</small>
</div>
