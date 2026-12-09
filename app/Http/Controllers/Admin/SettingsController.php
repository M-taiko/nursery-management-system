<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateTenantSettingsRequest;
use App\Services\CompressedImage;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function __construct(private TenantContext $context) {}

    public function edit()
    {
        abort_unless($this->context->tenant() !== null, 404);

        return view('admin.settings.edit', ['tenant' => $this->context->tenant()]);
    }

    public function update(UpdateTenantSettingsRequest $request, CompressedImage $images)
    {
        $tenant = $this->context->tenant();
        abort_unless($tenant !== null, 404);

        $validated = $request->validated();

        if ($request->hasFile('logo')) {
            if ($tenant->logo_path) {
                Storage::disk('public')->delete($tenant->logo_path);
            }

            $validated['logo_path'] = $images->store($request->file('logo'), 'logos', 512);
        }

        $tenant->update($validated);

        return redirect()->route('admin.settings.edit')
            ->with('success', 'تم حفظ إعدادات الروضة');
    }
}
