<?php

namespace Tests\Feature\Parents;

use App\Models\Child;
use App\Models\User;
use App\Tenancy\NurseryMembership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

/** Guardians sign in with their phone number, and the admin creates the account either on its own or beside a child. */
class ParentAccountsTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpNursery();
    }

    public function test_an_admin_creates_a_guardian_who_signs_in_with_their_phone(): void
    {
        $this->actingAs($this->admin)->from(route('admin.parents.create'))
            ->post(route('admin.parents.store'), [
                'name' => 'Noha Samir',
                'phone' => '01001234567',
                'password' => 'parent-pass-1',
            ])
            ->assertRedirect(route('admin.parents.index'))
            ->assertSessionHas('guardian-credentials', fn ($credentials) => $credentials['password'] === 'parent-pass-1'
                && $credentials['phone'] === '01001234567');

        $guardian = User::withoutGlobalScopes()->where('phone', '01001234567')->firstOrFail();

        $this->assertNull($guardian->email);
        $this->assertSame('Parent', app(NurseryMembership::class)->roleIn($guardian, $this->tenant->id));

        $this->attemptLogin(['email' => '01001234567', 'password' => 'parent-pass-1'])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticatedAs($guardian);
    }

    public function test_a_phone_number_typed_with_its_country_code_still_signs_in(): void
    {
        $this->actingAs($this->admin)->post(route('admin.parents.store'), [
            'name' => 'Noha Samir', 'phone' => '01001234567', 'password' => 'parent-pass-1',
        ]);

        $this->attemptLogin(['email' => '+20 100 123 4567', 'password' => 'parent-pass-1'])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_a_phone_number_held_by_another_account_is_refused(): void
    {
        $this->actingAs($this->admin)->from(route('admin.parents.create'))
            ->post(route('admin.parents.store'), [
                'name' => 'Noha Samir', 'phone' => '01001234567', 'password' => 'parent-pass-1',
            ])
            ->assertRedirect(route('admin.parents.index'));

        $this->actingAs($this->admin)->from(route('admin.parents.create'))
            ->post(route('admin.parents.store'), [
                'name' => 'Someone Else', 'phone' => '+201001234567',
            ])
            ->assertSessionHasErrors(['phone']);
    }

    public function test_a_guardian_without_a_password_gets_one_that_is_shown_once(): void
    {
        $this->actingAs($this->admin)->post(route('admin.parents.store'), ['name' => 'Noha Samir', 'phone' => '01001234567'])
            ->assertSessionHas('guardian-credentials');

        $password = session('guardian-credentials')['password'];

        $this->attemptLogin(['email' => '01001234567', 'password' => $password])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_a_guardian_is_created_as_the_child_is_saved(): void
    {
        $this->actingAs($this->admin)->post(route('admin.children.store'), [
            'name' => 'Layla Adel', 'birth_date' => '2022-04-01', 'gender' => 'female',
            'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId,
            'enrollment_date' => '2026-12-28', 'status' => 'active',
            'guardian' => ['mode' => 'new', 'name' => 'Hoda Adel', 'phone' => '01123456789', 'password' => 'guard-pass-1'],
        ])
            ->assertRedirect(route('admin.children.index'))
            ->assertSessionHas('guardian-credentials', fn ($credentials) => $credentials['name'] === 'Hoda Adel');

        $guardian = User::withoutGlobalScopes()->where('phone', '01123456789')->firstOrFail();
        $child = Child::withoutGlobalScopes()->where('name', 'Layla Adel')->firstOrFail();

        $this->assertSame($guardian->id, $child->parent_id);
        $this->assertSame('Parent', app(NurseryMembership::class)->roleIn($guardian, $this->tenant->id));
    }

    public function test_a_child_keeps_its_existing_guardian_when_none_is_typed_in(): void
    {
        $this->actingAs($this->admin)->post(route('admin.children.store'), [
            'name' => 'Omar Adel', 'birth_date' => '2022-04-01', 'gender' => 'male',
            'parent_id' => $this->parent->id,
            'stage_id' => $this->stageId, 'classroom_id' => $this->classroomId,
            'enrollment_date' => '2026-12-28', 'status' => 'active',
            'guardian' => ['mode' => 'new', 'name' => '', 'phone' => ''],
        ])
            ->assertRedirect(route('admin.children.index'));

        $this->assertSame($this->parent->id, Child::withoutGlobalScopes()->where('name', 'Omar Adel')->value('parent_id'));
    }

    public function test_a_guardian_sees_their_children_and_invoices_after_a_phone_login(): void
    {
        $this->parent->update(['phone' => '01005556667']);

        $this->attemptLogin(['email' => '01005556667', 'password' => 'password'])->assertRedirect(route('dashboard', absolute: false));

        $this->get(route('parent.children.index'))->assertOk();
        $this->get(route('parent.invoices.index'))->assertOk();
    }

    public function test_resetting_a_password_replaces_the_old_one(): void
    {
        $this->parent->update(['phone' => '01005556667']);

        $this->actingAs($this->admin)->from(route('admin.parents.index'))
            ->post(route('admin.parents.reset-password', $this->parent))
            ->assertRedirect(route('admin.parents.index'));

        $password = session('guardian-credentials')['password'];

        $this->attemptLogin(['email' => '01005556667', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->attemptLogin(['email' => '01005556667', 'password' => $password])->assertRedirect(route('dashboard', absolute: false));
    }

    /** actingAs() keeps its account on the guard; a guest login needs the guard emptied first. */
    private function attemptLogin(array $credentials): \Illuminate\Testing\TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->post('/login', $credentials);
    }

    public function test_staff_accounts_are_not_addressed_as_guardians(): void
    {
        $this->actingAs($this->admin)->get(route('admin.parents.edit', $this->admin))->assertNotFound();
    }
}
