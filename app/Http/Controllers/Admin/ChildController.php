<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChildRequest;
use App\Http\Requests\UpdateChildRequest;
use App\Models\Child;
use App\Models\Classroom;
use App\Models\Stage;
use App\Models\User;
use App\Services\ChildService;
use App\Services\SavedChild;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ChildController extends Controller
{
    public function __construct(private ChildService $childService) {}

    public function index(Request $request)
    {
        $children = $this->childService->getFilteredChildren($request->only(['search', 'stage_id', 'classroom_id', 'status']));

        return view('admin.children.index', [
            'children' => $children,
            'stages' => Stage::active()->get(),
            'classrooms' => Classroom::where('is_active', true)->with('stage')->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.children.create', $this->formContext());
    }

    public function store(StoreChildRequest $request)
    {
        $saved = $this->childService->createChild($this->withPickupCode($request->validated()));

        return $this->saved($saved, route('admin.children.index'), 'تم إضافة الطفل بنجاح');
    }

    public function show(Child $child)
    {
        $child = $this->childService->getChildWithRelations($child->id);

        return view('admin.children.show', [
            'child' => $child,
            'pickups' => $child->authorizedPickups()->latest()->get(),
            'medications' => $child->medications()->with('recorder')->latest()->get(),
            'routeAssignment' => $child->routeAssignments()->active()->with(['busRoute', 'stop'])->first(),
        ]);
    }

    public function edit(Child $child)
    {
        return view('admin.children.edit', array_merge($this->formContext(), ['child' => $child]));
    }

    public function update(UpdateChildRequest $request, Child $child)
    {
        $saved = $this->childService->updateChild($child, $request->validated());

        return $this->saved($saved, route('admin.children.show', $saved->child), 'تم تحديث بيانات الطفل بنجاح');
    }

    public function destroy(Child $child)
    {
        $this->childService->deleteChild($child);

        return redirect()->route('admin.children.index')->with('success', 'تم حذف الطفل بنجاح');
    }

    /** Printable QR pickup card, one per child. */
    public function qrCard(Child $child)
    {
        return view('admin.children.qr-card', ['child' => $child]);
    }

    private function formContext(): array
    {
        return [
            'stages' => Stage::active()->get(),
            'classrooms' => Classroom::where('is_active', true)->with('stage')->orderBy('name')->get(),
            'parents' => User::role('Parent')->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function withPickupCode(array $data): array
    {
        if (empty($data['pickup_code'])) {
            $data['pickup_code'] = strtoupper(Str::random(8));
        }

        return $data;
    }

    /** The redirect after a save, carrying a new guardian's credentials to the dialog that shows them once. */
    private function saved(SavedChild $saved, string $to, string $message): RedirectResponse
    {
        $redirect = redirect()->to($to)->with('success', $message);

        if ($saved->guardian !== null) {
            $redirect->with('guardian-credentials', [
                'name' => $saved->guardian->user->name,
                'phone' => $saved->guardian->user->phone,
                'password' => $saved->guardian->password,
            ]);
        }

        return $redirect;
    }
}
