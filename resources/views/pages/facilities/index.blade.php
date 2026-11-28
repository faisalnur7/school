@extends('layouts.master')

@section('contents')
<div class="container-fluid px-3 py-3">
    <x-page-header title="Facility Bookings" :subtitle="__('Bookings for halls, grounds and other school facilities.')">
        <a href="{{ route('facilities.bookings.create') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-plus mr-1"></i> New Booking
        </a>
    </x-page-header>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show m-3 border-0" role="alert">
                    {{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
            @endif

            <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
                <span class="text-muted small">Total Confirmed Income: <strong>{{ number_format($total, 2) }}</strong></span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Facility</th>
                            <th>Date</th>
                            <th>Booked By</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bookings as $booking)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $booking->title }}</td>
                            <td>{{ $booking->facility_name }}</td>
                            <td>{{ $booking->booking_date->format('d/m/Y') }}</td>
                            <td>{{ $booking->booked_by ?? '—' }}</td>
                            <td>{{ number_format($booking->amount, 2) }}</td>
                            <td>
                                <span class="badge badge-{{ $booking->status === 'confirmed' ? 'success' : ($booking->status === 'pending' ? 'warning' : 'danger') }}">
                                    {{ ucfirst($booking->status) }}
                                </span>
                            </td>
                            <td class="text-center">
                                <x-row-actions :label="__('Actions for :name', ['name' => $booking->title])">
                                    <x-row-actions.item :href="route('facilities.bookings.show', $booking)" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
                                    <x-row-actions.item :href="route('facilities.bookings.edit', $booking)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                    <x-row-actions.item :action="route('facilities.bookings.destroy', $booking)" method="DELETE" icon="fa-trash" danger
                                        :confirm="__('Delete this booking?')" :confirm-action="__('Delete booking')" :confirm-cancel="__('Keep booking')">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No bookings found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">{{ $bookings->links() }}</div>
        </div>
    </div>
</div>
@endsection
