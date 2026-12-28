@extends('layouts.app')

@section('title', 'رفع صور')

@section('content')
    <x-z.page-head title="رفع صور" desc="يمكن اختيار أكثر من صورة — يُشعَر ولي الأمر فور الرفع" />

    <section class="z-section">
        <div class="z-grid-main">
            <x-z.card title="الصور">
                <form method="POST" action="{{ route('teacher.photos.store') }}" enctype="multipart/form-data" class="app-form-grid">
                    @csrf

                    <x-z.select label="الفصل" name="classroom_id" :options="$classrooms->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('classroom_id', request('classroom_id'))" data-classroom-picker required />
                    <x-z.select label="الطفل" name="child_id" :options="$children->mapWithKeys(fn ($c) => [$c->id => $c->name])->all()" :selected="old('child_id')" placeholder="اختر الفصل أولاً" required hint="تظهر فقط الأطفال الذين وافق ولي أمرهم على التصوير" />
                    <x-z.field label="تاريخ الصور" name="photo_date" type="date" :value="old('photo_date', now()->toDateString())" required />
                    <div class="app-col-span-2">
                        <div class="app-col-span-2">
                            <x-z.file label="الصور والفيديوهات" name="photos" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple required hint="صور حتى 5 ميجابايت تُضغط تلقائياً · فيديو MP4 أو WebM حتى 50 ميجابايت" />
                        </div>
                        @if (isset($errors) && $errors->any())
                            @error('photos')<small class="z-field-error">{{ $message }}</small>@enderror
                            @error('photos.*')<small class="z-field-error">{{ $message }}</small>@enderror
                        @endif
                    </div>
                    <x-z.field label="النشاط" name="activity" :value="old('activity')" placeholder="مثال: وقت اللعب" />
                    <div class="app-col-span-2">
                        <x-z.textarea label="الوصف" name="description" :value="old('description')" />
                    </div>

                    <div class="app-form-actions app-col-span-2">
                        <button type="submit" class="z-btn"><i class="pi pi-cloud-upload"></i><span>رفع الصور</span></button>
                        <a class="z-btn z-btn-outlined" href="{{ route('teacher.photos.index') }}"><span>إلغاء</span></a>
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
                    <x-z.empty icon="pi-users" title="لا أطفال بموافقة تصوير" hint="حدد فصلاً واضغط عرض الأطفال" />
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
