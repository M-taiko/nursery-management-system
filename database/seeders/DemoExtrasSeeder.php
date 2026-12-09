<?php

namespace Database\Seeders;

use App\Auditing\AuditLogger;
use App\Models\AuditLog;
use App\Models\AuthorizedPickup;
use App\Models\BehaviorRecord;
use App\Models\Branch;
use App\Models\BusRoute;
use App\Models\Child;
use App\Models\ChildAttendance;
use App\Models\ChildPhoto;
use App\Models\ChildSubscription;
use App\Models\DailyCareLog;
use App\Models\DailyEvaluation;
use App\Models\Expense;
use App\Models\FeeInvoice;
use App\Models\FeeItem;
use App\Models\FeePlan;
use App\Models\Incident;
use App\Models\Leave;
use App\Models\Payment;
use App\Models\PayrollPayment;
use App\Models\Penalty;
use App\Models\Skill;
use App\Models\SkillAssessment;
use App\Models\StaffAttendance;
use App\Models\Stage;
use App\Models\Subject;
use App\Models\Tenant;
use App\Models\Trip;
use App\Models\TripPassenger;
use App\Models\User;
use App\Models\Voucher;
use App\Notifications\ChildAttendanceNotification;
use App\Notifications\IncidentRecordedNotification;
use App\Notifications\InvoiceIssuedNotification;
use App\Notifications\InvoiceOverdueNotification;
use App\Notifications\NewBehaviorRecordNotification;
use App\Notifications\NewEvaluationNotification;
use App\Notifications\NewPhotoUploadedNotification;
use App\Notifications\PaymentReceivedNotification;
use App\Notifications\TripUpdateNotification;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * What DemoDataSeeder leaves empty: the screens and states it never reaches —
 * pickups, staff attendance, vouchers, parent notifications, and every
 * optional column, status and soft-delete the app can show.
 */
class DemoExtrasSeeder extends Seeder
{
    private const SUPPLIERS = ['مورد الألعاب', 'شركة الكهرباء', 'خدمات النظافة', 'مطبعة الكتب', 'ورشة الصيانة', 'شركة الاتصالات'];

    public function run(): void
    {
        $tenant = Tenant::where('slug', 'rawdat-alnoor')->firstOrFail();

        AuditLogger::$enabled = false;
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

        $context = app(TenantContext::class);

        foreach (Branch::where('tenant_id', $tenant->id)->get() as $branch) {
            $context->runFor($tenant, $branch, function () use ($branch) {
                $this->seedStaffAttendance($branch);
                $this->seedVouchers($branch);
                $this->seedBranchCatalogue($branch);
                $this->seedFurtherStates($branch);
                $this->seedArchivedRows($branch);
            });
        }

        $context->runFor($tenant, null, function () use ($tenant) {
            $this->seedPickups();
            $this->seedPortraits();
            $this->enrichCatalogue();
            $this->enrichRecords();
            $this->seedParentNotifications();
            $this->seedArchivedCopies();
            $this->seedArchivedDated();

            $logo = 'logos/demo-' . Str::random(6) . '.svg';
            Storage::disk('public')->put($logo, $this->portrait('روضة النور', '#0f766e'));
            $tenant->update(['logo_path' => $logo]);
        });

        AuditLogger::$enabled = true;
    }

    private function seedStaffAttendance(Branch $branch): void
    {
        User::where('branch_id', $branch->id)->whereNotNull('job_title')->get()->each(function (User $staff) {
            collect(range(1, 14))->each(function (int $daysAgo) use ($staff) {
                $date = today()->subDays($daysAgo);

                if ($date->isWeekend()) {
                    return;
                }

                $roll = ($staff->id + $daysAgo) % 20;
                $status = $roll === 0 ? 'absent' : ($roll === 1 ? 'late' : 'present');

                StaffAttendance::create([
                    'user_id' => $staff->id,
                    'attendance_date' => $date->toDateString(),
                    'status' => $status,
                    'check_in_at' => $status === 'absent' ? null : $date->copy()->setTime(7, 40 + $staff->id % 15 + ($status === 'late' ? 35 : 0)),
                    'check_out_at' => $status === 'absent' ? null : $date->copy()->setTime(15, $staff->id % 45),
                    'notes' => match ($status) {
                        'late' => 'تأخر بسبب الازدحام المروري',
                        'absent' => 'أبلغ الإدارة قبل الساعة السابعة',
                        default => null,
                    },
                ]);
            });
        });
    }

    private function seedVouchers(Branch $branch): void
    {
        $methods = ['cash', 'bank_transfer', 'card', 'online'];

        // A receipt follows each of the branch's four latest payments.
        Payment::whereHas('feeInvoice.child', fn ($query) => $query->where('branch_id', $branch->id))
            ->with('feeInvoice.child.parent')
            ->latest('payment_date')
            ->take(4)
            ->get()
            ->each(function (Payment $payment, int $i) use ($branch, $methods) {
                Voucher::create([
                    'number' => Voucher::generateNumber(),
                    'type' => 'receipt',
                    'amount' => $payment->amount,
                    'voucher_date' => $payment->payment_date->toDateString(),
                    'party_name' => $payment->feeInvoice->child->parent->name,
                    'payment_method' => $payment->payment_method,
                    'reference' => 'سند قبض مقابل الإيصال ' . $payment->receipt_number,
                    'description' => 'تحصيل قسط ' . $payment->feeInvoice->child->name . ' عن شهر ' . $payment->feeInvoice->period,
                    'fee_invoice_id' => $payment->fee_invoice_id,
                    'recorded_by' => $payment->received_by,
                    'branch_id' => $branch->id,
                ]);
            });

        collect(self::SUPPLIERS)->each(function (string $supplier, int $i) use ($branch, $methods) {
            Voucher::create([
                'number' => Voucher::generateNumber(),
                'type' => 'payment',
                'amount' => rand(800, 7500) + 0.5,
                'voucher_date' => today()->subDays($i * 9 + 2)->toDateString(),
                'party_name' => $supplier,
                'payment_method' => $methods[$i % count($methods)],
                'reference' => 'INV-' . str_pad((string) (7100 + $i), 5, '0', STR_PAD_LEFT),
                'description' => 'سند صرف مقابل فاتورة ' . $supplier,
                'recorded_by' => User::where('branch_id', null)->whereNotNull('job_title')->whereHas('roles', fn ($query) => $query->where('name', 'Accountant'))->value('id'),
                'branch_id' => $branch->id,
            ]);
        });
    }

    /** Plans and items that only one branch sells. */
    private function seedBranchCatalogue(Branch $branch): void
    {
        FeePlan::create([
            'name' => 'اشتراك شهري يوم كامل — ' . $branch->name,
            'amount' => 4400,
            'frequency' => 'monthly',
            'attendance_type' => 'full_day',
            'description' => 'سعر خاص بفرع ' . $branch->name,
            'is_active' => true,
            'branch_id' => $branch->id,
        ]);

        FeeItem::create([
            'name' => 'وجبات — ' . $branch->name,
            'kind' => 'meal',
            'frequency' => 'monthly',
            'amount' => 650,
            'is_active' => true,
            'description' => 'وجبتان يومياً في فرع ' . $branch->name,
            'branch_id' => $branch->id,
        ]);
    }

    /** States the first pass never produces: partial, overdue and cancelled invoices, a draft payroll, a rejected leave, a cancelled trip. */
    private function seedFurtherStates(Branch $branch): void
    {
        $admin = User::whereNotNull('job_title')->whereHas('roles', fn ($query) => $query->where('name', 'Admin'))->value('id');
        $accountant = User::whereNotNull('job_title')->whereHas('roles', fn ($query) => $query->where('name', 'Accountant'))->value('id');
        $children = Child::where('branch_id', $branch->id)->get();

        if ($children->isEmpty()) {
            return;
        }

        $partial = $children->first();
        $invoice = FeeInvoice::create([
            'invoice_number' => FeeInvoice::generateInvoiceNumber(),
            'child_id' => $partial->id,
            'fee_plan_id' => $partial->subscriptions()->first()?->fee_plan_id ?? FeePlan::value('id'),
            'period' => now()->subMonths(3)->format('Y-m'),
            'amount' => 2400,
            'discount' => 0,
            'total' => 2400,
            'due_date' => now()->subMonths(3)->endOfMonth()->toDateString(),
            'status' => 'partial',
            'notes' => 'اتفق مع ولي الأمر على تقسيط المبلغ على دفعتين',
        ]);
        $invoice->lines()->create(['label' => 'دفعة أولى', 'kind' => 'plan', 'amount' => 2400]);

        Payment::create([
            'receipt_number' => Payment::generateReceiptNumber(),
            'fee_invoice_id' => $invoice->id,
            'amount' => 1200,
            'payment_method' => 'cash',
            'payment_date' => now()->subMonths(3)->endOfMonth()->subDay()->toDateString(),
            'reference' => 'الدفعة الأولى من دفعتين',
            'notes' => 'المتبقي 1200 جنيه',
            'received_by' => $accountant,
        ]);

        FeeInvoice::create([
            'invoice_number' => FeeInvoice::generateInvoiceNumber(),
            'child_id' => $children->get(1 % $children->count())->id,
            'fee_plan_id' => $invoice->fee_plan_id,
            'period' => now()->subMonths(4)->format('Y-m'),
            'amount' => 1500,
            'discount' => 0,
            'total' => 1500,
            'due_date' => now()->subMonths(4)->endOfMonth()->toDateString(),
            'status' => 'overdue',
            'notes' => 'تمت متابعة ولي الأمر هاتفياً مرتين',
        ]);

        FeeInvoice::create([
            'invoice_number' => FeeInvoice::generateInvoiceNumber(),
            'child_id' => $children->get(2 % $children->count())->id,
            'fee_plan_id' => $invoice->fee_plan_id,
            'period' => now()->subMonths(4)->format('Y-m'),
            'amount' => 600,
            'discount' => 0,
            'total' => 600,
            'due_date' => now()->subMonths(4)->endOfMonth()->toDateString(),
            'status' => 'cancelled',
            'notes' => 'أُلغيت لعدم تكرار رسوم الوجبات',
        ]);

        User::where('branch_id', $branch->id)->whereNotNull('base_salary')->limit(3)->get()->each(function (User $staff, int $i) use ($branch, $admin) {
            PayrollPayment::create([
                'user_id' => $staff->id,
                'period' => now()->format('Y-m'),
                'base_salary' => $staff->base_salary,
                'bonuses' => $i === 0 ? 500 : 0,
                'penalties' => 0,
                'absence_deduction' => $i === 1 ? 300 : 0,
                'net_salary' => $staff->base_salary + ($i === 0 ? 500 : 0) - ($i === 1 ? 300 : 0),
                'status' => $i === 0 ? 'approved' : 'draft',
                'paid_on' => null,
                'payment_method' => 'bank_transfer',
                'notes' => $i === 0 ? 'مكافأة نهاية الشهر' : null,
                'recorded_by' => $admin,
            ]);
        });

        $teacher = User::where('branch_id', $branch->id)->whereHas('roles', fn ($query) => $query->where('name', 'Teacher'))->first();

        if ($teacher) {
            Leave::create([
                'user_id' => $teacher->id,
                'type' => 'unpaid',
                'start_date' => today()->addDays(20)->toDateString(),
                'end_date' => today()->addDays(22)->toDateString(),
                'status' => 'rejected',
                'reason' => 'طلب إجازة بدون أجر في أسبوع الاختبارات',
                'decided_by' => $admin,
                'decided_at' => today()->subDays(2),
            ]);

            Penalty::create([
                'user_id' => $teacher->id,
                'penalty_date' => today()->subDays(2)->toDateString(),
                'reason' => 'استخدام الهاتف أثناء الحصة',
                'amount' => 150,
                'notes' => 'خطر أول — التكرار يعني خصماً مضاعفاً',
                'recorded_by' => $admin,
            ]);
        }

        $child = $children->first();

        Incident::create([
            'child_id' => $child->id,
            'incident_date' => today()->subDay()->toDateString(),
            'type' => 'illness',
            'severity' => 'moderate',
            'location' => 'الفصل',
            'description' => 'ارتفاع درجة الحرارة بعد الغداء',
            'action_taken' => 'تم قياس الحرارة وإبلاغ ولي الأمر واستلامه من الروضة',
            'parent_notified' => true,
            'recorded_by' => $admin,
        ]);

        // A day the child has no evaluation yet: one row per child, subject and day.
        $absentDay = collect(range(1, 25))->map(fn (int $daysAgo) => today()->subDays($daysAgo))
            ->first(fn ($date) => ! $date->isWeekend() && DailyEvaluation::where('child_id', $child->id)->whereDate('evaluation_date', $date)->doesntExist());

        DailyEvaluation::create([
            'evaluation_date' => $absentDay->toDateString(),
            'child_id' => $child->id,
            'subject_id' => $child->stage->subjects->first()->id,
            'teacher_id' => $teacher?->id ?? $admin,
            'understanding_level' => 'average',
            'comprehension_percentage' => 0,
            'curriculum_progress' => 'لم يُقيَّم — غياب',
            'homework' => null,
            'class_performance' => 'average',
            'behavior' => 'average',
            'teacher_notes' => null,
            'is_absent' => true,
            'absence_reason' => 'غياب بمرض',
        ]);

        $trip = Trip::where('branch_id', $branch->id)->first();

        if ($trip) {
            $trip->update(['status' => 'cancelled', 'notes' => 'أُلغيت لسوء الأحوال الجوية']);
        }
    }

    /** Rows that were deleted: the "deleted" filter and the restore screens have something to show. */
    private function seedArchivedRows(Branch $branch): void
    {
        $child = Child::with('parent', 'stage', 'classroom')->where('branch_id', $branch->id)->first();

        if (! $child) {
            return;
        }

        Expense::create([
            'number' => Expense::generateNumber(),
            'category' => 'other',
            'amount' => 1250,
            'expense_date' => today()->subDays(12)->toDateString(),
            'paid_to' => 'متجر مجهول',
            'payment_method' => 'cash',
            'description' => 'أُلغيت: مسجلة مرتين بالخطأ',
            'recorded_by' => $child->parent_id,
            'branch_id' => $branch->id,
        ])->delete();

        Child::create([
            'name' => 'طفل مسحوب',
            'name_ar' => 'طفل مسحوب',
            'birth_date' => now()->subYears(3)->toDateString(),
            'gender' => 'male',
            'parent_id' => $child->parent_id,
            'stage_id' => $child->stage_id,
            'classroom_id' => $child->classroom_id,
            'enrollment_date' => now()->subMonths(5)->toDateString(),
            'status' => 'withdrawn',
            'pickup_code' => strtoupper(Str::random(8)),
        ])->delete();
    }

    private function seedPickups(): void
    {
        Child::with('parent')->get()->each(function (Child $child, int $i) {
            $pickups = [
                ['name' => $child->parent->name, 'relation' => 'ولي الأمر', 'phone' => $child->parent->phone, 'national_id' => $this->nationalId($child->id, 1), 'is_active' => true, 'notes' => null],
                ['name' => 'والدة ' . mb_substr($child->parent->name, 0, mb_strpos($child->parent->name . ' ', ' ')), 'relation' => 'جدة', 'phone' => '0100555' . str_pad((string) (100 + $i), 4, '0', STR_PAD_LEFT), 'national_id' => null, 'is_active' => true, 'notes' => 'تستلمه في يومي الثلاثاء والخميس'],
                ['name' => 'سائق العائلة', 'relation' => 'سائق', 'phone' => null, 'national_id' => $this->nationalId($child->id, 2), 'is_active' => false, 'notes' => 'لم يعد مخولاً بالاستلام'],
            ];

            $pickups = array_map(fn (array $pickup) => AuthorizedPickup::create(['child_id' => $child->id] + $pickup), $pickups);

            ChildAttendance::where('child_id', $child->id)->whereNotNull('check_out_at')->latest('attendance_date')->take(5)
                ->get()
                ->each(function (ChildAttendance $attendance, int $n) use ($child, $pickups) {
                    $byGrandmother = $n % 2 === 1;

                    $attendance->update([
                        'authorized_pickup_id' => $pickups[$byGrandmother ? 1 : 0]->id,
                        'released_to' => $pickups[$byGrandmother ? 1 : 0]->name,
                        'notes' => $byGrandmother ? 'استلمته الجدة بعد اتخاذ ولي الأمر' : null,
                    ]);
                });
        });
    }

    /** Faces and identity numbers: staff avatars, children's portraits. */
    private function seedPortraits(): void
    {
        User::whereNotNull('job_title')->get()->each(function (User $staff) {
            $avatar = 'avatars/staff-' . $staff->id . '-' . Str::random(6) . '.svg';
            Storage::disk('public')->put($avatar, $this->portrait($staff->initials, '#1e78c8'));

            $staff->update([
                'avatar' => $avatar,
                'national_id' => $this->nationalId($staff->id, 3),
            ]);
        });

        Child::where('photo_consent', true)->get()->each(function (Child $child) {
            $photo = 'children/portraits/child-' . $child->id . '-' . Str::random(6) . '.svg';
            Storage::disk('public')->put($photo, $this->portrait(mb_substr($child->name, 0, 1), '#b45309'));

            $child->update([
                'photo' => $photo,
                'national_id' => $this->nationalId($child->id, 4),
            ]);
        });
    }

    private function enrichCatalogue(): void
    {
        $icons = ['quran' => 'pi-book', 'arabic' => 'pi-pencil', 'english' => 'pi-globe', 'math' => 'pi-calculator', 'motor' => 'pi-bolt', 'art' => 'pi-palette'];

        Subject::get()->each(function (Subject $subject) use ($icons) {
            $subject->update([
                'description' => 'مادة ' . $subject->name . ' تُدرس أسبوعياً لكل المراحل',
                'icon' => $icons[$subject->slug] ?? 'pi-book',
            ]);
        });

        $stageId = Stage::value('id');

        Skill::get()->each(function (Skill $skill, int $i) use ($stageId) {
            $skill->update([
                'stage_id' => $skill->area === 'educational' ? $stageId : null,
                'description' => 'يُلاحظ المعلم أداء الطفل لمهارة «' . $skill->name . '» خلال الأنشطة اليومية ويقيّمه من 2 إلى 5',
            ]);
        });

        BusRoute::get()->each(fn (BusRoute $route) => $route->update(['notes' => 'تتوقف الحافلة عند كل محطة دقيقتين']));

        $stage = Stage::first();

        FeePlan::create([
            'name' => 'اشتراك شهري — ' . $stage->name,
            'amount' => $stage->monthly_fee,
            'frequency' => 'monthly',
            'attendance_type' => 'full_day',
            'description' => 'سعر مخصص لمرحلة ' . $stage->name,
            'is_active' => true,
            'stage_id' => $stage->id,
        ]);
        Trip::whereNull('notes')->get()->each(fn (Trip $trip) => $trip->update(['notes' => 'اصطحب ولي الأمر بطاقة الاستلام']));
        TripPassenger::whereNull('notes')->get()->take(10)->each(fn (TripPassenger $passenger, int $i) => $passenger->update(['notes' => $i % 2 === 0 ? 'يجلس في المقعد الأمامي' : 'يستمع لسماعة الرقبة عليها']));
    }

    private function enrichRecords(): void
    {
        ChildSubscription::get()->each(function (ChildSubscription $subscription) {
            $subscription->update([
                'notes' => 'اشتراك ' . $subscription->feePlan->name,
                'discount_reason' => $subscription->discount_percent > 0 ? 'خصم الأخوة لعائلة لديها أكثر من طفل' : null,
            ]);
        });

        // The younger child of each family pays less: the discount shows its reason.
        Child::get()->filter(fn (Child $child) => Child::where('parent_id', $child->parent_id)->whereDate('birth_date', '>', $child->birth_date->toDateString())->doesntExist()
            && Child::where('parent_id', $child->parent_id)->count() > 1)
            ->each(fn (Child $child) => $child->subscriptions()->update(['discount_percent' => 10, 'discount_reason' => 'خصم الأخوة لعائلة لديها أكثر من طفل']));

        ChildSubscription::latest('id')->first()?->update(['status' => 'expired', 'end_date' => now()->subMonth()->endOfMonth()->toDateString()]);

        FeeInvoice::where('status', 'pending')->get()->each(fn (FeeInvoice $invoice) => $invoice->update(['notes' => 'يُرجى السداد قبل نهاية الشهر']));
        FeeInvoice::where('status', 'overdue')->get()->each(fn (FeeInvoice $invoice) => $invoice->update(['notes' => 'متأخر — تتم المتابعة مع ولي الأمر']));

        Payment::whereNull('reference')->get()->each(function (Payment $payment, int $i) {
            $payment->update([
                'reference' => 'TRX-' . str_pad((string) (50000 + $payment->id), 8, '0', STR_PAD_LEFT),
                'notes' => $i % 4 === 0 ? 'سُدد عبر تطبيق المحفظة' : null,
            ]);
        });

        SkillAssessment::get()->each(fn (SkillAssessment $assessment, int $i) => $assessment->update(['notes' => $i % 3 === 0 ? 'تحسن ملحوظ هذا الشهر' : ($i % 3 === 1 ? 'يحتاج تدريباً في البيت' : null)]));
        Penalty::whereNull('notes')->get()->each(fn (Penalty $penalty) => $penalty->update(['notes' => 'بعد توجيهين شفهيين']));

        Expense::whereNull('reference')->get()->each(function (Expense $expense, int $i) {
            $attachment = 'expenses/attachments/' . $expense->number . '-' . Str::random(6) . '.svg';
            Storage::disk('public')->put($attachment, $this->portrait('إيصال', '#475569'));

            $expense->update([
                'reference' => 'RECEIPT-' . str_pad((string) (9000 + $i), 6, '0', STR_PAD_LEFT),
                'attachment_path' => $i % 2 === 0 ? $attachment : null,
            ]);
        });
    }

    /**
     * One deleted row per soft-deletable table: the "deleted" filters have something to show.
     * Accounts, children and nurseries are not copied — a deleted one of those changes who may sign in.
     */
    private function seedArchivedCopies(): void
    {
        foreach (glob(app_path('Models/*.php')) as $file) {
            $model = 'App\\Models\\' . basename($file, '.php');

            if (! in_array(SoftDeletes::class, class_uses_recursive($model), true)
                || in_array($model, [AuditLog::class, Child::class, Tenant::class, User::class], true)
                || $this->hasCompositeUnique($model)) {
                continue;
            }

            $row = $model::first();

            if ($row === null) {
                continue;
            }

            $copy = $row->replicate();

            foreach ($this->uniqueColumns($row->getTable()) as $column) {
                if ($column !== 'id') {
                    $copy->setAttribute($column, $this->freshUniqueValue($model, $column, $copy->getAttribute($column)));
                }
            }

            $copy->save();
            $copy->delete();
        }
    }

    /** A copied row can be moved to another day, month or child instead of having its key rewritten. */
    private function seedArchivedDated(): void
    {
        $care = DailyCareLog::first();

        if ($care) {
            $copy = $care->replicate(['care_date']);
            $copy->care_date = $this->freeDay(fn ($date) => DailyCareLog::where('child_id', $care->child_id)->whereDate('care_date', $date)->exists())->toDateString();
            $copy->save();
            $copy->delete();
        }

        $attendance = StaffAttendance::first();

        if ($attendance) {
            $copy = $attendance->replicate(['attendance_date']);
            $copy->attendance_date = $this->freeDay(fn ($date) => StaffAttendance::where('user_id', $attendance->user_id)->whereDate('attendance_date', $date)->exists())->toDateString();
            $copy->save();
            $copy->delete();
        }

        $payroll = PayrollPayment::first();

        if ($payroll) {
            $copy = $payroll->replicate(['period']);
            $copy->period = now()->subMonths(3)->format('Y-m');
            $copy->save();
            $copy->delete();
        }

        $assessment = SkillAssessment::first();

        if ($assessment) {
            $copy = $assessment->replicate(['period']);
            $copy->period = now()->subMonths(2)->format('Y-m');
            $copy->save();
            $copy->delete();
        }

        $evaluation = DailyEvaluation::first();

        if ($evaluation) {
            $copy = $evaluation->replicate(['evaluation_date']);
            $copy->evaluation_date = $this->freeDay(fn ($date) => DailyEvaluation::where('child_id', $evaluation->child_id)->whereDate('evaluation_date', $date)->exists())->toDateString();
            $copy->save();
            $copy->delete();
        }
    }

    private function hasCompositeUnique(string $model): bool
    {
        foreach (Schema::getIndexes((new $model())->getTable()) as $index) {
            if (($index['unique'] ?? false) && count($index['columns']) > 1) {
                return true;
            }
        }

        return false;
    }

    /** The first weekday, counting back from yesterday, on which the test finds no row. */
    private function freeDay(\Closure $taken): \Carbon\Carbon
    {
        for ($daysAgo = 1; ; $daysAgo++) {
            $date = today()->subDays($daysAgo);

            if (! $date->isWeekend() && ! $taken($date)) {
                return $date;
            }
        }
    }

    private function uniqueColumns(string $table): array
    {
        $columns = [];

        foreach (Schema::getIndexes($table) as $index) {
            if (($index['unique'] ?? false) && count($index['columns']) === 1) {
                $columns[] = $index['columns'][0];
            }
        }

        return $columns;
    }

    private function freshUniqueValue(string $model, string $column, mixed $value): mixed
    {
        $numbers = [
            FeeInvoice::class => ['invoice_number' => FeeInvoice::generateInvoiceNumber()],
            Payment::class => ['receipt_number' => Payment::generateReceiptNumber()],
            Expense::class => ['number' => Expense::generateNumber()],
            Voucher::class => ['number' => Voucher::generateNumber()],
        ];

        if (isset($numbers[$model][$column])) {
            return $numbers[$model][$column];
        }

        return is_string($value) ? $value . '-old-' . Str::lower(Str::random(4)) : $value;
    }

    private function seedParentNotifications(): void
    {
        User::whereHas('roles', fn ($query) => $query->where('name', 'Parent'))->get()->each(function (User $parent) {
            $children = Child::where('parent_id', $parent->id)->pluck('id');
            $childIds = $children->isEmpty() ? [-1] : $children->all();

            $notifiables = array_filter([
                FeeInvoice::whereIn('child_id', $childIds)->where('status', 'pending')->latest('id')->first(),
                FeeInvoice::whereIn('child_id', $childIds)->where('status', 'overdue')->latest('id')->first(),
                Payment::whereHas('feeInvoice', fn ($query) => $query->whereIn('child_id', $childIds))->latest('id')->first(),
            ]);

            foreach ($notifiables as $record) {
                $parent->notify(match (true) {
                    $record instanceof FeeInvoice && $record->status === 'overdue' => new InvoiceOverdueNotification($record),
                    $record instanceof FeeInvoice => new InvoiceIssuedNotification($record),
                    default => new PaymentReceivedNotification($record),
                });
            }

            $this->notifyFirst($parent, NewPhotoUploadedNotification::class, ChildPhoto::whereIn('child_id', $childIds)->latest('id')->first());
            $this->notifyFirst($parent, NewEvaluationNotification::class, DailyEvaluation::whereIn('child_id', $childIds)->where('is_absent', false)->latest('id')->first());
            $this->notifyFirst($parent, NewBehaviorRecordNotification::class, BehaviorRecord::whereIn('child_id', $childIds)->latest('id')->first());
            $this->notifyFirst($parent, IncidentRecordedNotification::class, Incident::whereIn('child_id', $childIds)->latest('id')->first());
            $this->notifyFirst($parent, ChildAttendanceNotification::class, ChildAttendance::whereIn('child_id', $childIds)->whereNotNull('check_out_at')->latest('id')->first(), 'out');
            $this->notifyFirst($parent, TripUpdateNotification::class, TripPassenger::whereIn('child_id', $childIds)->latest('id')->first(), 'dropped');

            // The newest two wait unread; the rest were read yesterday.
            $parent->notifications()->orderByDesc('id')->skip(2)->update(['read_at' => now()->subDay()]);
        });
    }

    private function notifyFirst(User $parent, string $notification, ?object $record, ?string ...$extra): void
    {
        if ($record !== null) {
            $parent->notify(new $notification($record, ...$extra));
        }
    }

    /** An Egyptian-style 14 digit number, unique per subject. */
    private function nationalId(int $id, int $series): string
    {
        return '30301' . str_pad((string) $series, 2, '0', STR_PAD_LEFT) . '01' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }

    private function portrait(string $text, string $color): string
    {
        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 200 200">
  <rect width="200" height="200" fill="{$color}"/>
  <circle cx="100" cy="82" r="46" fill="#ffffff" opacity="0.85"/>
  <text x="100" y="172" font-family="sans-serif" font-size="30" fill="#ffffff" text-anchor="middle">{$text}</text>
</svg>
SVG;
    }
}
