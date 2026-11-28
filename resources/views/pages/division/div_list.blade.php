@extends('layouts.master')

@section('title', 'Division List')
@section('page_title', 'Division List')

@section('contents')
    <div class="container-fluid">
        <x-page-header title="Divisions" :subtitle="__('Divisions used in student and staff addresses.')">
            <a href="{{ route('division.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Add Division
            </a>
        </x-page-header>

        <div class="card">
            @if (session('success'))
                <div class="float-right-bottom alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Name (English)</th>
                            <th>Name (Bangla)</th>
                            <th>Status</th>
                            <th style="width: 150px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($divisions as $division)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $division->name }}</td>
                                <td>{{ $division->bn_name }}</td>
                                <td>
                                    @if ($division->status)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $division->name])">
                                        <x-row-actions.item href="{{ route('division.edit', $division->id) }}" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('division.destroy', $division->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this division?') }}" confirm-action="{{ __('Delete division') }}" confirm-cancel="{{ __('Keep division') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
