<?php

namespace App\Support;

/**
 * Which permission each admin page and action needs — the single source the
 * route gate and the sidebar both read. A page asks for its area's "view"
 * permission, a write action for its "manage" one; any permission in a list is
 * enough. Platform owners pass every gate before this is consulted.
 */
class RoutePermissions
{
    /**
     * Actions that only read: they take the area's first list. Every other action takes the second —
     * so an add or edit form asks for the permission its own submit needs, and nobody is shown a form they cannot save.
     */
    private const READ_ACTIONS = ['index', 'show', 'print', 'pdf', 'overdue', 'finance', 'qr-card', 'daily-report'];

    /** Route-name prefix => [[view permission(s)], [write permission(s)]]. */
    private const AREAS = [
        'admin.children' => [['view children'], ['manage children']],
        // Every guardian's phone and email in one list is for the office; the child's file names its own guardian.
        'admin.parents' => [['manage children', 'view invoices', 'message guardians'], ['manage children']],
        'admin.pickups' => [['manage children'], ['manage children']],
        'admin.attendance' => [['view attendance'], ['record attendance']],
        'admin.subscriptions' => [['manage subscriptions'], ['manage subscriptions']],
        'admin.fee-plans' => [['manage plans'], ['manage plans']],
        'admin.fee-items' => [['manage plans'], ['manage plans']],
        'admin.fees' => [['view invoices'], ['manage invoices']],
        'admin.expenses' => [['view expenses'], ['manage expenses']],
        'admin.vouchers' => [['view vouchers'], ['manage vouchers']],
        'admin.reports' => [['view reports'], ['view reports']],
        'admin.users' => [['view staff'], ['manage users']],
        'admin.staff.attendance' => [['view staff'], ['view staff']],
        'admin.penalties' => [['view staff'], ['view staff']],
        'admin.leaves' => [['view leaves'], ['manage leaves']],
        'admin.payroll' => [['view payroll'], ['manage payroll']],
        'admin.care' => [['view care logs'], ['record care logs']],
        'admin.incidents' => [['view incidents'], ['record incidents']],
        'admin.medications' => [['view care logs', 'manage medications'], ['manage medications']],
        'admin.routes' => [['view transport'], ['manage transport']],
        'admin.trips' => [['view transport'], ['record trips']],
        'admin.skills' => [['manage skills', 'view assessments'], ['manage skills']],
        'admin.activities' => [['view activities'], ['record activities']],
        'admin.photos' => [['manage child photos'], ['manage child photos']],
        'admin.chat' => [['message guardians'], ['message guardians']],
        'admin.posts' => [['manage nursery posts'], ['manage nursery posts']],
        'admin.stages' => [['manage stages'], ['manage stages']],
        'admin.classrooms' => [['manage classrooms'], ['manage classrooms']],
        'admin.subjects' => [['manage subjects'], ['manage subjects']],
        'admin.settings' => [['manage settings'], ['manage settings']],
        'admin.branches' => [['manage settings'], ['manage settings']],
        'admin.audit' => [['view audit log'], ['view audit log']],

        // The staff portal holds a page per thing a classroom does: each opens to whoever may view that thing.
        // "My classrooms" is for who teaches or supervises in them; a nurse or driver works from the children list alone.
        'teacher.classrooms' => [['view classrooms'], ['view classrooms']],
        'teacher.children' => [['view children'], ['view children']],
        'teacher.attendance' => [['view attendance'], ['record attendance']],
        'teacher.care' => [['view care logs'], ['record care logs']],
        'teacher.evaluations' => [['view evaluations'], ['record evaluations']],
        'teacher.photos' => [['view child photos'], ['upload child photos', 'delete child photos']],
        'teacher.behavior' => [['view behavior'], ['record behavior']],
        'teacher.activities' => [['view activities'], ['record activities']],
    ];

    /** Exact route names whose need differs from their area's rule. */
    private const OVERRIDES = [
        'admin.attendance.kiosk' => ['record attendance'],
        'admin.children.transport.update' => ['manage transport'],
        'admin.children.transport.destroy' => ['manage transport'],
        'admin.reports.assessments' => ['view assessments'],
        'admin.fees.payment' => ['record payments'],
        // Erasing a recorded incident's history is an administrator's act, not the recorder's.
        'admin.incidents.destroy' => ['manage settings'],
        // Only who may delete a photo may be offered its form.
        'teacher.photos.destroy' => ['delete child photos'],
    ];

    /** @return array<int, string>|null the permissions that open this route (any one of them), or null when ungated */
    public static function for(string $routeName): ?array
    {
        if (isset(self::OVERRIDES[$routeName])) {
            return self::OVERRIDES[$routeName];
        }

        foreach (self::AREAS as $prefix => [$view, $write]) {
            if (! str_starts_with($routeName, $prefix . '.')) {
                continue;
            }

            return in_array(substr($routeName, strlen($prefix) + 1), self::READ_ACTIONS, strict: true) ? $view : $write;
        }

        return null;
    }
}
