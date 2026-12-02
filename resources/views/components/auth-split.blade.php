@props(['topLabel' => null])

@php
    $authSchool = \App\Models\SchoolSetting::current();
    $authSchoolName = $authSchool->name ?: $authSchool->short_name ?: config('app.name', 'School');
    $authSchoolLogo = !empty($authSchool->logo)
        ? asset($authSchool->logo)
        : asset('assets/dist/img/AdminLTELogo.png');

    $authModules = [
        ['name' => __('Admissions'), 'records' => true, 'print' => true, 'reports' => true],
        ['name' => __('Fees & accounts'), 'records' => true, 'print' => true, 'reports' => true],
        ['name' => __('Exams & results'), 'records' => true, 'print' => true, 'reports' => true],
        ['name' => __('Attendance'), 'records' => true, 'print' => false, 'reports' => true],
    ];
@endphp

<x-guest-layout>
    <div class="auth-page">
        {{-- Left: what the workspace is for --}}
        <aside class="auth-showcase" aria-hidden="true">
            <div class="auth-showcase__frame">
                <div class="auth-brand">
                    <img src="{{ $authSchoolLogo }}" alt="" class="auth-brand__logo">
                    <span class="auth-brand__name">{{ $authSchoolName }}</span>
                </div>

                <div class="auth-showcase__intro">
                    <p class="auth-showcase__kicker">{{ __('School management, run from one place.') }}</p>
                    <h2 class="auth-showcase__title">{{ __('Every student,') }}<br>{{ __('every class, in view.') }}</h2>
                    <p class="auth-showcase__lead">
                        {{ __('Admissions, fees, attendance and results for the whole school, kept accurate and ready for teachers and parents.') }}
                    </p>
                    <ul class="auth-checks">
                        <li>{{ __('Admit students') }}</li>
                        <li>{{ __('Collect fees') }}</li>
                        <li>{{ __('Publish results') }}</li>
                    </ul>
                </div>

                <div class="auth-readout">
                    <div class="auth-readout__head">
                        <span>{{ __('Module readout') }}</span>
                        <span>{{ __('What each area handles') }}</span>
                    </div>
                    <table class="auth-readout__table">
                        <thead>
                            <tr>
                                <th>{{ __('Area') }}</th>
                                <th>{{ __('Records') }}</th>
                                <th>{{ __('Printouts') }}</th>
                                <th>{{ __('Reports') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($authModules as $module)
                                <tr>
                                    <td>{{ $module['name'] }}</td>
                                    @foreach (['records', 'print', 'reports'] as $key)
                                        <td>
                                            @if ($module[$key])
                                                <svg class="auth-readout__yes" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 8.5l3 3 6-7"/></svg>
                                            @else
                                                <span class="auth-readout__no"></span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="auth-sheet">
                    <div class="auth-sheet__row">
                        <div class="auth-sheet__cell">
                            <span class="auth-sheet__label">{{ __('Workspace') }}</span>
                            <span class="auth-sheet__value">{{ $authSchoolName }}</span>
                        </div>
                        <div class="auth-sheet__cell">
                            <span class="auth-sheet__label">{{ __('Area') }}</span>
                            <span class="auth-sheet__value">{{ __('School office') }}</span>
                        </div>
                    </div>
                    <div class="auth-sheet__cell">
                        <span class="auth-sheet__label">{{ __('What this workspace covers') }}</span>
                        <span class="auth-sheet__value">{{ __('Students, staff, fees, exams and routines') }}</span>
                        <span class="auth-sheet__note">{{ __('Changes are saved to the audit trail, so every record can be traced.') }}</span>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Right: the page's own form --}}
        <main class="auth-panel">
            <div class="auth-panel__top">
                <span class="auth-eyebrow auth-eyebrow--muted">{{ $topLabel ?? __('Staff access') }}</span>
            </div>

            <div class="auth-panel__body">
                <div class="auth-brand auth-brand--compact">
                    <img src="{{ $authSchoolLogo }}" alt="" class="auth-brand__logo">
                    <span class="auth-brand__name">{{ $authSchoolName }}</span>
                </div>

                {{ $slot }}
            </div>

            <div class="auth-panel__foot">{{ $authSchoolName }} &middot; {{ __('secure administration') }}</div>
        </main>
    </div>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var input = button.parentElement.querySelector('input');
                var reveal = input.type === 'password';
                input.type = reveal ? 'text' : 'password';
                button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
                button.setAttribute('aria-label', reveal ? button.dataset.labelHide : button.dataset.labelShow);
            });
        });
    </script>
</x-guest-layout>
