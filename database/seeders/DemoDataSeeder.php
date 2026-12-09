<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Branch;
use App\Models\BusRoute;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildPhoto;
use App\Models\ChildRouteAssignment;
use App\Models\ChildSubscription;
use App\Models\ChildSubscriptionItem;
use App\Models\Classroom;
use App\Models\DailyCareLog;
use App\Models\DailyEvaluation;
use App\Models\Expense;
use App\Models\FeeInvoice;
use App\Models\FeeItem;
use App\Models\FeePlan;
use App\Models\Incident;
use App\Models\Leave;
use App\Models\Medication;
use App\Models\PayrollPayment;
use App\Models\Penalty;
use App\Models\Payment;
use App\Models\Skill;
use App\Models\SkillAssessment;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\Trip;
use App\Models\TripPassenger;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A full demo nursery: two branches of one tenant, staffed and populated so
 * every screen of the system has something honest to show.
 */
class DemoDataSeeder extends Seeder
{
    private const PASSWORD = 'password';

    private Tenant $tenant;

    /** Cross-branch staff ids, resolved without the branch scope. */
    private array $centralIds = [];

    private array $stages = [];

    private array $subjects = [];

    private array $skills = [];

    private array $plans = [];

    private array $feeItems = [];

    private array $childCounter = ['nasr' => 0, 'tagamoa' => 0];

    public function run(): void
    {
        // Sample data is for trying the app on a real deployment or locally — never on a testing database.
        if (! app()->environment(['local', 'production'])) {
            throw new \LogicException('Sample data seeds only on a local or production environment.');
        }

        if (Tenant::withTrashed()->where('slug', 'rawdat-alnoor')->exists()) {
            throw new \LogicException('The sample nursery already exists — nothing was seeded.');
        }

        \App\Auditing\AuditLogger::$enabled = false;

        $this->seedSuperAdmin();

        $this->tenant = Tenant::create([
            'name' => 'روضة النور',
            'slug' => 'rawdat-alnoor',
            'locale' => 'ar',
            'currency' => 'EGP',
            'sibling_discount_percent' => 10.0,
            'phone' => '+20 100 555 0100',
            'email' => 'info@rawdat-alnoor.test',
            'address' => 'القاهرة، مصر',
            'is_active' => true,
        ]);

        app(RolesAndPermissionsSeeder::class)->seedRolesFor($this->tenant);

        // Role lookups during seeding stay inside the demo tenant.
        app(\Spatie\Permission\PermissionRegistrar::class)->setPermissionsTeamId($this->tenant->id);

        $context = app(TenantContext::class);

        $context->runFor($this->tenant, null, function () {
            $this->seedSharedCatalogue();
        });

        foreach (['nasr' => 'فرع مدينة نصر', 'tagamoa' => 'فرع التجمع الخامس'] as $key => $name) {
            $branch = Branch::create([
                'tenant_id' => $this->tenant->id,
                'name' => $name,
                'code' => strtoupper(Str::slug($key, '')),
                'phone' => '+20 100 555 01' . rand(10, 99),
                'address' => $name . '، القاهرة',
                'is_active' => true,
            ]);

            $context->runFor($this->tenant, $branch, function () use ($key, $branch) {
                $this->seedBranch($key, $branch);
                $this->seedTrips($branch);
            });
        }

        $this->call(DemoExtrasSeeder::class);

        \App\Auditing\AuditLogger::$enabled = true;
    }

    private function seedSuperAdmin(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@rawda.test'],
            [
                'name' => 'Platform Owner',
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
                'is_active' => true,
                'is_super_admin' => true,
            ]
        );

        $owner->update(['tenant_id' => null, 'branch_id' => null]);
    }

    private function seedSharedCatalogue(): void
    {
        $stageDefs = [
            ['حضانة صغار', 'nursery', 1, 2, 3500],
            ['حضانة كبار', 'kg', 2, 3, 4200],
            ['تمهيدي', 'prep', 3, 4, 5000],
        ];

        foreach ($stageDefs as [$name, $slug, $from, $to, $fee]) {
            $this->stages[$slug] = Stage::create([
                'name' => $name,
                'slug' => $slug,
                'age_from' => $from,
                'age_to' => $to,
                'monthly_fee' => $fee,
                'description' => "مرحلة {$name} للأعمار من {$from} إلى {$to} سنة",
                'is_active' => true,
            ]);
        }

        $subjectDefs = [
            ['قرآن كريم', 'quran', '#0ea5e9'],
            ['لغة عربية', 'arabic', '#8b5cf6'],
            ['إنجليزي', 'english', '#f59e0b'],
            ['حساب', 'math', '#10b981'],
            ['أنشطة حركية', 'motor', '#ef4444'],
            ['رسم وأشغال', 'art', '#ec4899'],
        ];

        foreach ($subjectDefs as [$name, $slug, $color]) {
            $this->subjects[$slug] = Subject::create([
                'name' => $name,
                'slug' => $slug,
                'color' => $color,
                'is_active' => true,
            ]);
        }

        foreach ($this->stages as $stage) {
            $stage->subjects()->sync(collect($this->subjects)->pluck('id')->all());
        }

        $planDefs = [
            ['اشتراك شهري يوم كامل', 'monthly', 'full_day', 4200, null],
            ['اشتراك شهري نصف يوم', 'monthly', 'half_day', 2600, null],
            ['اشتراك ربع سنوي', 'quarterly', 'full_day', 12000, null],
            ['اشتراك نصف سنوي', 'semi_annual', 'full_day', 23000, null],
            ['اشتراك سنوي (خصم 10%)', 'annual', 'full_day', 45360, null],
        ];

        foreach ($planDefs as [$name, $frequency, $attendance, $amount]) {
            $this->plans[$frequency . '_' . $attendance] = FeePlan::create([
                'name' => $name,
                'amount' => $amount,
                'frequency' => $frequency,
                'attendance_type' => $attendance,
                'description' => $name,
                'is_active' => true,
            ]);
        }

        $itemDefs = [
            ['رسوم تسجيل', 'registration', 'one_time', 1500],
            ['باص مدرسي', 'bus', 'monthly', 800],
            ['وجبات', 'meal', 'monthly', 600],
            ['أنشطة إضافية', 'activity', 'monthly', 350],
            ['رحلة سنوية', 'activity', 'one_time', 400],
        ];

        foreach ($itemDefs as [$name, $kind, $frequency, $amount]) {
            $this->feeItems[$name] = FeeItem::create([
                'name' => $name,
                'kind' => $kind,
                'frequency' => $frequency,
                'amount' => $amount,
                'is_active' => true,
            ]);
        }

        $skillDefs = [
            ['يقرأ الحروف', 'educational', 'arabic'],
            ['يعّد من 1 إلى 20', 'educational', 'math'],
            ['يكتب اسمه', 'educational', 'arabic'],
            ['يتشارك مع أصدقائه', 'social', null],
            ['يستمع للتعليمات', 'behavioral', null],
            ['يقفز ويجري بثبات', 'physical', null],
            ['ينطق جملة كاملة', 'language', null],
        ];

        foreach ($skillDefs as [$name, $area]) {
            $this->skills[] = Skill::create(['name' => $name, 'area' => $area, 'is_active' => true]);
        }
    }

    private function seedBranch(string $key, Branch $branch): void
    {
        $classrooms = $this->seedClassrooms($branch);
        $staff = $this->seedStaff($key, $branch, $classrooms);
        $this->seedTransport($key, $branch);
        $this->seedFamilies($key, $branch, $classrooms, $staff);
        $this->seedActivities($branch, $classrooms, $staff);
        $this->seedExpenses($branch);
        $this->seedPayroll($branch);
    }

    private function seedStaff(string $key, Branch $branch, array $classrooms): array
    {
        $create = function (array $data, string $role, ?int $branchId = null) {
            $user = User::create([
                ...$data,
                'branch_id' => $branchId,
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);

            $user->assignRole($role);

            return $user;
        };

        // Cross-branch roles are created once (tenant-wide, branch null).
        if ($key === 'nasr') {
            app(TenantContext::class)->runFor($this->tenant, null, function () use ($create) {
                $this->centralIds['admin'] = $create([
                    'name' => 'أحمد عبد الرحمن',
                    'email' => 'admin@rawda.test',
                    'phone' => '+20 100 111 0001',
                    'job_title' => 'مدير النظام',
                    'hire_date' => '2024-09-01',
                    'base_salary' => 18000,
                ], 'Admin')->id;

                $this->centralIds['accountant'] = $create([
                    'name' => 'سارة منصور',
                    'email' => 'accountant@rawda.test',
                    'phone' => '+20 100 111 0002',
                    'job_title' => 'محاسب',
                    'hire_date' => '2024-10-01',
                    'base_salary' => 12000,
                ], 'Accountant')->id;
            });
        }

        $teachers = [
            ['نهى سمير', 'teacher.' . $key . '@rawda.test', 'معلمة', 9000],
            ['مروة فتحي', 'm.fathy.' . $key . '@rawda.test', 'معلمة', 9500],
            ['أمنية طارق', 'a.tarek.' . $key . '@rawda.test', 'معلمة', 8500],
        ];

        // The first Nasr City teacher doubles as the demo teacher account.
        $teacherUsers = collect($teachers)->map(fn (array $t) => $create([
            'name' => $t[0],
            'email' => ($key === 'nasr' && $t === $teachers[0]) ? 'teacher@rawda.test' : $t[1],
            'phone' => '+20 101 222 00' . rand(10, 99),
            'job_title' => $t[2],
            'hire_date' => '2025-02-01',
            'base_salary' => $t[3],
        ], 'Teacher', $branch->id));

        $supervisor = $create([
            'name' => 'هدى كمال',
            'email' => 'supervisor.' . $key . '@rawda.test',
            'phone' => '+20 102 333 00' . rand(10, 99),
            'job_title' => 'مشرفة',
            'hire_date' => '2024-09-15',
            'base_salary' => 11000,
        ], 'Supervisor', $branch->id);

        $nurse = $create([
            'name' => 'فاطمة الزهراء',
            'email' => 'nurse.' . $key . '@rawda.test',
            'phone' => '+20 103 444 00' . rand(10, 99),
            'job_title' => 'ممرضة',
            'hire_date' => '2025-01-10',
            'base_salary' => 8000,
        ], 'Nurse', $branch->id);

        $driver = $create([
            'name' => 'محمود سعيد',
            'email' => 'driver.' . $key . '@rawda.test',
            'phone' => '+20 104 555 00' . rand(10, 99),
            'job_title' => 'سائق',
            'hire_date' => '2025-03-01',
            'base_salary' => 7000,
        ], 'Driver', $branch->id);

        // Teacher classroom assignments (teacher_subject pivot)
        $teacherUsers->each(function (User $teacher, int $i) use ($classrooms) {
            $classroomList = collect($classrooms)->values();
            $classroom = $classroomList[$i % $classroomList->count()];
            $subject = $classroom->stage->subjects->first();
            $teacher->teacherSubjects()->attach($subject->id, ['classroom_id' => $classroom->id]);
        });

        // Leaves + penalties for HR screens
        Leave::create([
            'user_id' => $teacherUsers[1]->id,
            'type' => 'annual',
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(7)->toDateString(),
            'status' => 'pending',
            'reason' => 'إجازة سنوية مخططة',
        ]);

        Leave::create([
            'user_id' => $teacherUsers[0]->id,
            'type' => 'sick',
            'start_date' => today()->subDays(10)->toDateString(),
            'end_date' => today()->subDays(8)->toDateString(),
            'status' => 'approved',
            'reason' => 'إجازة مرضية بتقرير طبي',
            'decided_by' => $this->centralIds['admin'],
            'decided_at' => today()->subDays(11),
        ]);

        Penalty::create([
            'user_id' => $teacherUsers[2]->id,
            'penalty_date' => today()->subDays(6)->toDateString(),
            'reason' => 'تأخر عن موعد العمل ثلاث مرات',
            'amount' => 300,
            'recorded_by' => $this->centralIds['admin'],
        ]);

        return [
            'teachers' => $teacherUsers,
            'supervisor' => $supervisor,
            'nurse' => $nurse,
            'driver' => $driver,
        ];
    }

    private function seedClassrooms(Branch $branch): array
    {
        $defs = [
            ['A', 'nursery', 18],
            ['B', 'kg', 20],
            ['C', 'prep', 22],
        ];

        $classrooms = [];

        foreach ($defs as [$suffix, $stageSlug, $capacity]) {
            $classrooms[$stageSlug] = Classroom::create([
                'name' => $branch->name . ' — ' . $this->stages[$stageSlug]->name . ' ' . $suffix,
                'stage_id' => $this->stages[$stageSlug]->id,
                'branch_id' => $branch->id,
                'capacity' => $capacity,
                'is_active' => true,
            ]);
        }

        return $classrooms;
    }

    /** A week of classroom activities for the admin/teacher/parent activity feeds. */
    private function seedActivities(Branch $branch, array $classrooms, array $staff): void
    {
        $titles = [
            ['نشاط الرسم الحر', 'رسم وتلوين حول موضوع "عائلتي"', null],
            ['حصة الحروف', 'تمييز الحروف الأولى من الأسماء باستخدام البطاقات', 'arabic'],
            ['ألعاب الأرقام', 'العد من 1 إلى 10 بالمكعبات الملونة', 'math'],
            ['وقت القصة', 'قراءة قصة "الأرنب والسلحفاة" ثم تمثيلها', null],
            ['نشاط رياضي', 'ألعاب حركية في الفناء لتقوية التوازن', null],
        ];

        $teacherList = $staff['teachers'];
        $subjectIds = collect($this->subjects)->pluck('id');

        collect($classrooms)->values()->each(function (Classroom $classroom, int $ci) use ($titles, $teacherList, $subjectIds, $branch) {
            $teacher = $teacherList[$ci % $teacherList->count()];

            collect(range(0, 4))->each(function (int $i) use ($classroom, $teacher, $titles, $subjectIds, $branch, $ci) {
                [$title, $description, $subjectKey] = $titles[($ci + $i) % count($titles)];

                Activity::create([
                    'classroom_id' => $classroom->id,
                    'subject_id' => $subjectKey === null
                        ? null
                        : ($subjectIds[$subjectKey === 'arabic' ? 0 : 1] ?? null),
                    'activity_date' => today()->subDays(4 - $i)->toDateString(),
                    'title' => $title,
                    'description' => $description,
                    'recorded_by' => $teacher->id,
                    'tenant_id' => $this->tenant->id,
                    'branch_id' => $branch->id,
                ]);
            });
        });
    }

    private function seedTransport(string $key, Branch $branch): void
    {
        $driver = User::where('email', 'driver.' . $key . '@rawda.test')->first();
        $supervisor = User::where('email', 'supervisor.' . $key . '@rawda.test')->first();

        $routeDefs = [
            ['مسار الشمال', 'ABC 1234', ['النادي', 'الشارع الأول', 'المدرسة البيضاء', 'الميدان']],
            ['مسار الجنوب', 'XYZ 5678', ['السوق', 'المسجد الكبير', 'الحديقة', 'برج الأطباء']],
        ];

        foreach ($routeDefs as [$name, $plate, $stops]) {
            $route = BusRoute::create([
                'name' => $name,
                'vehicle_plate' => $plate,
                'capacity' => 14,
                'driver_id' => $driver->id,
                'supervisor_id' => $supervisor->id,
                'driver_phone' => $driver->phone,
                'supervisor_phone' => $supervisor->phone,
                'is_active' => true,
            ]);

            foreach ($stops as $i => $stopName) {
                $route->stops()->create([
                    'name' => $stopName,
                    'area' => $branch->name,
                    'morning_time' => sprintf('%02d:%02d', 7 + intdiv($i * 2, 4), ($i * 20) % 60),
                    'evening_time' => sprintf('%02d:%02d', 14 + intdiv($i * 2, 4), ($i * 20) % 60),
                    'stop_order' => $i + 1,
                ]);
            }
        }
    }

    /** Trips for the past week, after children are assigned to the routes. */
    private function seedTrips(Branch $branch): void
    {
        BusRoute::with('stops')->where('branch_id', $branch->id)->get()->each(function (BusRoute $route) {
            collect(range(1, 5))->each(function (int $daysAgo) use ($route) {
                $date = today()->subDays($daysAgo);

                if ($date->isWeekend()) {
                    return;
                }

                foreach (['morning', 'evening'] as $direction) {
                    $trip = Trip::create([
                        'bus_route_id' => $route->id,
                        'trip_date' => $date->toDateString(),
                        'direction' => $direction,
                        'status' => 'completed',
                        'started_at' => $date->copy()->setTime($direction === 'morning' ? 7 : 14, 0),
                        'ended_at' => $date->copy()->setTime($direction === 'morning' ? 8 : 15, 10),
                        'supervisor_id' => $route->supervisor_id,
                    ]);

                    ChildRouteAssignment::with('stop')->where('bus_route_id', $route->id)->get()->each(
                        fn (ChildRouteAssignment $assignment) => $trip->passengers()->create([
                            'child_id' => $assignment->child_id,
                            'route_stop_id' => $assignment->route_stop_id,
                            'status' => 'dropped',
                            'picked_at' => $trip->started_at,
                            'dropped_at' => $trip->ended_at,
                        ])
                    );
                }
            });
        });
    }

    private function seedFamilies(string $key, Branch $branch, array $classrooms, array $staff): void
    {
        $familyDefs = [
            // [parent name, phone, [child names with gender, age months, stage, bus?]]
            ['محمد حسن', '01001234501', [
                ['ياسمين', 'female', 30, 'nursery', false],
                ['عمر', 'male', 16, 'nursery', false], // sibling discount applies (younger)
            ]],
            ['خالد إبراهيم', '01001234502', [
                ['سليم', 'male', 34, 'kg', true],
            ]],
            ['مصطفى عادل', '01001234503', [
                ['ليان', 'female', 40, 'kg', true],
                ['جنى', 'female', 26, 'nursery', false],
            ]],
            ['هاني سمير', '01001234504', [
                ['آدم', 'male', 46, 'prep', true],
            ]],
            ['طارق نور', '01001234505', [
                ['ملك', 'female', 20, 'nursery', false],
            ]],
            ['أشرف رفعت', '01001234506', [
                ['زياد', 'male', 36, 'kg', false],
            ]],
            ['وليد جمال', '01001234507', [
                ['نور', 'female', 44, 'prep', true],
            ]],
        ];

        $routes = BusRoute::where('branch_id', $branch->id)->get();
        $period = now()->format('Y-m');

        foreach ($familyDefs as $i => [$parentName, $phone, $childDefs]) {
            $parent = User::create([
                'name' => $parentName,
                'email' => ($i === 0 && $key === 'nasr' ? 'parent@rawda.test' : Str::slug($parentName, '.') . '.' . $key . '@rawda.test'),
                'phone' => $phone,
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);

            // Parents belong to the tenant, not to one branch.
            $parent->forceFill(['branch_id' => null])->save();

            $parent->assignRole('Parent');

            foreach ($childDefs as [$childName, $gender, $ageMonths, $stageSlug, $usesBus]) {
                $child = $this->createChild($key, $branch, $parent, $childName, $gender, $ageMonths, $stageSlug, $classrooms[$stageSlug]);

                // Subscription: monthly plan for the stage + optional bus/meals
                $subscription = ChildSubscription::create([
                    'child_id' => $child->id,
                    'fee_plan_id' => $this->plans['monthly_full_day']->id,
                    'start_date' => now()->subMonths(2)->startOfMonth()->toDateString(),
                    'end_date' => null,
                    'status' => 'active',
                    'discount_percent' => 0,
                    'notes' => null,
                ]);

                $itemAmounts = [];

                if ($usesBus) {
                    $itemAmounts['باص مدرسي'] = $this->feeItems['باص مدرسي']->amount;
                }

                if ($i % 2 === 0) {
                    $itemAmounts['وجبات'] = $this->feeItems['وجبات']->amount;
                }

                foreach ($itemAmounts as $itemName => $amount) {
                    ChildSubscriptionItem::create([
                        'child_subscription_id' => $subscription->id,
                        'fee_item_id' => $this->feeItems[$itemName]->id,
                        'amount' => $amount,
                    ]);
                }

                // Registration fee invoice in the first month
                $this->createInvoices($child, $subscription, $itemAmounts);

                $this->seedChildDailyLife($child, $staff);
                $this->seedChildTransport($child, $routes, $usesBus);
                $this->seedChildSkills($child, $staff, $period);
            }
        }
    }

    private function createChild(string $key, Branch $branch, User $parent, string $name, string $gender, int $ageMonths, string $stageSlug, \App\Models\Classroom $classroom): Child
    {
        $this->childCounter[$key]++;

        return Child::create([
            'name' => $name,
            'name_ar' => $name,
            'birth_date' => now()->subMonths($ageMonths)->toDateString(),
            'gender' => $gender,
            'photo' => null,
            'national_id' => null,
            'medical_notes' => $this->childCounter[$key] % 4 === 0 ? 'يحتاج متابعة تنفس أثناء النوم' : null,
            'allergies' => $this->childCounter[$key] % 3 === 0 ? 'حساسية من الفول السوداني' : null,
            'blood_type' => ['A+', 'O+', 'B+', 'AB+'][$this->childCounter[$key] % 4],
            'emergency_contact' => $parent->name,
            'emergency_phone' => $parent->phone,
            'photo_consent' => $this->childCounter[$key] % 5 !== 0,
            'pickup_code' => strtoupper(Str::random(8)),
            'parent_id' => $parent->id,
            'stage_id' => $this->stages[$stageSlug]->id,
            'classroom_id' => $classroom->id,
            'branch_id' => $branch->id,
            'enrollment_date' => now()->subMonths(2)->toDateString(),
            'status' => 'active',
        ]);
    }

    private function createInvoices(Child $child, ChildSubscription $subscription, array $itemAmounts): void
    {
        $months = [2, 1, 0];

        foreach ($months as $monthsAgo) {
            $date = now()->subMonths($monthsAgo)->startOfMonth();
            $period = $date->format('Y-m');
            $dueDate = $date->copy()->endOfMonth();

            $lines = [
                ['label' => $subscription->feePlan->name, 'kind' => 'plan', 'amount' => (float) $subscription->feePlan->amount],
            ];

            foreach ($itemAmounts as $itemName => $amount) {
                $lines[] = ['label' => $itemName, 'kind' => 'addon', 'amount' => (float) $amount];
            }

            // Sibling discount for the younger child of the same parent
            $younger = Child::where('parent_id', $child->parent_id)
                ->whereDate('birth_date', '>', $child->birth_date->toDateString())
                ->exists();

            if ($younger) {
                $subtotal = collect($lines)->sum('amount');
                $lines[] = [
                    'label' => 'خصم الأخوة 10%',
                    'kind' => 'discount',
                    'amount' => -round($subtotal * 0.10, 2),
                ];
            }

            $invoice = FeeInvoice::create([
                'invoice_number' => FeeInvoice::generateInvoiceNumber(),
                'child_id' => $child->id,
                'fee_plan_id' => $subscription->fee_plan_id,
                'period' => $period,
                'amount' => collect($lines)->where('kind', '!=', 'discount')->sum('amount'),
                'discount' => collect($lines)->where('kind', 'discount')->sum('amount'),
                'total' => collect($lines)->sum('amount'),
                'due_date' => $dueDate->toDateString(),
                'status' => 'pending',
            ]);

            $invoice->lines()->createMany($lines);

            // Older months are fully paid, the current one waits
            if ($monthsAgo > 0) {
                $payment = Payment::create([
                    'receipt_number' => Payment::generateReceiptNumber(),
                    'fee_invoice_id' => $invoice->id,
                    'amount' => $invoice->total,
                    'payment_method' => collect(['cash', 'bank_transfer', 'online', 'card'])->random(),
                    'payment_date' => $dueDate->copy()->subDays(3)->toDateString(),
                    'reference' => null,
                    'notes' => null,
                    'received_by' => $this->centralIds['accountant'],
                ]);

                $invoice->update(['status' => 'paid']);
            }
        }
    }

    private function seedChildDailyLife(Child $child, array $staff): void
    {
        $teacher = $staff['teachers'][0];
        $supervisor = $staff['supervisor'];
        $nurse = $staff['nurse'];

        // Attendance for the last 21 days
        collect(range(1, 21))->each(function (int $daysAgo) use ($child, $supervisor) {
            $date = today()->subDays($daysAgo);

            if ($date->isWeekend()) {
                return;
            }

            $roll = rand(1, 100);

            $status = $roll <= 88 ? 'present' : ($roll <= 93 ? 'absent' : 'excused');

            ChildAttendance::create([
                'child_id' => $child->id,
                'attendance_date' => $date->toDateString(),
                'status' => $status,
                'check_in_at' => $status !== 'absent' ? $date->copy()->setTime(8, rand(0, 45)) : null,
                'check_out_at' => $status !== 'absent' ? $date->copy()->setTime(15, rand(0, 50)) : null,
                'method' => 'manual',
                'released_to' => $status !== 'absent' ? $child->parent->name : null,
                'recorded_by' => $supervisor->id,
            ]);
        });

        // Today: most children checked in, a couple still inside
        if (! today()->isWeekend() && $child->id % 5 !== 0) {
            $checkedIn = now()->setTime(8, rand(0, 30));

            ChildAttendance::create([
                'child_id' => $child->id,
                'attendance_date' => today()->toDateString(),
                'status' => 'present',
                'check_in_at' => $checkedIn,
                'check_out_at' => $child->id % 3 === 0 ? now()->setTime(15, 10) : null,
                'method' => $child->id % 2 === 0 ? 'qr' : 'manual',
                'released_to' => $child->id % 3 === 0 ? $child->parent->name : null,
                'recorded_by' => $supervisor->id,
            ]);
        }

        // Daily care (meals + nap) for the last 10 days
        collect(range(1, 10))->each(function (int $daysAgo) use ($child, $teacher, $supervisor) {
            $date = today()->subDays($daysAgo);

            if ($date->isWeekend()) {
                return;
            }

            $napped = $child->id % 4 !== 0;

            DailyCareLog::create([
                'child_id' => $child->id,
                'care_date' => $date->toDateString(),
                'breakfast' => 'فول وطعمية',
                'breakfast_rating' => collect(['all', 'most', 'some', 'none'])->random(),
                'lunch' => 'مكرونة بالبشاميل',
                'lunch_rating' => collect(['all', 'most', 'some', 'none'])->random(),
                'snack' => 'فاكهة موسمية',
                'snack_rating' => collect(['all', 'most', 'some'])->random(),
                'nap_start' => $napped ? '13:00' : null,
                'nap_end' => $napped ? '15:00' : null,
                'nap_quality' => $napped ? collect(['good', 'fair'])->random() : null,
                'notes' => $child->id % 7 === 0 ? 'طلب ماء مرتين خلال القيلولة' : null,
                'recorded_by' => $teacher->id,
            ]);
        });

        // Evaluations for the last 7 school days on two subjects
        $subjectIds = $child->stage->subjects->pluck('id')->take(2);

        collect(range(1, 7))->each(function (int $daysAgo) use ($child, $teacher, $subjectIds) {
            $date = today()->subDays($daysAgo);

            if ($date->isWeekend()) {
                return;
            }

            $subjectId = $subjectIds->random();

            if (DailyEvaluation::whereDate('evaluation_date', $date)->where('child_id', $child->id)->where('subject_id', $subjectId)->exists()) {
                return;
            }

            $level = collect(['excellent', 'very_good', 'good', 'average'])->random();

            DailyEvaluation::create([
                'evaluation_date' => $date->toDateString(),
                'child_id' => $child->id,
                'subject_id' => $subjectId,
                'teacher_id' => $teacher->id,
                'understanding_level' => $level,
                'comprehension_percentage' => rand(55, 100),
                'curriculum_progress' => 'حروف الهجاء — الدرس ' . rand(4, 12),
                'homework' => 'مراجعة الحروف المدروسة',
                'class_performance' => collect(['excellent', 'very_good', 'good'])->random(),
                'behavior' => collect(['excellent', 'very_good', 'good'])->random(),
                'teacher_notes' => $child->id % 6 === 0 ? 'يحتاج تشجيعاً في المشاركة الجماعية' : null,
                'is_absent' => false,
            ]);
        });

        // A behavior record or two
        if ($child->id % 3 === 0) {
            \App\Models\BehaviorRecord::create([
                'child_id' => $child->id,
                'teacher_id' => $teacher->id,
                'record_date' => today()->subDays(rand(1, 9))->toDateString(),
                'type' => 'positive',
                'category' => 'مساعدة الأصدقاء',
                'description' => 'ساعد زميله في ترتيب الألعاب دون أن يُطلب منه',
                'action_taken' => 'تمت مدحه أمام الفصل',
                'parent_notified' => true,
            ]);
        }

        // Photos (simple SVG frames so albums are real files)
        if ($child->photo_consent) {
            $activities = ['نشاط الرسم', 'وقت اللعب', 'حصة القرآن', 'الرحلة الأسبوعية'];

            foreach (collect($activities)->random(2) as $activity) {
                $path = $this->writeDemoImage($child, $activity);

                ChildPhoto::create([
                    'child_id' => $child->id,
                    'uploaded_by' => $teacher->id,
                    'photo_path' => $path,
                    'thumbnail_path' => $path,
                    'activity' => $activity,
                    'description' => $activity . ' — ' . $child->name,
                    'photo_date' => today()->subDays(rand(0, 6))->toDateString(),
                    'file_size' => 1024 * rand(8, 60),
                    'mime_type' => 'image/svg+xml',
                ]);
            }
        }

        // Incidents + medications for a small slice
        if ($child->id % 8 === 0) {
            $incident = Incident::create([
                'child_id' => $child->id,
                'incident_date' => today()->subDays(3)->toDateString(),
                'type' => 'injury',
                'severity' => 'minor',
                'location' => 'ساحة اللعب',
                'description' => 'تعثر أثناء اللعب وأصاب بكدمة صغيرة في الركبة',
                'action_taken' => 'تم تعقيم الجرح ووضع كمادة باردة وإبلاغ ولي الأمر هاتفياً',
                'parent_notified' => true,
                'recorded_by' => $nurse->id,
            ]);
        }

        if ($child->id % 6 === 0) {
            Medication::create([
                'child_id' => $child->id,
                'name' => 'شراب فيتامين د',
                'dose' => '5 مل',
                'times' => 'بعد الغداء',
                'start_date' => today()->subDays(5)->toDateString(),
                'end_date' => today()->addDays(9)->toDateString(),
                'is_active' => true,
                'instructions' => 'يُحفظ بعيداً عن الشمس، يُعطى بعد الأكل',
                'recorded_by' => $nurse->id,
            ]);
        }
    }

    private function seedChildTransport(Child $child, $routes, bool $usesBus): void
    {
        if (! $usesBus || $routes->isEmpty()) {
            return;
        }

        $route = $routes->random();

        ChildRouteAssignment::create([
            'child_id' => $child->id,
            'bus_route_id' => $route->id,
            'route_stop_id' => $route->stops->random()->id,
            'direction' => 'both',
            'is_active' => true,
        ]);
    }

    private function seedChildSkills(Child $child, array $staff, string $period): void
    {
        $teacher = $staff['teachers'][0];

        foreach ($this->skills as $skill) {
            if (rand(1, 100) > 70) {
                continue;
            }

            SkillAssessment::create([
                'child_id' => $child->id,
                'skill_id' => $skill->id,
                'period' => $period,
                'level' => rand(2, 5),
                'notes' => null,
                'assessed_by' => $teacher->id,
            ]);
        }
    }

    private function seedExpenses(Branch $branch): void
    {
        $categories = ['rent', 'utilities', 'salaries', 'supplies', 'maintenance', 'marketing', 'transport', 'other'];

        collect(range(1, 40))->each(function () use ($branch, $categories) {
            $date = today()->subDays(rand(0, 330));

            Expense::create([
                'number' => Expense::generateNumber(),
                'category' => collect($categories)->random(),
                'amount' => rand(500, 9000) + 0.75,
                'expense_date' => $date->toDateString(),
                'paid_to' => collect(['مورد الألعاب', 'شركة الكهرباء', 'خدمات النظافة', 'مطبعة الكتب', 'ورشة الصيانة', 'شركة الاتصالات'])->random(),
                'payment_method' => collect(['cash', 'bank_transfer'])->random(),
                'description' => 'مصروف تشغيلي',
                'recorded_by' => $this->centralIds['accountant'],
                'branch_id' => $branch->id,
            ]);
        });
    }

    private function seedPayroll(Branch $branch): void
    {
        $period = now()->subMonth()->startOfMonth()->format('Y-m');

        User::where('branch_id', $branch->id)
            ->whereNotNull('base_salary')
            ->get()
            ->each(function (User $user) use ($period) {
                PayrollPayment::create([
                    'user_id' => $user->id,
                    'period' => $period,
                    'base_salary' => $user->base_salary,
                    'bonuses' => 0,
                    'penalties' => Penalty::where('user_id', $user->id)->where('penalty_date', '>=', now()->subMonth()->startOfMonth())->sum('amount'),
                    'absence_deduction' => 0,
                    'net_salary' => $user->base_salary,
                    'status' => 'paid',
                    'paid_on' => now()->subMonth()->endOfMonth()->toDateString(),
                    'payment_method' => 'cash',
                    'recorded_by' => $this->centralIds['admin'],
                ]);
            });
    }

    /** Writes a simple, honest SVG placeholder frame for a demo photo. */
    private function writeDemoImage(Child $child, string $activity): string
    {
        $hues = ['#fde68a', '#bbf7d0', '#bfdbfe', '#fbcfe8', '#ddd6fe'];
        $bg = $hues[$child->id % count($hues)];
        $initial = mb_substr($child->name, 0, 1);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="640" height="480" viewBox="0 0 640 480">
  <rect width="640" height="480" fill="{$bg}"/>
  <circle cx="320" cy="200" r="86" fill="#ffffff" opacity="0.85"/>
  <text x="320" y="236" font-family="sans-serif" font-size="96" fill="#334155" text-anchor="middle">{$initial}</text>
  <text x="320" y="400" font-family="sans-serif" font-size="30" fill="#475569" text-anchor="middle">{$activity}</text>
</svg>
SVG;

        $path = "children/photos/demo-{$child->id}-" . Str::random(6) . '.svg';
        Storage::disk('public')->put($path, $svg);

        return $path;
    }
}
