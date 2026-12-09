<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNurseryRequest;
use App\Http\Requests\UpdateNurseryRequest;
use App\Models\Tenant;
use App\Tenancy\CreateNursery;
use App\Services\CompressedImage;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

/** The platform's nursery register: create, inspect, edit, suspend, enter and remove a nursery. */
class NurseryController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function index()
    {
        $nurseries = Tenant::query()
            ->withCount(['branches', 'members'])
            ->with(['admin'])
            ->orderBy('name')
            ->get();

        return view('platform.nurseries.index', [
            'nurseries' => $nurseries,
            'enteredId' => $this->context->tenantId(),
        ]);
    }

    public function create()
    {
        return view('platform.nurseries.create');
    }

    public function store(StoreNurseryRequest $request, CreateNursery $createNursery)
    {
        $tenant = $createNursery($request->validated());

        return redirect()->route('platform.nurseries.show', $tenant)
            ->with('success', 'تم إنشاء روضة ' . $tenant->name . ' — مديرها: ' . $tenant->email);
    }

    public function show(Tenant $tenant)
    {
        return view('platform.nurseries.show', [
            'tenant' => $tenant,
            'members' => $tenant->members()->get(),
            'roleNames' => $tenant->memberRoleNames(),
            'roles' => Role::where('tenant_id', $tenant->id)->where('name', '!=', 'Parent')->orderBy('name')->pluck('name'),
            'branches' => $tenant->branches()->orderBy('name')->get(),
            'isEntered' => $this->context->tenantId() === $tenant->id,
        ]);
    }

    public function edit(Tenant $tenant)
    {
        return view('platform.nurseries.edit', ['tenant' => $tenant]);
    }

    public function update(UpdateNurseryRequest $request, Tenant $tenant, CompressedImage $images)
    {
        $validated = [
            'name' => $request->validated('nursery_name'),
            'phone' => $request->validated('phone'),
        ];

        if ($logo = $request->file('logo')) {
            if ($tenant->logo_path) {
                Storage::disk('public')->delete($tenant->logo_path);
            }

            $validated['logo_path'] = $images->store($logo, 'logos', 512);
        }

        $tenant->update($validated);

        return redirect()->route('platform.nurseries.show', $tenant)
            ->with('success', 'تم تحديث بيانات ' . $tenant->name);
    }

    public function toggleActive(Tenant $tenant)
    {
        $tenant->update(['is_active' => ! $tenant->is_active]);

        return redirect()->route('platform.nurseries.show', $tenant)
            ->with('success', $tenant->is_active
                ? 'تم تفعيل ' . $tenant->name . ' — فريقها يستطيع الدخول من جديد'
                : 'تم إيقاف ' . $tenant->name . ' — فريقها لا يستطيع الدخول حتى التفعيل');
    }

    /** Step into a nursery: the platform owner then works inside it like a member of it. */
    public function enter(Request $request, Tenant $tenant)
    {
        $request->session()->put('tenant_id', $tenant->id);
        $request->session()->forget(['branch_id', 'outside_nursery']);

        return redirect()->route('dashboard')
            ->with('success', 'أنت الآن داخل ' . $tenant->name);
    }

    /** Step out of every nursery: the choice is kept, so the account's own nursery does not pull the owner back in. */
    public function leave(Request $request)
    {
        $request->session()->forget(['tenant_id', 'branch_id']);
        $request->session()->put('outside_nursery', true);

        return redirect()->route('dashboard')->with('success', 'أنت الآن خارج الحضانات');
    }

    public function destroy(Request $request, Tenant $tenant)
    {
        $name = $tenant->name;
        $tenant->delete();

        // A removed nursery can't be the one the platform owner is standing in.
        if ($request->session()->get('tenant_id') == $tenant->id) {
            $request->session()->forget(['tenant_id', 'branch_id']);
        }

        return redirect()->route('platform.nurseries.index')
            ->with('success', 'تم حذف ' . $name . ' — لن يستطيع فريقها الدخول');
    }
}
