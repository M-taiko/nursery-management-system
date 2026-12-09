<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterNurseryRequest;
use App\Models\User;
use App\Tenancy\CreateNursery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /** Registration = onboarding a brand new nursery (tenant + first branch + Admin). */
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterNurseryRequest $request, CreateNursery $createNursery): RedirectResponse
    {
        $validated = $request->validated();
        $tenant = $createNursery($validated);

        Auth::login(User::allTenants()->where('email', $validated['email'])->firstOrFail());

        return redirect(route('dashboard', absolute: false))
            ->with('success', 'تم إنشاء روضة ' . $tenant->name . ' بنجاح — مرحباً بك!');
    }
}
