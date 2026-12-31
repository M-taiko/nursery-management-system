<?php

namespace App\Services;

use App\Rules\UniquePhone;
use App\Support\PhoneNumber;
use App\Models\Classroom;
use App\Models\Stage;
use App\Models\User;
use App\Support\ChildImportColumns;
use App\Tenancy\NurseryMembership;
use App\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use DateTime;

/**
 * Reads every row of an uploaded sheet against the nursery's own records before
 * anything is written: dates, gender and status are put in canonical form, the
 * stage and classroom are looked up by name, a guardian is matched to an account
 * by email, and each problem is reported under the row and column the user sees.
 */
final class ChildImportValidator
{
    private const DATE_FORMATS = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'];

    private const GENDERS = [
        'male' => ['male', 'm', 'ذكر', 'ولد'],
        'female' => ['female', 'f', 'أنثى', 'بنت'],
    ];

    private const STATUSES = [
        'active' => ['active', 'نشط'],
        'inactive' => ['inactive', 'غير نشط'],
        'graduated' => ['graduated', 'متخرج'],
        'withdrawn' => ['withdrawn', 'منسحب'],
    ];

    private const MESSAGES = [
        'required' => ':attribute مطلوب',
        'email' => ':attribute غير صحيح',
        'max' => ['string' => ':attribute طويل جداً (حتى :max حرفاً)'],
        'min' => ['string' => 'طول :attribute على الأقل :min أحرف'],
        'date_format' => ':attribute ليس تاريخاً صحيحاً — اكتبه مثل 2022-04-15',
        'before' => 'تاريخ الميلاد يجب أن يكون قبل اليوم',
        'rows.*.gender.in' => 'الجنس يجب أن يكون ذكر أو أنثى',
        'rows.*.status.in' => 'الحالة غير معروفة (نشط، غير نشط، متخرج، منسحب)',
        'rows.*.blood_type.in' => 'فصيلة الدم غير معروفة',
        'rows.*.national_id.unique' => 'الرقم القومي مستخدم لطفل آخر',
    ];

    public function __construct(private TenantContext $context, private NurseryMembership $membership) {}

    /**
     * @param  array<int, array<string, string|null>>  $rows
     */
    public function review(array $rows): ChildImportReview
    {
        ksort($rows);

        $stages = Stage::active()->get(['id', 'name'])->mapWithKeys(fn (Stage $stage) => [$this->fold($stage->name) => (int) $stage->id]);
        $classrooms = Classroom::where('is_active', true)->get(['id', 'stage_id', 'name']);
        $accounts = $this->guardianAccounts($rows);

        [$rows, $resolutionErrors] = $this->resolve($rows, $stages, $classrooms, $accounts);

        $errors = $this->fieldErrors($rows);
        $this->flagRepeatedNationalIds($rows, $errors);
        $this->flagRepeatedPhones($rows, $errors);

        // A lookup that failed names what was typed, which says more than the field merely being unfilled.
        foreach ($resolutionErrors as $rowNumber => $rowErrors) {
            $errors[$rowNumber] = array_merge($errors[$rowNumber] ?? [], $rowErrors);
        }

        ksort($errors);

        return new ChildImportReview(
            rows: $this->rowsFitToImport($rows, $errors),
            errors: $errors,
        );
    }

    /**
     * Puts each row in canonical form and settles what lookups can settle.
     *
     * @param  Collection<string, int>  $stages  folded name => id
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, string>>}
     */
    private function resolve(array $rows, Collection $stages, Collection $classrooms, Collection $accounts): array
    {
        $resolved = [];
        $resolutionErrors = [];

        foreach ($rows as $rowNumber => $raw) {
            $row = $this->normalise($raw);
            $rowErrors = [];

            $stageId = filled($row['stage']) ? $stages->get($this->fold($row['stage'])) : null;

            if (filled($row['stage']) && $stageId === null) {
                $rowErrors[$this->header('stage')] = "المرحلة «{$row['stage']}» غير مسجلة في الروضة";
            }

            // A classroom name is only trusted inside the stage the row names: the same name may exist under several stages.
            $classroom = $stageId === null ? null : $classrooms->first(
                fn (Classroom $candidate) => (int) $candidate->stage_id === $stageId && $this->fold($candidate->name) === $this->fold($row['classroom'] ?? ''),
            );

            if ($stageId !== null && filled($row['classroom']) && $classroom === null) {
                $rowErrors[$this->header('classroom')] = "الفصل «{$row['classroom']}» غير مسجل ضمن مرحلة «{$row['stage']}»";
            }

            $row['stage_id'] = $stageId;
            $row['classroom_id'] = $classroom?->id;
            $row['parent_id'] = null;
            $row['parent_needs_role'] = false;

            if (($account = $accounts->get($this->email($row['parent_email']))) !== null) {
                $role = $this->membership->roleIn($account, (int) $this->context->tenantId());

                if ($account->is_super_admin) {
                    $rowErrors[$this->header('parent_email')] = 'هذا البريد يخص حساب مالك المنصة — استخدم بريد ولي الأمر';
                } elseif ($role !== null && $role !== 'Parent') {
                    $rowErrors[$this->header('parent_email')] = "هذا البريد يخص حساباً بدور «{$role}» في هذه الروضة";
                } else {
                    // A parent here already, or an account of another nursery that gains the parent role here.
                    $row['parent_id'] = (int) $account->id;
                    $row['parent_needs_role'] = $role === null;
                }
            }

            $resolved[$rowNumber] = $row;

            if ($rowErrors !== []) {
                $resolutionErrors[$rowNumber] = $rowErrors;
            }
        }

        return [$resolved, $resolutionErrors];
    }

    /** @return array<int, array<string, string>> sheet row => column header => message */
    private function fieldErrors(array $rows): array
    {
        $rules = [];
        $attributes = [];
        $seenEmails = [];

        foreach ($rows as $rowNumber => $row) {
            $prefix = "rows.{$rowNumber}.";
            $isNewGuardian = $row['parent_id'] === null;
            // Siblings written on later rows share the guardian: only the first row has to describe them.
            $describesGuardian = $isNewGuardian && ! in_array($this->email($row['parent_email']), $seenEmails, true);
            $seenEmails[] = $this->email($row['parent_email']);

            $rowRules = [
                'child_name' => 'required|string|max:255',
                'child_name_ar' => 'nullable|string|max:255',
                'birth_date' => 'required|date_format:Y-m-d|before:today',
                'gender' => 'required|in:male,female',
                'stage_id' => 'required',
                // A classroom can only be missed once its stage is known; an unknown stage already says so.
                'classroom_id' => $row['stage_id'] === null ? 'nullable' : 'required',
                'enrollment_date' => 'nullable|date_format:Y-m-d',
                'status' => 'nullable|in:active,inactive,graduated,withdrawn',
                // The unique index covers removed children too: a number they held is refused here, not by the database.
                'national_id' => ['nullable', 'string', 'max:20', Rule::unique('children', 'national_id')],
                'blood_type' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
                'allergies' => 'nullable|string|max:500',
                'medical_notes' => 'nullable|string|max:1000',
                'emergency_contact' => 'nullable|string|max:255',
                'emergency_phone' => 'nullable|string|max:20',
                'parent_email' => 'required|email|max:255',
            ];

            if ($isNewGuardian) {
                $rowRules['parent_name'] = ($describesGuardian ? 'required' : 'nullable') . '|string|max:255';
                $rowRules['parent_phone'] = ['nullable', 'string', 'max:20', new UniquePhone];
                $rowRules['parent_password'] = 'nullable|string|min:8|max:72';
            }

            // Reported in the sheet's column order, so the page reads left to right like the file.
            foreach (array_replace(array_fill_keys(array_keys(ChildImportColumns::COLUMNS), null), $rowRules) as $field => $rule) {
                if ($rule !== null) {
                    $rules[$prefix . $field] = $rule;
                    $attributes[$prefix . $field] = $this->header($field);
                }
            }
        }

        $validator = Validator::make(['rows' => $rows], $rules, self::MESSAGES, $attributes);
        $errors = [];

        foreach ($validator->errors()->toArray() as $key => $messages) {
            [, $rowNumber, $field] = explode('.', $key);
            $errors[(int) $rowNumber][$this->header($field)] = $messages[0];
        }

        return $errors;
    }

    private function flagRepeatedNationalIds(array $rows, array &$errors): void
    {
        $firstSeen = [];

        foreach ($rows as $rowNumber => $row) {
            $id = $row['national_id'] ?? null;

            if (blank($id)) {
                continue;
            }

            if (isset($firstSeen[$id])) {
                $errors[$rowNumber][$this->header('national_id')] = "الرقم القومي مكرر — مستخدم في الصف {$firstSeen[$id]}";
            } else {
                $firstSeen[$id] = $rowNumber;
            }
        }
    }

    /** A guardian signs in with the phone: two new accounts sharing one number could neither of them use it. */
    private function flagRepeatedPhones(array $rows, array &$errors): void
    {
        $firstSeen = [];

        foreach ($rows as $rowNumber => $row) {
            $phone = substr(PhoneNumber::digits($row['parent_phone'] ?? null), -10);

            if ($phone === '' || $row['parent_id'] !== null) {
                continue;
            }

            $firstSeen[$phone] ??= [$rowNumber, $this->email($row['parent_email'])];

            if ($firstSeen[$phone][1] !== $this->email($row['parent_email'])) {
                $errors[$rowNumber][$this->header('parent_phone')] = "رقم الهاتف مستخدم لولي أمر آخر في الصف {$firstSeen[$phone][0]}";
            }
        }
    }

    /** @return array<int, ChildImportRow> */
    private function rowsFitToImport(array $rows, array $errors): array
    {
        $fit = [];

        foreach ($rows as $rowNumber => $row) {
            if (isset($errors[$rowNumber])) {
                continue;
            }

            $fit[$rowNumber] = new ChildImportRow(
                sheetRow: (int) $rowNumber,
                child: [
                    'name' => $row['child_name'],
                    'name_ar' => $row['child_name_ar'],
                    'birth_date' => $row['birth_date'],
                    'gender' => $row['gender'],
                    'national_id' => $row['national_id'],
                    'blood_type' => $row['blood_type'],
                    'allergies' => $row['allergies'],
                    'medical_notes' => $row['medical_notes'],
                    'emergency_contact' => $row['emergency_contact'],
                    'emergency_phone' => $row['emergency_phone'],
                    'stage_id' => $row['stage_id'],
                    'classroom_id' => $row['classroom_id'],
                    'enrollment_date' => $row['enrollment_date'] ?? now()->toDateString(),
                    'status' => $row['status'] ?? 'active',
                ],
                parentId: $row['parent_id'],
                parentNeedsRole: (bool) ($row['parent_needs_role'] ?? false),
                parentEmail: $this->email($row['parent_email']),
                newParent: $row['parent_id'] === null ? [
                    'name' => $row['parent_name'],
                    'email' => $this->email($row['parent_email']),
                    'phone' => $row['parent_phone'],
                    'password' => $row['parent_password'],
                ] : null,
            );
        }

        return $fit;
    }

    /** Every account already holding one of the sheet's guardian emails, across every nursery. */
    private function guardianAccounts(array $rows)
    {
        $emails = [];

        foreach ($rows as $row) {
            if (($email = $this->email($row['parent_email'] ?? null)) !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                $emails[] = $email;
            }
        }

        return User::withoutGlobalScopes()
            ->whereIn('email', array_unique($emails))
            ->get(['id', 'email', 'is_super_admin'])
            ->keyBy(fn (User $user) => $this->email($user->email));
    }

    /** @return array<string, string|null> */
    private function normalise(array $raw): array
    {
        $row = [];

        foreach (array_keys(ChildImportColumns::COLUMNS) as $field) {
            $value = $raw[$field] ?? null;
            $row[$field] = is_string($value) ? trim($value) : $value;
            $row[$field] = $row[$field] === '' ? null : $row[$field];
        }

        foreach (ChildImportColumns::DATE_FIELDS as $field) {
            $row[$field] = $this->canonicalDate($row[$field]);
        }

        // Excel stores 01012345678 typed in a plain cell as a number and drops the zero.
        foreach (['parent_phone', 'emergency_phone'] as $field) {
            $row[$field] = preg_replace('/^(1[0125]\d{8})$/', '0$1', (string) $row[$field]) ?: null;
        }

        $row['gender'] = $this->canonical($row['gender'], self::GENDERS);
        $row['status'] = $this->canonical($row['status'], self::STATUSES);

        return $row;
    }

    /** A date typed in any accepted layout becomes Y-m-d; anything else is left as typed so validation can name it. */
    private function canonicalDate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && DateTime::createFromFormat('!Y-m-d', $value) !== false) {
            return $value;
        }

        foreach (self::DATE_FORMATS as $format) {
            $date = DateTime::createFromFormat('!' . $format, $value);

            if ($date !== false && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return $value;
    }

    /** The key of the option the typed value names, the value itself when already canonical, else the value as typed. */
    private function canonical(?string $value, array $options): ?string
    {
        if ($value === null) {
            return null;
        }

        $folded = $this->fold($value);

        foreach ($options as $key => $spellings) {
            foreach ($spellings as $spelling) {
                if ($this->fold($spelling) === $folded) {
                    return $key;
                }
            }
        }

        return $value;
    }

    /** Case, spacing and alef variants never decide whether two names or two spellings match. */
    private function fold(string $value): string
    {
        $value = mb_strtolower($value);
        $value = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $value);

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function email(?string $value): ?string
    {
        return filled($value) ? mb_strtolower(trim($value)) : null;
    }

    private function header(string $field): string
    {
        return ChildImportColumns::header(match ($field) {
            'stage_id' => 'stage',
            'classroom_id' => 'classroom',
            default => $field,
        });
    }
}
