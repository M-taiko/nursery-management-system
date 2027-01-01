<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignTransportRequest;
use App\Models\Child;
use App\Models\ChildRouteAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/** Puts a child on a bus route, or takes them off: the trips of the route list exactly these children. */
class ChildTransportController extends Controller
{
    public function update(AssignTransportRequest $request, Child $child): RedirectResponse
    {
        DB::transaction(function () use ($request, $child) {
            // A child rides one route at a time.
            $child->routeAssignments()->active()->update(['is_active' => false]);

            // The table keeps one row per child and route, removed ones included: an old place is taken up again.
            $place = ChildRouteAssignment::withTrashed()->firstOrNew([
                'child_id' => $child->id,
                'bus_route_id' => $request->validated('bus_route_id'),
            ]);

            $place->fill([
                'route_stop_id' => $request->validated('route_stop_id'),
                'direction' => $request->validated('direction'),
                'is_active' => true,
            ]);
            $place->deleted_at = null;
            $place->save();
        });

        return back()->with('success', 'تم إسناد ' . $child->name . ' إلى خط الباص');
    }

    public function destroy(Child $child): RedirectResponse
    {
        $child->routeAssignments()->active()->update(['is_active' => false]);

        return back()->with('success', 'لم يعد ' . $child->name . ' مسجلاً في خط الباص');
    }
}
