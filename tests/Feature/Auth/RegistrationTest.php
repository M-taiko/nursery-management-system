<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $this->withoutExceptionHandling();
        $response = $this->post('/register', [
            'nursery_name' => 'روضة الاختبار',
            'branch_name' => 'المقر الرئيسي',
            'phone' => '01000000000',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();

        $user = User::allTenants()->where('email', 'test@example.com')->first();

        $tenant = Tenant::where('name', 'روضة الاختبار')->first();
        $this->assertNotNull($tenant);

        // Roles live per nursery: look the Admin role up inside the new nursery.
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
        $this->assertTrue($user->hasRole('Admin'));
        $this->assertSame($tenant->id, $user->tenant_id);
        $this->assertSame(1, $tenant->branches()->count());

        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
