<?php

namespace Database\Seeders\Bulk;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The people who work in a nursery: its two nursery-wide accounts, then each branch's team. */
final class StaffSeeder extends BulkTableSeeder
{
    private const HIRED_FROM = '2023-09-01';

    private const JOBS = [
        // role => [job title, salary min, salary max, how many per branch]
        'Manager' => ['مدير فرع', 14000, 19000, 1],
        'Teacher' => ['معلمة', 7500, 11000, 5],
        'Supervisor' => ['مشرفة', 9000, 12500, 2],
        'Nurse' => ['ممرضة', 8000, 10000, 1],
        'Driver' => ['سائق', 6500, 8500, 2],
    ];

    private const CENTRAL = [
        // role => [job title, salary min, salary max]
        'Admin' => ['مدير النظام', 16000, 22000],
        'Accountant' => ['محاسب', 10000, 14000],
    ];

    /** A permission granted to one member of the role directly, beside what the role allows. */
    private const EXTRA_PERMISSIONS = [
        'Teacher' => 'send notifications',
        'Supervisor' => 'manage settings',
    ];

    private const SUBJECTS_PER_TEACHER = 2;

    /** Admin and accountant sit above the branches: their rows carry no branch. */
    public function seedCentralStaff(): void
    {
        $id = $this->nextId('users');
        $rows = [];
        $roles = [];

        foreach (self::CENTRAL as $role => [$title, $min, $max]) {
            $rows[] = $this->member($id, $role, $title, Lottery::money($min, $max), null, null);
            $roles[] = $this->roleRow($id, $role);

            if ($role === 'Admin') {
                $this->nursery->adminId = $id;
            } else {
                $this->nursery->accountantId = $id;
            }

            $id++;
        }

        $this->insert('users', $rows);
        $this->insert('model_has_roles', $roles);
    }

    public function seed(SeededBranch $branch): void
    {
        $id = $this->nextId('users');
        $rows = [];
        $roles = [];
        $extraPermissions = [];

        foreach (self::JOBS as $role => [$title, $min, $max, $count]) {
            for ($n = 1; $n <= $count; $n++) {
                $salary = Lottery::money($min, $max);
                $row = $this->member($id, $role, $title, $salary, $branch->id(), null);

                $rows[] = $row;
                $roles[] = $this->roleRow($id, $role);
                $branch->staff[] = $this->workingHere($row, $role, $salary);

                if ($n === 1 && isset(self::EXTRA_PERMISSIONS[$role])) {
                    $extraPermissions[] = $this->permissionRow($id, self::EXTRA_PERMISSIONS[$role]);
                }

                $id++;
            }
        }

        // A teacher who left months ago: her history stays, her account is closed.
        $departedAt = Lottery::dayBetween(now()->subMonths(9), now()->subMonth());
        $row = $this->member($id, 'Teacher', 'معلمة', Lottery::money(7500, 11000), $branch->id(), $departedAt);

        $rows[] = $row;
        $roles[] = $this->roleRow($id, 'Teacher');
        $branch->staff[] = $this->workingHere($row, 'Teacher', $row['base_salary'], stillWorking: false);

        $this->insert('users', $rows);
        $this->insert('model_has_roles', $roles);
        $this->insert('model_has_permissions', $extraPermissions);
        $this->seedTeachingAssignments($branch);
    }

    private function member(int $id, string $role, string $title, string $salary, ?int $branchId, ?Carbon $departedAt): array
    {
        $hiredAt = Lottery::dayBetween(Carbon::parse(self::HIRED_FROM), now()->subMonths(4));
        $branchCode = $branchId === null ? 'hq' : $this->branchCode($branchId);

        return AccountFactory::make($id, $this->nursery->passwordHash, [
            'name' => $this->staffName($role),
            'email' => strtolower($role).".{$this->nursery->code()}.{$branchCode}.{$id}@bulk.test",
            'avatar' => PlaceholderImage::avatar($role),
            'is_active' => $departedAt === null && Lottery::percent(95),
            'remember_token' => Str::random(10),
            'tenant_id' => $this->tenantId(),
            'branch_id' => $branchId,
            'job_title' => $title,
            'hire_date' => $hiredAt,
            'base_salary' => $salary,
            'national_id' => IdentityNumbers::nationalId(3, $id),
            'created_at' => $hiredAt,
            'deleted_at' => $departedAt,
        ]);
    }

    private function workingHere(array $row, string $role, string $salary, bool $stillWorking = true): SeededStaff
    {
        return new SeededStaff($row['id'], $row['name'], $role, $salary, Carbon::instance($row['hire_date']), $stillWorking);
    }

    private function staffName(string $role): string
    {
        return match ($role) {
            'Driver', 'Admin' => NamePools::staffMan(),
            'Manager' => Lottery::percent(50) ? NamePools::staffMan() : NamePools::staffWoman(),
            default => NamePools::staffWoman(),
        };
    }

    private function branchCode(int $branchId): string
    {
        foreach ($this->nursery->branches as $branch) {
            if ($branch->id() === $branchId) {
                return $branch->code();
            }
        }

        return 'hq';
    }

    private function roleRow(int $userId, string $role): array
    {
        return [
            'role_id' => $this->nursery->roles[$role],
            'model_type' => (new User)->getMorphClass(),
            'model_id' => $userId,
            'tenant_id' => $this->tenantId(),
        ];
    }

    private function permissionRow(int $userId, string $permission): array
    {
        return [
            'permission_id' => DB::table('permissions')->where('name', $permission)->value('id'),
            'model_type' => (new User)->getMorphClass(),
            'model_id' => $userId,
            'tenant_id' => $this->tenantId(),
        ];
    }

    /** Each teacher leads the subjects she was hired for in one classroom. */
    private function seedTeachingAssignments(SeededBranch $branch): void
    {
        $id = $this->nextId('teacher_subject');
        $classrooms = array_values($branch->classrooms);
        $rows = [];

        foreach ($branch->staffOf('Teacher') as $position => $teacher) {
            if (! $teacher->stillWorking) {
                continue;
            }

            $subjectIds = $this->nursery->subjectIds();
            shuffle($subjectIds);

            foreach (array_slice($subjectIds, 0, self::SUBJECTS_PER_TEACHER) as $subjectId) {
                $rows[] = $this->entered([
                    'id' => $id++,
                    'teacher_id' => $teacher->id,
                    'subject_id' => $subjectId,
                    'classroom_id' => $classrooms[$position % count($classrooms)],
                ], $teacher->hiredAt);
            }
        }

        $this->insert('teacher_subject', $rows);
    }
}
