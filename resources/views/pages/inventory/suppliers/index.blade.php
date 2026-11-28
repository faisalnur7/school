@extends('layouts.master')

@section('styles')
    <style>
        .inventory-filter-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.875rem;
            padding: 1rem;
        }

        .inventory-filter-panel .btn {
            min-width: 96px;
        }

        html[data-theme='dark'] .inventory-filter-panel {
            background: #0f172a;
            border-color: rgba(148, 163, 184, 0.22);
        }
    </style>
@endsection

@section('contents')
<div class="col-12">
    <x-page-header title="Suppliers" :subtitle="__('Vendors the school buys inventory from.')">
        <a href="{{ route('inventory.suppliers.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Add Supplier
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

            <form method="GET" class="mb-3 inventory-filter-panel">
                <div class="row g-2 align-items-end">
                    <div class="col-md-6">
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search supplier...">
                    </div>
                    <div class="col-md-6 d-flex flex-wrap gap-2">
                        <button class="btn btn-dark btn-sm" title="Search" aria-label="Search">
                            <i class="fas fa-search"></i>
                            <span>Search</span>
                        </button>
                        <a href="{{ route('inventory.suppliers.index') }}" class="btn btn-light btn-sm" title="Reset" aria-label="Reset">
                            <i class="fas fa-undo-alt"></i>
                            <span>Reset</span>
                        </a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Company</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th width="160">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($suppliers as $supplier)
                            <tr>
                                <td>{{ $supplier->id }}</td>
                                <td>{{ $supplier->name }}</td>
                                <td>{{ $supplier->company_name }}</td>
                                <td>{{ $supplier->phone }}</td>
                                <td>
                                    @if($supplier->status)
                                        <span class="badge badge-success">Active</span>
                                    @else
                                        <span class="badge badge-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $supplier->name])">
                                        <x-row-actions.item href="{{ route('inventory.suppliers.edit', $supplier->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('inventory.suppliers.destroy', $supplier->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this supplier?') }}" confirm-action="{{ __('Delete supplier') }}" confirm-cancel="{{ __('Keep supplier') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">No suppliers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $suppliers->links() }}
        </div>
    </div>
</div>
@endsection
