<?php

namespace Tests\Feature\Admin;

use App\Models\BusRoute;
use App\Models\Child;
use App\Models\ChildRouteAssignment;
use App\Models\TripPassenger;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

class ChildTransportTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    private BusRoute $north;

    private BusRoute $south;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
        [$this->north, $this->south] = $this->inNursery(fn () => array_map(
            fn ($name) => BusRoute::create(['name' => $name, 'vehicle_plate' => $name, 'capacity' => 1, 'is_active' => true]), ['North', 'South'],
        ));
    }

    public function test_a_child_put_on_a_route_rides_its_trips_and_may_change_or_leave(): void
    {
        $child = $this->child('Omar');
        $stop = $this->south->stops()->create(['name' => 'Square', 'stop_order' => 1]);
        $this->actingAs($this->admin);

        $this->get(route('admin.children.show', $child))->assertOk()
            ->assertSee('value="'.$this->north->id.'"', escape: false)->assertSee('value="'.$this->south->id.':'.$stop->id.'"', escape: false);

        $this->assign($child, (string) $this->north->id)->assertSessionHasNoErrors();
        $this->assign($child, $this->south->id.':'.$stop->id, 'morning')->assertSessionHasNoErrors();

        $active = ChildRouteAssignment::allTenants()->where('is_active', true)->sole();
        $this->assertSame([$this->south->id, $stop->id], [$active->bus_route_id, $active->route_stop_id]);

        $this->post(route('admin.trips.store'), ['bus_route_id' => $this->south->id, 'trip_date' => '2026-12-01', 'direction' => 'morning'])->assertSessionHasNoErrors();
        $this->assertSame($child->id, TripPassenger::sole()->child_id);

        $this->delete(route('admin.children.transport.destroy', $child))->assertSessionHas('success');
        $this->assign($child, (string) $this->south->id)->assertSessionHasNoErrors();
        $this->assertSame(1, ChildRouteAssignment::allTenants()->where('is_active', true)->count());
    }

    public function test_a_full_bus_a_foreign_stop_and_a_driver_are_refused(): void
    {
        $this->actingAs($this->admin);
        $this->assign($this->child('Omar'), (string) $this->north->id)->assertSessionHasNoErrors();
        $late = $this->child('Sara');
        $stop = $this->south->stops()->create(['name' => 'Square', 'stop_order' => 1]);

        $this->assign($late, (string) $this->north->id)->assertSessionHasErrors('bus_route_id');
        $this->assign($late, $this->north->id.':'.$stop->id)->assertSessionHasErrors('route_stop_id');

        $this->actingAs($this->accountInNursery('driver@alnoor.test', 'Driver'));
        $this->assign($late, (string) $this->south->id)->assertForbidden();
    }

    private function assign(Child $child, string $place, string $direction = 'both')
    {
        return $this->put(route('admin.children.transport.update', $child), ['place' => $place, 'direction' => $direction]);
    }

    private function inNursery(callable $callback): mixed
    {
        return app(TenantContext::class)->runFor($this->tenant, null, $callback);
    }

    private function child(string $name): Child
    {
        return $this->inNursery(fn () => Child::create(['name' => $name, 'birth_date' => '2022-04-01', 'gender' => 'male', 'parent_id' => $this->parent->id,
            'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-09-01', 'status' => 'active']));
    }
}
