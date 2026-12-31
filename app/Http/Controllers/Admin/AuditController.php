<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;

/** The audit trail: a nursery's own for its staff, every nursery's at once for the platform owner. */
class AuditController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function index(Request $request)
    {
        // The trail follows the account, not the nursery it is standing in: an owner always sees the whole platform.
        $acrossNurseries = (bool) $request->user()?->is_super_admin;

        $logs = AuditLog::query()
            ->when(
                $acrossNurseries,
                fn ($query) => $query
                    ->when($request->input('nursery'), fn ($query, $nursery) => $query->where('tenant_id', $nursery))
                    ->with('tenant'),
                fn ($query) => $query->where('tenant_id', $this->context->tenantId()),
            )
            ->when($request->input('action'), fn ($query, $action) => $query->action($action))
            ->when($request->input('user_id'), fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($request->input('from'), fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($request->input('to'), fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->orderByDesc('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $users = $acrossNurseries ? User::allTenants() : User::query();

        return view('admin.audit.index', [
            'logs' => $logs,
            'acrossNurseries' => $acrossNurseries,
            'nurseries' => $acrossNurseries ? Tenant::withTrashed()->orderBy('name')->get(['id', 'name']) : collect(),
            'users' => $users->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
