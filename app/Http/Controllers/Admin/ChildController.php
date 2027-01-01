<?php

namespace App\Http\Controllers\Admin;

use App\Models\BusRoute;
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

    public function show(Request $request, Child $child)
    {
        $child = $this->childService->getChildWithRelations($child->id);

        return view('admin.children.show', [
            'child' => $child,
            'sees' => $this->sectionsFor($request->user()),
            'pickups' => $child->authorizedPickups()->latest()->get(),
            'medications' => $child->medications()->with('recorder')->latest()->get(),
            'routeAssignment' => $child->routeAssignments()->active()->with(['busRoute', 'stop'])->first(),
            'busPlaces' => $request->user()->can('manage transport') ? $this->busPlaces() : [],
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

    /**
     * Opening a child's file is one permission; each part of it belongs to another.
     * An accountant bills the child without reading its medicines or evaluations.
     *
     * @return array<string, bool>
     */
    private function sectionsFor(User $user): array
    {
        $looksAfter = $user->canAny(['view care logs', 'manage medications', 'manage children']);

        return [
            'care' => $looksAfter,
            // Whoever rides the bus with the child must know this too.
            'allergies' => $looksAfter || $user->can('record trips'),
            'attendance' => $user->can('view attendance'),
            'evaluations' => $user->can('view evaluations'),
            'photos' => $user->canAny(['view child photos', 'manage child photos']),
            'transport' => $user->can('view transport'),
        ];
    }

    /** Every place a child can board: each active route, alone and with each of its stops. @return array<string, string> */
    private function busPlaces(): array
    {
        return BusRoute::active()->with('stops')->orderBy('name')->get()
            // mapWithKeys, not flatMap: the latter renumbers the route ids.
            ->mapWithKeys(fn (BusRoute $route) => [
                (string) $route->id => $route->name . ' — بدون محطة',
                ...$route->stops->mapWithKeys(fn ($stop) => ["{$route->id}:{$stop->id}" => $route->name . ' — ' . $stop->name])->all(),
            ])->all();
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
