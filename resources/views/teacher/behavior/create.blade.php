@extends('layouts.app')

@section('title', 'ملاحظة سلوك جديدة')

@section('content')
    <x-z.page-head title="ملاحظة سلوك جديدة" desc="يُشعَر ولي الأمر تلقائياً عند الحفظ" />

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="الملاحظة">
                <form method="POST" action="{{ route('teacher.behavior.store') }}" class="app-form-grid">
                    @csrf

                    <x-z.select label="الفصل" name="classroom_id" :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('classroom_id', request('classroom_id'))" data-classroom-picker required />
                    <x-z.select label="الطفل" name="child_id" :options="$children->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('child_id')" placeholder="اختر الفصل أولاً" required />
                    <x-z.field label="التاريخ" name="record_date" type="date" :value="old('record_date', now()->toDateString())" required />
                    <x-z.select label="النوع" name="type" :options="['positive' => 'إيجابي', 'neutral' => 'محايد', 'negative' => 'سلبي']" :selected="old('type', 'positive')" required />
                    <x-z.field label="التصنيف" name="category" :value="old('category')" placeholder="مثال: تعاون، عصبية…" />
                    <div class="app-col-span-2">
                        <x-z.textarea label="الوصف" name="description" :value="old('description')" required />
                    </div>
                    <div class="app-col-span-2">
                        <x-z.textarea label="الإجراء المتخذ" name="action_taken" :value="old('action_taken')" />
                    </div>

                    <div class="app-form-actions app-col-span-2">
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ الملاحظة</span></button>
                        <a class="z-btn z-btn-outlined" href="{{ route('teacher.behavior.index') }}"><span>إلغاء</span></a>
                    </div>
                </form>
            </x-z.card>

            <x-z.card title="أطفال الفصل" hint="يتحدث تلقائياً عند تغيير الفصل في النموذج">
                <form method="GET" class="z-list-toolbar" data-children-filter>
                    <div class="z-list-toolbar-filters">
                        <label class="z-list-toolbar-field">
                            <span class="z-list-toolbar-label">الفصل</span>
                                <select class="z-input z-input-sm z-list-toolbar-control" name="classroom_id" aria-label="الفصل">
                                    <option value="">{{ __('اختر فصلاً…') }}</option>
                                    @foreach ($classrooms as $classroom)
                                        <option value="{{ $classroom->id }}" @selected((string) $classroom->id === request('classroom_id'))>{{ $classroom->name }}</option>
                                    @endforeach
                                </select>
                        </label>
                    </div>
                    <div class="z-list-toolbar-end">
                        <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-users"></i><span>عرض الأطفال</span></button>
                    </div>
                </form>

                @if ($children->isEmpty())
                    <x-z.empty icon="pi-users" title="لا أطفال" hint="حدد فصلاً واضغط عرض الأطفال" />
                @else
                    <div class="z-ranked">
                        @foreach ($children as $child)
                            <div class="z-ranked-row">
                                <span class="z-ranked-name"><span>{{ $child->name }}</span></span>
                                <span class="z-ranked-pct z-num">{{ $child->age_label }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-z.card>
        </div>
    </section>
@endsection
