@extends('layouts.master')
@section('contents')
<div class="container-fluid">
    <x-page-header title="Asset Issue Register" :subtitle="__('Assets issued to students and staff, and whether they have come back.')">
        <a href="{{ route('asset-issues.create') }}" class="btn btn-primary btn-sm">+ Issue Asset</a>
    </x-page-header>

    <div class="card">
        <div class="card-body px-0 pb-0 pt-0">
            @if(session('success'))<div class="alert alert-success m-3">{{ session('success') }}</div>@endif

            {{-- Filters --}}
            <form method="GET" action="{{ route('asset-issues.index') }}" class="px-3 pt-3 pb-2">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label for="asset-issues-index-asset-id" style="font-size:12px">Asset</label>
                        <select id="asset-issues-index-asset-id" name="asset_id" class="form-control form-control-sm">
                            <option value="">All Assets</option>
                            @foreach($assets as $a)
                                <option value="{{ $a->id }}" {{ request('asset_id') == $a->id ? 'selected' : '' }}>{{ $a->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="asset-issues-index-status" style="font-size:12px">Status</label>
                        <select id="asset-issues-index-status" name="status" class="form-control form-control-sm">
                            <option value="">All</option>
                            <option value="issued" {{ request('status') === 'issued' ? 'selected' : '' }}>Issued</option>
                            <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>Returned</option>
                            <option value="lost" {{ request('status') === 'lost' ? 'selected' : '' }}>Lost</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button class="btn btn-sm btn-dark" title="Filter" aria-label="Filter">
                            <i class="fas fa-search"></i>
                        </button>
                        <a href="{{ route('asset-issues.index') }}" class="btn btn-sm btn-secondary" title="Reset" aria-label="Reset">
                            <i class="fas fa-undo-alt"></i>
                        </a>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover mb-0" style="font-size:13px">
                    <thead><tr>
                        <th>#</th><th>Asset</th><th>Issued To</th><th>Qty</th>
                        <th>Issue Date</th><th>Return Date</th><th>Status</th><th width="130">Actions</th>
                    </tr></thead>
                    <tbody>
                        @forelse($issues as $issue)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="fw-bold">{{ $issue->asset->name ?? '—' }}</td>
                            <td>{{ $issue->issued_to }}<br><small class="text-muted">{{ $issue->issued_to_type }}</small></td>
                            <td>{{ $issue->quantity }}</td>
                            <td>{{ $issue->issue_date->format('d/m/Y') }}</td>
                            <td>{{ $issue->return_date?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                @php $sc = match($issue->status) { 'issued'=>'warning','returned'=>'success','lost'=>'danger',default=>'secondary' }; @endphp
                                <span class="badge badge-{{ $sc }}">{{ ucfirst($issue->status) }}</span>
                            </td>
                            <td class="text-center">
                                <x-row-actions>
                                    @if($issue->status === 'issued')
                                        <x-row-actions.item icon="fa-undo-alt" data-toggle="modal" data-target="#returnModal{{ $issue->id }}">{{ __('Return') }}</x-row-actions.item>
                                    @endif
                                    <x-row-actions.item action="{{ route('asset-issues.destroy', $issue->id) }}" method="DELETE" icon="fa-trash" danger confirm="{{ __('Delete this record?') }}" confirm-action="{{ __('Delete') }}" confirm-cancel="{{ __('Keep it') }}">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                        {{-- Return Modal --}}
                        @if($issue->status === 'issued')
                        <div class="modal fade" id="returnModal{{ $issue->id }}">
                            <div class="modal-dialog"><div class="modal-content">
                                <div class="modal-header"><h5 class="modal-title">Record Return — {{ $issue->asset->name }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}"><span aria-hidden="true">&times;</span></button></div>
                                <form method="POST" action="{{ route('asset-issues.return', $issue->id) }}">
                                    @csrf @method('PATCH')
                                    <div class="modal-body">
                                        <div class="form-group">
                                            <label>Return Date</label>
                                            <input type="text" name="return_date" datepicker datepicker-format="dd/mm/yyyy"
                                                   class="form-control" value="{{ now()->format('d/m/Y') }}" placeholder="dd/mm/yyyy" autocomplete="off" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button class="btn btn-success">Confirm Return</button>
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                    </div>
                                </form>
                            </div></div>
                        </div>
                        @endif
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No records found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-3 pt-3">{{ $issues->links() }}</div>
        </div>
    </div>
</div>
@endsection
