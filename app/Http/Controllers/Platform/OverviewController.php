<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The platform owner's landing page: the state of every nursery on the platform at a glance. */
class OverviewController extends Controller
{
    public function index()
    {
        $nurseries = Tenant::query()->withCount('members')->latest();

        $unassigned = User::allTenants()->whereNull('tenant_id')->where('is_super_admin', false)
            ->whereNotExists(fn ($query) => $query->selectRaw(1)
                ->from(config('permission.table_names.model_has_roles'))
                ->whereColumn(config('permission.table_names.model_has_roles') . '.model_id', 'users.id'))
            ->latest();

        return view('platform.overview', [
            'nurseryCount' => (clone $nurseries)->count(),
            'suspendedCount' => (clone $nurseries)->where('is_active', false)->count(),
            'memberCount' => DB::table(config('permission.table_names.model_has_roles'))->distinct()->count('model_id'),
            'unassignedCount' => (clone $unassigned)->count(),
            'latestNurseries' => (clone $nurseries)->limit(5)->get(),
            'suspendedNurseries' => (clone $nurseries)->where('is_active', false)->limit(5)->get(),
            'unassignedAccounts' => $unassigned->limit(5)->get(),
        ]);
    }
}
