<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTenantSettingsRequest;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function edit()
    {
        return view('admin.settings.edit', ['tenant' => $this->context->tenant()]);
    }

    public function update(UpdateTenantSettingsRequest $request)
    {
        $tenant = $this->context->tenant();
        $validated = $request->validated();

        if ($request->hasFile('logo')) {
            if ($tenant->logo_path) {
                Storage::disk('public')->delete($tenant->logo_path);
            }

            $validated['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $tenant->update($validated);

        return redirect()->route('admin.settings.edit')
            ->with('success', 'تم حفظ إعدادات الروضة');
    }
}
