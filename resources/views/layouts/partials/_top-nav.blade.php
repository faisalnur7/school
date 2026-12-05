@php
    $inkySearchUrl = $inkySearchUrl ?? null;
    $currentLocale = app()->getLocale();
    $currentFlag = $currentLocale === 'bn' ? '🇧🇩' : '🇺🇸';
    $timezone = config('app.timezone', 'Asia/Dhaka');
@endphp

<!-- Navbar -->
<header class="main-header navbar navbar-expand navbar-white navbar-light border-bottom admin-topnav-sticky">
    <ul class="navbar-nav align-items-center">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="{{ __('Toggle sidebar') }}">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>

    <div class="admin-topnav-breadcrumbs d-none d-md-flex flex-grow-1 align-items-center mx-2" style="min-width: 0;">
        <nav aria-label="{{ __('Breadcrumb') }}" class="w-100">
            <ol class="breadcrumb bg-transparent p-0 mb-0 small admin-breadcrumb-list">
                @foreach ($breadcrumbs ?? [] as $crumb)
                    @if ($loop->last)
                        <li class="breadcrumb-item active text-truncate text-muted" aria-current="page">
                            {{ __($crumb['label']) }}
                        </li>
                    @else
                        <li class="breadcrumb-item text-truncate">
                            <a href="{{ $crumb['url'] }}" class="admin-breadcrumb-link">{{ __($crumb['label']) }}</a>
                        </li>
                    @endif
                @endforeach
            </ol>
        </nav>
    </div>

    {{-- F-32: date only, on wide screens. The OS already shows the time. --}}
    <time id="topNavDate" class="admin-topnav-date mr-3" datetime="{{ now($timezone)->toDateString() }}">
        {{ now($timezone)->translatedFormat('D, M j, Y') }}
    </time>

    <ul class="navbar-nav ml-auto align-items-center topnav-actions">
        <li class="nav-item d-flex align-items-center mr-1 mr-md-2">
            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill d-inline-flex align-items-center gap-2 inky-search-trigger border-gray-300"
                data-toggle="modal" data-target="#inkySearchModal" aria-label="{{ __('Ask in Seekly') }}">
                <i class="fas fa-search"></i>
                <span class="d-none d-sm-inline">{{ __('Ask in Seekly') }}</span>
                <kbd class="inky-shortcut">Ctrl+K</kbd>
            </button>
        </li>

        <li class="nav-item dropdown ml-2">
            <a class="nav-link dropdown-toggle topnav-lang-toggle d-inline-flex align-items-center" data-toggle="dropdown" href="#" role="button" aria-haspopup="true" aria-expanded="false" aria-label="{{ __('Language') }}">
                <span class="topnav-lang-toggle__flag" aria-hidden="true">{{ $currentFlag }}</span>
                <i class="fas fa-chevron-down topnav-lang-toggle__caret" aria-hidden="true"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right topnav-lang-menu shadow-lg border-0 p-2">
                <a class="dropdown-item d-flex align-items-center topnav-lang-item {{ $currentLocale === 'en' ? 'active' : '' }}" href="{{ route('locale.switch', ['locale' => 'en']) }}" aria-label="{{ __('Switch to English') }}">
                    <span class="topnav-lang-item__flag" aria-hidden="true">🇺🇸</span>
                    <span class="topnav-lang-item__label">{{ __('English') }}</span>
                </a>
                <a class="dropdown-item d-flex align-items-center topnav-lang-item {{ $currentLocale === 'bn' ? 'active' : '' }}" href="{{ route('locale.switch', ['locale' => 'bn']) }}" aria-label="{{ __('Switch to Bangla') }}">
                    <span class="topnav-lang-item__flag" aria-hidden="true">🇧🇩</span>
                    <span class="topnav-lang-item__label">{{ __('Bangla') }}</span>
                </a>
            </div>
        </li>

        <li class="nav-item d-flex align-items-center mr-3">
            @include('layouts.partials._theme-toggle', ['buttonClass' => 'topnav-theme-toggle'])
        </li>

        <li class="nav-item dropdown topnav-user-item">
            <a class="nav-link topnav-user-toggle" data-toggle="dropdown" href="#" aria-label="{{ __('User menu') }}">
                <img src="{{ auth()->user()->image_url }}" alt="{{ __('User') }}" class="img-circle topnav-user-avatar" style="width:28px;height:28px;object-fit:cover;">
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right topnav-user-menu shadow-lg border-0 p-2">
                <a href="#" class="dropdown-item topnav-user-menu__profile">
                    <div class="media align-items-center">
                        <img src="{{ auth()->user()->image_url }}" alt="{{ __('User Avatar') }}" class="img-size-50 mr-3 img-circle topnav-user-menu__avatar" style="object-fit:cover;">
                        <div class="media-body">
                            <h3 class="dropdown-item-title topnav-user-menu__name">
                                {{ auth()->user()->name ?? '' }}
                            </h3>
                            <p class="text-sm topnav-user-menu__role">{{ __('Role') }}</p>
                        </div>
                    </div>
                </a>
                <div class="dropdown-divider topnav-user-menu__divider"></div>

                <a href="{{ route('account.profile.edit') }}" class="dropdown-item topnav-user-menu__action">
                    <i class="fas fa-cog mr-2"></i> {{ __('Profile Setting') }}
                </a>
                <div class="dropdown-divider topnav-user-menu__divider"></div>
                <a href="{{ route('account.password.edit') }}" class="dropdown-item topnav-user-menu__action">
                    <i class="fas fa-key mr-2"></i> {{ __('Change Password') }}
                </a>
                <div class="dropdown-divider topnav-user-menu__divider"></div>
                <a class="dropdown-item cursor-pointer topnav-user-menu__action topnav-user-menu__action--danger" id="customer-logout-btn">
                    <i class="fas fa-power-off mr-2"></i> {{ __('Logout') }}
                </a>

                <form id="customer_logout_form" style="display:none" action="{{ route('logout') }}" method="POST">
                    @csrf
                </form>
                <script>
                    $(document).on('click', '#customer-logout-btn', function() {
                        $("#customer_logout_form").submit();
                    })
                </script>
            </div>
        </li>
    </ul>
</header>

<div class="modal fade inky-search-modal-root" id="inkySearchModal" tabindex="-1" role="dialog" aria-labelledby="inkySearchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg inky-search-dialog" role="document">
            <div class="modal-content border-0 shadow-lg inky-search-modal">
                <div class="modal-header border-0 pb-0">
                    <div class="inky-search-heading">
                        <span class="inky-search-badge">{{ __('Quick Search') }}</span>
                        <h5 class="modal-title font-weight-bold mb-0" id="inkySearchModalLabel">{{ __('Ask in Seekly') }}</h5>
                        <small class="text-muted">{{ __('Find modules, pages, and actions') }}</small>
                    </div>
                    <button type="button" class="inky-search-close" data-dismiss="modal" aria-label="{{ __('Close') }}">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <div class="modal-body pt-3">
                <label class="sr-only" for="inkySearchInput">{{ __('Search pages, settings, or entities') }}</label>
                <div class="inky-search-input-wrap">
                    <span class="inky-search-input-icon" aria-hidden="true">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="search" id="inkySearchInput" class="form-control inky-search-input" placeholder="{{ __('Search pages, settings, or entities...') }}" autocomplete="off">
                </div>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2 mb-2">
                    <small class="text-muted">{{ __('Type to filter results') }}</small>
                    <small class="text-muted d-none d-sm-inline">{{ __('Esc to close') }}</small>
                </div>
                <div id="inkySearchResults" class="inky-search-results"></div>
                <div id="inkySearchEmpty" class="inky-search-empty">
                    <div class="inky-search-empty__icon" aria-hidden="true">
                        <i class="fas fa-compass"></i>
                    </div>
                    <div class="inky-search-empty__title">{{ __('Search results will appear here.') }}</div>
                    <div class="inky-search-empty__text">{{ __('Try typing a module, page, or action like attendance, student, or reports.') }}</div>
                </div>
            </div>
        </div>
</div>
</div>

<link rel="stylesheet" href="{{ asset('assets/css/admin-topnav.css') }}?v={{ @filemtime(public_path('assets/css/admin-topnav.css')) }}">

<script>
    (function () {
        // The page list loads when search is first opened (or the button is hovered),
        // not with every page; the browser caches it under a versioned URL.
        const entriesUrl = @json($inkySearchUrl);
        let entries = null;
        let entriesRequest = null;
        const timezone = @json($timezone);
        const modalSelector = '#inkySearchModal';
        const inputSelector = '#inkySearchInput';
        const resultsSelector = '#inkySearchResults';
        const emptySelector = '#inkySearchEmpty';
        const triggerSelector = '.inky-search-trigger';

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"']/g, function (char) {
                return ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    '\'': '&#39;',
                })[char];
            });
        }

        function renderEmptyState(title, description) {
            const markup = [
                '<div class="inky-search-empty__icon" aria-hidden="true"><i class="fas fa-compass"></i></div>',
                '<div class="inky-search-empty__title">' + escapeHtml(title) + '</div>',
            ];

            if (description) {
                markup.push('<div class="inky-search-empty__text">' + escapeHtml(description) + '</div>');
            }

            $(emptySelector).removeClass('d-none').html(markup.join(''));
        }

        function normalize(value) {
            return (value || '')
                .toString()
                .toLowerCase()
                .replace(/[^a-z0-9]+/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function scoreEntry(entry, query) {
            const haystack = normalize([
                entry.label,
                entry.module,
                entry.route,
                entry.uri,
                entry.keywords,
            ].join(' '));

            if (!haystack.includes(query)) {
                return 0;
            }

            let score = 0;
            const label = normalize(entry.label);
            const module = normalize(entry.module);
            const route = normalize(entry.route);
            const uri = normalize(entry.uri);

            if (label === query) score += 120;
            if (label.startsWith(query)) score += 80;
            if (label.includes(query)) score += 60;
            if (module.includes(query)) score += 28;
            if (route.includes(query)) score += 24;
            if (uri.includes(query)) score += 18;

            query.split(' ').forEach(function (term) {
                if (!term) {
                    return;
                }

                if (label.includes(term)) score += 18;
                if (module.includes(term)) score += 10;
                if (route.includes(term)) score += 8;
                if (uri.includes(term)) score += 6;
            });

            return score;
        }

        // F-32: the header shows today's date only. It's rendered server-side in the UI language;
        // this just rolls it over if the page stays open past midnight.
        function updateTopNavClock() {
            const dateEl = document.getElementById('topNavDate');
            if (!dateEl) {
                return;
            }

            const now = new Date();
            const isoDate = new Intl.DateTimeFormat('en-CA', { timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).format(now);
            if (dateEl.getAttribute('datetime') === isoDate) {
                return;
            }

            dateEl.setAttribute('datetime', isoDate);
            dateEl.textContent = new Intl.DateTimeFormat(document.documentElement.lang || 'en', {
                timeZone: timezone,
                weekday: 'short',
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            }).format(now);
        }

        function loadEntries() {
            if (entries || !entriesUrl) {
                return Promise.resolve(entries);
            }

            if (!entriesRequest) {
                entriesRequest = fetch(entriesUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('HTTP ' + response.status);
                        }
                        return response.json();
                    })
                    .then(function (data) {
                        entries = Array.isArray(data) ? data : [];
                        return entries;
                    })
                    .catch(function () {
                        entriesRequest = null; // let the next open retry
                        return null;
                    });
            }

            return entriesRequest;
        }

        function renderResults(query) {
            const normalizedQuery = normalize(query);
            const $results = $(resultsSelector);
            const $empty = $(emptySelector);

            if (normalizedQuery && entries === null) {
                $results.empty();
                renderEmptyState(@js(__('Loading pages…')), '');
                loadEntries().then(function (loaded) {
                    if (loaded) {
                        renderResults($(inputSelector).val());
                    } else {
                        renderEmptyState(@js(__('Could not load the page list. Close search and try again.')), '');
                    }
                });
                return;
            }

            if (!normalizedQuery) {
                $results.empty();
                renderEmptyState(
                    @js(__('Search results will appear here.')),
                    @js(__('Try typing a module, page, or action like attendance, student, or reports.'))
                );
                return;
            }

            const matches = entries
                .map(function (entry) {
                    return Object.assign({}, entry, { score: scoreEntry(entry, normalizedQuery) });
                })
                .filter(function (entry) {
                    return entry.score > 0;
                })
                .sort(function (a, b) {
                    return b.score - a.score || a.label.localeCompare(b.label);
                })
                .slice(0, 12);

            $results.empty();

            if (!matches.length) {
                renderEmptyState(
                    @js(__('No matching pages found.')),
                    @js(__('Try a different module, page, or action.'))
                );
                return;
            }

            $empty.addClass('d-none');

            matches.forEach(function (entry) {
                const $item = $('<button>', {
                    type: 'button',
                    class: 'inky-search-item',
                    'data-url': entry.url,
                });

                const $icon = $('<span>', { class: 'inky-search-item__icon', 'aria-hidden': 'true' })
                    .append($('<i>', { class: 'fas fa-arrow-right' }));
                const $text = $('<div>', { class: 'inky-search-item__text' });
                $text.append($('<div>', { class: 'inky-search-item__title text-truncate', text: entry.label }));
                $text.append($('<small>', { class: 'inky-search-item__meta text-truncate', text: `${entry.module} · ${entry.route}` }));

                const $badge = $('<span>', { class: 'inky-search-item__badge', text: entry.module });

                $item.append($icon).append($text).append($badge);
                $results.append($item);
            });
        }

        $(document).on('click', triggerSelector, function () {
            $(modalSelector).modal('show');
        });

        $(document).on('mouseenter focus', triggerSelector, loadEntries);
        $(document).on('show.bs.modal', modalSelector, loadEntries);

        $(document).on('shown.bs.modal', modalSelector, function () {
            const $input = $(inputSelector);
            $input.trigger('focus');
            $input.val('').trigger('input');
        });

        $(document).on('hidden.bs.modal', modalSelector, function () {
            $(inputSelector).val('');
            $(resultsSelector).empty();
            renderEmptyState(
                @js(__('Search results will appear here.')),
                @js(__('Try typing a module, page, or action like attendance, student, or reports.'))
            );
        });

        $(document).on('input', inputSelector, function () {
            renderResults($(this).val());
        });

        $(document).on('click', '.inky-search-item', function () {
            const url = $(this).data('url');
            if (url) {
                window.location.href = url;
            }
        });

        $(document).on('keydown', function (event) {
            const isK = event.key && event.key.toLowerCase() === 'k';
            if ((event.ctrlKey || event.metaKey) && isK) {
                event.preventDefault();
                $(modalSelector).modal('show');
            }
        });

        $(document).on('keydown', inputSelector, function (event) {
            if (event.key === 'Escape') {
                $(modalSelector).modal('hide');
            }
        });

        updateTopNavClock();
        if (!window.__schoolTopNavClockTimer) {
            window.__schoolTopNavClockTimer = window.setInterval(updateTopNavClock, 60000);
        }
    })();
</script>
