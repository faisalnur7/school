<?php

namespace App\Providers;

use App\Support\AuditRecorder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Event;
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
        $this->app->scoped(AuditRecorder::class);
        // Loads each session's BANBEIS population once per request.
        $this->app->singleton(\App\Services\Banbeis\CensusPopulation::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // A queue worker is one long process; read the school settings fresh for each job.
        \Illuminate\Support\Facades\Queue::before(fn () => \App\Models\SchoolSetting::forgetCurrent());

        $this->registerAuditTrail();

        RateLimiter::for('student-login', fn ($request) => Limit::perMinute(8)->by(strtolower((string) $request->input('login')).'|'.$request->ip()));

        View::composer(['layouts.partials._top-nav', 'layouts.partials._header', 'components.partials._header'], function ($view) {
            $routeName = Route::currentRouteName() ?? '';
            $meta = $this->buildAdminNavigationMeta($routeName);

            $view->with($meta);
            // The header search fetches its page list when first opened, instead of
            // every page carrying it inline (about 90 KB).
            $view->with('inkySearchUrl', \App\Http\Controllers\AdminSearchController::urlFor(auth()->user()));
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
            'annual-survey.' => ['route' => 'students.hub', 'label' => __('Students')],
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

    private function registerAuditTrail(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            Event::listen("eloquent.{$event}: *", function (string $name, array $models) use ($event) {
                app(AuditRecorder::class)->record($event, $models[0]);
            });
        }

        // Query-level update() and delete() fire no model events. These record the rows
        // without firing them, so balance and posting hooks behave exactly as before.
        Builder::macro('auditedDelete', function () {
            /** @var Builder $this */
            $models = (clone $this)->get();
            $result = $this->delete();
            $models->each(fn ($model) => app(AuditRecorder::class)->record('deleted', $model));

            return $result;
        });

        Builder::macro('auditedUpdate', function (array $values) {
            /** @var Builder $this */
            $models = (clone $this)->get();
            $result = $this->update($values);
            $fresh = $models->isEmpty() ? collect() : $models->first()->newQueryWithoutScopes()
                ->whereKey($models->modelKeys())->get()->keyBy->getKey();

            foreach ($models as $model) {
                if ($after = $fresh->get($model->getKey())) {
                    $model->setRawAttributes($after->getAttributes());
                    $model->syncChanges();
                    app(AuditRecorder::class)->record('updated', $model);
                }
            }

            return $result;
        });
    }
}
