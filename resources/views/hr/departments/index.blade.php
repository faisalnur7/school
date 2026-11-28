@extends('layouts.master')
@section('contents')
<div class="container-fluid">
    <x-page-header title="Departments" :subtitle="__('Organise employees into departments and mark each one active or inactive.')">
        <a href="{{ route('hr.departments.create') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-plus mr-1"></i> Add
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            @include('hr._alerts')
            <form method="GET" class="mb-3">
                <div class="row">
                    <div class="col-md-3">
                        <select name="employee_type" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">All Types</option>
                            <option value="teacher" {{ request('employee_type') === 'teacher' ? 'selected' : '' }}>Teacher</option>
                            <option value="staff" {{ request('employee_type') === 'staff' ? 'selected' : '' }}>Staff</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <a href="{{ route('hr.departments.index') }}" class="btn btn-secondary btn-sm" aria-label="{{ __('Close') }}" title="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Employees</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($departments as $department)
                            <tr>
                                <td>{{ $departments->firstItem() + $loop->index }}</td>
                                <td class="font-weight-bold">{{ $department->name }}</td>
                                <td>
                                    <span class="badge badge-{{ $department->employee_type === 'teacher' ? 'primary' : 'info' }}">
                                        {{ ucfirst($department->employee_type) }}
                                    </span>
                                </td>
                                <td>{{ $department->employees_count }}</td>
                                <td>
                                    <span class="badge badge-{{ $department->status === 'active' ? 'success' : 'secondary' }}">
                                        {{ ucfirst($department->status) }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $department->name])">
                                        <x-row-actions.item href="{{ route('hr.departments.edit', $department) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('hr.departments.destroy', $department) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this record?') }}" confirm-action="{{ __('Delete') }}" confirm-cancel="{{ __('Keep it') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No departments found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $departments->links() }}
        </div>
    </div>
</div>
@endsection