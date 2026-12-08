@extends('layouts.app')

@section('title', 'تعديل التقييم')

@section('content')
    <x-z.page-head title="تعديل تقييم" :desc="$evaluation->child?->name . ' · ' . $evaluation->evaluation_date->format('Y-m-d')" />

    <section class="z-section">
        <x-z.card>
            <form method="POST" action="{{ route('teacher.evaluations.update', $evaluation) }}" class="app-form-grid">
                @csrf
                @method('PUT')

                <x-z.select label="المادة" name="subject_id" :options="$subjects->mapWithKeys(fn ($s) => [$s->id => $s->name])->all()" :selected="old('subject_id', $evaluation->subject_id)" required />
                <x-z.field label="التاريخ" name="evaluation_date" type="date" :value="old('evaluation_date', $evaluation->evaluation_date->format('Y-m-d'))" required />
                <x-z.select label="مستوى الفهم" name="understanding_level" :options="['excellent' => 'ممتاز', 'very_good' => 'جيد جداً', 'good' => 'جيد', 'average' => 'مقبول', 'needs_improvement' => 'يحتاج تحسين']" :selected="old('understanding_level', $evaluation->understanding_level)" required />
                <x-z.field label="نسبة الفهم %" name="comprehension_percentage" type="number" min="0" max="100" step="1" :value="old('comprehension_percentage', $evaluation->comprehension_percentage)" required />
                <x-z.textarea label="تقدم المنهج" name="curriculum_progress" :value="old('curriculum_progress', $evaluation->curriculum_progress)" />
                <x-z.select label="الواجب" name="homework" :options="['done' => 'أدى الواجب', 'partial' => 'أدى جزءاً', 'not_done' => 'لم يؤده']" :selected="old('homework', $evaluation->homework)" />
                <x-z.select label="الأداء داخل الفصل" name="class_performance" :options="['excellent' => 'ممتاز', 'very_good' => 'جيد جداً', 'good' => 'جيد', 'average' => 'مقبول', 'needs_improvement' => 'يحتاج تحسين']" :selected="old('class_performance', $evaluation->class_performance)" />
                <x-z.select label="السلوك" name="behavior" :options="['excellent' => 'ممتاز', 'very_good' => 'جيد جداً', 'good' => 'جيد', 'average' => 'مقبول', 'needs_improvement' => 'يحتاج تحسين']" :selected="old('behavior', $evaluation->behavior)" />
                <x-z.textarea label="ملاحظات المعلم" name="teacher_notes" :value="old('teacher_notes', $evaluation->teacher_notes)" />

                <div class="app-form-actions app-col-span-2">
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>حفظ التعديلات</span></button>
                    <a class="z-btn z-btn-outlined" href="{{ route('teacher.evaluations.index') }}"><span>إلغاء</span></a>
                </div>
            </form>
        </x-z.card>
    </section>
@endsection
