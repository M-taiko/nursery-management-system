<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** The bus side of a branch: its routes and stops, who rides them, and every trip of the last two weeks. */
final class TransportSeeder extends BulkTableSeeder
{
    private const ROUTES = [
        // [name, vehicle plate, stops]
        ['مسار الشمال', 'أ ب ج 1234', ['النادي الرياضي', 'الشارع الأول', 'المدرسة البيضاء', 'الميدان الرئيسي', 'مول النخيل']],
        ['مسار الجنوب', 'د هـ و 5678', ['السوق الشعبي', 'المسجد الكبير', 'الحديقة العامة', 'برج الأطباء']],
    ];

    private const WITHDRAWN_ROUTE = ['مسار إضافي', 'ز ح ط 9012', ['قرية الأمل', 'كوبري المطار', 'الأسواق التجارية']];

    private const TRIP_WEEKS = 2;

    private const MORNING = [7, 8];

    private const EVENING = [14, 15];

    public function seedRoutes(SeededBranch $branch): void
    {
        $id = $this->nextId('bus_routes');
        $stopId = $this->nextId('route_stops');
        $drivers = $branch->staffOf('Driver');
        $supervisors = $branch->staffOf('Supervisor');
        $openedAt = Carbon::instance($branch->branch->created_at);
        $rows = [];
        $stops = [];

        foreach ([...self::ROUTES, self::WITHDRAWN_ROUTE] as $position => [$name, $plate, $stopNames]) {
            $driver = $drivers[$position % count($drivers)];
            $supervisor = $supervisors[$position % count($supervisors)];
            $routeId = $id++;
            $active = $position < count(self::ROUTES);

            // The third route was tried for a term and then withdrawn.
            $rows[] = $this->entered([
                'id' => $routeId,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'name' => $name,
                'vehicle_plate' => $plate,
                'capacity' => Lottery::pick([14, 18, 24]),
                'driver_id' => $driver->id,
                'supervisor_id' => $supervisor->id,
                'driver_phone' => $this->phoneOf($driver->id),
                'supervisor_phone' => $this->phoneOf($supervisor->id),
                'is_active' => $active,
                'notes' => Lottery::percent(70) ? 'تتوقف الحافلة عند كل محطة دقيقتين' : null,
                'deleted_at' => $active ? null : $openedAt->copy()->addMonths(5),
            ], $openedAt);

            if ($active) {
                $branch->routeStops[$routeId] = [];
            }

            foreach ($stopNames as $order => $stopName) {
                $stops[] = $this->entered([
                    'id' => $stopId,
                    'bus_route_id' => $routeId,
                    'name' => $stopName,
                    'area' => Lottery::percent(70) ? $branch->branch->name : null,
                    'morning_time' => sprintf('%02d:%02d', 6 + intdiv($order * 2, 4), ($order * 20) % 60),
                    'evening_time' => sprintf('%02d:%02d', 14 + intdiv($order * 2, 4), ($order * 20) % 60),
                    'stop_order' => $order + 1,
                ], $openedAt);

                if ($active) {
                    $branch->routeStops[$routeId][] = $stopId;
                }

                $stopId++;
            }
        }

        $this->insert('bus_routes', $rows);
        $this->insert('route_stops', $stops);
    }

    /** Runs once the branch's children exist: hands each bus child a route and a stop, then drives two weeks of trips. */
    public function seedAssignmentsAndTrips(SeededBranch $branch): void
    {
        $this->seedAssignments($branch);
        $this->seedTrips($branch, now()->copy()->subWeeks(self::TRIP_WEEKS), now()->copy()->addDay());
    }

    private function seedAssignments(SeededBranch $branch): void
    {
        $id = $this->nextId('child_route_assignments');
        $routeIds = array_keys($branch->routeStops);
        $rows = [];

        foreach ($branch->busChildren as $child) {
            $routeId = $routeIds[$child->id % count($routeIds)];
            $stopIds = $branch->routeStops[$routeId];
            $child->busRouteId = $routeId;
            $child->busStopId = $stopIds[$child->id % count($stopIds)];

            $assignedAt = $child->enrolledAt->copy()->addDays(2);
            // A few families dropped the bus during the year and the assignment was removed.
            $dropped = Lottery::percent(4);

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'child_id' => $child->id,
                'bus_route_id' => $routeId,
                'route_stop_id' => $child->busStopId,
                'direction' => Lottery::pick(['both', 'both', 'both', 'morning', 'evening']),
                'is_active' => ! $dropped && $child->status === 'active' && Lottery::percent(95),
                'deleted_at' => $dropped ? $assignedAt->copy()->addMonths(Lottery::int(1, 6)) : null,
            ], $assignedAt);
        }

        $this->insert('child_route_assignments', $rows);
    }

    private function seedTrips(SeededBranch $branch, Carbon $from, Carbon $until): void
    {
        $tripId = $this->nextId('trips');
        $passengerId = $this->nextId('trip_passengers');
        $supervisor = $branch->firstOf('Supervisor');
        $riders = $this->ridersByRoute($branch);
        $trips = [];
        $passengers = [];

        // Tomorrow's trips are already on the board: whatever hour the seeder runs, "scheduled" is populated.
        foreach (Lottery::weekdays($from, $until) as $day) {
            $isHoliday = in_array($day->toDateString(), $branch->holidays, true);

            foreach ($branch->routeStops as $routeId => $stopIds) {
                foreach (['morning' => self::MORNING, 'evening' => self::EVENING] as $direction => [$startHour, $endHour]) {
                    $startedAt = $day->copy()->setTime($startHour, 0);
                    $endedAt = $day->copy()->setTime($endHour, Lottery::int(0, 25));

                    // Nothing runs on a closed day; a cancelled trip here and there keeps that state populated.
                    $status = match (true) {
                        $isHoliday => 'cancelled',
                        $endedAt->isFuture() => 'scheduled',
                        $startedAt->isFuture() => 'scheduled',
                        $startedAt->diffInMinutes(now()) < 60 => 'in_progress',
                        Lottery::percent(4) => 'cancelled',
                        default => 'completed',
                    };

                    $thisTrip = $tripId++;

                    $trips[] = $this->entered([
                        'id' => $thisTrip,
                        'tenant_id' => $this->tenantId(),
                        'branch_id' => $branch->id(),
                        'bus_route_id' => $routeId,
                        'trip_date' => $day->toDateString(),
                        'direction' => $direction,
                        'status' => $status,
                        'started_at' => in_array($status, ['completed', 'in_progress'], true) ? $startedAt : null,
                        'ended_at' => $status === 'completed' ? $endedAt : null,
                        'supervisor_id' => $supervisor->id,
                        'notes' => match ($status) {
                            'cancelled' => $isHoliday ? 'أُلغيت لأن الروضة مغلقة اليوم' : 'أُلغيت لعطل في الحافلة',
                            default => Lottery::percent(20) ? 'اصطحب ولي الأمر بطاقة الاستلام' : null,
                        },
                    ], $startedAt->isFuture() ? now() : $startedAt);

                    foreach ($riders[$routeId] ?? [] as $child) {
                        $passengers[] = $this->passenger($passengerId++, $thisTrip, $child, $stopIds, $direction, $status, $startedAt, $endedAt);
                    }
                }
            }
        }

        $this->insert('trips', $trips);
        $this->insert('trip_passengers', $passengers);
    }

    private function passenger(int $id, int $tripId, SeededChild $child, array $stopIds, string $direction, string $tripStatus, Carbon $startedAt, Carbon $endedAt): array
    {
        // Children ride both ways unless the family asked for one; the evening of a cancelled trip still waits.
        $status = match ($tripStatus) {
            'completed' => Lottery::percent(93) ? 'dropped' : 'picked',
            'in_progress' => Lottery::percent(50) ? 'picked' : 'waiting',
            default => 'waiting',
        };

        return $this->entered([
            'id' => $id,
            'trip_id' => $tripId,
            'child_id' => $child->id,
            'route_stop_id' => $child->busStopId ?: $stopIds[0],
            'status' => $status,
            'picked_at' => $status !== 'waiting' ? $startedAt->copy()->addMinutes(Lottery::int(5, 45)) : null,
            'dropped_at' => $status === 'dropped' ? $endedAt->copy()->subMinutes(Lottery::int(0, 10)) : null,
            'notes' => match ($child->id % 7) {
                0 => 'يجلس في المقعد الأمامي',
                3 => 'ينتظر ولي الأمر عند المحطة',
                default => null,
            },
        ], $startedAt);
    }

    /** @return array<int, array<int, SeededChild>> bus route id => the children assigned to it */
    private function ridersByRoute(SeededBranch $branch): array
    {
        $riders = [];

        foreach ($branch->busChildren as $child) {
            $riders[$child->busRouteId][] = $child;
        }

        return $riders;
    }

    private function phoneOf(int $userId): string
    {
        return DB::table('users')->where('id', $userId)->value('phone');
    }
}
