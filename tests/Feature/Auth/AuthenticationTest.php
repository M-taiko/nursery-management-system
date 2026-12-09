<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $response = $this->post('/login', [
            'email' => $this->nurseryMember()->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_an_account_that_belongs_to_no_nursery_is_refused(): void
    {
        $user = User::create(['name' => 'Orphan', 'email' => 'orphan@test.test', 'password' => 'password']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertStatus(302);

        $this->assertGuest();
    }

    /** Every account works inside a nursery it holds a role in; none exists outside one. */
    private function nurseryMember(): User
    {
        $nursery = \App\Models\Tenant::create(['name' => 'Nursery', 'slug' => 'nursery', 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
        app(\Database\Seeders\RolesAndPermissionsSeeder::class)->seedPermissions();
        app(\Database\Seeders\RolesAndPermissionsSeeder::class)->seedRolesFor($nursery);

        $user = User::factory()->create(['tenant_id' => $nursery->id]);
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($nursery->id);
        $user->assignRole('Admin');

        return $user;
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
