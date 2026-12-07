<?php

namespace App\Support;

use App\Models\User;
use App\Tenancy\TenantContext;

/**
 * Builds the Zad navigation model (modules → sections → pages) for the
 * current user's role, marks the active row and derives the breadcrumb.
 *
 * Every item defaults to matching its own route plus sibling routes under
 * the same name prefix, so show/create pages keep the list row highlighted.
 */
class Nav
{
    public function __construct(private TenantContext $context) {}

    /** Full ZadRender nav model for the current user. */
    public function model(User $user): array
    {
        $quick = match (true) {
            $user->hasAnyRole(['Admin', 'Accountant', 'Manager']) => [
                ['label' => 'الحضور اليوم', 'icon' => 'pi-verified', 'route' => 'admin.attendance.index'],
                ['label' => 'الفواتير', 'icon' => 'pi-receipt', 'route' => 'admin.fees.index'],
                ['label' => 'المصروفات', 'icon' => 'pi-money-bill', 'route' => 'admin.expenses.index'],
            ],
            $user->hasAnyRole(['Teacher', 'Supervisor', 'Nurse']) => [
                ['label' => 'الحضور اليوم', 'icon' => 'pi-verified', 'route' => 'teacher.attendance.index'],
                ['label' => 'الرعاية اليومية', 'icon' => 'pi-apple', 'route' => 'teacher.care.index'],
            ],
            default => [],
        };

        return [
            'roots' => [
                ['label' => 'الرئيسية', 'icon' => 'pi-home', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')],
            ],
            'quick' => $quick === [] ? null : ['label' => 'وصول سريع', 'items' => $this->rows($quick)],
            'modules' => array_values(array_filter(array_map(
                fn (array $module) => $this->module($module),
                $this->modulesFor($user)
            ))),
        ];
    }

    /** Breadcrumb trail: [icon, label] pairs ending with the current page. */
    public function crumbs(): array
    {
        $user = auth()->user();

        if ($user === null) {
            return [];
        }

        foreach ($this->modulesFor($user) as $module) {
            if (in_array($module['icon'], ['pi-home'], strict: true)) {
                continue;
            }

            foreach ($this->modulePages($module) as $page) {
                if ($this->matches($page)) {
                    return [
                        ['icon' => $module['icon'], 'label' => $module['label']],
                        ['icon' => $page['icon'], 'label' => $page['label']],
                    ];
                }
            }
        }

        return [['icon' => 'pi-chart-pie', 'label' => 'لوحة التحكم']];
    }

    private function module(array $module): ?array
    {
        $sections = [];

        foreach ($module['sections'] ?? [] as $section) {
            $items = $this->rows($section['items']);

            if ($items === []) {
                continue;
            }

            $sections[] = ['label' => $section['label'], 'open' => $section['open'] ?? false, 'items' => $items];
        }

        $loose = $this->rows($module['loose'] ?? []);

        if ($sections === [] && $loose === []) {
            return null;
        }

        $anyActive = collect($sections)->flatMap(fn (array $section) => $section['items'])
            ->contains(fn (array $row) => $row['active'])
            || collect($loose)->contains(fn (array $row) => $row['active']);

        return [
            'label' => $module['label'],
            'icon' => $module['icon'],
            'open' => $anyActive || ($module['open'] ?? false),
            'loose' => $loose,
            'sections' => $sections,
        ];
    }

    private function rows(array $items): array
    {
        $rows = [];

        foreach ($items as $item) {
            $route = $item['route'] ?? null;

            if ($route === null || ! route_exists($route)) {
                continue;
            }

            $rows[] = [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'href' => route($route),
                'active' => request()->routeIs(...$this->patterns($route, $item)),
            ];
        }

        return $rows;
    }

    private function patterns(string $route, array $item): array
    {
        if (isset($item['match'])) {
            return (array) $item['match'];
        }

        // "admin.children.index" also highlights on admin.children.show etc.
        $base = str_ends_with($route, '.index') ? substr($route, 0, -6) : $route;

        return [$route, $base . '.*'];
    }

    private function matches(array $page): bool
    {
        $route = $page['route'] ?? null;

        if ($route === null || ! route_exists($route)) {
            return false;
        }

        return request()->routeIs(...$this->patterns($route, $page));
    }

    private function modulePages(array $module): array
    {
        $pages = $module['loose'] ?? [];

        foreach ($module['sections'] ?? [] as $section) {
            $pages = array_merge($pages, $section['items']);
        }

        return $pages;
    }

    /** The role's modules; admins see the operations tree plus the staff tree. */
    private function modulesFor(User $user): array
    {
        if ($user->hasRole('Parent')) {
            return $this->parentModules();
        }

        if ($user->hasAnyRole(['Teacher', 'Supervisor', 'Nurse', 'Driver'])) {
            return $this->staffModules();
        }

        return array_merge($this->adminModules(), $this->staffModules());
    }

    private function adminModules(): array
    {
        return [
            [
                'label' => 'الأطفال', 'icon' => 'pi-users', 'open' => true,
                'loose' => [['label' => 'الملفات', 'icon' => 'pi-users', 'route' => 'admin.children.index']],
                'sections' => [
                    ['label' => 'الحضور', 'items' => [
                        ['label' => 'كشف اليوم', 'icon' => 'pi-verified', 'route' => 'admin.attendance.index'],
                        ['label' => 'بوابة QR', 'icon' => 'pi-qrcode', 'route' => 'admin.attendance.kiosk'],
                    ]],
                    ['label' => 'الاشتراكات', 'items' => [
                        ['label' => 'اشتراكات الأطفال', 'icon' => 'pi-id-card', 'route' => 'admin.subscriptions.index'],
                        ['label' => 'الباقات', 'icon' => 'pi-wallet', 'route' => 'admin.fee-plans.index'],
                        ['label' => 'الخدمات الإضافية', 'icon' => 'pi-list', 'route' => 'admin.fee-items.index'],
                    ]],
                ],
            ],
            [
                'label' => 'المالية', 'icon' => 'pi-calculator',
                'sections' => [
                    ['label' => 'الفواتير', 'items' => [
                        ['label' => 'كل الفواتير', 'icon' => 'pi-receipt', 'route' => 'admin.fees.index'],
                        ['label' => 'المتأخرة', 'icon' => 'pi-exclamation-triangle', 'route' => 'admin.fees.overdue'],
                    ]],
                    ['label' => 'العمليات', 'items' => [
                        ['label' => 'المصروفات', 'icon' => 'pi-money-bill', 'route' => 'admin.expenses.index'],
                        ['label' => 'السندات', 'icon' => 'pi-file', 'route' => 'admin.vouchers.index'],
                    ]],
                    ['label' => 'التقارير', 'items' => [
                        ['label' => 'التقرير المالي', 'icon' => 'pi-chart-pie', 'route' => 'admin.reports.finance'],
                    ]],
                ],
            ],
            [
                'label' => 'الموظفون', 'icon' => 'pi-briefcase',
                'sections' => [
                    ['label' => 'الفريق', 'items' => [
                        ['label' => 'المستخدمون', 'icon' => 'pi-users', 'route' => 'admin.users.index'],
                        ['label' => 'حضور الموظفين', 'icon' => 'pi-verified', 'route' => 'admin.staff.attendance.index'],
                        ['label' => 'الإجازات', 'icon' => 'pi-calendar', 'route' => 'admin.leaves.index'],
                        ['label' => 'الجزاءات', 'icon' => 'pi-ban', 'route' => 'admin.penalties.index'],
                        ['label' => 'الرواتب', 'icon' => 'pi-money-bill', 'route' => 'admin.payroll.index'],
                    ]],
                ],
            ],
            [
                'label' => 'الرعاية', 'icon' => 'pi-heart',
                'sections' => [
                    ['label' => 'المتابعة', 'items' => [
                        ['label' => 'الرعاية اليومية', 'icon' => 'pi-apple', 'route' => 'admin.care.index'],
                        ['label' => 'الحوادث والإصابات', 'icon' => 'pi-exclamation-circle', 'route' => 'admin.incidents.index'],
                        ['label' => 'الأدوية', 'icon' => 'pi-wave-pulse', 'route' => 'admin.medications.index'],
                    ]],
                ],
            ],
            [
                'label' => 'النقل', 'icon' => 'pi-truck',
                'sections' => [
                    ['label' => 'الخطوط', 'items' => [
                        ['label' => 'خطوط الباصات', 'icon' => 'pi-truck', 'route' => 'admin.routes.index'],
                        ['label' => 'رحلات اليوم', 'icon' => 'pi-map-marker', 'route' => 'admin.trips.index'],
                    ]],
                ],
            ],
            [
                'label' => 'التعليم', 'icon' => 'pi-book',
                'sections' => [
                    ['label' => 'الإعدادات', 'items' => [
                        ['label' => 'المراحل', 'icon' => 'pi-objects-column', 'route' => 'admin.stages.index'],
                        ['label' => 'الفصول', 'icon' => 'pi-building', 'route' => 'admin.classrooms.index'],
                        ['label' => 'المواد', 'icon' => 'pi-book', 'route' => 'admin.subjects.index'],
                        ['label' => 'المهارات', 'icon' => 'pi-star', 'route' => 'admin.skills.index'],
                    ]],
                    ['label' => 'المتابعة', 'items' => [
                        ['label' => 'الأنشطة', 'icon' => 'pi-bolt', 'route' => 'admin.activities.index'],
                        ['label' => 'تقارير التطور', 'icon' => 'pi-chart-bar', 'route' => 'admin.reports.assessments'],
                    ]],
                ],
            ],
            [
                'label' => 'الإعدادات', 'icon' => 'pi-cog',
                'sections' => [
                    ['label' => 'الحضانة', 'items' => [
                        ['label' => 'الإعدادات العامة', 'icon' => 'pi-cog', 'route' => 'admin.settings.edit'],
                        ['label' => 'الفروع', 'icon' => 'pi-building', 'route' => 'admin.branches.index'],
                    ]],
                    ['label' => 'النظام', 'items' => [
                        ['label' => 'سجل العمليات', 'icon' => 'pi-history', 'route' => 'admin.audit.index'],
                        ['label' => 'الإشعارات', 'icon' => 'pi-bell', 'route' => 'notifications.index'],
                    ]],
                ],
            ],
        ];
    }

    private function staffModules(): array
    {
        return [
            [
                'label' => 'فصلي', 'icon' => 'pi-book', 'open' => true,
                'sections' => [
                    ['label' => 'المتابعة', 'items' => [
                        ['label' => 'الحضور اليوم', 'icon' => 'pi-verified', 'route' => 'teacher.attendance.index'],
                        ['label' => 'الرعاية اليومية', 'icon' => 'pi-apple', 'route' => 'teacher.care.index'],
                        ['label' => 'التقييمات', 'icon' => 'pi-clipboard', 'route' => 'teacher.evaluations.index'],
                        ['label' => 'السلوك', 'icon' => 'pi-face-smile', 'route' => 'teacher.behavior.index'],
                        ['label' => 'الأنشطة', 'icon' => 'pi-bolt', 'route' => 'teacher.activities.index'],
                    ]],
                    ['label' => 'الوسائط', 'items' => [
                        ['label' => 'الصور', 'icon' => 'pi-camera', 'route' => 'teacher.photos.index'],
                    ]],
                ],
            ],
            [
                'label' => 'أطفالى', 'icon' => 'pi-users',
                'loose' => [['label' => 'الأطفال', 'icon' => 'pi-users', 'route' => 'teacher.children.index']],
            ],
        ];
    }

    private function parentModules(): array
    {
        return [
            [
                'label' => 'أطفالي', 'icon' => 'pi-users', 'open' => true,
                'sections' => [
                    ['label' => 'اليوم', 'items' => [
                        ['label' => 'الملفات', 'icon' => 'pi-users', 'route' => 'parent.children.index'],
                        ['label' => 'الحضور والانصراف', 'icon' => 'pi-verified', 'route' => 'parent.attendance.index'],
                        ['label' => 'الرعاية والوجبات', 'icon' => 'pi-apple', 'route' => 'parent.care.index'],
                        ['label' => 'النقل', 'icon' => 'pi-truck', 'route' => 'parent.transport.index'],
                    ]],
                    ['label' => 'المتابعة', 'items' => [
                        ['label' => 'التقييمات', 'icon' => 'pi-clipboard', 'route' => 'parent.evaluations.index'],
                        ['label' => 'السلوك', 'icon' => 'pi-face-smile', 'route' => 'parent.behavior.index'],
                        ['label' => 'الصور', 'icon' => 'pi-camera', 'route' => 'parent.photos.index'],
                        ['label' => 'الحوادث', 'icon' => 'pi-exclamation-circle', 'route' => 'parent.incidents.index'],
                        ['label' => 'تقارير التطور', 'icon' => 'pi-chart-bar', 'route' => 'parent.assessments.index'],
                    ]],
                ],
            ],
            [
                'label' => 'الحساب', 'icon' => 'pi-wallet',
                'sections' => [
                    ['label' => 'الفواتير', 'items' => [
                        ['label' => 'فواتيري', 'icon' => 'pi-receipt', 'route' => 'parent.invoices.index'],
                    ]],
                ],
            ],
        ];
    }
}
