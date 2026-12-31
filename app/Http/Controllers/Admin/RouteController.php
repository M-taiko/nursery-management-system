<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRouteStopRequest;
use App\Http\Requests\StoreBusRouteRequest;
use App\Http\Requests\UpdateBusRouteRequest;
use App\Models\BusRoute;
use App\Models\RouteStop;
use App\Models\User;
use Illuminate\Http\Request;

class RouteController extends Controller
{
    public function index(Request $request)
    {
        $routes = BusRoute::query()
            ->with(['driver', 'supervisor', 'stops'])
            ->withCount(['assignments as riders_count' => fn ($q) => $q->where('is_active', true)])
            ->when($request->input('search'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('vehicle_plate', 'like', "%{$term}%")))
            ->orderBy('name')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.routes.index', ['routes' => $routes]);
    }

    public function create()
    {
        return view('admin.routes.create', $this->formContext());
    }

    public function store(StoreBusRouteRequest $request)
    {
        $route = BusRoute::create($request->validated());

        return redirect()->route('admin.routes.show', $route)
            ->with('success', 'تم إنشاء خط «' . $route->name . '» — أضف المحطات الآن');
    }

    public function show(Request $request, BusRoute $route)
    {
        $route->load([
            'driver',
            'supervisor',
            'stops' => fn ($q) => $q->withCount('assignments')->orderBy('stop_order'),
            'assignments' => fn ($q) => $q->where('is_active', true)->orderBy('created_at'),
            'assignments.child.classroom',
            'assignments.stop',
        ]);

        return view('admin.routes.show', ['route' => $route]);
    }

    public function edit(BusRoute $route)
    {
        return view('admin.routes.edit', ['route' => $route] + $this->formContext());
    }

    public function update(UpdateBusRouteRequest $request, BusRoute $route)
    {
        $route->update($request->validated());

        return redirect()->route('admin.routes.show', $route)
            ->with('success', 'تم تحديث خط «' . $route->name . '»');
    }

    public function destroy(BusRoute $route)
    {
        $name = $route->name;
        $route->delete();

        return redirect()->route('admin.routes.index')
            ->with('success', 'تم حذف خط «' . $name . '»');
    }

    public function storeStop(StoreRouteStopRequest $request, BusRoute $route)
    {
        $validated = $request->validated();
        $validated['stop_order'] ??= (int) $route->stops()->max('stop_order') + 1;

        $route->stops()->create($validated);

        return redirect()->route('admin.routes.show', $route)
            ->with('success', 'تمت إضافة محطة ' . $validated['name']);
    }

    public function destroyStop(Request $request, RouteStop $stop)
    {
        // Reached by id alone: the stop must be on a route of this nursery.
        $route = $stop->route ?? abort(404);
        $name = $stop->name;
        $stop->delete();

        return redirect()->route('admin.routes.show', $route)
            ->with('success', 'تم حذف محطة ' . $name);
    }

    private function formContext(): array
    {
        $staff = User::query()
            ->where(fn ($q) => $q->whereNull('is_super_admin')->orWhere('is_super_admin', false))
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Parent'))
            ->orderBy('name')
            ->get();

        return ['staff' => $staff];
    }
}
