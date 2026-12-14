@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <x-page-header title="Accounting Periods" :subtitle="__('Open and close the financial periods that transactions are posted to.')">
        <button class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#createModal">
            <i class="fas fa-plus mr-1"></i> New Period
        </button>
    </x-page-header>

    <div class="card">
        <div class="card-body">

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="table-responsive">
            <table class="table table-hover table-sm">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Closed By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periods as $period)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="font-weight-bold">{{ $period->name }}</td>
                            <td>{{ $period->start_date->format('d M Y') }}</td>
                            <td>{{ $period->end_date->format('d M Y') }}</td>
                            <td>
                                @if($period->is_closed)
                                    <span class="badge badge-danger">Closed</span>
                                @else
                                    <span class="badge badge-success">Open</span>
                                @endif
                            </td>
                            <td>{{ $period->closedBy?->name ?? '—' }}</td>
                            <td class="text-center">
                                <x-row-actions :label="__('Actions for :name', ['name' => $period->name])">
                                    @if(!$period->is_closed)
                                        <x-row-actions.item action="{{ route('accounting-periods.close', $period) }}" icon="fa-lock" confirm="{{ __('Close period :name?', ['name' => $period->name]) }}" confirm-text="{{ __('This cannot be undone.') }}" confirm-action="{{ __('Close period') }}" confirm-cancel="{{ __('Keep open') }}">{{ __('Lock period') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('accounting-periods.destroy', $period) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this period?') }}" confirm-action="{{ __('Delete period') }}" confirm-cancel="{{ __('Keep period') }}">{{ __('Delete') }}</x-row-actions.item>
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No periods defined yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('accounting-periods.store') }}" method="POST">
            @csrf
            <div class="modal-content ds-card">
                <div class="ds-card__header">
                    <h2 class="ds-card__title">New Accounting Period</h2>
                    <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                </div>
                <div class="modal-body ds-section">
                    <div class="ds-field">
                        <label class="ds-field__label" for="accounting-periods-index-name">Name (e.g. FY-2025)</label>
                        <input id="accounting-periods-index-name" type="text" name="name" class="ds-input" required placeholder="FY-2025">
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="accounting-periods-index-start-date">Start Date</label>
                        <input id="accounting-periods-index-start-date" type="date" name="start_date" class="ds-input" required>
                    </div>
                    <div class="ds-field">
                        <label class="ds-field__label" for="accounting-periods-index-end-date">End Date</label>
                        <input id="accounting-periods-index-end-date" type="date" name="end_date" class="ds-input" required>
                    </div>
                </div>
                <div class="ds-card__footer ds-modal-footer">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="ds-btn ds-btn--primary">Create</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
