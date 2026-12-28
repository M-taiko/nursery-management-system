@extends('layouts.app')

@section('title', 'استيراد الأطفال من Excel')

@section('content')
    <x-z.page-head title="استيراد الأطفال من Excel" desc="صف واحد لكل طفل مع بيانات ولي الأمر — يُنشأ حساب لولي الأمر إن لم يكن له حساب">
        <x-slot:actions>
            <a class="z-btn z-btn-text" href="{{ route('admin.children.index') }}"><i class="pi pi-arrow-left"></i><span>رجوع إلى الأطفال</span></a>
        </x-slot:actions>
    </x-z.page-head>

    @if (session('importErrors'))
        <x-z.card title="لم يُحفظ أي شيء — صحّح هذه الصفوف ثم ارفع الملف من جديد" class="app-import-errors">
            <div class="z-table-wrap">
                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('الصف في Excel') }}</th>
                            <th>{{ __('العمود') }}</th>
                            <th>{{ __('الخطأ') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (session('importErrors') as $rowNumber => $rowErrors)
                            @foreach ($rowErrors as $header => $message)
                                <tr>
                                    <td class="z-num" class="z-ltr-text" dir="ltr"><div class="z-cell">{{ $rowNumber }}</div></td>
                                    <td><div class="z-cell">{{ $header }}</div></td>
                                    <td><div class="z-cell">{{ $message }}</div></td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-z.card>
    @endif

    <div class="app-grid app-grid-2">
        <x-z.card title="1. حمّل القالب واملأه">
            <p class="app-muted">ملف Excel فارغ بعناوين الأعمدة. الصفوف التي تحمل علامة * إلزامية، وبقية الأعمدة اختيارية.</p>
            <a class="z-btn z-btn-outlined app-import-download" href="{{ route('admin.children.import.template') }}"><i class="pi pi-download"></i><span>تحميل القالب الفارغ (Excel)</span></a>
            <ul class="app-import-rules">
                <li>صف واحد لكل طفل. لإخوة لهم ولي الأمر نفسه اكتب بريده في كل صف من صفوفهم.</li>
                <li>إن كان بريد ولي الأمر مسجلاً في هذه الروضة يُربط الطفل بحسابه، وإلا يُنشأ له حساب جديد.</li>
                <li>اكتب المرحلة والفصل بأسمائها المسجلة في الروضة، والجنس «ذكر» أو «أنثى».</li>
                <li>داخل القالب ورقة «إرشادات» تشرح كل عمود والقيم المقبولة فيه.</li>
            </ul>
        </x-z.card>

        <x-z.card title="2. ارفع الملف المملوء">
            <form method="POST" action="{{ route('admin.children.import.store') }}" enctype="multipart/form-data">
                @csrf
                <x-z.file label="ملف Excel" name="sheet" accept=".xlsx,.xls" required hint="بصيغة .xlsx أو .xls، بحد أقصى 500 صف و 5 ميجابايت" />
                <div class="app-form-actions app-import-submit">
                    <button type="submit" class="z-btn"><i class="pi pi-check"></i><span>استيراد</span></button>
                </div>
            </form>
            <p class="app-muted">يُفحص الملف كاملاً قبل الحفظ: إن وُجد خطأ في أي صف يُعرض عليك بموقعه ولا يُضاف أي طفل حتى تصحّحه.</p>
        </x-z.card>
    </div>
@endsection
