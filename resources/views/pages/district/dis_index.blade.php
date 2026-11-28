@extends('layouts.master')

@section('title', 'District List')
@section('page_title', 'District List')

@section('contents')
    <div class="container-fluid">
        <x-page-header title="Districts" :subtitle="__('Districts used in student and staff addresses.')">
            <a href="{{ route('district.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add District
            </a>
        </x-page-header>

        <div class="card border-0 shadow-sm rounded mb-4">
            {{-- <div
                class="card-header text-white rounded-top d-flex justify-content-between align-items-center shadow p-3"
                   >
                <h4 class="mb-0">Filter District</h4>
            </div> --}}
            <div class="card-body">
                @include('pages.district._filter')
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
                            <th>Division</th>
                            <th>Name</th>
                            <th>Bangla Name</th>
                            <th>Website</th>
                            <th>Status</th>
                            <th style="width: 150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($districts as $district)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $district->division->name ?? '-' }}</td>
                                <td>{{ $district->name }}</td>
                                <td>{{ $district->bn_name }}</td>
                                <td>{{ $district->url }}</td>
                                <td>
                                    @if ($district->status)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $district->name])">
                                        <x-row-actions.item href="{{ route('district.edit', $district->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('district.destroy', $district->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this district?') }}" confirm-action="{{ __('Delete district') }}" confirm-cancel="{{ __('Keep district') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 px-3">
                {{ $districts->links('vendor.pagination.tailwind') }}
            </div>

        </div>
    </div>
@endsection
