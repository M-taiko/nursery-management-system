<?php

namespace App\Http\Controllers\ParentPortal;

use App\Http\Controllers\Controller;
use App\Models\BehaviorRecord;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildPhoto;
use App\Models\ChildRouteAssignment;
use App\Models\DailyCareLog;
use App\Models\DailyEvaluation;
use App\Models\FeeInvoice;
use App\Models\Incident;
use App\Models\SkillAssessment;
use App\Services\ChildService;
use Illuminate\Http\Request;

class ParentDashboardController extends Controller
{
    public function children(Request $request)
    {
        $children = $this->myChildren($request)
            ->load(['stage', 'classroom', 'todayAttendance', 'activeSubscription.feePlan']);

        return view('parent.children.index', ['children' => $children]);
    }

    public function childProfile(Request $request, Child $child)
    {
        $child = $this->ownedChild($request, $child);

        return view('parent.children.show', [
            'child' => app(ChildService::class)->getChildWithRelations($child->id),
        ]);
    }

    public function attendance(Request $request)
    {
        $validated = $request->validate([
            'child' => 'nullable|integer',
            'month' => 'nullable|date_format:Y-m',
        ]);

        $children = $this->filterChild($request);
        $month = $validated['month'] ?? now()->format('Y-m');

        $attendances = ChildAttendance::whereIn('child_id', $children->pluck('id'))
            ->whereLike('attendance_date', $month . '%')
            ->with('child')
            ->orderByDesc('attendance_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('parent.attendance.index', [
            'attendances' => $attendances,
            'children' => $children,
            'month' => $month,
        ]);
    }

    public function care(Request $request)
    {
        $children = $this->filterChild($request);

        $logs = DailyCareLog::whereIn('child_id', $children->pluck('id'))
            ->with('child')
            ->orderByDesc('care_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('parent.care.index', ['logs' => $logs, 'children' => $children]);
    }

    public function transport(Request $request)
    {
        $children = $this->myChildren($request);

        $assignments = ChildRouteAssignment::whereIn('child_id', $children->pluck('id'))
            ->where('is_active', true)
            ->with(['child', 'busRoute.driver', 'stop'])
            ->get();

        return view('parent.transport.index', [
            'assignments' => $assignments,
            'children' => $children,
        ]);
    }

    public function evaluations(Request $request)
    {
        $children = $this->filterChild($request);

        $evaluations = DailyEvaluation::whereIn('child_id', $children->pluck('id'))
            ->with(['child', 'subject', 'teacher'])
            ->orderByDesc('evaluation_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('parent.evaluations.index', ['evaluations' => $evaluations, 'children' => $children]);
    }

    public function behavior(Request $request)
    {
        $children = $this->filterChild($request);

        $records = BehaviorRecord::whereIn('child_id', $children->pluck('id'))
            ->with('child')
            ->orderByDesc('record_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('parent.behavior.index', ['records' => $records, 'children' => $children]);
    }

    public function photos(Request $request)
    {
        $children = $this->filterChild($request);

        $photos = ChildPhoto::whereIn('child_id', $children->pluck('id'))
            ->with('child')
            ->latest('photo_date')
            ->latest('id')
            ->paginate(24)
            ->withQueryString();

        return view('parent.photos.index', ['photos' => $photos, 'siblings' => $this->myChildren($request)]);
    }

    public function incidents(Request $request)
    {
        $children = $this->filterChild($request);

        $incidents = Incident::whereIn('child_id', $children->pluck('id'))
            ->with('child')
            ->orderByDesc('incident_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('parent.incidents.index', ['incidents' => $incidents, 'children' => $children]);
    }

    public function assessments(Request $request)
    {
        $validated = $request->validate([
            'child' => 'nullable|integer',
            'period' => 'nullable|date_format:Y-m',
        ]);

        $children = $this->filterChild($request);
        $period = $validated['period'] ?? now()->format('Y-m');

        $assessments = SkillAssessment::whereIn('child_id', $children->pluck('id'))
            ->where('period', $period)
            ->with(['child', 'skill'])
            ->get()
            ->groupBy('child_id');

        $periods = SkillAssessment::whereIn('child_id', $children->pluck('id'))
            ->selectRaw('DISTINCT period')
            ->orderByDesc('period')
            ->limit(12)
            ->pluck('period');

        return view('parent.assessments.index', [
            'assessments' => $assessments,
            'children' => $children,
            'period' => $period,
            'periods' => $periods->isEmpty() ? collect([$period]) : $periods,
        ]);
    }

    public function invoices(Request $request)
    {
        $validated = $request->validate(['status' => 'nullable|in:pending,partial,paid,overdue']);
        $children = $this->filterChild($request);

        $invoices = FeeInvoice::whereIn('child_id', $children->pluck('id'))
            ->when($validated['status'] ?? null, fn ($q, $status) => $q->withStatus($status))
            ->with(['child', 'payments'])
            ->orderByDesc('due_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('parent.invoices.index', [
            'invoices' => $invoices,
            'children' => $children,
            'status' => $validated['status'] ?? null,
        ]);
    }

    public function invoiceDetail(Request $request, FeeInvoice $invoice)
    {
        $this->ownedChild($request, $invoice->child);

        $invoice->load(['child.parent', 'feePlan', 'lines', 'payments.receiver']);

        return view('parent.invoices.show', ['invoice' => $invoice]);
    }

    public function invoicePrint(Request $request, FeeInvoice $invoice)
    {
        $this->ownedChild($request, $invoice->child);

        $invoice->load(['child.parent', 'feePlan', 'lines', 'payments']);

        return view('parent.invoices.print', ['invoice' => $invoice]);
    }

    /** Guard: every child a parent touches must be their own. */
    private function myChildren(Request $request)
    {
        return Child::where('parent_id', $request->user()->id)->orderBy('name')->get();
    }

    private function ownedChild(Request $request, Child $child): Child
    {
        abort_if($child->parent_id !== $request->user()->id, 403, 'هذا الطفل غير مسجل تحت حسابك');

        return $child;
    }

    private function filterChild(Request $request)
    {
        $childId = $request->query('child');

        return $childId ? $this->myChildren($request)->where('id', (int) $childId)->values() : $this->myChildren($request);
    }
}
