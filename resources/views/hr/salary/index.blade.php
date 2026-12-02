@extends('layouts.master')
@section('contents')
<div class="container-fluid">
    <x-page-header title="Salary Structures" :subtitle="__('Basic pay, allowances and deductions set up for each employee.')">
        <a href="{{ route('hr.employees.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-user mr-1"></i> Select Employee
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            @include('hr._alerts')
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                    <thead class="thead-dark">
                        <tr><th>#</th><th>Employee</th><th>Designation</th><th>Basic</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Effective From</th><th class="text-center">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($structures as $s)
                        <tr>
                            <td>{{ $structures->firstItem() + $loop->index }}</td>
                            <td><a href="{{ route('hr.employees.show', $s->employee) }}">{{ $s->employee->name }}</a><br><small class="text-muted">{{ $s->employee->employee_id }}</small></td>
                            <td>{{ $s->employee->designation->name ?? '—' }}</td>
                            <td>৳{{ number_format($s->basic_salary, 2) }}</td>
                            <td class="font-weight-bold">৳{{ number_format($s->gross_salary, 2) }}</td>
                            <td class="text-danger">৳{{ number_format($s->other_deductions, 2) }}</td>
                            <td class="font-weight-bold text-success">৳{{ number_format($s->net_salary, 2) }}</td>
                            <td>{{ $s->effective_from->format('d M Y') }}</td>
                            <td class="text-center">
                                <x-row-actions>
                                    <x-row-actions.item href="{{ route('hr.salary-structures.edit', $s) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                    <x-row-actions.item action="{{ route('hr.salary-structures.destroy', $s) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this record?') }}" confirm-action="{{ __('Delete') }}" confirm-cancel="{{ __('Keep it') }}">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No salary structures found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $structures->links() }}
        </div>
    </div>
</div>
@endsection
