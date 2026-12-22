{{-- Form page in the compact style: see docs/design/compact-admin-ui.md --}}
@php
    $schedule = $schedule ?? null;
    $isEdit = (bool) $schedule;
    $kinds = ['teaching' => __('Class Period'), 'assembly' => __('Assembly'), 'tiffin' => __('Tiffin Time'), 'prayer' => __('Prayer Time')];
    $kind = old('kind', $schedule?->kind ?? 'teaching');
    $active = session()->hasOldInput() ? (bool) old('is_active') : ($schedule?->is_active ?? true);
@endphp

<div class="container-fluid py-3">
    <form method="POST" action="{{ $isEdit ? route('class-schedules.update', $schedule->id) : route('class-schedules.store') }}">
        @csrf

        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / <a href="{{ route('class-schedules.index') }}">{{ __('Time Schedule') }}</a> / {{ $isEdit ? __('Edit') : __('New') }}</div>
                <h1 class="ds-page-header__title">{{ $isEdit ? __('Edit time schedule') : __('Create time schedule') }}</h1>
            </div>
            <div class="ds-page-header__actions" style="align-items:center">
                <div class="custom-control custom-switch mr-2">
                    <input type="checkbox" class="custom-control-input" id="schedule-active" name="is_active" value="1" @checked($active)>
                    <label class="custom-control-label" for="schedule-active">{{ __('Active') }}</label>
                </div>
                <a class="ds-btn ds-btn--secondary" href="{{ route('class-schedules.index') }}">{{ __('Cancel') }}</a>
                <button class="ds-btn ds-btn--primary" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ $isEdit ? __('Save changes') : __('Create schedule') }}</button>
            </div>
        </header>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('Please check the form.') }}</strong>
                <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ds-split">
            <div class="ds-card ds-split__main">
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Schedule') }}</h2>
                    <div class="ds-form-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="scheduleName">{{ __('Schedule name') }} <b>*</b></label>
                            <input id="scheduleName" class="ds-input" name="name" maxlength="100" required value="{{ old('name', $schedule?->name) }}" placeholder="{{ __('e.g. 1st Period') }}">
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="scheduleKind">{{ __('Type') }} <b>*</b></label>
                            <select id="scheduleKind" class="ds-input" name="kind" required>
                                @foreach($kinds as $value => $label)
                                    <option value="{{ $value }}" @selected($kind === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="ds-section">
                    <h2 class="ds-section__title">{{ __('Time & order') }}</h2>
                    <div class="ds-form-grid">
                        <div class="ds-field">
                            <label class="ds-field__label" for="scheduleStart">{{ __('Start time') }} <b>*</b></label>
                            <input id="scheduleStart" type="time" class="ds-input" name="start_time" required value="{{ old('start_time', $schedule?->start_time ? substr($schedule->start_time, 0, 5) : '') }}">
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="scheduleEnd">{{ __('End time') }} <b>*</b></label>
                            <input id="scheduleEnd" type="time" class="ds-input" name="end_time" required value="{{ old('end_time', $schedule?->end_time ? substr($schedule->end_time, 0, 5) : '') }}">
                        </div>
                        <div class="ds-field">
                            <label class="ds-field__label" for="scheduleOrder">{{ __('Display order') }} <b>*</b></label>
                            <input id="scheduleOrder" type="number" min="1" class="ds-input" name="sort_order" required value="{{ old('sort_order', $schedule?->sort_order ?? 1) }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="ds-card ds-split__side">
                <div class="ds-card__header"><h2 class="ds-card__title">{{ $isEdit ? __('Other time slots') : __('Existing time slots') }}</h2><span class="ds-card__hint">{{ $otherSchedules->count() }}</span></div>
                <div class="ds-table-wrap">
                    <table class="ds-table ds-table--compact" data-no-stack>
                        <thead><tr><th>{{ __('Schedule') }}</th><th>{{ __('Time') }}</th></tr></thead>
                        <tbody>
                            @forelse($otherSchedules as $slot)
                                <tr>
                                    <td><strong>{{ $slot->name }}</strong><span class="ds-sub">{{ $kinds[$slot->kind] ?? ucfirst($slot->kind) }}{{ $slot->is_active ? '' : ' · ' . __('Inactive') }}</span></td>
                                    <td style="white-space:nowrap;font-variant-numeric:tabular-nums">{{ $slot->formatted_start_time }} – {{ $slot->formatted_end_time }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="ds-table__empty">{{ __('No time slots yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="ds-pager-row"><span>{{ __('A new time cannot overlap any of these.') }}</span></div>
            </div>
        </div>
    </form>
</div>
