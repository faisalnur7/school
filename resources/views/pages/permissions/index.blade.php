@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <x-page-header title="Permissions" :subtitle="__('Individual actions that can be granted to a role.')">
        <a href="{{ route('permissions.create') }}" class="btn btn-primary btn-sm">
            + Add Permission
        </a>
    </x-page-header>

    <div class="card">

        @if ($permissions->isEmpty())
            <div class="text-center text-muted py-4">No permissions found</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Display Name</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th width="150">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($permissions as $permission)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><code>{{ $permission->name }}</code></td>
                                <td>{{ $permission->display_name }}</td>
                                <td>
                                    @if ($permission->category)
                                        <span class="badge badge-info">{{ $permission->category->name }}</span>
                                    @else
                                        <span class="badge badge-secondary">Uncategorized</span>
                                    @endif
                                </td>
                                <td>{{ Str::limit($permission->description, 40) }}</td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $permission->name])">
                                        <x-row-actions.item href="{{ route('permissions.edit', $permission->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('permissions.destroy', $permission->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this permission?') }}" confirm-action="{{ __('Delete permission') }}" confirm-cancel="{{ __('Keep permission') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-3">
                {{ $permissions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
