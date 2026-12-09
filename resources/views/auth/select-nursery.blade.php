<x-guest-layout>
    <div class="app-auth-form">
        <div class="app-auth-head">
            <h2>في أي روضة تريد أن تعمل؟</h2>
            <p>حسابك مرتبط بأكثر من روضة — كل روضة ببياناتها ودورك فيها</p>
        </div>

        @if (session('error'))
            <div hidden data-flash="{{ session('error') }}" data-flash-severity="danger" data-flash-summary="خطأ"></div>
        @endif

        <div class="app-nursery-picker">
            @forelse ($nurseries as $nursery)
                <form method="POST" action="{{ route('nursery.switch') }}">
                    @csrf
                    <input type="hidden" name="nursery_id" value="{{ $nursery->id }}">
                    <button type="submit" class="app-nursery-option">
                        <img class="app-avatar" src="{{ $nursery->logo_url ?? asset('images/logo.jpg') }}" width="42" height="42" alt="">
                        <span class="app-nursery-option-body">
                            <span class="app-nursery-option-name">{{ $nursery->name }}</span>
                            <span class="app-muted">{{ $roleNames[$nursery->id] ?? '' }}</span>
                        </span>
                        <i class="pi pi-arrow-left" aria-hidden="true"></i>
                    </button>
                </form>
            @empty
                <p class="app-muted">لا توجد روضة مفتوحة لهذا الحساب الآن — تواصل مع إدارة النظام.</p>
            @endforelse
        </div>

        <form method="POST" action="{{ route('logout') }}" class="app-auth-alt">
            @csrf
            <button type="submit" class="z-btn z-btn-outlined app-btn-block"><span>تسجيل الخروج</span></button>
        </form>
    </div>
</x-guest-layout>
