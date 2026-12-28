<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResetParentPasswordRequest;
use App\Http\Requests\StoreParentRequest;
use App\Http\Requests\UpdateParentRequest;
use App\Models\User;
use App\Services\ParentAccountService;
use Illuminate\Http\Request;

class ParentAccountController extends Controller
{
    public function __construct(private ParentAccountService $guardians) {}

    public function index(Request $request)
    {
        $parents = User::role('Parent')
            ->when($request->input('search'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")))
            ->with('children.classroom')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.parents.index', ['parents' => $parents]);
    }

    public function create()
    {
        return view('admin.parents.create', ['parent' => new User]);
    }

    public function store(StoreParentRequest $request)
    {
        $guardian = $this->guardians->createGuardian($request->validated());

        return redirect()->route('admin.parents.index')
            ->with('success', 'تم إنشاء حساب ولي الأمر '.$guardian->user->name)
            ->with('guardian-credentials', [
                'name' => $guardian->user->name,
                'phone' => $guardian->user->phone,
                'password' => $guardian->password,
            ]);
    }

    public function edit(User $parent)
    {
        return view('admin.parents.edit', ['parent' => $this->guardian($parent)]);
    }

    public function update(UpdateParentRequest $request, User $parent)
    {
        $this->guardian($parent);

        $parent->update([
            ...$request->safe()->only(['name', 'phone', 'email']),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.parents.index')->with('success', 'تم تحديث بيانات '.$parent->name);
    }

    public function resetPassword(ResetParentPasswordRequest $request, User $user)
    {
        $parent = $this->guardian($user);

        return back()
            ->with('success', 'تم تعيين كلمة مرور جديدة لـ '.$parent->name)
            ->with('guardian-credentials', [
                'name' => $parent->name,
                'phone' => $parent->phone,
                'password' => $this->guardians->resetPassword($parent),
            ]);
    }

    /** A parent account of this nursery; staff and other nurseries' people are not addressed here. */
    private function guardian(User $user): User
    {
        abort_unless($user->hasRole('Parent'), 404);

        return $user;
    }
}
