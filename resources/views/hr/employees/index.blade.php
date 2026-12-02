@extends('layouts.master')
@section('contents')
<div class="container-fluid">
    <x-page-header title="Employees" :subtitle="__('Staff records with department, designation and employment status.')">
        <a href="{{ route('hr.employees.create') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-plus mr-1"></i> Add Employee
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            @include('hr._alerts')
            <form method="GET" class="mb-3">
                <div class="row">
                    <div class="col-md-3 form-group mb-0">
                        <input type="text" name="search" class="form-control form-control-sm" placeholder="Name or Employee ID..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-2 form-group mb-0">
                        <select name="employee_type" class="form-control form-control-sm">
                            <option value="">All Types</option>
                            <option value="teacher" {{ request('employee_type') === 'teacher' ? 'selected' : '' }}>Teacher</option>
                            <option value="staff"   {{ request('employee_type') === 'staff'   ? 'selected' : '' }}>Staff</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-0">
                        <select name="designation_id" class="form-control form-control-sm">
                            <option value="">All Designations</option>
                            @foreach($designations as $d)
                                <option value="{{ $d->id }}" {{ request('designation_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-0">
                        <select name="status" class="form-control form-control-sm">
                            <option value="">All Status</option>
                            <option value="active"   {{ request('status') === 'active'   ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group mb-0 d-flex gap-1" style="gap:6px">
                        <button type="submit" class="btn btn-primary btn-sm" title="Search"><i class="fas fa-search"></i></button>
                        <a href="{{ route('hr.employees.index') }}" class="btn btn-secondary btn-sm" title="Reset"><i class="fas fa-times"></i></a>
                    </div>
                </div>
            </form>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm ds-table--stack">
                    <thead class="thead-dark">
                        <tr><th>#</th><th>Photo</th><th>Name</th><th>Employee ID</th><th>Type</th><th>Designation</th><th>Department</th><th>Status</th><th class="text-center">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($employees as $emp)
                        <tr>
                            <td class="ds-hide-sm">{{ $employees->firstItem() + $loop->index }}</td>
                            <td class="ds-hide-sm"><img src="{{ $emp->photo_url }}" alt="" class="elevation-1" style="width:64px;height:64px;object-fit:cover;border-radius:12px;"></td>
                            <td class="font-weight-bold ds-stack-title"><a href="{{ route('hr.employees.show', $emp) }}">{{ $emp->name }}</a></td>
                            <td data-label="{{ __('Employee ID') }}"><code>{{ $emp->employee_id }}</code></td>
                            <td data-label="{{ __('Type') }}"><span class="badge badge-{{ $emp->employee_type === 'teacher' ? 'primary' : 'info' }}">{{ ucfirst($emp->employee_type) }}</span></td>
                            <td data-label="{{ __('Designation') }}">{{ $emp->designation->name ?? '—' }}</td>
                            <td data-label="{{ __('Department') }}" class="ds-hide-sm">{{ $emp->department?->name ?? '—' }}</td>
                            <td data-label="{{ __('Status') }}"><span class="badge badge-{{ $emp->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($emp->status) }}</span></td>
                            <td class="text-center employee-actions ds-stack-actions">
                                <x-row-actions :label="__('Actions for :name', ['name' => $emp->name])">
                                    <x-row-actions.item :href="route('hr.employees.show', $emp)" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('hr.employees.edit', $emp)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                    <x-row-actions.item :action="route('hr.employees.destroy', $emp)" method="DELETE" icon="fa-trash" danger
                                        :confirm="__('Delete or deactivate :name?', ['name' => $emp->name])" :confirm-action="__('Delete employee')" :confirm-cancel="__('Keep employee')">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No employees found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $employees->links() }}
        </div>
    </div>
</div>
@endsection

@section('styles')
    <style>
        .employee-actions { white-space: nowrap; }

    </style>
@endsection
