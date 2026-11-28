@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <x-page-header title="Journal Entries" :subtitle="__('Double-entry records posted to the ledger.')">
        @if(Route::has('journal-entries.create'))
            <a href="{{ route('journal-entries.create') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-plus mr-1"></i> New Entry
            </a>
        @endif
    </x-page-header>

    <div class="card">

        <div class="card-body">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3">
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm" placeholder="From">
                </div>
                <div class="col-md-3">
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm" placeholder="To">
                </div>
                <div class="col-md-4">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search ref / description...">
                </div>
                <div class="col-md-2">
                    <button class="btn btn-secondary btn-sm w-100" title="Filter" aria-label="Filter">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover table-sm">
                    <thead>
                        <tr>
                            <th>Ref No</th>
                            <th>Date</th>
                            <th>Description</th>
                            <th class="text-right">Debit</th>
                            <th class="text-right">Credit</th>
                            <th>By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($entries as $entry)
                            @php $entry->load('lines'); @endphp
                            <tr>
                                <td><a href="{{ route('journal-entries.show', $entry) }}">{{ $entry->reference_no }}</a></td>
                                <td>{{ $entry->date->format('d M Y') }}</td>
                                <td>{{ $entry->description }}</td>
                                <td class="text-right">{{ number_format($entry->total_debit, 2) }}</td>
                                <td class="text-right">{{ number_format($entry->total_credit, 2) }}</td>
                                <td>{{ $entry->createdBy?->name ?? '—' }}</td>
                                <td class="text-center">
                                    <x-row-actions>
                                        <x-row-actions.item href="{{ route('journal-entries.show', $entry) }}" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
                                        <x-row-actions.item action="{{ route('journal-entries.destroy', $entry) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this journal entry?') }}" confirm-action="{{ __('Delete journal entry') }}" confirm-cancel="{{ __('Keep journal entry') }}">{{ __('Delete') }}</x-row-actions.item>
                                    </x-row-actions>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No journal entries found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $entries->links() }}
        </div>
    </div>
</div>
@endsection
