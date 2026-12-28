<?php

namespace App\Services;

use App\Auditing\AuditLogger;
use App\Models\Child;
use App\Models\User;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Writes a reviewed sheet: every child, and one guardian account per new guardian, or nothing at all. */
final class ChildImporter
{
    public function __construct(private TenantContext $context, private NurseryMembership $membership) {}

    public function import(ChildImportReview $review): ChildImportResult
    {
        return DB::transaction(function () use ($review) {
            $guardianIdsByEmail = [];
            $parentsCreated = 0;
            $childrenOnExistingParent = 0;

            foreach ($review->rows as $row) {
                $guardianId = $this->guardianId($row, $guardianIdsByEmail, $parentsCreated);
                $childrenOnExistingParent += $row->parentId !== null ? 1 : 0;

                Child::create($row->child + [
                    'parent_id' => $guardianId,
                    'pickup_code' => strtoupper(Str::random(8)),
                ]);
            }

            $children = count($review->rows);

            AuditLogger::event(
                'created',
                "استيراد {$children} طفل من ملف Excel: أُنشئ {$parentsCreated} حساب ولي أمر",
                $this->context->tenant(),
            );

            return new ChildImportResult(
                children: $children,
                parentsCreated: $parentsCreated,
                childrenLinkedToExistingParent: $childrenOnExistingParent,
            );
        });
    }

    /** Siblings in the sheet share one new account: the first row describing the guardian creates it, the rest reuse it. */
    private function guardianId(ChildImportRow $row, array &$guardianIdsByEmail, int &$parentsCreated): int
    {
        $tenantId = (int) $this->context->tenantId();

        if ($row->parentId !== null) {
            if ($row->parentNeedsRole) {
                $this->membership->assign(User::withoutGlobalScopes()->findOrFail($row->parentId), $tenantId, 'Parent');
            }

            return $row->parentId;
        }

        if (isset($guardianIdsByEmail[$row->parentEmail])) {
            return $guardianIdsByEmail[$row->parentEmail];
        }

        $guardian = User::create([
            'name' => $row->newParent['name'],
            'email' => $row->newParent['email'],
            'phone' => $row->newParent['phone'],
            // Untyped, the guardian signs in through "forgot your password".
            'password' => $row->newParent['password'] ?? Str::password(length: 16),
            'email_verified_at' => now(),
        ]);

        $this->membership->assign($guardian, $tenantId, 'Parent');

        $guardianIdsByEmail[$row->parentEmail] = $guardian->id;
        $parentsCreated++;

        return $guardian->id;
    }
}
