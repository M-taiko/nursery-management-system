@extends('layouts.app')

@section('title', 'تقييم جديد')

@section('content')
    <x-z.page-head title="تقييم جديد" desc="اختر الفصل ثم الطفل وسجل تقييم اليوم" />

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="بيانات التقييم">
                <form method="POST" action="{{ route('teacher.evaluations.store') }}" class="app-form-grid">
                    @csrf

                    <x-z.select label="الفصل" name="classroom_id" :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('classroom_id', request('classroom_id'))" data-classroom-picker required />
                    <x-z.select label="المادة" name="subject_id" :options="$subjects->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="old('subject_id')" required />
                    <x-z.field label="التاريخ" name="evaluation_date" type="date" :value="old('evaluation_date', now()->toDateString())" required />
                    <x-z.select label="الطفل" name="child_id" :options="$children->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('child_id')" placeholder="اختر الفصل أولاً" required />
                    <x-z.select label="مستوى الفهم" name="understanding_level" :options="['excellent' => 'ممتاز', 'very_good' => 'جيد جداً', 'good' => 'جيد', 'average' => 'مقبول', 'needs_improvement' => 'يحتاج تحسين']" :selected="old('understanding_level', 'good')" required />
                    <x-z.field label="نسبة الفهم %" name="comprehension_percentage" type="number" min="0" max="100" step="1" :value="old('comprehension_percentage', 80)" required />
                    <x-z.textarea label="تقدم المنهج" name="curriculum_progress" :value="old('curriculum_progress')" class="app-col-span-2" />
                    <x-z.select label="الواجب" name="homework" :options="['done' => 'أدى الواجب', 'partial' => 'أدى جزءاً', 'not_done' => 'لم يؤده']" :selected="old('homework', 'done')" />
                    <x-z.select label="الأداء داخل الفصل" name="class_performance" :options="['excellent' => 'ممتاز', 'very_good' => 'جيد جداً', 'good' => 'جيد', 'average' => 'مقبول', 'needs_improvement' => 'يحتاج تحسين']" :selected="old('class_performance', 'good')" />
                    <x-z.select label="السلوك" name="behavior" :options="['excellent' => 'ممتاز', 'very_good' => 'جيد جداً', 'good' => 'جيد', 'average' => 'مقبول', 'needs_improvement' => 'يحتاج تحسين']" :selected="old('behavior', 'good')" />
                    <x-z.textarea label="ملاحظات المعلم" name="teacher_notes" :value="old('teacher_notes')" />

                    <div class="app-form-actions app-col-span-2">
                        <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ التقييم</span></button>
                        <a class="z-btn z-btn-outlined" href="{{ route('teacher.evaluations.index') }}"><span>إلغاء</span></a>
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
