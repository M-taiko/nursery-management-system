@props(['icon' => 'pi-inbox', 'title' => null, 'hint' => null])

@php
    // A list nothing matches is not a list that is empty: with a filter on the address the page
    // says nothing matches and offers to clear the filters, instead of reading as "nothing here yet".
    $filtered = collect(request()->query())->contains(fn ($value, $key) => $key !== 'page' && $value !== null && $value !== '');
@endphp

<div {{ $attributes->class(['z-empty']) }}>
    <i class="pi {{ $icon }}" aria-hidden="true"></i>
    <b>{{ $title ?? ($filtered ? __('لا نتائج مطابقة') : __('لا يوجد شيء بعد')) }}</b>
    @if ($hint)<span>{{ $hint }}</span>@elseif ($filtered)<span>{{ __('لا يوجد ما يطابق هذه التصفية') }}</span>@endif
    @isset($action)
        <div style="margin-top:8px">{{ $action }}</div>
    @else
        @if ($filtered)
            <div style="margin-top:8px"><a class="z-btn z-btn-sm z-btn-outlined" href="{{ url()->current() }}"><i class="pi pi-times"></i><span>{{ __('مسح التصفية') }}</span></a></div>
        @endif
    @endisset
</div>
