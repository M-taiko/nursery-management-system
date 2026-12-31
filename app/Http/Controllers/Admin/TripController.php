<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MarkPassengerRequest;
use App\Http\Requests\StoreTripRequest;
use App\Models\BusRoute;
use App\Models\Trip;
use App\Models\TripPassenger;
use App\Notifications\TripUpdateNotification;
use Illuminate\Http\Request;

class TripController extends Controller
{
    /** Day board: today's trips (or a chosen date) with their passenger manifests. */
    public function index(Request $request)
    {
        $validated = $request->validate(['date' => 'nullable|date']);
        $date = $validated['date'] ?? now()->toDateString();

        $trips = Trip::whereDate('trip_date', $date)
            ->with([
                'busRoute',
                'supervisor',
                'passengers.child.classroom',
                'passengers.stop',
            ])
            ->orderBy('direction')
            ->get();

        return view('admin.trips.index', [
            'trips' => $trips,
            'date' => $date,
            'routes' => BusRoute::active()->with('driver')->orderBy('name')->get(),
            'staff' => \App\Models\User::query()
                ->where(fn ($q) => $q->whereNull('is_super_admin')->orWhere('is_super_admin', false))
                ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Parent'))
                ->orderBy('name')
                ->get(),
        ]);
    }

    /** Creates a trip and seeds its manifest from the route's active assignments. */
    public function store(StoreTripRequest $request)
    {
        $validated = $request->validated();

        $trip = Trip::create([
            ...$validated,
            'status' => 'scheduled',
        ]);

        $trip->busRoute->assignments()
            ->where('is_active', true)
            ->whereHas('child', fn ($q) => $q->where('status', 'active'))
            ->with('child')
            ->get()
            ->each(function ($assignment) use ($trip) {
                if ($assignment->direction === 'both' || $assignment->direction === $trip->direction) {
                    $trip->passengers()->create([
                        'child_id' => $assignment->child_id,
                        'route_stop_id' => $assignment->route_stop_id,
                        'status' => 'waiting',
                    ]);
                }
            });

        return redirect()->route('admin.trips.index', ['date' => $trip->trip_date->toDateString()])
            ->with('success', 'تم إنشاء الرحلة بـ ' . $trip->passengers()->count() . ' طفلاً على خط «' . $trip->busRoute->name . '»');
    }

    /** Marks a child picked (morning) / dropped (evening) and notifies the parent. */
    public function markPassenger(MarkPassengerRequest $request, TripPassenger $passenger)
    {
        // Reached by id alone: the passenger must be on a trip of this nursery.
        abort_if($passenger->trip === null, 404);

        $validated = $request->validated();
        $event = $validated['action'] === 'picked' ? 'picked' : 'dropped';

        $passenger->update([
            'status' => $event,
            ($event === 'picked' ? 'picked_at' : 'dropped_at') => now(),
        ]);

        $passenger->child?->parent?->notify(new TripUpdateNotification($passenger, $event));

        return redirect()->route('admin.trips.index', ['date' => $passenger->trip->trip_date->toDateString()])
            ->with('success', ($event === 'picked' ? 'استقل ' : 'نزل ') . $passenger->child?->name . ' الباص');
    }
}
