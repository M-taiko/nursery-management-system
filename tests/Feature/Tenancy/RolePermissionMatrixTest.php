<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Nav;
use App\Support\RoutePermissions;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Every staff role against every gated page: the admin and platform routes
 * open only to the roles whose permissions cover them, the staff portals stay
 * role-bound, and the sidebar lists only pages that will not answer 403.
 */
class RolePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = ['Admin', 'Manager', 'Accountant', 'Teacher', 'Supervisor', 'Nurse', 'Driver', 'Parent'];

    /** @var array<string, User> */
    private array $staff = [];

    private User $platformOwner;

    protected function setUp(): void
    {
        parent::setUp();

        app(RolesAndPermissionsSeeder::class)->seedPermissions();

        $tenant = Tenant::create(['name' => 'Matrix', 'slug' => 'matrix', 'locale' => 'ar', 'currency' => 'EGP', 'is_active' => true]);
        app(RolesAndPermissionsSeeder::class)->seedRolesFor($tenant);

        foreach (self::ROLES as $role) {
            $user = User::create([
                'name' => $role, 'email' => strtolower($role) . '@matrix.test', 'password' => 'password',
                'email_verified_at' => now(), 'tenant_id' => $tenant->id,
            ]);

            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);
            $user->assignRole($role);

            $this->staff[$role] = $user;
        }

        $this->platformOwner = User::create([
            'name' => 'Owner', 'email' => 'owner@matrix.test', 'password' => 'password',
            'email_verified_at' => now(), 'is_super_admin' => true, 'tenant_id' => $tenant->id,
        ]);
    }

    /** @return array<string, array{0: string, 1: string}> route name => [method, url], with path parameters filled */
    private function gatedRoutes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();

            if ($name === null || ! str_starts_with($name, 'admin.') && ! str_starts_with($name, 'platform.') && ! str_starts_with($name, 'teacher.') && ! str_starts_with($name, 'parent.')) {
                continue;
            }

            $method = collect($route->methods())->first(fn (string $method) => $method !== 'HEAD');
            // Points at no record: a gated route answers 403 before it looks, an open one 404, and nothing gets changed.
            $url = preg_replace('/\{[^}]+\}/', '999999', $route->uri());

            $routes[$name] = [$method, '/' . $url];
        }

        return $routes;
    }

    private function isAllowed(User $user, string $routeName): bool
    {
        if ($user->is_super_admin) {
            // ...every gate but the parent portal, which is one parent's own children.
            return ! str_starts_with($routeName, 'parent.');
        }

        $prefix = explode('.', $routeName, 2)[0];
        $portalRoles = ['teacher' => ['Teacher', 'Supervisor', 'Nurse', 'Driver'], 'parent' => ['Parent']][$prefix] ?? null;

        if ($portalRoles !== null && ! $user->hasAnyRole($portalRoles)) {
            return false;
        }

        // Inside the teacher portal each page and action asks for its own permission on top of the portal role.
        if ($portalRoles !== null && $prefix === 'teacher') {
            $permissions = RoutePermissions::for($routeName);

            return $permissions === null || $user->canAny($permissions);
        }

        if ($portalRoles !== null) {
            return true;
        }

        if ($prefix === 'platform') {
            return false;
        }

        if ($user->hasRole('Parent')) {
            return false;
        }

        $permissions = RoutePermissions::for($routeName);

        return $permissions === null || $user->canAny($permissions);
    }

    public function test_every_role_meets_exactly_its_gate_on_every_page(): void
    {
        $violations = [];

        foreach (['owner' => $this->platformOwner] + $this->staff as $role => $user) {
            foreach ($this->gatedRoutes() as $routeName => [$method, $url]) {
                $this->actingAs($user);

                $status = $this->call($method, $url)->getStatusCode();
                $allowed = $this->isAllowed($user, $routeName);

                // A record route answers 404 for a missing record before any gate runs; that keeps the record just as well.
                $denied = str_contains($url, '999999') ? [403, 404] : [403];

                if ($allowed ? in_array($status, [403, 500], true) : ! in_array($status, $denied, true)) {
                    $violations[] = "$role $method $routeName → $status (expected " . ($allowed ? 'not 403' : '403') . ')';
                }
            }
        }

        $this->assertSame([], $violations, "Pages a role must not reach, or must reach:\n" . implode("\n", $violations));
    }

    public function test_business_rules_the_matrix_makes_explicit(): void
    {
        $cases = [
            // [role, method, route name, allowed]
            ['Teacher', 'GET', 'admin.children.index', true, null],
            ['Teacher', 'GET', 'admin.users.index', false, null],
            ['Teacher', 'DELETE', 'admin.users.destroy', false, 'user'],
            ['Teacher', 'GET', 'admin.settings.edit', false, null],
            ['Accountant', 'GET', 'admin.fees.index', true, null],
            ['Accountant', 'POST', 'admin.expenses.store', true, null],
            ['Accountant', 'GET', 'admin.users.edit', false, 'user'],
            ['Accountant', 'GET', 'admin.settings.edit', false, null],
            ['Manager', 'GET', 'admin.users.index', true, null],
            ['Manager', 'GET', 'admin.users.create', false, null],
            ['Manager', 'PUT', 'admin.users.update', false, 'user'],
            ['Manager', 'POST', 'admin.expenses.store', false, null],
            ['Manager', 'GET', 'admin.reports.finance', true, null],
            ['Admin', 'GET', 'admin.users.create', true, null],
            ['Admin', 'DELETE', 'admin.users.destroy', true, 'user'],
            ['Admin', 'GET', 'admin.settings.edit', true, null],
            ['Admin', 'GET', 'platform.nurseries.index', false, null],
            ['Parent', 'GET', 'admin.children.index', false, null],
            ['Parent', 'GET', 'admin.attendance.index', false, null],
            ['Parent', 'GET', 'parent.children.index', true, null],
            ['Driver', 'GET', 'admin.trips.index', true, null],
            ['Driver', 'GET', 'admin.users.index', false, null],
            ['Nurse', 'GET', 'teacher.children.index', true, null],
            ['Nurse', 'GET', 'admin.medications.index', true, null],
            ['Supervisor', 'GET', 'admin.medications.index', true, null],
        ];

        $routes = $this->gatedRoutes();

        // A real team member to aim the record routes at: a forbidden role must be refused, not "not found".
        $target = User::create([
            'name' => 'Target', 'email' => 'target@matrix.test', 'password' => 'password',
            'email_verified_at' => now(), 'tenant_id' => $this->staff['Admin']->tenant_id,
        ]);

        foreach ($cases as [$role, $method, $routeName, $allowed, $record]) {
            $this->assertArrayHasKey($routeName, $routes, "unknown route $routeName");

            $this->actingAs($this->staff[$role]);
            $status = $this->call($method, str_replace('999999', (string) $target->id, $routes[$routeName][1]))->getStatusCode();

            $allowed
                ? $this->assertNotSame(403, $status, "$role should reach $routeName")
                : $this->assertSame(403, $status, "$role must not reach $routeName");
        }
    }

    /** Every gate except the parent portal, which is one parent's own children and is closed to an owner who is not a parent. */
    public function test_the_platform_owner_passes_every_gate(): void
    {
        $denied = [];

        foreach ($this->gatedRoutes() as $routeName => [$method, $url]) {
            if (str_starts_with($routeName, 'parent.')) {
                continue;
            }

            $this->actingAs($this->platformOwner);
            $status = $this->call($method, $url)->getStatusCode();

            if (in_array($status, [403, 500], true)) {
                $denied[] = "$method $routeName → $status";
            }
        }

        $this->assertSame([], $denied, "Platform owner was turned away:\n" . implode("\n", $denied));
    }

    public function test_the_owner_outside_every_nursery_is_sent_into_one_before_nursery_pages(): void
    {
        $outside = User::create([
            'name' => 'Outside Owner', 'email' => 'outside@matrix.test', 'password' => 'password',
            'email_verified_at' => now(), 'is_super_admin' => true, 'tenant_id' => null,
        ]);

        $this->actingAs($outside);
        $this->get('/admin/children')->assertRedirect(route('platform.overview'));
        $this->get('/teacher/children')->assertRedirect(route('platform.overview'));

        // What spans the nurseries stays open: the platform's own pages and the audit trail.
        $this->get('/platform/users')->assertOk();
        $this->get('/platform/notifications')->assertOk();
        $this->get('/admin/audit')->assertOk();
    }

    public function test_the_parent_portal_is_closed_to_anyone_who_is_not_a_parent(): void
    {
        $this->actingAs($this->platformOwner);
        $this->get('/parent/children')->assertForbidden();

        $this->actingAs($this->staff['Teacher']);
        $this->get('/parent/children')->assertForbidden();
    }

    public function test_the_sidebar_lists_only_pages_the_role_can_open(): void
    {
        $this->actingAs($this->staff['Teacher']);
        $this->assertNotContains('admin.users.index', $this->navRoutes($this->staff['Teacher']));
        $this->actingAs($this->staff['Accountant']);
        $this->assertNotContains('admin.settings.edit', $this->navRoutes($this->staff['Accountant']));
        $this->actingAs($this->staff['Admin']);
        $this->assertNotContains('platform.nurseries.index', $this->navRoutes($this->staff['Admin']));

        // Notifications are the account's own: every role keeps a way to them.
        foreach (['Admin', 'Driver', 'Parent'] as $role) {
            $this->actingAs($this->staff[$role]);
            $this->assertArrayHasKey('notifications.index', $this->navRoutes($this->staff[$role]));
        }
    }

    /**
     * The sidebar and the gates agree, both ways: every listed page opens (no
     * 403, no redirect, no error), and every page of an area a role may open is
     * listed — nothing reachable is hidden, nothing hidden is reachable.
     */
    public function test_the_sidebar_shows_exactly_the_pages_each_role_may_open(): void
    {
        $outside = User::create([
            'name' => 'Outside Owner', 'email' => 'outside@matrix.test', 'password' => 'password',
            'email_verified_at' => now(), 'is_super_admin' => true, 'tenant_id' => null,
        ]);

        $problems = [];

        foreach (['owner inside a nursery' => $this->platformOwner, 'owner outside every nursery' => $outside] + $this->staff as $role => $user) {
            $this->actingAs($user);
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->tenant_id);
            // One real request first: it is the middleware on it that puts the account in its nursery.
            $this->get('/dashboard');
            $listed = $this->navRoutes($user);

            foreach ($listed as $routeName => $label) {
                $status = $this->call('GET', Route::getRoutes()->getByName($routeName)->uri())->getStatusCode();

                if ($status !== 200) {
                    $problems[] = "$role is shown $routeName ($label) but it answers $status";
                }
            }

            foreach ($this->standalonePages() as $routeName => $uri) {
                $status = $this->call('GET', $uri)->getStatusCode();
                // A page that sends the reader on (a form, a record, "enter a nursery first") is not a place to list.
                $opens = $status === 200;
                $expected = isset($listed[$routeName]);

                if ($opens !== $expected) {
                    $problems[] = "$role: $routeName answers $status but " . ($expected ? 'is' : 'is not') . ' in the sidebar';
                }
            }
        }

        $this->assertSame([], $problems, implode("\n", $problems));
    }

    /**
     * Every GET page of the four areas that stands on its own (no record, no
     * form): the pages a sidebar is made of.
     *
     * @return array<string, string> route name => uri
     */
    private function standalonePages(): array
    {
        $pages = [];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName() ?? '';
            $uri = '/' . ltrim($route->uri(), '/');

            if (! in_array('GET', $route->methods(), strict: true) || str_contains($uri, '{')
                || ! collect(['admin.', 'teacher.', 'parent.', 'platform.'])->contains(fn (string $prefix) => str_starts_with($name, $prefix))
                || collect(['create', 'edit', 'show', 'print', 'qr-card', 'daily-report'])->contains(fn (string $suffix) => str_ends_with($name, '.' . $suffix))) {
                continue;
            }

            $pages[$name] = $uri;
        }

        return $pages;
    }

    /**
     * The sidebar's pages, keyed by route name: the href of each row matched
     * back to the route that serves it.
     *
     * @return array<string, string> route name => label
     */
    private function navRoutes(User $user): array
    {
        $model = app(Nav::class)->model($user);
        $rows = collect($model['modules'])
            ->flatMap(fn (array $module) => collect($module['loose'] ?? [])->merge(collect($module['sections'] ?? [])->flatMap(fn (array $section) => $section['items'])));
        $byPath = [];

        foreach (Route::getRoutes() as $route) {
            // A path shared by a list page and its store action belongs to the page.
            if ($route->getName() !== null && in_array('GET', $route->methods(), strict: true)) {
                $byPath['/' . ltrim($route->uri(), '/')] = $route->getName();
            }
        }

        return $rows->mapWithKeys(fn (array $item) => [$byPath[parse_url($item['href'], PHP_URL_PATH)] ?? $item['href'] => $item['label']])->all();
    }
}
