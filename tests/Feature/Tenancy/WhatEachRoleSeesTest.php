<?php

namespace Tests\Feature\Tenancy;

use App\Models\Child;
use App\Models\FeeInvoice;
use App\Models\Medication;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

/** Opening a page is one permission; each thing on it follows its own. */
class WhatEachRoleSeesTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    private const SECTIONS = ['medical' => 'ASTHMA-NOTE', 'allergies' => 'PEANUT-ALLERGY', 'medicine' => 'VENTOLIN', 'attendance' => 'حضور آخر 10 أيام',
        'evaluations' => 'التقييمات الأخيرة', 'photos' => 'آخر الصور', 'invoices' => 'لا فواتير بعد'];

    private Child $child;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
        $this->child = app(TenantContext::class)->runFor($this->tenant, null, function () {
            $child = Child::create(['name' => 'Omar', 'birth_date' => '2022-04-01', 'gender' => 'male', 'parent_id' => $this->parent->id, 'stage_id' => $this->stageId,
                'classroom_id' => $this->classroomId, 'enrollment_date' => '2026-09-01', 'status' => 'active', 'medical_notes' => 'ASTHMA-NOTE', 'allergies' => 'PEANUT-ALLERGY']);
            Medication::create(['child_id' => $child->id, 'name' => 'VENTOLIN', 'dose' => '1', 'times' => 'noon', 'start_date' => '2026-12-01', 'is_active' => true, 'recorded_by' => $this->admin->id]);

            return $child;
        });
    }

    public function test_each_role_reads_only_its_parts_of_a_childs_file(): void
    {
        $care = ['medical', 'allergies', 'medicine'];
        $expected = [
            'Manager' => [...$care, 'attendance', 'evaluations', 'photos', 'invoices'],
            'Accountant' => ['invoices'],
            'Teacher' => [...$care, 'attendance', 'evaluations', 'photos'],
            'Supervisor' => [...$care, 'attendance', 'evaluations', 'photos'],
            'Nurse' => [...$care, 'attendance'],
            'Driver' => ['allergies', 'attendance'],
        ];

        foreach ($expected as $role => $sections) {
            $html = $this->actingAs($this->accountInNursery(strtolower($role).'@alnoor.test', $role))->get(route('admin.children.show', $this->child))->assertOk()->getContent();
            $seen = array_keys(array_filter(self::SECTIONS, fn (string $mark) => str_contains($html, $mark)));

            $this->assertSame($sections, $seen, "{$role} on the child's file");
        }
    }

    public function test_salaries_the_guardian_list_and_the_dashboard_follow_their_permissions(): void
    {
        $this->admin->update(['base_salary' => 7654]);
        $accounts = collect(['Manager', 'Accountant', 'Teacher', 'Nurse', 'Driver', 'Supervisor'])
            ->mapWithKeys(fn (string $role) => [$role => $this->accountInNursery(strtolower($role).'@alnoor.test', $role)]);

        $this->actingAs($accounts['Manager'])->get(route('admin.users.index'))->assertOk()->assertDontSee('7,654.00');
        $this->get(route('dashboard'))->assertOk()->assertSee('آخر التقييمات')->assertSee('الحركة المالية');
        $this->actingAs($accounts['Accountant'])->get(route('admin.users.index'))->assertOk()->assertSee('7,654.00');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('آخر التقييمات')->assertDontSee('حاضرون اليوم')->assertSee('الحركة المالية');

        foreach (['Manager' => 200, 'Accountant' => 200, 'Teacher' => 403, 'Nurse' => 403, 'Driver' => 403, 'Supervisor' => 403] as $role => $status) {
            $this->actingAs($accounts[$role])->get(route('admin.parents.index'))->assertStatus($status);
        }
    }

    public function test_a_guardian_never_reaches_another_guardians_child_or_invoice(): void
    {
        $invoice = app(TenantContext::class)->runFor($this->tenant, null, fn () => FeeInvoice::create(['invoice_number' => 'INV-000001', 'child_id' => $this->child->id,
            'amount' => 10, 'discount' => 0, 'total' => 10, 'due_date' => '2026-12-01', 'status' => 'pending']));
        $stranger = $this->accountInNursery('stranger@alnoor.test', 'Parent');

        $this->actingAs($stranger);
        foreach ([route('parent.children.show', $this->child), route('parent.invoices.show', $invoice), route('parent.invoices.print', $invoice), route('admin.children.show', $this->child)] as $url) {
            $this->get($url)->assertForbidden();
        }

        foreach (['attendance', 'care', 'evaluations', 'invoices'] as $page) {
            $this->get(route("parent.{$page}.index", ['child' => $this->child->id]))->assertOk()->assertDontSee('Omar')->assertDontSee('INV-000001');
        }

        $this->actingAs($this->parent)->get(route('parent.children.show', $this->child))->assertOk()->assertSee('Omar');
    }
}
