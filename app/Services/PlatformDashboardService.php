<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\FeeInvoice;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * The platform owner's dashboard: every nursery's day side by side. It is read
 * while no nursery is entered, so no tenant scope applies and each figure is
 * grouped by nursery instead.
 */
class PlatformDashboardService
{
    public function summary(): array
    {
        $nurseries = Tenant::query()->withCount('members')->orderBy('name')->get();

        $children = $this->countByNursery(Child::active());
        $attendance = $this->attendanceToday();
        [$overdue, $overdueInvoices] = $this->unpaidByNursery(overdueOnly: true);
        $due = $this->unpaidByNursery(overdueOnly: false)[0];

        $rows = $nurseries->map(fn (Tenant $nursery) => [
            'nursery' => $nursery,
            'children' => (int) ($children[$nursery->id] ?? 0),
            'present' => (int) ($attendance[$nursery->id]['present'] ?? 0),
            'inside' => (int) ($attendance[$nursery->id]['inside'] ?? 0),
            'absent' => (int) ($attendance[$nursery->id]['absent'] ?? 0),
            'recorded' => (int) ($attendance[$nursery->id]['recorded'] ?? 0),
            'overdue' => (float) ($overdue[$nursery->id] ?? 0),
            'overdueInvoices' => (int) ($overdueInvoices[$nursery->id] ?? 0),
            'due' => (float) ($due[$nursery->id] ?? 0),
            'members' => $nursery->members_count,
        ]);

        $sum = fn (string $key) => $rows->sum($key);

        return [
            'rows' => $rows,
            'nurseries_total' => $rows->count(),
            'nurseries_working' => $rows->filter(fn (array $row) => $row['nursery']->is_active)->count(),
            'nurseries_suspended' => $rows->filter(fn (array $row) => ! $row['nursery']->is_active)->count(),
            'children_total' => $sum('children'),
            'children_present' => $sum('present'),
            'children_inside' => $sum('inside'),
            'children_absent' => $sum('absent'),
            'attendance_recorded' => $sum('recorded'),
            'overdue_total' => $sum('overdue'),
            'overdue_invoices' => $sum('overdueInvoices'),
            'due_total' => $sum('due'),
            // Totals are shown in the currency every nursery on the platform shares.
            'currency' => $nurseries->first()?->currency ?? 'EGP',
            'members_total' => $sum('members'),
            'unassigned_accounts' => $this->unassignedCount(),
            'worst_overdue' => $rows->where('overdue', '>', 0)->sortByDesc('overdue')->take(5)->values(),
            'latest_activity' => AuditLog::query()->with('tenant')->latest('created_at')->limit(8)->get()->map($this->describe(...))->all(),
        ];
    }

    /** One line for the trail: who did what, where. */
    private function describe(AuditLog $log): array
    {
        $change = $log->new_values['description'] ?? null;

        if ($change === null) {
            $what = ['Tenant' => 'الروضة', 'User' => 'حساب'][class_basename($log->auditable_type ?? '')] ?? (class_basename($log->auditable_type ?? '') ?: 'عملية');
            $change = $what . ($log->auditable_id !== null ? ' #' . $log->auditable_id : '');
            $values = collect($log->new_values ?? [])->except(['tenant_id', 'created_at', 'updated_at', 'id', 'password', 'user_agent', 'ip_address']);
            $field = $values->keys()->first();

            if ($field !== null) {
                $change .= ' · ' . (__('fields.' . $field) !== 'fields.' . $field ? __('fields.' . $field) : $field) . ': ' . Str::limit((string) $values[$field], 24);
            }
        }

        return [
            'nursery_id' => $log->tenant_id,
            'who' => $log->user_name ?? 'النظام',
            'nursery' => $log->tenant?->name ?? 'المنصة',
            'change' => $change,
            'tone' => ['created' => 'emerald', 'deleted' => 'rose'][$log->action] ?? 'sky',
            'icon' => ['created' => 'pi-plus-circle', 'updated' => 'pi-pencil', 'deleted' => 'pi-trash'][$log->action] ?? 'pi-history',
        ];
    }

    /** @return array<int, int> nursery id => active children */
    private function countByNursery($query): array
    {
        return $query->selectRaw('tenant_id, COUNT(*) as total')->groupBy('tenant_id')->pluck('total', 'tenant_id')->all();
    }

    /** @return array<int, array{present: int, inside: int, absent: int, recorded: int}> nursery id => today's attendance */
    private function attendanceToday(): array
    {
        $byNursery = [];

        foreach (ChildAttendance::whereDate('attendance_date', today())->get(['tenant_id', 'status', 'check_in_at', 'check_out_at']) as $mark) {
            $row = $byNursery[$mark->tenant_id] ??= ['present' => 0, 'inside' => 0, 'absent' => 0, 'recorded' => 0];
            $row['recorded']++;

            if (in_array($mark->status, ['present', 'late'], strict: true)) {
                $row['present']++;
                $row['inside'] += $mark->check_in_at && ! $mark->check_out_at ? 1 : 0;
            } elseif ($mark->status === 'absent') {
                $row['absent']++;
            }
        }

        return $byNursery;
    }

    /** What each nursery is still owed, as [amounts by nursery, invoice counts by nursery]. */
    private function unpaidByNursery(bool $overdueOnly): array
    {
        $query = FeeInvoice::query()
            ->whereNotIn('fee_invoices.status', ['paid', 'cancelled'])
            ->when($overdueOnly, fn ($query) => $query->where('due_date', '<', today()))
            ->leftJoinSub(
                Payment::selectRaw('fee_invoice_id, SUM(amount) as paid')->groupBy('fee_invoice_id'),
                'p', 'p.fee_invoice_id', '=', 'fee_invoices.id',
            )
            ->selectRaw('fee_invoices.tenant_id, SUM(fee_invoices.total - COALESCE(p.paid, 0)) as remaining, COUNT(*) as invoices')
            ->groupBy('fee_invoices.tenant_id');

        $rows = $query->get();

        return [$rows->pluck('remaining', 'tenant_id')->all(), $rows->pluck('invoices', 'tenant_id')->all()];
    }

    private function unassignedCount(): int
    {
        return User::allTenants()->whereNull('tenant_id')->where('is_super_admin', false)
            ->whereNotExists(fn ($query) => $query->selectRaw(1)
                ->from(config('permission.table_names.model_has_roles'))
                ->whereColumn(config('permission.table_names.model_has_roles') . '.model_id', 'users.id'))
            ->count();
    }
}
