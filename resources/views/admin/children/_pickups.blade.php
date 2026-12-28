{{-- Pickup people can be typed in while the child is created; the profile manages them afterwards. --}}
@php($pickupRows = old('pickups', [[]]))

<x-z.card title="أشخاص الاستلام" hint="اختياري — يمكن تعديلهم لاحقاً من ملف الطفل" class="app-pickups-card" data-pickup-rows>
    <x-slot:actions>
        <button type="button" class="z-btn z-btn-sm z-btn-outlined" data-pickup-add><i class="pi pi-plus"></i><span>إضافة شخص</span></button>
    </x-slot:actions>

    @foreach ($pickupRows as $index => $row)
        @include('admin.children._pickup-row', ['index' => $index])
    @endforeach

    <template data-pickup-template>
        @include('admin.children._pickup-row', ['index' => '__INDEX__'])
    </template>
</x-z.card>
