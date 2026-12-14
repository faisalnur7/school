@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'active' => __('Active'),
        'inactive' => __('Inactive'),
    ];
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('hr.hub') }}">{{ __('HR') }}</a> / {{ __('Employees') }}</div>
            <h1 class="ds-page-header__title">{{ __('Employees') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ $hasFilters ? __('Employees (filtered)') : __('Employees') }} <strong>{{ number_format($tabCounts['all']) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Active teachers') }} <strong>{{ number_format($activeTeachers) }}</strong></span>
            <span class="ds-stat-chip">{{ __('Active staff') }} <strong>{{ number_format($activeStaff) }}</strong></span>
            <a href="{{ route('hr.employees.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add employee') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Employee status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            @if($missingSalary)<input type="hidden" name="missing_salary" value="1">@endif
            <input type="search" name="search" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search employees') }}" placeholder="{{ __('Search by name, employee ID or phone') }}">
            <select name="employee_type" class="ds-input" aria-label="{{ __('Type') }}">
                <option value="">{{ __('All types') }}</option>
                <option value="teacher" @selected($type === 'teacher')>{{ __('Teacher') }}</option>
                <option value="staff" @selected($type === 'staff')>{{ __('Staff') }}</option>
            </select>
            <select name="designation_id" class="ds-input" aria-label="{{ __('Designation') }}">
                <option value="">{{ __('All designations') }}</option>
                @foreach($designations as $d)
                    <option value="{{ $d->id }}" @selected(request('designation_id') == $d->id)>{{ $d->name }} ({{ ucfirst($d->employee_type) }})</option>
                @endforeach
            </select>
            <select name="department_id" class="ds-input" aria-label="{{ __('Department') }}">
                <option value="">{{ __('All departments') }}</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name }}</option>
                @endforeach
            </select>
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('hr.employees.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
            @if($missingSalary)
                <span class="ds-toolbar__note">{{ __('Showing employees without a salary structure') }}</span>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th data-stack-title>{{ __('Employee') }}</th>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Designation') }}</th>
                        <th>{{ __('Department') }}</th>
                        <th>{{ __('Joined') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        @php
                            $hasPhoto = $emp->photo && file_exists(public_path($emp->photo));
                            $subLine = collect([$emp->employee_id, $emp->phone])->filter()->implode(' · ');
                            // employees still has the old free-text `department` column, which hides the
                            // department() relation of the same name. Read the relation, then the old text.
                            $departmentName = $emp->getRelation('department')?->name ?: (is_string($emp->getAttribute('department')) ? $emp->getAttribute('department') : null);
                        @endphp
                        <tr>
                            <td style="min-width: 220px;">
                                <div class="ds-person">
                                    <span class="ds-avatar">@if($hasPhoto)<img src="{{ asset($emp->photo) }}" alt="">@else{{ mb_strtoupper(mb_substr($emp->name, 0, 1)) }}@endif</span>
                                    <span>
                                        <a href="{{ route('hr.employees.show', $emp) }}" class="ds-person__name">{{ $emp->name }}</a>
                                        <span class="ds-sub">{{ $subLine }}</span>
                                    </span>
                                </div>
                            </td>
                            <td><span class="ds-tag">{{ ucfirst($emp->employee_type) }}</span></td>
                            <td>
                                @if($emp->designation)
                                    {{ $emp->designation->name }}
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($departmentName)
                                    {{ $departmentName }}
                                @else
                                    <span class="ds-muted">—</span>
                                @endif
                            </td>
                            <td class="ds-nowrap">{{ $emp->joining_date ? \Illuminate\Support\Carbon::parse($emp->joining_date)->format('d M Y') : '—' }}</td>
                            <td>
                                @if($emp->status === 'active')
                                    <span class="ds-tag ds-tag--success">{{ __('Active') }}</span>
                                @else
                                    <span class="ds-tag">{{ ucfirst((string) $emp->status) }}</span>
                                @endif
                            </td>
                            <td class="ds-actions">
                                <a href="{{ route('hr.employees.edit', $emp) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $emp->name])">
                                    <x-row-actions.item :href="route('hr.employees.show', $emp)" icon="fa-eye">{{ __('View profile') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('hr.employees.payment.edit', $emp->id)" icon="fa-wallet">{{ __('Payment details') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('hr.employees.documents', $emp->id)" icon="fa-folder-open">{{ __('Documents') }}</x-row-actions.item>
                                    <x-row-actions.item :action="route('hr.employees.destroy', $emp)" method="DELETE" icon="fa-trash" danger
                                        :confirm="__('Delete :name? Employees with payroll or leave records are set to inactive instead.', ['name' => $emp->name])"
                                        :confirm-action="__('Delete employee')" :confirm-cancel="__('Keep employee')">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ds-table__empty">
                                @if($hasFilters || $status !== 'all')
                                    {{ __('No employees match these filters.') }}
                                @else
                                    {{ __('No employees yet.') }} <a href="{{ route('hr.employees.create') }}">{{ __('Add an employee') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->hasPages())
            <div class="ds-pager-row">{{ $employees->links() }}</div>
        @endif
    </div>
</div>
@endsection
