@extends('layouts.master')

{{-- Compact list page: see docs/design/compact-admin-ui.md and docs/design/compact-tables.md --}}
@section('contents')
@php
    $tabs = [
        'all' => __('All'),
        'upcoming' => __('Upcoming'),
        'pending' => __('Pending'),
        'confirmed' => __('Confirmed'),
        'cancelled' => __('Cancelled'),
    ];
    $statusTags = [
        'confirmed' => ['ds-tag--success', __('Confirmed')],
        'pending' => ['ds-tag--warning', __('Pending')],
        'cancelled' => ['ds-tag--danger', __('Cancelled')],
    ];
    $fmtTime = fn ($t) => $t ? \Carbon\Carbon::parse($t)->format('g:i A') : null;
@endphp
<div class="container-fluid py-3">
    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <div class="ds-crumb"><a href="{{ route('assets.hub') }}">{{ __('Assets & Facilities') }}</a> / {{ __('Facility bookings') }}</div>
            <h1 class="ds-page-header__title">{{ __('Facility bookings') }}</h1>
        </div>
        <div class="ds-stat-chips">
            <span class="ds-stat-chip">{{ __('Upcoming') }} <strong>{{ number_format($tabCounts['upcoming']) }}</strong></span>
            <span class="ds-stat-chip ds-stat-chip--success">{{ $hasFilters ? __('Confirmed income (filtered, ৳)') : __('Confirmed income (৳)') }} <strong>{{ number_format($total, 2) }}</strong></span>
            @if($pendingAmount > 0)
                <span class="ds-stat-chip ds-stat-chip--warning">{{ __('Pending (৳)') }} <strong>{{ number_format($pendingAmount, 2) }}</strong></span>
            @endif
            <a href="{{ route('facilities.bookings.create') }}" class="ds-btn ds-btn--primary ds-btn--sm"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('New booking') }}</a>
        </div>
    </header>

    <x-flash />

    <div class="ds-card">
        <nav class="ds-tabs" aria-label="{{ __('Booking status') }}">
            @foreach($tabs as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                   class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('facilities.bookings.index') }}" class="ds-toolbar" role="search">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <input type="search" name="q" value="{{ $search }}" class="ds-input ds-toolbar__grow" aria-label="{{ __('Search bookings') }}" placeholder="{{ __('Search by title, facility, person or reference') }}">
            <select name="facility" class="ds-input" aria-label="{{ __('Facility') }}">
                <option value="">{{ __('All facilities') }}</option>
                @foreach($facilities as $name)
                    <option value="{{ $name }}" @selected(request('facility') === $name)>{{ $name }}</option>
                @endforeach
            </select>
            <input type="text" name="from" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('from') }}" placeholder="{{ __('From dd/mm/yyyy') }}" aria-label="{{ __('From date') }}" autocomplete="off">
            <input type="text" name="to" datepicker datepicker-format="dd/mm/yyyy" class="ds-input ds-toolbar__date"
                   value="{{ request('to') }}" placeholder="{{ __('To dd/mm/yyyy') }}" aria-label="{{ __('To date') }}" autocomplete="off">
            <button class="ds-btn ds-btn--primary" type="submit">{{ __('Filter') }}</button>
            @if($hasFilters)
                <a href="{{ route('facilities.bookings.index', $status !== 'all' ? ['status' => $status] : []) }}" class="ds-btn ds-btn--secondary">{{ __('Clear') }}</a>
            @endif
        </form>

        <div class="ds-table-wrap">
            <table class="ds-table ds-table--compact">
                <thead>
                    <tr>
                        <th>{{ __('Date') }}</th>
                        <th data-stack-title>{{ __('Booking') }}</th>
                        <th>{{ __('Booked by') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th class="ds-num">{{ __('Amount (৳)') }}</th>
                        <th class="ds-actions">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bookings as $booking)
                        @php
                            [$tagClass, $tagLabel] = $statusTags[$booking->status] ?? ['', ucfirst((string) $booking->status)];
                            $times = collect([$fmtTime($booking->start_time), $fmtTime($booking->end_time)])->filter()->implode(' – ');
                            $amount = (float) $booking->amount;
                            $amountClass = $booking->status === 'cancelled' || $amount <= 0 ? 'ds-muted' : ($booking->status === 'confirmed' ? 'ds-in' : '');
                        @endphp
                        <tr>
                            <td class="ds-nowrap">
                                {{ $booking->booking_date?->format('d M Y') ?? '—' }}
                                @if($times !== '')<span class="ds-sub">{{ $times }}</span>@endif
                            </td>
                            <td style="min-width: 200px; max-width: 420px;">
                                <a href="{{ route('facilities.bookings.show', $booking) }}" style="font-weight: var(--fw-semibold);">{{ $booking->title }}</a>
                                <span class="ds-sub">{{ $booking->facility_name }}@if($booking->reference_no) · {{ $booking->reference_no }}@endif</span>
                            </td>
                            <td class="{{ $booking->booked_by ? '' : 'ds-muted' }}">{{ $booking->booked_by ?: '—' }}</td>
                            <td><span class="ds-tag {{ $tagClass }}">{{ $tagLabel }}</span></td>
                            <td class="ds-num {{ $amountClass }}">
                                {{ number_format($amount, 2) }}
                                @if($booking->payment_method && $booking->status !== 'cancelled')<span class="ds-sub">{{ __($booking->payment_method) }}</span>@endif
                            </td>
                            <td class="ds-actions">
                                <a href="{{ route('facilities.bookings.edit', $booking) }}" class="ds-btn ds-btn--secondary ds-btn--sm"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Edit') }}</a>
                                <x-row-actions :label="__('More actions for :name', ['name' => $booking->title])">
                                    <x-row-actions.item :href="route('facilities.bookings.show', $booking)" icon="fa-eye">{{ __('Open') }}</x-row-actions.item>
                                    <x-row-actions.item :action="route('facilities.bookings.destroy', $booking)" method="DELETE" icon="fa-trash" danger
                                        :confirm="__('Delete this booking?')" :confirm-action="__('Delete booking')" :confirm-cancel="__('Keep booking')">{{ __('Delete') }}</x-row-actions.item>
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="ds-table__empty">
                                @if($hasFilters || $status !== 'all')
                                    {{ __('No bookings match these filters.') }}
                                @else
                                    {{ __('No bookings yet.') }} <a href="{{ route('facilities.bookings.create') }}">{{ __('Add a booking') }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($bookings->hasPages())
            <div class="ds-pager-row">{{ $bookings->links() }}</div>
        @endif
    </div>
</div>
@endsection
