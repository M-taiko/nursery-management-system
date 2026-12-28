<?php

namespace Database\Seeders;

use App\Auditing\AuditLogger;
use App\Models\Branch;
use App\Models\Tenant;
use App\Tenancy\TenantContext;
use Carbon\Carbon;
use Database\Seeders\Bulk\CatalogueSeeder;
use Database\Seeders\Bulk\ClassroomSeeder;
use Database\Seeders\Bulk\DailyRecordsSeeder;
use Database\Seeders\Bulk\FamilySeeder;
use Database\Seeders\Bulk\FinanceSeeder;
use Database\Seeders\Bulk\Lottery;
use Database\Seeders\Bulk\NurserySeed;
use Database\Seeders\Bulk\PlaceholderImage;
use Database\Seeders\Bulk\PlatformRecordsSeeder;
use Database\Seeders\Bulk\SeededBranch;
use Database\Seeders\Bulk\StaffRecordsSeeder;
use Database\Seeders\Bulk\StaffSeeder;
use Database\Seeders\Bulk\TransportSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

/**
 * Volume for testing: several nurseries, each with a dozen branches' worth
 * of history, so lists paginate, reports aggregate and every filter has rows.
 * The small, hand-written demo nursery stays the one to look at; this one is
 * the one to stress the screens with.
 */
class BulkTestDataSeeder extends Seeder
{
    public const PASSWORD = 'password';

    private const RANDOM_SEED = 20261228;

    private const ACTIVE_BRANCHES = 3;

    private const HISTORY_WEEKS = 12;

    private const HOLIDAYS_PER_BRANCH = 3;

    private const NURSERIES = [
        // [name, city, locale, currency, sibling discount %, active]
        ['روضة الأمل', 'مدينة نصر', 'ar', 'EGP', '10.00', true],
        ['روضة الجيل الجديد', 'المعادي', 'ar', 'EGP', '5.00', true],
        ['روضة المستقبل', 'التجمع الخامس', 'ar', 'EGP', '0.00', true],
        ['روضة البسمة', 'الإسكندرية', 'ar', 'EGP', '10.00', true],
        ['روضة النخيل', 'الجيزة', 'ar', 'EGP', '7.50', true],
        ['Little Stars', 'الشيخ زايد', 'en', 'USD', '0.00', true],
        ['روضة الأقمار', 'المنصورة', 'ar', 'EGP', '10.00', true],
        ['روضة الوفاء', 'طنطا', 'ar', 'EGP', '5.00', false],
    ];

    private const CLOSED_NURSERIES = ['روضة السلام', 'روضة المغفرة'];

    private const BRANCHES = [
        // [code, name]
        ['MAIN', 'المقر الرئيسي'],
        ['NORTH', 'فرع الشمال'],
        ['SOUTH', 'فرع الجنوب'],
        ['PARK', 'فرع الحديقة'],
        ['LAKE', 'فرع البحيرات'],
    ];

    public function run(): void
    {
        // Same rule as the demo nursery: trial data belongs on a local or an empty production database, never on a testing one.
        if (! app()->environment(['local', 'production'])) {
            throw new \LogicException('Bulk test data seeds only on a local or production environment.');
        }

        if (Tenant::withTrashed()->where('slug', 'like', 'bulk-nursery-%')->exists()) {
            throw new \LogicException('The bulk nurseries already exist — nothing was seeded.');
        }

        Lottery::seed(self::RANDOM_SEED);
        AuditLogger::$enabled = false;

        try {
            // One transaction: the volume is either complete or absent.
            DB::transaction(function () {
                $this->seedNurseries();
                $this->seedClosedNurseries();
            });
        } finally {
            AuditLogger::$enabled = true;
        }

        $this->command?->info(sprintf(
            'Bulk test data seeded: %d nurseries, %d accounts under @bulk.test, %d children in the database — bulk accounts sign in with "%s".',
            Tenant::withTrashed()->where('slug', 'like', 'bulk-nursery-%')->count(),
            DB::table('users')->where('email', 'like', '%@bulk.test')->count(),
            DB::table('children')->count(),
            self::PASSWORD,
        ));
    }

    private function seedNurseries(): void
    {
        $roles = app(RolesAndPermissionsSeeder::class);
        $roles->seedPermissions();

        $context = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);
        $passwordHash = Hash::make(self::PASSWORD);

        foreach (self::NURSERIES as $position => [$name, $city, $locale, $currency, $siblingDiscount, $active]) {
            $key = $this->nurseryKey($position);

            $tenant = Tenant::create([
                'name' => $name,
                'slug' => "bulk-nursery-{$key}",
                'locale' => $locale,
                'currency' => $currency,
                'sibling_discount_percent' => $siblingDiscount,
                'phone' => Lottery::phone(),
                'email' => "info@bulk-nursery-{$key}.test",
                'address' => $city.'، مصر',
                'logo_path' => PlaceholderImage::tenantLogo($key, $name),
                'is_active' => $active,
                'created_at' => now()->subYears(2)->subMonths($position),
            ]);

            $roles->seedRolesFor($tenant);
            $registrar->setPermissionsTeamId($tenant->id);

            $nursery = new NurserySeed($tenant, $passwordHash);
            $nursery->roles = DB::table('roles')->where('tenant_id', $tenant->id)->pluck('id', 'name')->all();

            $context->runFor($tenant, null, function () use ($nursery) {
                $this->seedBranches($nursery);

                (new CatalogueSeeder($nursery))->seed();
                (new StaffSeeder($nursery))->seedCentralStaff();

                // The building and the people come first: every later row points at them.
                foreach ($nursery->branches as $branch) {
                    (new ClassroomSeeder($nursery))->seed($branch);
                    (new StaffSeeder($nursery))->seed($branch);
                    (new TransportSeeder($nursery))->seedRoutes($branch);
                }

                foreach ($nursery->branches as $branch) {
                    (new FamilySeeder($nursery))->seed($branch);
                    (new TransportSeeder($nursery))->seedAssignmentsAndTrips($branch);
                    (new DailyRecordsSeeder($nursery))->seed($branch);
                    (new FinanceSeeder($nursery))->seed($branch);
                    (new StaffRecordsSeeder($nursery))->seed($branch);
                }

                (new PlatformRecordsSeeder($nursery))->seed();
            });
        }
    }

    /** Three open branches, one that stopped taking children, one that was removed. */
    private function seedBranches(NurserySeed $nursery): void
    {
        $openedAt = Carbon::instance($nursery->tenant->created_at);

        foreach (self::BRANCHES as $position => [$code, $name]) {
            $isOpen = $position < self::ACTIVE_BRANCHES;

            $branch = Branch::create([
                'tenant_id' => $nursery->tenant->id,
                'name' => $name,
                'code' => $code,
                'phone' => Lottery::phone(),
                'address' => $name.' — '.$nursery->tenant->address,
                'is_active' => $isOpen || $position === self::ACTIVE_BRANCHES,
                'created_at' => $openedAt->copy()->addMonths($position * 3),
            ]);

            if ($position === self::ACTIVE_BRANCHES) {
                $branch->update(['is_active' => false]);

                continue;
            }

            if (! $isOpen) {
                $branch->delete();

                continue;
            }

            $seeded = new SeededBranch($branch);
            $seeded->holidays = Lottery::holidays(now()->subWeeks(self::HISTORY_WEEKS), now(), self::HOLIDAYS_PER_BRANCH);
            $seeded->hostsCentralStaff = $position === 0;

            $nursery->branches[] = $seeded;
        }
    }

    /** Two nurseries the platform closed and deleted: the "deleted nurseries" screen has rows. */
    private function seedClosedNurseries(): void
    {
        foreach (self::CLOSED_NURSERIES as $position => $name) {
            $key = $this->nurseryKey(count(self::NURSERIES) + $position);

            $tenant = Tenant::create([
                'name' => $name,
                'slug' => "bulk-nursery-{$key}",
                'locale' => 'ar',
                'currency' => 'EGP',
                'sibling_discount_percent' => '0.00',
                'phone' => Lottery::phone(),
                'email' => "info@bulk-nursery-{$key}.test",
                'address' => 'القاهرة، مصر',
                'logo_path' => PlaceholderImage::tenantLogo($key, $name),
                'is_active' => false,
                'created_at' => now()->subYears(3),
            ]);

            $tenant->branches()->create([
                'name' => 'المقر الرئيسي',
                'code' => 'MAIN',
                'phone' => Lottery::phone(),
                'address' => 'القاهرة، مصر',
                'is_active' => false,
            ]);

            $tenant->delete();
        }
    }

    private function nurseryKey(int $position): string
    {
        return str_pad((string) ($position + 1), 2, '0', STR_PAD_LEFT);
    }
}
