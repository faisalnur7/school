@extends('layouts.master')

@section('contents')
    <div class="container-fluid qualifications-page">
        <x-page-header :title="__('Qualifications')" :subtitle="__('Manage educational qualification names and abbreviations.')">
            <a href="{{ route('educational-qualifications.create') }}" class="btn btn-primary btn-sm mt-2 mt-sm-0">
                <i class="fas fa-plus mr-1" aria-hidden="true"></i>{{ __('Add Qualification') }}
            </a>
        </x-page-header>

        <div class="card">

            @include('hr._alerts')
            <form method="GET" class="qualifications-filter p-3 mb-0">
                <div class="input-group input-group-sm qualifications-search">
                    <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="{{ __('Search name or abbreviation') }}" aria-label="{{ __('Search qualifications') }}">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-primary" title="{{ __('Search') }}" aria-label="{{ __('Search') }}"><i class="fas fa-search" aria-hidden="true"></i></button>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 qualifications-table">
                    <thead>
                        <tr><th>#</th><th>{{ __('Name') }}</th><th>{{ __('Abbreviation') }}</th><th>{{ __('Status') }}</th><th class="text-center">{{ __('Actions') }}</th></tr>
                    </thead>
                    <tbody>
                        @forelse($qualifications as $qualification)
                            <tr>
                                <td>{{ $qualifications->firstItem() + $loop->index }}</td>
                                <td class="font-weight-bold">{{ $qualification->name }}</td>
                                <td>{{ $qualification->abbreviation }}</td>
                                <td><span class="badge badge-pill badge-{{ $qualification->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($qualification->status) }}</span></td>
                                <td class="text-center">
                                    <x-row-actions :label="__('Actions for :name', ['name' => $qualification->name])">
                                        <x-row-actions.item :href="route('educational-qualifications.edit', $qualification)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                        <x-row-actions.item :action="route('educational-qualifications.destroy', $qualification)" method="DELETE" icon="fa-trash" danger
                                            :confirm="__('Delete this qualification?')" :confirm-action="__('Delete qualification')" :confirm-cancel="__('Keep qualification')">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">{{ __('No qualifications found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($qualifications->hasPages())
                <div class="px-3 pt-3">{{ $qualifications->links() }}</div>
            @endif
        </div>
    </div>
@endsection

@section('styles')
    <style>
        .qualifications-page .qualifications-filter { border-bottom: 1px solid #e5e7eb; background: #f8fafc; }
        .qualifications-page .qualifications-search { max-width: 420px; }
        .qualifications-page .qualifications-search .form-control,
        .qualifications-page .qualifications-search .btn { min-height: 2.35rem; }
        .qualifications-page .qualifications-table thead th { white-space: nowrap; font-size: .78rem; text-transform: uppercase; letter-spacing: .02em; color: #475569; background: #f8fafc; border-top: 0; }
        .qualifications-page .qualifications-table td,
        .qualifications-page .qualifications-table th { padding: .85rem 1rem; vertical-align: middle; }
        @media (max-width: 575.98px) {
            .qualifications-page .qualifications-search { max-width: none; }
            .qualifications-page .qualifications-table td,
            .qualifications-page .qualifications-table th { padding: .7rem .75rem; }
        }
    </style>
@endsection
