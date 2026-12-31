<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Only the platform owner opens a nursery: nobody signs themselves up. */
class NoPublicSignUpTest extends TestCase
{
    use RefreshDatabase;

    public function test_nobody_signs_themselves_up(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'nursery_name' => 'Mine', 'branch_name' => 'Main', 'name' => 'Me', 'email' => 'me@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertSame(0, Tenant::count());
        $this->get('/login')->assertOk()->assertDontSee('register');
    }
}
