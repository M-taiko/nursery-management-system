@extends('layouts.app')

@section('title', 'سجل التغييرات')

@section('content')
    <x-z.page-head title="سجل التغييرات" desc="كل إضافة وتعديل وحذف في النظام" />

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-toolbar">
                <select class="z-input z-input-sm" name="action" aria-label="الإجراء">
                    <option value="">{{ __('كل الإجراءات') }}</option>
                    <option value="created" @selected(request('action') === 'created')>إنشاء</option>
                    <option value="updated" @selected(request('action') === 'updated')>تعديل</option>
                    <option value="deleted" @selected(request('action') === 'deleted')>حذف</option>
                </select>
                <select class="z-input z-input-sm" name="user_id" aria-label="المستخدم">
                    <option value="">{{ __('كل المستخدمين') }}</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected((string) $user->id === request('user_id'))>{{ $user->name }}</option>
                    @endforeach
                </select>
                <input class="z-input z-input-sm" type="date" name="from" value="{{ request('from') }}" aria-label="من">
                <input class="z-input z-input-sm" type="date" name="to" value="{{ request('to') }}" aria-label="إلى">
                <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                <span class="z-spacer"></span>
                <span class="z-badge">{{ $logs->total() }}</span>
            </form>

            @if ($logs->isEmpty())
                <x-z.empty icon="pi-history" title="لا سجلات ضمن التصفية" />
            @else
                <div class="z-table-scroll">
                    <table class="z-table">
                        <thead>
                            <tr>
                                <th>{{ __('التاريخ') }}</th>
                                <th>{{ __('المستخدم') }}</th>
                                <th>{{ __('الإجراء') }}</th>
                                <th>{{ __('العنصر') }}</th>
                                <th>{{ __('التغييرات') }}</th>
                                <th>{{ __('IP') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                @php($modelShort = class_basename($log->auditable_type))
                                <tr>
                                    <td class="z-num">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                                    <td>{{ $log->user_name }}</td>
                                    <td><x-z.status :value="$log->action" /></td>
                                    <td><span class="z-tag z-tag-info">{{ $modelShort }}</span> <small class="app-muted z-num">#{{ $log->auditable_id }}</small></td>
                                    <td>
                                        @forelse (array_slice($log->new_values ?? [], 0, 3, true) as $field => $value)
                                            <div class="app-audit-change">
                                                {{-- Known columns read as labels; anything else keeps its column name. --}}
                                                <span>{{ \Illuminate\Support\Facades\Lang::has('fields.' . $field) ? __('fields.' . $field) : $field }}</span>
                                                <small class="z-num" dir="auto">{{ Str::limit((string) $value, 40) }}</small>
                                            </div>
                                        @empty
                                            <small class="app-muted">—</small>
                                        @endforelse
                                        @if (count($log->new_values ?? []) > 3)
                                            <small class="app-muted">+{{ count($log->new_values) - 3 }} حقول أخرى</small>
                                        @endif
                                    </td>
                                    <td class="z-num"><small class="app-muted">{{ $log->ip_address }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $logs->links() }}
            @endif
        </div>
    </section>
@endsection
