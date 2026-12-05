<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('student-login', fn ($request) => Limit::perMinute(8)->by(strtolower((string) $request->input('login')).'|'.$request->ip()));

        View::composer(['layouts.partials._top-nav', 'layouts.partials._header', 'components.partials._header'], function ($view) {
            $routeName = Route::currentRouteName() ?? '';
            $meta = $this->buildAdminNavigationMeta($routeName);

            $view->with($meta);
            // Walks every route, so build it once per request even when
            // several header partials render on the same page.
            $attributes = request()->attributes;
            if (! $attributes->has('inkySearchEntries')) {
                $attributes->set('inkySearchEntries', $this->buildInkySearchEntries());
            }
            $view->with('inkySearchEntries', $attributes->get('inkySearchEntries'));
        });

        // Browser-tab title fallback for every admin page that doesn't set @section('title').
        View::composer('layouts.partials._head', function ($view) {
            $routeName = Route::currentRouteName() ?? '';
            $meta = $this->buildAdminNavigationMeta($routeName);
            $view->with('headPageTitle', last($meta['breadcrumbs'])['label'] ?? '');
        });

        View::composer('pages.*.hub', function ($view) {
            $user = auth()->user();

            if (!$user) {
                return;
            }

            $routePermissions = [];

            $canAccessRoute = function (?string $routeName) use ($user, &$routePermissions): bool {
                if (!$routeName) {
                    return false;
                }

                if (! array_key_exists($routeName, $routePermissions)) {
                    $route = Route::getRoutes()->getByName($routeName);

                    if (!$route) {
                        $routePermissions[$routeName] = [];
                    } else {
                        $routePermissions[$routeName] = collect($route->gatherMiddleware())
                            ->filter(fn ($middleware) => str_starts_with($middleware, 'permission:'))
                            ->flatMap(function ($middleware) {
                                $raw = substr($middleware, strlen('permission:'));

                                return array_map('trim', explode(',', $raw));
                            })
                            ->filter()
                            ->values()
                            ->all();
                    }
                }

                $permissions = $routePermissions[$routeName];

                if (empty($permissions)) {
                    return true;
                }

                return $user->hasAnyPermission($permissions);
            };

            if ($view->offsetExists('cards')) {
                $cards = collect($view->offsetGet('cards'))
                    ->filter(fn ($card) => $canAccessRoute($card['route'] ?? null))
                    ->values()
                    ->all();

                $view->with('cards', $cards);
            }

            if ($view->offsetExists('sections')) {
                $sections = collect($view->offsetGet('sections'))
                    ->map(function ($cards) use ($canAccessRoute) {
                        return collect($cards)
                            ->filter(fn ($card) => $canAccessRoute($card['route'] ?? null))
                            ->values()
                            ->all();
                    })
                    ->filter(fn ($cards) => !empty($cards))
                    ->all();

                $view->with('sections', $sections);
            }
        });
    }

    private function buildAdminNavigationMeta(string $routeName): array
    {
        // Unnamed routes get framework names like "generated::aB3x…"; never show those.
        if (Str::startsWith($routeName, 'generated::')) {
            $routeName = '';
        }

        $pageTitle = '';
        $hubRoute = null;
        $hubLabel = null;

        $hubMap = [
            'inventory.sales.' => ['route' => 'inventory.sales.hub', 'label' => __('Inventory Sales Hub')],
            'inventory.' => ['route' => 'inventory.hub', 'label' => __('Inventory')],
            'yearly-final-report.' => ['route' => 'results.hub', 'label' => __('Results')],
            'result.yearly-final-report.' => ['route' => 'results.hub', 'label' => __('Results')],
            'result.progress-report.' => ['route' => 'results.hub', 'label' => __('Results')],
            'result.tutorial-report.' => ['route' => 'results.hub', 'label' => __('Results')],
            'results.' => ['route' => 'results.hub', 'label' => __('Results')],
            'exams.' => ['route' => 'results.hub', 'label' => __('Results')],
            'student-subjects.' => ['route' => 'results.hub', 'label' => __('Results')],
            'admit-seat-cards.' => ['route' => 'results.hub', 'label' => __('Results')],
            'onlineexams.' => ['route' => 'results.hub', 'label' => __('Results')],
            'progress-report.' => ['route' => 'results.hub', 'label' => __('Results')],
            'tutorial-report.' => ['route' => 'results.hub', 'label' => __('Results')],
            'fee-due-report.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'student-due-report.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'student-receive-report.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'student-receivable-report.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'student-payment-report.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'student-ledger-report.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'students.' => ['route' => 'students.hub', 'label' => __('Students')],
            'teacher-section-assignments.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'teachers.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'lms.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'lessonplan.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'lessonplans.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'topics.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'discipline.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'timetable.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'activities.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'clubs.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'health.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'sports.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'homework.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'lessons.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'classrooms.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'routines.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'subjects.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'sessions.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'groups.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'sections.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'classes.' => ['route' => 'academics.hub', 'label' => __('Academics')],
            'attendance.' => ['route' => 'attendance.hub', 'label' => __('Attendance')],
            'fees.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'payments.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'transports.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'free-studentships.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'scholarships.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'fee-sets.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'fee_categories.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'fee-categories.' => ['route' => 'fees.hub', 'label' => __('Fees')],
            'financials.' => ['route' => 'financials.hub', 'label' => __('Income & Expense')],
            'incomes.' => ['route' => 'financials.hub', 'label' => __('Income & Expense')],
            'expenses.' => ['route' => 'financials.hub', 'label' => __('Income & Expense')],
            'transactions.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'income-categories.' => ['route' => 'financials.hub', 'label' => __('Income & Expense')],
            'expense-categories.' => ['route' => 'financials.hub', 'label' => __('Income & Expense')],
            'shareholder-transactions.' => ['route' => 'shareholders.hub', 'label' => __('Shareholders')],
            'shareholders.' => ['route' => 'shareholders.hub', 'label' => __('Shareholders')],
            'account-groups.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'accounts-list.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'ledger.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'accounting-periods.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'journal-entries.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'bank-accounts.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'mobile-banking-accounts.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'hand-cash.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'reports.' => ['route' => 'accounts.hub', 'label' => __('Accounts')],
            'assets.' => ['route' => 'assets.hub', 'label' => __('Assets')],
            'asset-categories.' => ['route' => 'assets.hub', 'label' => __('Assets')],
            'asset-purchases.' => ['route' => 'assets.hub', 'label' => __('Assets')],
            'asset-issues.' => ['route' => 'assets.hub', 'label' => __('Assets')],
            'budget.' => ['route' => 'budget.hub', 'label' => __('Budget')],
            'budget-allocations.' => ['route' => 'budget.hub', 'label' => __('Budget')],
            'users.' => ['route' => 'users.hub', 'label' => __('Users')],
            'audit-trails.' => ['route' => 'users.hub', 'label' => __('Users')],
            'roles.' => ['route' => 'users.hub', 'label' => __('Users')],
            'permissions.' => ['route' => 'users.hub', 'label' => __('Users')],
            'permission-categories.' => ['route' => 'users.hub', 'label' => __('Users')],
            'generate-id-cards.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'settings.rooms.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'settings.buildings.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'facilities.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'institute.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'school-settings.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'certificates.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'id-card-templates.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'buildings.' => ['route' => 'institute.hub', 'label' => __('Institute')],
            'location.' => ['route' => 'location.hub', 'label' => __('Location')],
            'division.' => ['route' => 'location.hub', 'label' => __('Location')],
            'district.' => ['route' => 'location.hub', 'label' => __('Location')],
            'police-station.' => ['route' => 'location.hub', 'label' => __('Location')],
            'post-office.' => ['route' => 'location.hub', 'label' => __('Location')],
            'hr.' => ['route' => 'hr.hub', 'label' => __('HR')],
        ];

        foreach ($hubMap as $prefix => $meta) {
            if (Str::startsWith($routeName, $prefix)) {
                $hubRoute = $meta['route'];
                $hubLabel = $meta['label'];
                break;
            }
        }

        if (!$hubRoute && !in_array($routeName, ['homepage', 'dashboard'], true)) {
            $hubRoute = 'homepage';
            $hubLabel = null;
        }

        $segments = $routeName !== '' ? explode('.', $routeName) : [];
        $action = $segments ? end($segments) : '';
        $fallbackEntity = $segments ? Str::headline(str_replace(['-', '_'], ' ', $segments[0])) : __('Dashboard');

        if ($pageTitle === '') {
            if ($action === 'hub' || $action === 'index') {
                $pageTitle = ($hubRoute && $routeName === $hubRoute) ? ($hubLabel ?: $fallbackEntity) : $fallbackEntity;
            } elseif (in_array($action, ['create', 'edit', 'show', 'preview', 'settings', 'filter', 'print', 'pdf'], true)) {
                $entitySegment = count($segments) > 2 ? $segments[count($segments) - 2] : ($segments[0] ?? 'Item');
                $entityLabel = Str::headline(str_replace(['-', '_'], ' ', $entitySegment));

                $pageTitle = match ($action) {
                    'create' => __('Create :item', ['item' => Str::singular($entityLabel)]),
                    'edit' => __('Edit :item', ['item' => Str::singular($entityLabel)]),
                    'show' => __(':item Details', ['item' => Str::singular($entityLabel)]),
                    'preview' => __(':item Preview', ['item' => Str::singular($entityLabel)]),
                    'settings' => __(':item Settings', ['item' => $entityLabel]),
                    'filter' => __(':item Filter', ['item' => $entityLabel]),
                    'print' => __('Print :item', ['item' => Str::singular($entityLabel)]),
                    'pdf' => __(':item PDF', ['item' => Str::singular($entityLabel)]),
                    default => Str::headline($action) . ' ' . Str::singular($entityLabel),
                };
            } else {
                $pageTitle = count($segments) > 1
                    ? Str::headline(str_replace(['-', '_'], ' ', $segments[count($segments) - 1]))
                    : $fallbackEntity;
            }
        }

        $breadcrumbs = [
            ['label' => __('Home'), 'url' => route('homepage')],
        ];

        $currentLabel = $pageTitle ?: $fallbackEntity;

        if ($hubLabel && $hubRoute) {
            // On the hub page itself the page title equals the hub label: show it once, as the current crumb.
            $isHubPage = $currentLabel === $hubLabel;
            $breadcrumbs[] = ['label' => $hubLabel, 'url' => $isHubPage ? null : route($hubRoute)];
            if (! $isHubPage) {
                $breadcrumbs[] = ['label' => $currentLabel, 'url' => null];
            }
        } else {
            $breadcrumbs[] = ['label' => $currentLabel, 'url' => null];
        }

        return compact('routeName', 'pageTitle', 'hubRoute', 'hubLabel', 'breadcrumbs');
    }

    private function buildInkySearchEntries(): array
    {
        $user = auth()->user();
        $entries = [];
        $seen = [];

        $canAccessRoute = function (?string $routeName) use ($user, &$seen): bool {
            if (! $routeName) {
                return false;
            }

            if (! array_key_exists($routeName, $seen)) {
                $route = Route::getRoutes()->getByName($routeName);

                if (! $route) {
                    $seen[$routeName] = false;
                } else {
                    if ($this->isAlwaysVisibleInkyRoute($routeName)) {
                        $seen[$routeName] = true;
                    } else {
                        $permissions = $this->resolveInkyRoutePermissions($routeName, $route->gatherMiddleware());

                        $seen[$routeName] = empty($permissions)
                            ? false
                            : ($user ? $user->hasAnyPermission($permissions) : false);
                    }
                }
            }

            return $seen[$routeName];
        };

        foreach (Route::getRoutes() as $route) {
            $routeName = $route->getName();
            $middleware = collect($route->gatherMiddleware());
            $methods = collect($route->methods())->map(fn ($method) => strtoupper($method));

            $uri = trim($route->uri(), '/');

            if (
                ! $routeName
                || ! $methods->contains('GET')
                || ! $middleware->contains(fn ($value) => $value === 'auth' || Str::startsWith($value, 'auth:') || Str::startsWith($value, 'permission:'))
                || ! $canAccessRoute($routeName)
                || Str::contains($uri, '{')
                || Str::contains($routeName, ['.pdf', '.print', 'pdf', 'print'])
                || Str::contains($routeName, ['.store', '.update', '.destroy', '.delete', '.toggle-status', '.toggle_status'])
            ) {
                continue;
            }

            $label = $this->buildSearchLabel($routeName, $uri);
            $module = $this->inferSearchModuleLabel($routeName);
            $keywords = $this->buildSearchKeywords($routeName, $uri, $label, $module);

            $entries[$routeName] = [
                'label' => $label,
                'module' => $module,
                'url' => route($routeName),
                'route' => $routeName,
                'uri' => $uri,
                'keywords' => $keywords,
            ];
        }

        return array_values($entries);
    }

    private function isAlwaysVisibleInkyRoute(string $routeName): bool
    {
        return Str::startsWith($routeName, ['account.', 'profile.']);
    }

    private function resolveInkyRoutePermissions(string $routeName, array $middleware): array
    {
        $permissions = collect($middleware)
            ->filter(fn ($value) => str_starts_with($value, 'permission:'))
            ->flatMap(function ($value) {
                $raw = substr($value, strlen('permission:'));

                return array_map('trim', explode(',', $raw));
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (!empty($permissions)) {
            return $permissions;
        }

        $fallbackPermissions = [
            'homepage' => ['view_dashboard'],
            'dashboard' => ['view_dashboard'],
            'admissions.' => ['view_academics'],
            'academics.' => ['view_academics'],
            'analytics.' => ['view_academics'],
            'library.' => ['view_academics'],
            'attendance.' => ['view_attendance'],
            'students.' => ['view_students'],
            'teacher-section-assignments.' => ['view_students'],
            'dormitory.' => ['view_students'],
            'fees.' => ['view_fees'],
            'fee-categories.' => ['view_fees'],
            'fee-sets.' => ['view_fees'],
            'scholarships.' => ['view_fees'],
            'free-studentships.' => ['view_fees'],
            'transports.' => ['view_fees'],
            'financials.' => ['view_financials'],
            'incomes.' => ['view_financials'],
            'expenses.' => ['view_financials'],
            'transactions.' => ['view_financials'],
            'income-categories.' => ['view_financials'],
            'expense-categories.' => ['view_financials'],
            'reports.' => ['view_reports'],
            'shareholders.' => ['view_shareholders'],
            'shareholder-transactions.' => ['view_shareholders'],
            'hr.' => ['view_hr'],
            'accounts.' => ['view_accounts'],
            'account-groups.' => ['view_accounts'],
            'accounts-list.' => ['view_accounts'],
            'ledger.' => ['view_accounts'],
            'accounting-periods.' => ['view_accounts'],
            'journal-entries.' => ['view_accounts'],
            'bank-accounts.' => ['view_accounts'],
            'mobile-banking-accounts.' => ['view_accounts'],
            'hand-cash.' => ['view_accounts'],
            'assets.' => ['view_assets'],
            'asset-categories.' => ['view_assets'],
            'asset-purchases.' => ['view_assets'],
            'asset-issues.' => ['view_assets'],
            'budget.' => ['view_budget'],
            'budget-allocations.' => ['view_budget'],
            'users.' => ['view_users'],
            'roles.' => ['view_users'],
            'permissions.' => ['view_users'],
            'permission-categories.' => ['view_users'],
            'audit-trails.' => ['view_audit_trail'],
            'institute.' => ['view_institute_settings'],
            'school-settings.' => ['view_institute_settings'],
            'certificates.' => ['view_institute_settings'],
            'id-card-templates.' => ['view_institute_settings'],
            'buildings.' => ['view_institute_settings'],
            'location.' => ['view_location_settings'],
            'division.' => ['view_location_settings'],
            'district.' => ['view_location_settings'],
            'police-station.' => ['view_location_settings'],
            'post-office.' => ['view_location_settings'],
            'inventory.' => ['view_inventory'],
            'transport.' => ['manage_transports'],
            'result.' => ['view_results'],
            'results.' => ['view_results'],
            'exams.' => ['manage_exams'],
            'marks.' => ['manage_exams'],
            'onlineexams.' => ['manage_exams'],
            'student-subjects.' => ['manage_student_subjects'],
        ];

        foreach ($fallbackPermissions as $prefix => $permissionsForPrefix) {
            if (Str::startsWith($routeName, $prefix)) {
                return $permissionsForPrefix;
            }
        }

        return [];
    }

    private function buildSearchLabel(string $routeName, string $uri): string
    {
        if (str_starts_with($routeName, 'fees.collect_payment')) {
            return 'Collect Payment';
        }

        if ($routeName === 'fees.collect') {
            return 'Collect Payments';
        }

        $segments = collect(explode('.', $routeName))
            ->map(fn ($segment) => Str::headline(str_replace(['-', '_'], ' ', $segment)))
            ->values()
            ->all();

        $action = strtolower((string) last($segments));
        $action = str_replace(' ', '_', $action);
        $entity = count($segments) > 1 ? $segments[count($segments) - 2] : ($segments[0] ?? 'Page');
        $entitySingular = Str::singular($entity);

        return match ($action) {
            'create' => 'Create ' . $entitySingular,
            'edit' => 'Edit ' . $entitySingular,
            'show' => $entitySingular . ' Details',
            'index' => Str::headline($entity),
            'hub' => Str::headline($entity),
            'filter' => Str::headline($entity) . ' Filter',
            'collect' => 'Collect Payments',
            default => Str::headline(str_replace(['-', '_'], ' ', $uri ?: $routeName)),
        };
    }

    private function inferSearchModuleLabel(string $routeName): string
    {
        $prefixes = [
            'website.' => 'Website',
            'inventory.' => 'Inventory',
            'students.' => 'Students',
            'attendance.' => 'Attendance',
            'fees.' => 'Fees',
            'payments.' => 'Fees',
            'financials.' => 'Income & Expense',
            'expenses.' => 'Income & Expense',
            'incomes.' => 'Income & Expense',
            'hr.' => 'HR',
            'accounts.' => 'Accounts',
            'bank-accounts.' => 'Accounts',
            'mobile-banking-accounts.' => 'Accounts',
            'assets.' => 'Assets',
            'users.' => 'Users',
            'roles.' => 'Users',
            'permissions.' => 'Users',
            'classes.' => 'Academics',
            'sections.' => 'Academics',
            'groups.' => 'Academics',
            'sessions.' => 'Academics',
            'subjects.' => 'Academics',
            'teachers.' => 'Academics',
            'lms.' => 'Academics',
            'lessonplan.' => 'Academics',
            'lessons.' => 'Academics',
            'topics.' => 'Academics',
            'reports.' => 'Reports',
        ];

        foreach ($prefixes as $prefix => $label) {
            if (Str::startsWith($routeName, $prefix)) {
                return $label;
            }
        }

        return Str::headline(explode('.', $routeName)[0] ?? 'Navigation');
    }

    private function buildSearchKeywords(string $routeName, string $uri, string $label, string $module): string
    {
        $keywords = [
            $routeName,
            $uri,
            $label,
            $module,
            str_replace(['.', '-', '_'], ' ', $routeName),
            str_replace(['/', '-', '_'], ' ', $uri),
        ];

        if (Str::contains($routeName, ['fees.collect', 'collect_payment'])) {
            $keywords[] = 'collect';
            $keywords[] = 'collect payment';
            $keywords[] = 'payment collection';
            $keywords[] = 'fee collection';
        }

        if (Str::contains($routeName, ['payments.'])) {
            $keywords[] = 'payment';
            $keywords[] = 'receipt';
            $keywords[] = 'collect';
        }

        return implode(' ', array_unique(array_filter($keywords)));
    }
}
