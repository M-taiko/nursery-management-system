<?php

namespace App\Support;

use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

/**
 * Builds the Zad navigation model for the current user's role: Home, the starred
 * pages, each section of one page as a plain link, then the sections that unfold.
 * Marks the active row and derives the breadcrumb.
 *
 * Every item defaults to matching its own route plus sibling routes under
 * the same name prefix, so show/create pages keep the list row highlighted.
 */
class Nav
{
    /** Session key: the hrefs of the pages the account starred for Quick access. */
    private const STARRED = 'nav_stars';

    public function __construct(private TenantContext $context) {}

    private ?array $resolved = null;

    private bool $resolvedFor = false;

    private ?int $resolvedUser = null;

    /** Full ZadRender nav model for the current user. */
    public function model(User $user): array
    {
        // Outside every nursery the dashboard itself is the platform's: the link stays the same for everyone.
        $roots = [['label' => 'الرئيسية', 'icon' => 'pi-home', 'href' => route('dashboard'), 'active' => request()->routeIs('dashboard')]];
        $modules = [];

        foreach (array_filter(array_map(fn (array $definition) => $this->module($definition, $user), $this->tree($user))) as $module) {
            // A section of one page is a direct link, not a section to unfold. It is named after its page,
            // unless another section already goes by that name (the teacher's children beside the
            // children module): then it keeps its own section's name.
            if ($module['sections'] === [] && count($module['loose']) === 1) {
                $page = $module['loose'][0];
                $taken = collect($modules)->contains(fn (array $other) => $other['label'] === $page['label']);
                $roots[] = ['label' => $taken ? $module['label'] : $page['label'], 'icon' => $page['icon'], 'href' => $page['href'], 'active' => $page['active']];
                continue;
            }

            $modules[] = $module;
        }

        $starred = $this->starred($user);

        return [
            'labels' => [
                'star' => 'تثبيت {label} في الوصول السريع',
                'unstar' => 'إزالة {label} من الوصول السريع',
            ],
            'roots' => $roots,
            'quick' => [
                'label' => 'وصول سريع',
                'icon' => 'pi-star-fill',
                // Open while it holds the page on screen, so the lit row is never hidden.
                'open' => collect($starred)->contains(fn (array $row) => $row['active']),
                'empty' => 'اضغط النجمة بجانب أي صفحة لتثبيتها هنا.',
                'items' => $starred,
            ],
            'modules' => $modules,
        ];
    }

    /** The role's modules with the account's own pages. The owner's notifications sit with the other platform pages, not under a personal module. @return array<int, array> */
    private function tree(User $user): array
    {
        return $user->is_super_admin ? $this->modulesFor($user) : array_merge($this->modulesFor($user), [$this->accountModule()]);
    }

    /**
     * Every sidebar page the account may open, in the order the sidebar lists them.
     * `group` names where the page sits, for the page search.
     *
     * @return array<int, array{label: string, icon: string, href: string, group: string, active: bool, fav: bool}>
     */
    public function pages(User $user): array
    {
        $pages = [];

        foreach ($this->tree($user) as $definition) {
            $module = $this->module($definition, $user);

            if ($module === null) {
                continue;
            }

            foreach ($module['loose'] as $page) {
                $pages[] = ['group' => ''] + $page;
            }

            foreach ($module['sections'] as $section) {
                foreach ($section['items'] as $page) {
                    $pages[] = ['group' => $module['label'] . ' · ' . $section['label']] + $page;
                }
            }
        }

        return $pages;
    }

    /**
     * The pages starred for Quick access, in the order the sidebar lists them.
     * Until the account chooses its own, each role starts with the pages it opens most.
     *
     * @return array<int, array{label: string, icon: string, href: string, fav: true, active: bool}>
     */
    public function starred(User $user): array
    {
        return array_values(array_map(
            fn (array $page) => ['label' => $page['label'], 'icon' => $page['icon'], 'href' => $page['href'], 'fav' => true, 'active' => $page['active']],
            array_filter($this->pages($user), fn (array $page) => $page['fav']),
        ));
    }

    /** Stars or unstars a sidebar page for Quick access. A page the account may not open is refused. */
    public function setStarred(User $user, string $href, bool $on): void
    {
        if (! in_array($href, array_column($this->pages($user), 'href'), true)) {
            throw ValidationException::withMessages(['href' => __('validation.exists', ['attribute' => 'href'])]);
        }

        $hrefs = array_column($this->starred($user), 'href');
        $hrefs = $on ? [...$hrefs, $href] : array_values(array_diff($hrefs, [$href]));

        session([self::STARRED => $hrefs]);
    }

    /** The starred hrefs: the account's own choice once made, else its role's starting pages. @return string[] */
    private function starredHrefs(User $user): array
    {
        $stored = session(self::STARRED);

        if (is_array($stored)) {
            return $stored;
        }

        $routes = match (true) {
            $user->hasAnyRole(['Admin', 'Accountant', 'Manager']) => ['admin.attendance.index', 'admin.fees.index', 'admin.expenses.index'],
            $user->hasAnyRole(['Teacher', 'Supervisor', 'Nurse']) => ['teacher.attendance.index', 'teacher.care.index'],
            default => [],
        };

        return array_values(array_map(fn (string $route) => route($route), array_filter($routes, fn (string $route) => $this->mayVisit($user, $route))));
    }

    /**
     * The trail as the sidebar tells it: the page's section, then the pages above
     * the record, then the record. A section of several pages is only a heading
     * there, so it is not a link; the page on screen is never a link.
     *
     * @param  string|null  $recordLabel  what the record page calls the record on screen
     * @return array<int, array{icon: string, label: string, href: ?string}>
     */
    public function crumbs(?string $recordLabel = null): array
    {
        $user = auth()->user();
        $page = $this->currentPage();

        if ($page === null || $user === null) {
            $utility = [
                'platform.notifications.index' => ['icon' => 'pi-bell', 'label' => 'إشعارات المنصة'],
                'admin.audit.index' => ['icon' => 'pi-history', 'label' => 'سجل التغييرات'],
                'profile.edit' => ['icon' => 'pi-user', 'label' => 'حسابي'],
            ][request()->route()?->getName() ?? ''] ?? ['icon' => 'pi-chart-pie', 'label' => 'لوحة التحكم'];

            return [['href' => null] + $utility];
        }

        $module = $this->module($page['module'], $user) ?? ['loose' => [], 'sections' => []];
        $isRootSection = $module['sections'] === [] && count($module['loose']) === 1;
        $onPage = request()->route()?->getName() === $page['route'];
        $item = ['icon' => $page['item']['icon'], 'label' => $page['item']['label']];

        $trail = $isRootSection ? [] : [['href' => null, 'icon' => $page['module']['icon'], 'label' => $page['module']['label']]];

        if ($onPage) {
            $trail[] = ['href' => null] + $item;

            return $trail;
        }

        return [...$trail, ['href' => route($page['route'])] + $item, ['href' => null, 'icon' => 'pi-file', 'label' => $recordLabel ?: 'التفاصيل']];
    }

    /**
     * The nav page that owns the current request: module + item + its href.
     * Sibling pages (create / edit / show) resolve to their list page, so the
     * open-page tab and the highlighted row stay one per section.
     */
    public function currentPage(): ?array
    {
        $user = auth()->user();
        $current = request()->route()?->getName();

        if ($user === null || $current === null) {
            return null;
        }

        if ($this->resolvedFor && $this->resolvedUser === $user->id) {
            return $this->resolved;
        }

        $best = null;
        $bestScore = -1;

        foreach ($this->modulesFor($user) as $module) {
            foreach ($this->modulePages($module) as $item) {
                $route = $item['route'] ?? null;

                if ($route === null || ! route_exists($route) || ! $this->mayVisit($user, $route)) {
                    continue;
                }

                $score = $this->matchScore($current, $route, $item);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $best = ['module' => $module, 'item' => $item, 'route' => $route];
                }
            }
        }

        $this->resolvedFor = true;
        $this->resolvedUser = $user->id;

        return $this->resolved = $best;
    }

    private function module(array $module, User $user): ?array
    {
        $starred = $this->starredHrefs($user);
        $loose = $this->rows($module['loose'] ?? [], $user, $starred);
        $sections = [];

        foreach ($module['sections'] ?? [] as $section) {
            $items = $this->rows($section['items'], $user, $starred);

            if ($items === []) {
                continue;
            }

            // A section holding one page is a direct link: a heading that unfolds onto a single row goes nowhere.
            if (count($items) === 1) {
                $loose = [...$loose, ...$items];
                continue;
            }

            $sections[] = ['label' => $section['label'], 'items' => $items];
        }

        if ($sections === [] && $loose === []) {
            return null;
        }

        $rowIsActive = fn (array $row): bool => $row['active'];
        $anyActive = collect($loose)->contains($rowIsActive)
            || collect($sections)->contains(fn (array $section) => collect($section['items'])->contains($rowIsActive));

        /* Only the module holding the current page is rendered open, and inside it only the section holding that page. */
        $sections = array_map(fn (array $section) => $section + [
            'open' => collect($section['items'])->contains($rowIsActive),
            'count' => count($section['items']),
        ], $sections);

        return [
            'label' => $module['label'],
            'icon' => $module['icon'],
            'open' => $anyActive,
            'active' => $anyActive,
            'loose' => $loose,
            'sections' => $sections,
        ];
    }

    /** @param  string[]  $starred  hrefs kept in Quick access */
    private function rows(array $items, User $user, array $starred): array
    {
        $rows = [];

        foreach ($items as $item) {
            $route = $item['route'] ?? null;

            if ($route === null || ! route_exists($route) || ! $this->mayVisit($user, $route)) {
                continue;
            }

            $href = route($route);

            $rows[] = [
                'label' => $item['label'],
                'icon' => $item['icon'],
                'href' => $href,
                'active' => ($this->currentPage()['route'] ?? null) === $route,
                'fav' => in_array($href, $starred, true),
            ];
        }

        return $rows;
    }

    /**
     * How specifically a nav item matches the current route name: the length
     * of the matched prefix, so "بوابة QR" (admin.attendance.kiosk) beats
     * "كشف اليوم" (admin.attendance.*) on the kiosk page. -1 = no match.
     */
    private function matchScore(string $current, string $route, array $item): int
    {
        $base = str_ends_with($route, '.index') ? substr($route, 0, -6) : $route;
        $patterns = isset($item['match']) ? (array) $item['match'] : [$route, $base . '.*'];

        $score = -1;

        foreach ($patterns as $pattern) {
            if (! Str::is($pattern, $current)) {
                continue;
            }

            // An exact pattern outranks a wildcard that shares its prefix.
            $candidate = strlen(rtrim($pattern, '*.')) + (str_contains($pattern, '*') ? 0 : 1);

            $score = max($score, $candidate);
        }

        return $score;
    }

    private function modulePages(array $module): array
    {
        $pages = $module['loose'] ?? [];

        foreach ($module['sections'] ?? [] as $section) {
            $pages = array_merge($pages, $section['items']);
        }

        return $pages;
    }

    /**
     * The role's modules. Staff without admin permissions see only their own
     * tree; everyone else sees the operations tree, plus the staff tree only
     * when the teacher area's role gate lets them in (otherwise the links 403).
     */
    private function modulesFor(User $user): array
    {
        if ($user->hasRole('Parent')) {
            return $this->parentModules();
        }

        if ($this->hasStaffRole($user) && ! $this->mayVisit($user, 'admin.children.index')) {
            return $this->staffModules();
        }

        if ($user->is_super_admin && ! $this->context->isActive()) {
            return $this->platformModules();
        }

        $modules = $this->hasStaffRole($user)
            ? array_merge($this->adminModules(), $this->staffModules())
            : $this->adminModules();

        // The platform module spans every nursery, so only super admins get it.
        return $user->is_super_admin ? array_merge($this->platformModules(), $modules) : $modules;
    }

    /** What every other account has whatever its role: its own notifications. */
    private function accountModule(): array
    {
        return [
            'label' => 'حسابي', 'icon' => 'pi-user',
            'sections' => [],
            'loose' => [
                ['label' => 'الملف الشخصي', 'icon' => 'pi-user', 'route' => 'profile.edit'],
                ['label' => 'الإشعارات', 'icon' => 'pi-bell', 'route' => 'notifications.index'],
            ],
        ];
    }

    /** The pages that span every nursery — the platform owner's alone. */
    private function platformModules(): array
    {
        return [
            [
                'label' => 'المنصة', 'icon' => 'pi-globe', 'open' => true,
                'loose' => [
                    ['label' => 'نظرة عامة', 'icon' => 'pi-chart-bar', 'route' => 'platform.overview'],
                    ['label' => 'الحضانات', 'icon' => 'pi-building', 'route' => 'platform.nurseries.index'],
                    ['label' => 'المستخدمون', 'icon' => 'pi-users', 'route' => 'platform.users.index'],
                    ['label' => 'إشعارات المنصة', 'icon' => 'pi-bell', 'route' => 'platform.notifications.index'],
                    // Outside every nursery the owner has no settings module to find the trail under.
                    ...($this->context->isActive() ? [] : [['label' => 'سجل التغييرات', 'icon' => 'pi-history', 'route' => 'admin.audit.index']]),
                ],
            ],
        ];
    }

    private function hasStaffRole(User $user): bool
    {
        return $user->is_super_admin || $user->hasAnyRole(['Teacher', 'Supervisor', 'Nurse', 'Driver']);
    }

    /** Whether the account would be let into the page of this route — the same test the sidebar is built on. */
    public function canOpen(User $user, string $routeName): bool
    {
        return $this->mayVisit($user, $routeName);
    }

    /**
     * Whether the user passes the page route's own role / permission gates,
     * so the sidebar only lists pages that will not answer 403.
     */
    private function mayVisit(User $user, string $route): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        $middleware = collect(Route::getRoutes()->getByName($route)?->gatherMiddleware() ?? []);

        $roles = $middleware->filter(fn (string $m) => str_starts_with($m, 'role:'))
            ->flatMap(fn (string $m) => explode('|', substr($m, 5)));

        if ($roles->isNotEmpty() && ! $user->hasAnyRole($roles->all())) {
            return false;
        }

        $permissions = RoutePermissions::for($route);

        return $permissions === null || $user->canAny($permissions);
    }

    private function adminModules(): array
    {
        return [
            [
                'label' => 'الأطفال', 'icon' => 'pi-users',
                'loose' => [
                    ['label' => 'الملفات', 'icon' => 'pi-users', 'route' => 'admin.children.index'],
                    ['label' => 'أولياء الأمور', 'icon' => 'pi-address-book', 'route' => 'admin.parents.index'],
                ],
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
                'label' => __('navigation.communication'), 'icon' => 'pi-comments',
                'loose' => [
                    ['label' => __('navigation.chats'), 'icon' => 'pi-comments', 'route' => 'admin.chat.index'],
                    ['label' => __('navigation.nursery_news'), 'icon' => 'pi-megaphone', 'route' => 'admin.posts.index'],
                    ['label' => __('navigation.activity_photos'), 'icon' => 'pi-camera', 'route' => 'admin.photos.index'],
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
                'label' => 'الإعدادات', 'icon' => 'pi-cog',
                'sections' => [
                    ['label' => 'الحضانة', 'items' => [
                        ['label' => 'الإعدادات العامة', 'icon' => 'pi-cog', 'route' => 'admin.settings.edit'],
                        ['label' => 'الفروع', 'icon' => 'pi-building', 'route' => 'admin.branches.index'],
                    ]],
                    ['label' => 'النظام', 'items' => [
                        ['label' => 'سجل العمليات', 'icon' => 'pi-history', 'route' => 'admin.audit.index'],
                    ]],
                ],
            ],
        ];
    }

    private function staffModules(): array
    {
        return [
            [
                'label' => 'فصلي', 'icon' => 'pi-book',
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
                'loose' => [['label' => 'فصولي', 'icon' => 'pi-book', 'route' => 'teacher.classrooms.index']],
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
                'label' => 'أطفالي', 'icon' => 'pi-users',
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
                'label' => __('navigation.news'), 'icon' => 'pi-megaphone',
                'loose' => [['label' => __('navigation.nursery_news'), 'icon' => 'pi-megaphone', 'route' => 'parent.feed.index']],
            ],
            [
                'label' => __('navigation.chat'), 'icon' => 'pi-comments',
                'loose' => [['label' => __('navigation.chat_with_office'), 'icon' => 'pi-comments', 'route' => 'parent.chat.index']],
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
