<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use App\Notifications\InvoiceIssuedNotification;
use App\Notifications\ParentNotification;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Notifications: an account reads its own, whatever its role; the platform owner reads what every nursery sent. */
class PlatformNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Tenant $alNoor;

    private Tenant $alHaqq;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolesAndPermissionsSeeder::class)->seedPermissions();

        foreach (['Al Noor' => 'alnoor', 'Al Haqq' => 'alhaqq'] as $name => $slug) {
            $tenant = Tenant::create(['name' => $name, 'slug' => $slug, 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
            app(RolesAndPermissionsSeeder::class)->seedRolesFor($tenant);
        }

        $this->alNoor = Tenant::where('slug', 'alnoor')->firstOrFail();
        $this->alHaqq = Tenant::where('slug', 'alhaqq')->firstOrFail();

        $this->owner = User::create([
            'name' => 'Owner', 'email' => 'owner@x.test', 'password' => 'password',
            'email_verified_at' => now(), 'is_super_admin' => true, 'tenant_id' => null,
        ]);
    }

    /** A parent in one nursery, told something inside it. */
    private function notifyParentIn(Tenant $nursery, string $email, string $message): User
    {
        $parent = User::create(['name' => 'Parent ' . $nursery->slug, 'email' => $email, 'password' => 'password', 'email_verified_at' => now()]);
        app(NurseryMembership::class)->assign($parent, $nursery->id, 'Parent');

        $parent->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => InvoiceIssuedNotification::class,
            'data' => ['kind' => 'invoice_issued', 'nursery_id' => $nursery->id, 'invoice' => $message, 'total' => 100, 'child' => 'A Child', 'due' => '2026-12-10'],
        ]);

        return $parent;
    }

    public function test_the_owner_reads_what_every_nursery_sent(): void
    {
        $this->notifyParentIn($this->alNoor, 'noor-parent@x.test', 'INV-NOOR');
        $this->notifyParentIn($this->alHaqq, 'haqq-parent@x.test', 'INV-HAQQ');

        $this->actingAs($this->owner);
        $this->get(route('platform.notifications.index'))->assertOk()
            ->assertSee('noor-parent@x.test')->assertSee('haqq-parent@x.test')
            ->assertSee('Al Noor')->assertSee('Al Haqq')
            ->assertSee('INV-NOOR')->assertSee('INV-HAQQ')->assertSee('جديد');

        $this->get(route('platform.notifications.index', ['nursery' => $this->alHaqq->id]))->assertOk()
            ->assertSee('INV-HAQQ')->assertDontSee('INV-NOOR');

        $this->get(route('platform.notifications.index', ['search' => 'noor-parent']))->assertOk()
            ->assertSee('INV-NOOR')->assertDontSee('haqq-parent@x.test');
    }

    public function test_an_account_reads_only_its_own_notifications_whatever_its_role(): void
    {
        $noorParent = $this->notifyParentIn($this->alNoor, 'noor-parent@x.test', 'INV-NOOR');
        $this->notifyParentIn($this->alHaqq, 'haqq-parent@x.test', 'INV-HAQQ');

        // A parent: their own, in their own nursery's page.
        $this->actingAs($noorParent);
        $this->get(route('notifications.index'))->assertOk()->assertSee('INV-NOOR')->assertDontSee('INV-HAQQ');

        // Not the platform's view of everyone's.
        $this->get(route('platform.notifications.index'))->assertForbidden();
    }

    public function test_a_sent_notification_carries_the_nursery_it_happened_in(): void
    {
        // A parent may hold children in more than one nursery: each message knows which one it is about.
        $message = new class extends ParentNotification
        {
            public function kind(): string
            {
                return 'invoice_issued';
            }

            public function payload(): array
            {
                return [];
            }
        };

        $sent = app(TenantContext::class)->runFor($this->alNoor, null, fn () => $message->toArray(new User));

        $this->assertSame($this->alNoor->id, $sent['nursery_id']);
    }
}
