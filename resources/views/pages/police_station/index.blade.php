@extends('layouts.master')

@section('title', 'Police Station List')
@section('page_title', 'Police Station List')

@section('contents')
    <div class="container-fluid">
        <x-page-header title="Police Stations" :subtitle="__('Police stations (thanas) used in student and staff addresses.')">
            <a href="{{ route('police-station.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add Police Station
            </a>
        </x-page-header>

        <div class="card border-0 shadow-sm rounded mb-4">
            {{-- <div
                class="card-header text-white rounded-top d-flex justify-content-between align-items-center shadow p-3"
                   >
                <h4 class="mb-0">Filter Police Station</h4>
            </div> --}}
            <div class="card-body">
                @include('pages.police_station.filter')
            </div>
        </div>
        <div class="card">
            @if (session('success'))
                <div class="float-right-bottom alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>District</th>
                            <th>Name</th>
                            <th>Bangla Name</th>
                            <th>Status</th>
                            <th style="width: 150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stations as $station)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $station->district->name ?? '-' }}</td>
                                <td>{{ $station->name }}</td>
                                <td>{{ $station->bn_name }}</td>
                                <td>
                                    @if ($station->status)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $station->name])">
                                        <x-row-actions.item href="{{ route('police-station.edit', $station->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('police-station.destroy', $station->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this police station?') }}" confirm-action="{{ __('Delete police station') }}" confirm-cancel="{{ __('Keep police station') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 px-3">
                {{ $stations->links('vendor.pagination.tailwind') }}
            </div>
        </div>
    </div>
@endsection
