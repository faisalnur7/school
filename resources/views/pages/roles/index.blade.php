@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <x-page-header title="Roles" :subtitle="__('Roles decide what each user can see and do.')">
        <a href="{{ route('roles.create') }}" class="btn btn-primary btn-sm">
            + Add Role
        </a>
    </x-page-header>

    <div class="card">

        @if ($roles->isEmpty())
            <div class="text-center text-muted py-4">No roles found</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Permissions</th>
                            <th width="150">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $role)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $role->name }}</strong></td>
                                <td>{{ Str::limit($role->description, 50) }}</td>
                                <td>
                                    <span class="badge badge-primary">{{ $role->permissions_count }}</span>
                                </td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $role->name])">
                                        <x-row-actions.item href="{{ route('roles.edit', $role->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        @if ($role->name !== 'Super Admin')
                                            <x-row-actions.item action="{{ route('roles.destroy', $role->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this role?') }}" confirm-action="{{ __('Delete role') }}" confirm-cancel="{{ __('Keep role') }}">{{ __('Delete') }}</x-row-actions.item>
                                        @endif
                                    </x-row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-3">
                {{ $roles->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
