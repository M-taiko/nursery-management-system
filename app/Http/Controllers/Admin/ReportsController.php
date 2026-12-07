<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\FeeInvoice;
use App\Models\Payment;
use App\Models\PayrollPayment;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    /** Income statement: revenue, expenses per category, net result. */
    public function finance(Request $request)
    {
        $validated = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $from = $validated['from'] ?? now()->startOfYear()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();

        $periodMonths = collect(\Illuminate\Support\Carbon::parse($from)->startOfMonth()->range(\Illuminate\Support\Carbon::parse($to)->startOfMonth(), '1 month'))
            ->map(fn ($date) => $date->format('Y-m'));

        $revenue = (float) Payment::whereBetween('payment_date', [$from, $to])->sum('amount');
        $salaries = (float) PayrollPayment::whereIn('period', $periodMonths->all())->where('status', 'paid')->sum('net_salary');
        $expenses = Expense::whereBetween('expense_date', [$from, $to])->get();

        $byCategory = $expenses->groupBy('category')
            ->map(fn ($rows) => (float) $rows->sum('amount'))
            ->sortDesc();

        $totalExpenses = $byCategory->sum() + $salaries;

        // 12-month money flow for the chart
        $months = collect(range(11, 0))->map(fn ($i) => now()->subMonths($i)->format('Y-m'));
        $moneyIn = $months->map(fn ($m) => (float) Payment::whereLike('payment_date', $m . '%')->sum('amount'));
        $moneyOut = $months->map(fn ($m) => (float) Expense::whereLike('expense_date', $m . '%')->sum('amount'));

        return view('admin.reports.finance', [
            'from' => $from,
            'to' => $to,
            'revenue' => $revenue,
            'salaries' => $salaries,
            'totalExpenses' => $totalExpenses,
            'net' => $revenue - $totalExpenses,
            'byCategory' => $byCategory,
            'dueAmount' => $this->dueAmount(),
            'overdueAmount' => $this->overdueAmount(),
            'labels' => $months->map(fn ($m) => \Illuminate\Support\Carbon::parse($m . '-01')->translatedFormat('M'))->all(),
            'moneyIn' => $moneyIn->all(),
            'moneyOut' => $moneyOut->all(),
        ]);
    }

    /** Skill assessment progress per child, per period. */
    public function assessments(Request $request)
    {
        $children = \App\Models\Child::active()
            ->when($request->input('classroom_id'), fn ($q, $id) => $q->where('classroom_id', $id))
            ->with(['classroom', 'skillAssessments' => fn ($q) => $q->where('period', $request->input('period', now()->format('Y-m')))->with('skill')])
            ->orderBy('name')
            ->get();

        $periods = \App\Models\SkillAssessment::selectRaw('DISTINCT period')->orderByDesc('period')->limit(12)->pluck('period');

        return view('admin.reports.assessments', [
            'children' => $children,
            'period' => $request->input('period', now()->format('Y-m')),
            'periods' => $periods->isEmpty() ? collect([now()->format('Y-m')]) : $periods,
            'classrooms' => \App\Models\Classroom::where('is_active', true)->get(),
        ]);
    }

    private function dueAmount(): float
    {
        return (float) FeeInvoice::whereIn('status', ['pending', 'partial', 'overdue'])
            ->selectRaw('COALESCE(SUM(total), 0) - COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.fee_invoice_id = fee_invoices.id), 0) as remaining')
            ->value('remaining');
    }

    private function overdueAmount(): float
    {
        return (float) FeeInvoice::overdue()
            ->selectRaw('COALESCE(SUM(total), 0) - COALESCE((SELECT SUM(p.amount) FROM payments p WHERE p.fee_invoice_id = fee_invoices.id), 0) as remaining')
            ->value('remaining');
    }
}
