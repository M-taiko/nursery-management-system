<?php

namespace App\Services;

use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildPhoto;
use App\Models\ChildSubscription;
use App\Models\DailyEvaluation;
use App\Models\Expense;
use App\Models\FeeInvoice;
use App\Models\Incident;
use App\Models\Payment;
use App\Models\PayrollPayment;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Carbon;

class DashboardService
{
    public function __construct(private TenantContext $context) {}

    /** KPI + chart data for the admin dashboard. */
    public function getAdminDashboard(): array
    {
        $today = ChildAttendance::whereDate('attendance_date', today())->get();

        $revenue = Collections::receivedBetween('1970-01-01', '2999-12-31');
        $expenses = (float) Expense::sum('amount') + (float) PayrollPayment::where('status', 'paid')->sum('net_salary');

        [$seriesIn, $seriesOut] = $this->moneyFlowSeries();

        return [
            'children_total' => Child::active()->count(),
            'children_present' => $today->whereIn('status', ['present', 'late'])->count(),
            'children_absent' => $today->where('status', 'absent')->count(),
            'children_inside' => $today->filter(fn ($a) => $a->check_in_at && ! $a->check_out_at)->count(),
            'classrooms_total' => \App\Models\Classroom::count(),
            'teachers_total' => User::role('Teacher')->count(),
            'parents_total' => User::role('Parent')->count(),
            'revenue_total' => $revenue,
            'expenses_total' => $expenses,
            'net_result' => $revenue - $expenses,
            'collected_this_month' => Collections::receivedBetween(now()->startOfMonth()->toDateString(), now()->toDateString()),
            'due_amount' => $this->dueAmount(),
            'due_invoices' => FeeInvoice::whereIn('status', ['pending', 'partial', 'overdue'])->count(),
            'overdue_invoices' => FeeInvoice::overdue()->count(),
            'overdue_amount' => $this->overdueAmount(),
            'active_subscriptions' => ChildSubscription::current()->count(),
            'expiring_subscriptions' => ChildSubscription::active()->whereBetween('end_date', [today(), today()->addDays(30)])->count(),
            'incidents_this_month' => Incident::whereMonth('incident_date', now()->month)->whereYear('incident_date', now()->year)->count(),
            'recent_payments' => Payment::with(['feeInvoice.child.parent', 'receiver'])->has('feeInvoice')->latest('payment_date')->take(6)->get(),
            // Children of the chosen branch only: a link to any other would answer "not found".
            'recent_evaluations' => DailyEvaluation::whereIn('child_id', Child::select('id'))->with(['child', 'subject', 'teacher'])->latest('evaluation_date')->take(6)->get(),
            'classroom_distribution' => \App\Models\Classroom::with('stage')->withCount(['children' => fn ($q) => $q->where('status', 'active')])->get(),
            'money_in' => $seriesIn,
            'money_out' => $seriesOut,
            'money_labels' => collect(range(11, 0))->map(fn ($i) => now()->subMonths($i)->translatedFormat('M'))->all(),
            'attention' => $this->attentionItems(),
        ];
    }

    private function dueAmount(): float
    {
        return (float) FeeInvoice::whereIn('status', ['pending', 'partial', 'overdue'])
            ->remainingSum()
            ->value('remaining');
    }

    private function overdueAmount(): float
    {
        return (float) FeeInvoice::overdue()
            ->remainingSum()
            ->value('remaining');
    }

    /**
     * Money in / money out for the last 12 months. Grouping happens in PHP so
     * the query stays portable between SQLite (dev) and MySQL (deployment).
     *
     * @return array{0: float[], 1: float[]}
     */
    private function moneyFlowSeries(): array
    {
        $from = now()->subMonths(11)->startOfMonth();

        $in = Collections::received()
            ->filter(fn ($row) => $row['date'] >= $from->toDateString())
            ->groupBy(fn ($row) => substr($row['date'], 0, 7))
            ->map(fn ($rows) => round((float) $rows->sum('amount'), 2));

        $out = Expense::where('expense_date', '>=', $from)->get(['expense_date', 'amount'])->toBase()
            ->map(fn ($e) => ['date' => $e->expense_date, 'amount' => $e->amount])
            ->concat(PayrollPayment::where('status', 'paid')->where('paid_on', '>=', $from)->get(['paid_on', 'net_salary'])->toBase()
                ->map(fn ($p) => ['date' => $p->paid_on, 'amount' => $p->net_salary]))
            ->groupBy(fn ($row) => $row['date']->format('Y-m'))
            ->map(fn ($rows) => round((float) $rows->sum('amount'), 2));

        $months = collect(range(11, 0))->map(fn ($i) => now()->subMonths($i)->format('Y-m'));

        return [
            $months->map(fn ($m) => (float) ($in[$m] ?? 0))->all(),
            $months->map(fn ($m) => (float) ($out[$m] ?? 0))->all(),
        ];
    }

    private function attentionItems(): array
    {
        $items = [
            ['key' => 'overdue', 'count' => FeeInvoice::overdue()->count(), 'amount' => $this->overdueAmount(), 'route' => 'admin.fees.overdue'],
            ['key' => 'expiring', 'count' => ChildSubscription::active()->whereBetween('end_date', [today(), today()->addDays(30)])->count(), 'route' => 'admin.subscriptions.index'],
            ['key' => 'absent_today', 'count' => ChildAttendance::whereDate('attendance_date', today())->where('status', 'absent')->count(), 'route' => 'admin.attendance.index'],
            ['key' => 'not_recorded', 'count' => max(0, Child::active()->count() - ChildAttendance::whereDate('attendance_date', today())->count()), 'route' => 'admin.attendance.index'],
        ];

        // A card leading to a page this role may not open is no card at all.
        $nav = app(\App\Support\Nav::class);

        return array_values(array_filter($items, fn (array $item) => $nav->canOpen(auth()->user(), $item['route'])));
    }

    public function getTeacherDashboard(int $teacherId): array
    {
        $teacher = User::findOrFail($teacherId);

        $classrooms = $teacher->teacherClassrooms()->distinct()->with('stage')->withCount(['children' => fn ($q) => $q->where('status', 'active')])->get();
        $classroomIds = $classrooms->pluck('id');

        $children = Child::active()->whereIn('classroom_id', $classroomIds)->with('todayAttendance')->get();
        $childIds = $children->pluck('id');

        return [
            'classrooms' => $classrooms,
            'children_total' => $children->count(),
            'children_present' => $children->filter(fn ($c) => $c->todayAttendance?->status === 'present' || $c->todayAttendance?->status === 'late')->count(),
            'evaluations_today' => DailyEvaluation::where('teacher_id', $teacherId)->whereDate('evaluation_date', today())->count(),
            'photos_total' => ChildPhoto::where('uploaded_by', $teacherId)->count(),
            'recent_evaluations' => DailyEvaluation::with(['child', 'subject'])->where('teacher_id', $teacherId)->latest('evaluation_date')->take(8)->get(),
            'today_activities' => \App\Models\Activity::whereIn('classroom_id', $classroomIds)->whereDate('activity_date', today())->with('classroom')->get(),
        ];
    }

    public function getParentDashboard(int $parentId): array
    {
        $children = Child::where('parent_id', $parentId)
            ->with(['stage', 'classroom', 'todayAttendance', 'activeSubscription.feePlan'])
            ->get();

        $childrenIds = $children->pluck('id');

        $today = Carbon::today();

        return [
            'children' => $children,
            'total_evaluations' => DailyEvaluation::whereIn('child_id', $childrenIds)->count(),
            'total_photos' => ChildPhoto::whereIn('child_id', $childrenIds)->count(),
            'pending_invoices' => FeeInvoice::whereIn('child_id', $childrenIds)->whereIn('status', ['pending', 'partial', 'overdue'])->count(),
            'total_due' => (float) FeeInvoice::whereIn('child_id', $childrenIds)
                ->whereIn('status', ['pending', 'partial', 'overdue'])
                ->remainingSum()
                ->value('remaining'),
            'recent_evaluations' => DailyEvaluation::whereIn('child_id', $childrenIds)->with(['child', 'subject'])->latest('evaluation_date')->take(6)->get(),
            'recent_photos' => ChildPhoto::whereIn('child_id', $childrenIds)->latest('photo_date')->take(8)->get(),
            'pending_invoices_list' => FeeInvoice::whereIn('child_id', $childrenIds)->whereIn('status', ['pending', 'partial', 'overdue'])->with(['child', 'payments'])->latest('due_date')->take(5)->get(),
            'today' => $today,
        ];
    }
}
