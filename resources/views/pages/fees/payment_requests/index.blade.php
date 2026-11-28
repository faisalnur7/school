@extends('layouts.master')

@section('contents')
<div class="container-fluid py-3">
    <x-page-header :title="__('Payment Requests')" :subtitle="__('Mobile payment requests expire after 24 hours.')">
        <a href="{{ route('fees.hub') }}" class="btn btn-outline-secondary btn-sm">{{ __('Fees Hub') }}</a>
    </x-page-header>


    <form method="GET" class="card card-body mb-3">
        <div class="row align-items-end">
            <div class="col-md-3 mb-2">
                <label for="student_id">{{ __('Student ID') }}</label>
                <input id="student_id" name="student_id" value="{{ request('student_id') }}" class="form-control form-control-sm" placeholder="{{ __('Student ID') }}">
            </div>
            <div class="col-md-3 mb-2">
                <label for="academic_session_id">{{ __('Academic Session') }}</label>
                <select id="academic_session_id" name="academic_session_id" class="form-control form-control-sm">
                    <option value="">{{ __('All sessions') }}</option>
                    @foreach ($sessions as $session)
                        <option value="{{ $session->id }}" @selected((string) request('academic_session_id') === (string) $session->id)>{{ $session->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <label for="school_class_id">{{ __('Class') }}</label>
                <select id="school_class_id" name="school_class_id" class="form-control form-control-sm">
                    <option value="">{{ __('All classes') }}</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) request('school_class_id') === (string) $class->id)>{{ $class->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 mb-2">
                <label for="section_id">{{ __('Section') }}</label>
                <select id="section_id" name="section_id" class="form-control form-control-sm">
                    <option value="">{{ __('All sections') }}</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" @selected((string) request('section_id') === (string) $section->id)>{{ $section->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-filter mr-1"></i>{{ __('Filter') }}</button>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('payment-requests.index') }}">{{ __('Reset') }}</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead><tr><th>{{ __('Student ID') }}</th><th>{{ __('Student') }}</th><th>{{ __('Academic Session') }}</th><th>{{ __('Class') }}</th><th>{{ __('Section') }}</th><th>{{ __('Total') }}</th><th>{{ __('Expires') }}</th><th class="text-right">{{ __('Actions') }}</th></tr></thead>
                <tbody>
                @forelse ($requests as $paymentRequest)
                    <tr>
                        <td>{{ $paymentRequest->student?->student_cid }}</td>
                        <td>{{ $paymentRequest->student?->full_name_en }}</td>
                        <td>{{ $paymentRequest->academicSession?->name_en ?? '—' }}</td>
                        <td>{{ $paymentRequest->schoolClass?->name_en ?? '—' }}</td>
                        <td>{{ $paymentRequest->section?->name_en ?? '—' }}</td>
                        <td>৳{{ number_format((float) $paymentRequest->total_amount, 2) }}</td>
                        <td>{{ optional($paymentRequest->expires_at)->format('d M, Y h:i A') }}</td>
                        <td class="text-right text-nowrap">
                            <x-row-actions :label="__('Actions for request :id', ['id' => $paymentRequest->id])">
                                @if (auth()->user()?->hasPermission('view_payment_requests'))
                                    <x-row-actions.item href="{{ route('payment-requests.show', $paymentRequest) }}" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
                                @endif
                                @if (auth()->user()?->hasPermission('collect_payment_requests'))
                                    <x-row-actions.item href="{{ route('payment-requests.collect', $paymentRequest) }}" icon="fa-money-bill-wave">{{ __('Get payment') }}</x-row-actions.item>
                                @endif
                                @if (auth()->user()?->hasPermission('cancel_payment_requests'))
                                    <x-row-actions.item action="{{ route('payment-requests.cancel', $paymentRequest) }}" icon="fa-times" danger
                                        confirm="{{ __('Cancel this payment request?') }}" confirm-action="{{ __('Cancel request') }}" confirm-cancel="{{ __('Keep request') }}">{{ __('Cancel request') }}</x-row-actions.item>
                                @endif
                            </x-row-actions>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">{{ __('No active payment requests found.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())<div class="card-footer">{{ $requests->links() }}</div>@endif
    </div>
</div>
@endsection
