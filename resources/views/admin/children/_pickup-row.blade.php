{{-- One pickup person. `__INDEX__` is the placeholder the browser fills when a row is added client-side. --}}
{{-- Old input and errors are keyed with dots (pickups.0.name); the bracketed field name never matches them. --}}
@php($lookup = fn (string $field) => "pickups.{$index}.{$field}")

<div class="app-pickup-fields">
    <x-z.field label="الاسم" name="pickups[{{ $index }}][name]" :value="old($lookup('name'))" :error="$errors->first($lookup('name'))" required :native="false" />
    <x-z.field label="درجة القرابة" name="pickups[{{ $index }}][relation]" :value="old($lookup('relation'))" :error="$errors->first($lookup('relation'))" required :native="false" placeholder="أم / عم / جدة…" />
    <x-z.field label="الهاتف" name="pickups[{{ $index }}][phone]" type="tel" dir="ltr" :value="old($lookup('phone'))" :error="$errors->first($lookup('phone'))" placeholder="01xxxxxxxxx" />
    <x-z.field label="الرقم القومي" name="pickups[{{ $index }}][national_id]" dir="ltr" :value="old($lookup('national_id'))" :error="$errors->first($lookup('national_id'))" />
    <button type="button" class="z-btn z-btn-text z-btn-rounded z-btn-icon-only app-pickup-remove" data-pickup-remove data-zad-tooltip="إزالة" aria-label="إزالة شخص الاستلام"><i class="pi pi-trash"></i></button>
</div>
