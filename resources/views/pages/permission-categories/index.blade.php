@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <x-page-header title="Permission Categories" :subtitle="__('Groups that keep related permissions together.')">
        <a href="{{ route('permission-categories.create') }}" class="btn btn-primary btn-sm">
            + Add Category
        </a>
    </x-page-header>

    <div class="card">

        @if ($categories->isEmpty())
            <div class="text-center text-muted py-4">No categories found</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Permissions</th>
                            <th>Sort Order</th>
                            <th width="150">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><strong>{{ $category->name }}</strong></td>
                                <td>{{ Str::limit($category->description, 50) }}</td>
                                <td>
                                    <span class="badge badge-primary">{{ $category->permissions_count }}</span>
                                </td>
                                <td>{{ $category->sort_order }}</td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $category->name])">
                                        <x-row-actions.item href="{{ route('permission-categories.edit', $category->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('permission-categories.destroy', $category->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this category?') }}" confirm-action="{{ __('Delete category') }}" confirm-cancel="{{ __('Keep category') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-3">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
