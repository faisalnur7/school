@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <x-page-header title="Buildings" :subtitle="__('School buildings that rooms and classrooms belong to.')">
        <a href="{{ route('buildings.create') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-plus mr-1"></i> Add Building
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            @include('hr._alerts')

            <form method="GET" class="mb-3">
                <div class="row">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search name, code, description">
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary btn-sm"><i class="fas fa-search"></i> Search</button>
                        <a href="{{ route('buildings.index') }}" class="btn btn-secondary btn-sm" aria-label="{{ __('Close') }}" title="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Description</th>
                            <th>Rooms</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($buildings as $building)
                            <tr>
                                <td>{{ $buildings->firstItem() + $loop->index }}</td>
                                <td class="font-weight-bold">{{ $building->name }}</td>
                                <td>{{ $building->code }}</td>
                                <td>{{ $building->description ?: '—' }}</td>
                                <td>{{ $building->rooms_count }}</td>
                                <td>
                                    <span class="badge badge-{{ $building->is_active ? 'success' : 'secondary' }}">
                                        {{ $building->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $building->name])">
                                        <x-row-actions.item href="{{ route('buildings.edit', $building) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('buildings.destroy', $building) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this building?') }}" confirm-action="{{ __('Delete building') }}" confirm-cancel="{{ __('Keep building') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No buildings found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $buildings->links() }}
        </div>
    </div>
</div>
@endsection
