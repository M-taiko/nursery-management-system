<?php

namespace Database\Seeders\Bulk;

use App\Auditing\Auditable;
use App\Models\User;
use App\Notifications\ChildAttendanceNotification;
use App\Notifications\IncidentRecordedNotification;
use App\Notifications\InvoiceIssuedNotification;
use App\Notifications\InvoiceOverdueNotification;
use App\Notifications\NewBehaviorRecordNotification;
use App\Notifications\NewEvaluationNotification;
use App\Notifications\NewPhotoUploadedNotification;
use App\Notifications\PaymentReceivedNotification;
use App\Notifications\TripUpdateNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** What the nursery's people have been told, what the system logged about them, and their reset requests. */
final class PlatformRecordsSeeder extends BulkTableSeeder
{
    private const NOTIFICATIONS_PER_CHILD = 5;

    private const AUDIT_ENTRIES_PER_BRANCH = 90;

    private const LOGIN_ENTRIES_PER_BRANCH = 40;

    private const RESET_TOKENS_PER_NURSERY = 3;

    private const USER_AGENTS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1',
        'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Safari/605.1.15',
    ];

    /** Columns of a row the audit trail never needs to repeat. */
    private const UNLOGGED_COLUMNS = ['id', 'tenant_id', 'branch_id', 'created_at', 'updated_at', 'deleted_at', 'password', 'remember_token', 'avatar'];

    public function seed(): void
    {
        $this->seedNotifications();
        $this->seedAuditLog();
        $this->seedResetTokens();
    }

    /** Parents hear about their children's day: bills, payments, lessons, photos, the bus, incidents. */
    private function seedNotifications(): void
    {
        $rows = [];

        foreach ($this->nursery->branches as $branch) {
            $latest = $this->latestPerChild($branch);

            foreach ($branch->children as $child) {
                $candidates = [
                    ...(array_map(fn (object $invoice) => $this->notification($child, $invoice->status === 'overdue' ? InvoiceOverdueNotification::class : InvoiceIssuedNotification::class, Carbon::parse($invoice->created_at), [
                        'child' => $child->name,
                        'invoice' => $invoice->invoice_number,
                        'total' => $invoice->total,
                        'remaining' => $invoice->total,
                        'due' => $invoice->due_date,
                        'route' => route('parent.invoices.show', $invoice->id),
                    ]), $latest['fee_invoices'][$child->id] ?? [])),
                    ...(array_map(fn (object $payment) => $this->notification($child, PaymentReceivedNotification::class, Carbon::parse($payment->payment_date)->setTime(12, 0), [
                        'child' => $child->name,
                        'invoice' => $payment->invoice_number,
                        'amount' => $payment->amount,
                        'receipt' => $payment->receipt_number,
                        'route' => route('parent.invoices.show', $payment->fee_invoice_id),
                    ]), $latest['payments'][$child->id] ?? [])),
                    ...(array_map(fn (object $evaluation) => $this->notification($child, NewEvaluationNotification::class, Carbon::parse($evaluation->evaluation_date)->setTime(16, 0), [
                        'child' => $child->name,
                        'subject' => $evaluation->subject_name,
                        'date' => $evaluation->evaluation_date,
                        'route' => route('parent.evaluations.index'),
                    ]), $latest['daily_evaluations'][$child->id] ?? [])),
                    ...(array_map(fn (object $record) => $this->notification($child, NewBehaviorRecordNotification::class, Carbon::parse($record->record_date)->setTime(15, 45), [
                        'child' => $child->name,
                        'type' => $record->type,
                        'date' => $record->record_date,
                        'route' => route('parent.behavior.index'),
                    ]), $latest['behavior_records'][$child->id] ?? [])),
                    ...(array_map(fn (object $incident) => $this->notification($child, IncidentRecordedNotification::class, Carbon::parse($incident->incident_date)->setTime(12, 5), [
                        'child' => $child->name,
                        'type' => $incident->type,
                        'severity' => $incident->severity,
                        'date' => $incident->incident_date,
                        'route' => route('parent.incidents.index'),
                    ]), $latest['incidents'][$child->id] ?? [])),
                    ...(array_map(fn (object $photo) => $this->notification($child, NewPhotoUploadedNotification::class, Carbon::parse($photo->photo_date)->setTime(13, 10), [
                        'child' => $child->name,
                        'activity' => $photo->activity,
                        'date' => $photo->photo_date,
                        'route' => route('parent.photos.index'),
                    ]), $latest['child_photos'][$child->id] ?? [])),
                    ...(array_map(fn (object $attendance) => $this->notification($child, ChildAttendanceNotification::class, Carbon::parse($attendance->check_out_at), [
                        'child' => $child->name,
                        'time' => Carbon::parse($attendance->check_out_at)->format('H:i'),
                        'date' => $attendance->attendance_date,
                        'released_to' => $attendance->released_to,
                        'route' => route('parent.attendance.index'),
                    ]), $latest['child_attendances'][$child->id] ?? [])),
                    ...(array_map(fn (object $passenger) => $this->notification($child, TripUpdateNotification::class, Carbon::parse($passenger->trip_date)->setTime(15, 5), [
                        'child' => $child->name,
                        'bus_route' => $passenger->route_name,
                        'stop' => $passenger->stop_name,
                        'time' => '15:05',
                        'route' => route('parent.transport.index'),
                    ]), $latest['trip_passengers'][$child->id] ?? [])),
                ];

                shuffle($candidates);

                foreach (array_slice($candidates, 0, self::NOTIFICATIONS_PER_CHILD) as $row) {
                    $rows[] = $row;
                }
            }
        }

        $this->insert('notifications', $rows);
    }

    private function notification(SeededChild $child, string $type, Carbon $when, array $payload): array
    {
        return [
            'id' => (string) Str::uuid(),
            'type' => $type,
            'notifiable_type' => (new User)->getMorphClass(),
            'notifiable_id' => $child->parentId,
            'data' => json_encode(['kind' => $this->kindOf($type), 'nursery_id' => $this->tenantId(), 'when' => $when->toIso8601String(), ...$payload], JSON_UNESCAPED_UNICODE),
            'read_at' => Lottery::percent(65) ? $when->copy()->addHours(Lottery::int(1, 30)) : null,
            'created_at' => $when,
            'updated_at' => $when,
        ];
    }

    private function kindOf(string $type): string
    {
        static $kinds = [
            InvoiceIssuedNotification::class => 'invoice_issued',
            InvoiceOverdueNotification::class => 'invoice_overdue',
            PaymentReceivedNotification::class => 'payment_received',
            NewEvaluationNotification::class => 'evaluation',
            NewBehaviorRecordNotification::class => 'behavior',
            IncidentRecordedNotification::class => 'incident',
            NewPhotoUploadedNotification::class => 'photo',
            ChildAttendanceNotification::class => 'attendance_out',
            TripUpdateNotification::class => 'trip_dropped',
        ];

        return $kinds[$type];
    }

    /**
     * The newest records of each kind for the branch's children, grouped by child.
     * Soft-deleted rows are left out: nobody is told about what was removed.
     *
     * @return array<string, array<int, array<int, object>>>>
     */
    private function latestPerChild(SeededBranch $branch): array
    {
        $keep = ['fee_invoices' => 2, 'payments' => 2, 'daily_evaluations' => 2, 'behavior_records' => 1, 'incidents' => 1, 'child_photos' => 2, 'child_attendances' => 1, 'trip_passengers' => 1];

        return [
            'fee_invoices' => $this->groupLatest($keep['fee_invoices'], DB::table('fee_invoices')->where('branch_id', $branch->id())->whereNull('deleted_at')->whereIn('status', ['pending', 'overdue', 'paid', 'partial'])->orderByDesc('id')->get(['id', 'child_id', 'status', 'invoice_number', 'total', 'due_date', 'created_at'])),
            'payments' => $this->groupLatest($keep['payments'], DB::table('payments as p')->join('fee_invoices as i', 'i.id', '=', 'p.fee_invoice_id')->where('i.branch_id', $branch->id())->whereNull('p.deleted_at')->orderByDesc('p.id')->get(['p.fee_invoice_id', 'p.receipt_number', 'p.amount', 'p.payment_date', 'i.invoice_number', 'i.child_id'])),
            'daily_evaluations' => $this->groupLatest($keep['daily_evaluations'], DB::table('daily_evaluations as e')->join('subjects as s', 's.id', '=', 'e.subject_id')->where('e.branch_id', $branch->id())->whereNull('e.deleted_at')->where('e.is_absent', false)->orderByDesc('e.id')->get(['e.child_id', 'e.evaluation_date', 's.name as subject_name'])),
            'behavior_records' => $this->groupLatest($keep['behavior_records'], DB::table('behavior_records')->where('branch_id', $branch->id())->whereNull('deleted_at')->orderByDesc('id')->get(['child_id', 'type', 'record_date'])),
            'incidents' => $this->groupLatest($keep['incidents'], DB::table('incidents')->where('branch_id', $branch->id())->whereNull('deleted_at')->orderByDesc('id')->get(['child_id', 'type', 'severity', 'incident_date'])),
            'child_photos' => $this->groupLatest($keep['child_photos'], DB::table('child_photos')->where('branch_id', $branch->id())->whereNull('deleted_at')->orderByDesc('id')->get(['child_id', 'activity', 'photo_date'])),
            'child_attendances' => $this->groupLatest($keep['child_attendances'], DB::table('child_attendances')->where('branch_id', $branch->id())->whereNotNull('check_out_at')->where('attendance_date', '>=', now()->subDays(10)->toDateString())->orderByDesc('id')->get(['child_id', 'attendance_date', 'check_out_at', 'released_to'])),
            'trip_passengers' => $this->groupLatest($keep['trip_passengers'], DB::table('trip_passengers as tp')->join('trips as t', 't.id', '=', 'tp.trip_id')->join('bus_routes as r', 'r.id', '=', 't.bus_route_id')->leftJoin('route_stops as rs', 'rs.id', '=', 'tp.route_stop_id')->where('t.branch_id', $branch->id())->where('tp.status', 'dropped')->orderByDesc('tp.id')->get(['tp.child_id', 't.trip_date', 'r.name as route_name', 'rs.name as stop_name'])),
        ];
    }

    /**
     * @return array<int, array<int, object>> child id => its newest rows
     */
    private function groupLatest(int $keep, iterable $rows): array
    {
        $grouped = [];

        foreach ($rows as $row) {
            if (count($grouped[$row->child_id] ?? []) < $keep) {
                $grouped[$row->child_id][] = $row;
            }
        }

        return $grouped;
    }

    /** Who did what, to which record, from where — including sign-ins that change no record. */
    private function seedAuditLog(): void
    {
        $id = $this->nextId('audit_logs');
        $rows = [];
        $actors = $this->actors();

        foreach ($this->nursery->branches as $branch) {
            foreach ($this->auditedModels() as $model) {
                $rows = [...$rows, ...$this->recordEntries($id, $branch, $model, intdiv(self::AUDIT_ENTRIES_PER_BRANCH, count($this->auditedModels()) + 1))];
            }

            for ($n = 0; $n < self::LOGIN_ENTRIES_PER_BRANCH / 2; $n++) {
                $actor = $actors[$n % count($actors)];
                $signedIn = Lottery::dayBetween(now()->subDays(30), now()->subHours(2))->setTime(Lottery::int(7, 9), Lottery::int(0, 59));

                foreach (['logged_in' => $signedIn, 'logged_out' => $signedIn->copy()->addHours(Lottery::int(6, 9))] as $action => $at) {
                    $rows[] = $this->logRow($id++, $branch->id(), $actor, $action, null, null, null, ['description' => $action === 'logged_in' ? 'تسجيل الدخول' : 'تسجيل الخروج'], $at);
                }
            }
        }

        // Platform-wide acts by an owner: nursery settings, seen from above the branches.
        for ($n = 0; $n < 10; $n++) {
            $at = Lottery::dayBetween(now()->subDays(30), now());

            $rows[] = $this->logRow($id++, null, null, 'updated', (new \App\Models\Tenant)->getMorphClass(), $this->tenantId(), ['sibling_discount_percent' => '5.00'], ['sibling_discount_percent' => (string) $this->nursery->tenant->sibling_discount_percent], $at);
        }

        $this->insert('audit_logs', $rows);
    }

    /**
     * Entries about real records of one audited model in a branch.
     *
     * @return array<int, array<string, mixed>>
     */
    private function recordEntries(int &$id, SeededBranch $branch, string $model, int $count): array
    {
        $table = (new $model)->getTable();
        $records = DB::table($table)->where('tenant_id', $this->tenantId());

        // Payments follow their invoice's branch: the table itself carries none.
        if (Schema::hasColumn($table, 'branch_id')) {
            $records->where('branch_id', $branch->id());
        }

        $records = $records->inRandomOrder()->limit($count)->get();
        $actors = $this->actors();
        $rows = [];

        foreach ($records as $position => $record) {
            $actor = $actors[$position % count($actors)];
            $action = isset($record->deleted_at) && $record->deleted_at !== null
                ? 'deleted'
                : Lottery::pick(['created', 'created', 'updated', 'updated']);
            $at = Carbon::parse($record->created_at ?? now())->addDays(Lottery::int(0, 5));
            $excerpt = $this->excerpt((array) $record);

            if ($action === 'created') {
                $old = null;
                $new = $excerpt;
            } elseif ($action === 'deleted') {
                $old = $excerpt;
                $new = null;
            } else {
                // An edit shows what changed: the note that was written, the status it moved from.
                $old = ['notes' => ''];
                $new = ['notes' => (string) ($record->notes ?? '')];

                if (isset($record->status)) {
                    $old['status'] = $this->previousStatus($record);
                    $new['status'] = (string) $record->status;
                }
            }

            $rows[] = $this->logRow($id++, $branch->id(), $actor, $action, (new $model)->getMorphClass(), $record->id, $old, $new, $at);
        }

        return $rows;
    }

    /** The first values of a record that are worth reading back: its words and numbers, not its keys. */
    private function excerpt(array $record): array
    {
        return array_map('strval', array_slice(array_intersect_key($record, array_flip(array_diff(array_keys($record), self::UNLOGGED_COLUMNS))), 0, 6, true));
    }

    private function previousStatus(object $record): string
    {
        return isset($record->status) && is_string($record->status) ? ($record->status === 'pending' ? 'draft' : 'pending') : '';
    }

    /** @return array<int, array{id: int, name: string}> */
    private function actors(): array
    {
        $actors = [['id' => $this->nursery->adminId, 'name' => 'مدير النظام']];

        foreach ($this->nursery->branches as $branch) {
            foreach ($branch->staff as $member) {
                $actors[] = ['id' => $member->id, 'name' => $member->name];
            }
        }

        return $actors;
    }

    private function logRow(int $id, ?int $branchId, ?array $actor, string $action, ?string $auditableType, ?int $auditableId, ?array $old, ?array $new, Carbon $at): array
    {
        return [
            'id' => $id,
            'tenant_id' => $this->tenantId(),
            'branch_id' => $branchId,
            'user_id' => $actor['id'] ?? null,
            'user_name' => $actor['name'] ?? null,
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $old === null ? null : json_encode($old, JSON_UNESCAPED_UNICODE),
            'new_values' => $new === null ? null : json_encode($new, JSON_UNESCAPED_UNICODE),
            'ip_address' => Lottery::pick(['41.33.'.Lottery::int(1, 250).'.'.Lottery::int(1, 250), '156.215.'.Lottery::int(1, 250).'.'.Lottery::int(1, 250), '10.0.'.Lottery::int(0, 5).'.'.Lottery::int(2, 60)]),
            'user_agent' => Lottery::pick(self::USER_AGENTS),
            'created_at' => $at,
        ];
    }

    /** @return array<int, class-string> */
    private function auditedModels(): array
    {
        $models = [];

        foreach (glob(app_path('Models/*.php')) as $file) {
            $model = 'App\\Models\\'.basename($file, '.php');

            if (in_array(Auditable::class, class_uses_recursive($model), true) && ! in_array($model, [\App\Models\Tenant::class, User::class], true)) {
                $models[] = $model;
            }
        }

        return $models;
    }

    /** Password reset requests a few accounts raised; the tokens are hashed as the app stores them. */
    private function seedResetTokens(): void
    {
        $emails = DB::table('users')->where('tenant_id', $this->tenantId())->where('is_active', true)->inRandomOrder()->limit(self::RESET_TOKENS_PER_NURSERY)->pluck('email');
        $rows = [];

        foreach ($emails as $email) {
            $requestedAt = Lottery::dayBetween(now()->subDays(20), now()->subHour());

            $rows[] = [
                'email' => $email,
                'token' => Hash::make(Str::random(40)),
                'created_at' => $requestedAt,
            ];
        }

        $this->insert('password_reset_tokens', $rows);
    }
}
