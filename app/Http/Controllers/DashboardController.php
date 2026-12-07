<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('Parent')) {
            return view('dashboard.parent', ['data' => $this->dashboardService->getParentDashboard($user->id)]);
        }

        if ($user->hasAnyRole(['Teacher', 'Supervisor', 'Nurse', 'Driver'])) {
            return view('dashboard.teacher', ['data' => $this->dashboardService->getTeacherDashboard($user->id)]);
        }

        return view('dashboard.admin', ['data' => $this->dashboardService->getAdminDashboard()]);
    }
}
