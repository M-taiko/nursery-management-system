@extends('layouts.app')

@section('title', 'تعديل ملاحظة السلوك')

@section('content')
    <x-z.page-head title="تعديل ملاحظة السلوك" :desc="$record->child?->name . ' · ' . $record->record_date->format('Y-m-d')" />

    <section class="z-section">
        <x-z.card>
            <form method="POST" action="{{ route('teacher.behavior.update', $record) }}" class="app-form-grid">
                @csrf
                @method('PUT')

                <x-z.field label="التاريخ" name="record_date" type="date" :value="old('record_date', $record->record_date->format('Y-m-d'))" required />
                <x-z.select label="النوع" name="type" :options="['positive' => 'إيجابي', 'neutral' => 'محايد', 'negative' => 'سلبي']" :selected="old('type', $record->type)" required />
                <x-z.field label="التصنيف" name="category" :value="old('category', $record->category)" />
                <div class="app-col-span-2">
                    <x-z.textarea label="الوصف" name="description" :value="old('description', $record->description)" required />
                </div>
                <div class="app-col-span-2">
                    <x-z.textarea label="الإجراء المتخذ" name="action_taken" :value="old('action_taken', $record->action_taken)" />
                </div>

                <div class="app-form-actions app-col-span-2">
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ التعديلات</span></button>
                    <a class="z-btn z-btn-outlined" href="{{ route('teacher.behavior.index') }}"><span>إلغاء</span></a>
                </div>
            </form>
        </x-z.card>
    </section>
@endsection
