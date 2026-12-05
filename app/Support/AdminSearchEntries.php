<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Builds the header search's list of pages from the route table, keeping only
 * the routes the user's permissions allow. Served as JSON by
 * AdminSearchController, so it isn't inlined into every admin page.
 */
class AdminSearchEntries
{
    /**
     * Every admin page the user can open with a plain GET, for the header search.
     *
     * @return array<int, array{label: string, module: string, url: string, route: string, uri: string, keywords: string}>
     */
    public function forUser(?User $user): array
    {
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
