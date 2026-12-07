<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterNurseryRequest;
use App\Models\Branch;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(private TenantContext $context) {}

    /** Registration = onboarding a brand new nursery (tenant + first branch + Admin). */
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterNurseryRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tenant = Tenant::create([
            'name' => $validated['nursery_name'],
            'slug' => $this->uniqueSlug($validated['nursery_name']),
            'locale' => 'ar',
            'currency' => 'EGP',
            'phone' => $validated['phone'] ?? null,
            'is_active' => true,
        ]);

        $branch = $tenant->branches()->create([
            'name' => $validated['branch_name'],
            'code' => 'MAIN',
            'is_active' => true,
        ]);

        app(RolesAndPermissionsSeeder::class)->seedPermissions();
        app(RolesAndPermissionsSeeder::class)->seedRolesFor($tenant);

        $this->context->runFor($tenant, null, function () use ($validated, $tenant) {
            app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'email_verified_at' => now(),
                'is_active' => true,
                'tenant_id' => $tenant->id,
                'branch_id' => null,
                'job_title' => 'مدير الروضة',
            ]);

            $user->assignRole('Admin');

            event(new Registered($user));

            Auth::login($user);
        });

        return redirect(route('dashboard', absolute: false))
            ->with('success', 'تم إنشاء روضة ' . $tenant->name . ' بنجاح — مرحباً بك!');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'nursery';
        $slug = $base;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = $base . '-' . Str::lower(Str::random(4));
        }

        return $slug;
    }
}
