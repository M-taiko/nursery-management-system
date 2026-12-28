@extends('layouts.app')

@section('title', 'سجل التغييرات')

@section('content')
    <x-z.page-head
        title="سجل التغييرات"
        :desc="$acrossNurseries ? 'كل إضافة وتعديل وحذف في كل الحضانات — ومن قام به' : 'كل إضافة وتعديل وحذف في روضتك — ومن قام به'"
    />

    <section class="z-section">
        <div class="z-table-wrap">
            <form method="GET" class="z-list-toolbar">
                <div class="z-list-toolbar-filters">
                    <div class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الروضة</span>
                            @if ($acrossNurseries)
                                <select class="z-input z-input-sm z-list-toolbar-control" name="nursery" aria-label="الروضة">
                                    <option value="">{{ __('كل الحضانات') }}</option>
                                    @foreach ($nurseries as $nurseryItem)
                                        <option value="{{ $nurseryItem->id }}" @selected((string) $nurseryItem->id === request('nursery'))>{{ $nurseryItem->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                    </div>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">الإجراء</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="action" aria-label="الإجراء">
                                <option value="">{{ __('كل الإجراءات') }}</option>
                                <option value="created" @selected(request('action') === 'created')>إنشاء</option>
                                <option value="updated" @selected(request('action') === 'updated')>تعديل</option>
                                <option value="deleted" @selected(request('action') === 'deleted')>حذف</option>
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">المستخدم</span>
                            <select class="z-input z-input-sm z-list-toolbar-control" name="user_id" aria-label="المستخدم">
                                <option value="">{{ __('كل المستخدمين') }}</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}" @selected((string) $user->id === request('user_id'))>{{ $user->name }}</option>
                                @endforeach
                            </select>
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">من</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="from" value="{{ request('from') }}" aria-label="من">
                    </label>
                    <label class="z-list-toolbar-field">
                        <span class="z-list-toolbar-label">إلى</span>
                            <input class="z-input z-input-sm z-list-toolbar-control z-list-toolbar-control-date" type="date" name="to" value="{{ request('to') }}" aria-label="إلى">
                    </label>
                </div>
                <div class="z-list-toolbar-end">
                    <button class="z-btn z-btn-sm" type="submit"><i class="pi pi-filter"></i><span>تصفية</span></button>
                    <span class="z-badge">{{ $logs->total() }}</span>
                </div>
            </form>

            @if ($logs->isEmpty())
                <x-z.empty icon="pi-history" title="لا سجلات ضمن التصفية" />
            @else
                                <table class="z-table">
                    <thead>
                        <tr>
                            <th>{{ __('التاريخ') }}</th>
                            @if ($acrossNurseries)
                                <th>{{ __('الروضة') }}</th>
                            @endif
                            <th>{{ __('المستخدم') }}</th>
                            <th>{{ __('الإجراء') }}</th>
                            <th>{{ __('العنصر') }}</th>
                            <th>{{ __('التغييرات') }}</th>
                            <th>{{ __('IP') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            @php($modelShort = $log->auditable_type !== null ? class_basename($log->auditable_type) : null)
                            @php($changes = collect($log->new_values ?? [])->except(['tenant_id']))
                            <tr>
                                <td class="z-num"><div class="z-cell">{{ $log->created_at?->format('Y-m-d H:i') }}</div></td>
                                @if ($acrossNurseries)
                                    <td>
                                        <div class="z-cell">
                                            @if ($log->tenant_id !== null)
                                                <a href="{{ route('admin.audit.index', array_merge(request()->query(), ['nursery' => $log->tenant_id])) }}">{{ $log->tenant?->name ?? 'روضة محذوفة' }}</a>
                                            @else
                                                <span class="z-tag z-tag-info">المنصة</span>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                                <td><div class="z-cell">{{ $log->user_name ?? '—' }}</div></td>
                                <td><div class="z-cell"><x-z.status :value="$log->action" /></div></td>
                                <td>
                                    <div class="z-cell">
                                        @if ($modelShort !== null)
                                            <span class="z-tag z-tag-info">{{ $modelShort === 'Tenant' ? 'الروضة' : $modelShort }}</span>
                                            <small class="app-muted z-num">#{{ $log->auditable_id }}</small>
                                        @else
                                            <small class="app-muted">عملية</small>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="z-cell">
                                        @if ($changes->has('description'))
                                            <div class="app-audit-change"><span>{{ $changes['description'] }}</span></div>
                                        @endif
                                        @forelse ($changes->except(['description'])->slice(0, 3, true) as $field => $value)
                                            <div class="app-audit-change">
                                                {{-- Known columns read as labels; anything else keeps its column name. --}}
                                                <span>{{ $field === 'is_active' ? 'العمل' : (\Illuminate\Support\Facades\Lang::has('fields.' . $field) ? __('fields.' . $field) : $field) }}</span>
                                                <small class="z-num" dir="auto">{{ in_array($field, ['is_active', 'is_super_admin'], true) ? ($value ? 'نعم' : 'لا') : Str::limit((string) $value, 40) }}</small>
                                            </div>
                                        @empty
                                            @unless ($changes->has('description'))
                                                <small class="app-muted">—</small>
                                            @endunless
                                        @endforelse
                                        @if ($changes->except(['description'])->count() > 3)
                                            <small class="app-muted">+{{ $changes->except(['description'])->count() - 3 }} حقول أخرى</small>
                                        @endif
                                    </div>
                                </td>
                                <td class="z-num"><div class="z-cell"><small class="app-muted">{{ $log->ip_address }}</small></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $logs->links() }}
            @endif
        </div>
    </section>
@endsection
