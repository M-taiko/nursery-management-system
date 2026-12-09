<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\PlatformDashboardService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService, private PlatformDashboardService $platformDashboard) {}

    public function index(Request $request)
    {
        $user = $request->user();

        // Outside every nursery the owner reads the whole platform at once: that is their dashboard.
        if (! app(\App\Tenancy\TenantContext::class)->isActive()) {
            return view('dashboard.platform', ['data' => $this->platformDashboard->summary()]);
        }

        if ($user->hasRole('Parent')) {
            return view('dashboard.parent', ['data' => $this->dashboardService->getParentDashboard($user->id)]);
        }

        if ($user->hasAnyRole(['Teacher', 'Supervisor', 'Nurse', 'Driver'])) {
            return view('dashboard.teacher', ['data' => $this->dashboardService->getTeacherDashboard($user->id)]);
        }

        return view('dashboard.admin', ['data' => $this->dashboardService->getAdminDashboard()]);
    }
}
