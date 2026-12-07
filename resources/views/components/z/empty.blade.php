@props(['icon' => 'pi-inbox', 'title' => null, 'hint' => null])

<div {{ $attributes->class(['z-empty']) }}>
    <i class="pi {{ $icon }}"></i>
    <b>{{ $title ?? __('لا يوجد شيء بعد') }}</b>
    @if ($hint)<span>{{ $hint }}</span>@endif
    @isset($action)
        <div style="margin-top:8px">{{ $action }}</div>
    @endisset
</div>
