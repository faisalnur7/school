@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <x-page-header :title="__('Audit Trail')" :count="$auditTrails->total()" :subtitle="__('Action history with user, date, and time')" />

    <div class="card">

        @if ($auditTrails->isEmpty())
            <div class="text-center text-muted py-5">{{ __('No audit trail entries found.') }}</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('Action Name') }}</th>
                            <th>{{ __('Important Description') }}</th>
                            <th>{{ __('Username') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th>{{ __('Time') }}</th>
                            <th>{{ __('Method') }}</th>
                            <th>{{ __('Route') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($auditTrails as $trail)
                            <tr>
                                <td>{{ $loop->iteration + (($auditTrails->currentPage() - 1) * $auditTrails->perPage()) }}</td>
                                <td>
                                    <span class="badge badge-primary px-3 py-2">{{ $trail->action_name }}</span>
                                </td>
                                <td class="text-wrap" style="min-width: 260px;">{{ $trail->important_description }}</td>
                                <td>
                                    <strong>{{ $trail->username }}</strong>
                                </td>
                                <td>{{ optional($trail->action_date)->format('d M Y') ?? $trail->action_date }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($trail->action_time)->format('h:i A') }}</td>
                                <td>
                                    @if($trail->http_method)
                                        <span class="badge badge-info">{{ $trail->http_method }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $trail->route_name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                {{ $auditTrails->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
