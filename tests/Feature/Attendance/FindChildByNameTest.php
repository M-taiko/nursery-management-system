<?php

namespace Tests\Feature\Attendance;

use App\Models\Child;
use App\Models\ChildAttendance;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

class FindChildByNameTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
    }

    private function child(string $name, string $code): Child
    {
        return app(TenantContext::class)->runFor($this->tenant, $this->tenant->branches()->first(), fn () => Child::create([
            'name' => $name, 'birth_date' => '2022-01-01', 'gender' => 'male', 'parent_id' => $this->parent->id,
            'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-01-01',
            'status' => 'active', 'pickup_code' => $code,
        ]));
    }

    public function test_the_day_sheet_is_searched_by_name_or_code(): void
    {
        $this->child('Youssef Karim', 'AAAA1111');
        $this->child('Salma Hassan', 'BBBB2222');

        $this->actingAs($this->admin)->get('/admin/attendance?search=Youssef')->assertSee('Youssef Karim')->assertDontSee('Salma Hassan');
        $this->actingAs($this->admin)->get('/admin/attendance?search=bbbb')->assertSee('Salma Hassan')->assertDontSee('Youssef Karim');
    }

    public function test_a_name_at_the_gate_offers_the_matching_children_and_records_the_chosen_one(): void
    {
        $first = $this->child('Youssef Karim', 'AAAA1111');
        $second = $this->child('Youssef Hassan', 'BBBB2222');

        $this->actingAs($this->admin)->followingRedirects()->post('/admin/attendance/kiosk', ['code' => 'Youssef'])
            ->assertOk()->assertSee('Youssef Karim')->assertSee('Youssef Hassan');
        $this->assertSame(0, ChildAttendance::allTenants()->count());

        $this->post('/admin/attendance/kiosk', ['child_id' => $second->id])->assertSessionHas('success');
        $this->assertSame([$second->id], ChildAttendance::allTenants()->pluck('child_id')->all());

        $this->post('/admin/attendance/kiosk', ['code' => 'aaaa1111'])->assertSessionHas('success');
        $this->assertTrue(ChildAttendance::allTenants()->where('child_id', $first->id)->exists());
    }

    public function test_the_card_prints_the_photo_on_the_code(): void
    {
        $child = $this->child('Youssef Karim', 'AAAA1111');
        $child->update(['photo' => 'children/yousef.jpg']);

        $html = $this->actingAs($this->admin)->get("/admin/children/{$child->id}/qr-card")->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~app-qr-code">.*</svg>\s*<img src="[^"]*children/yousef\.jpg~s', $html);
    }
}
