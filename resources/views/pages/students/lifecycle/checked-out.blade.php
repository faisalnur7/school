@extends('layouts.master')

@section('contents')
<div class="container-fluid">
    <div class="bg-gradient-to-br from-rose-700 to-rose-900 rounded-2xl p-8 mb-6 flex items-center gap-5">
        <i class="fas fa-user-times text-white text-5xl opacity-80"></i>
        <div>
            <h3 class="text-white text-3xl font-bold m-0">Checked Out Students</h3>
            <p class="text-rose-200 text-sm mt-1 mb-0">Students who are transferred, graduated, withdrawn, expelled, or dropped out</p>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-4 flex items-center gap-2" role="status">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div class="bg-red-100 border border-red-300 text-red-700 px-4 py-3 rounded-xl mb-4 text-sm" role="alert">
        @foreach($errors->all() as $e)<p class="mb-0">{{ $e }}</p>@endforeach
    </div>
    @endif

    @php
        $statusLabels = ['all' => 'All', 'dropout' => 'Dropout', 'transferred' => 'Transferred', 'withdrawn' => 'Withdrawn', 'graduated' => 'Graduated', 'expelled' => 'Expelled'];
        $badgeClasses = ['dropout' => 'badge-warning', 'graduated' => 'badge-info', 'transferred' => 'badge-secondary', 'withdrawn' => 'badge-secondary', 'expelled' => 'badge-danger'];
    @endphp

    <div class="bg-white rounded-2xl shadow p-4 mb-4">
        <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Checkout type">
            @foreach($statusLabels as $key => $label)
                @php $count = $key === 'all' ? $statusCounts->sum() : (int) ($statusCounts[$key] ?? 0); @endphp
                <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
                    class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline-secondary' }}" @if($status === $key) aria-current="page" @endif>
                    {{ $label }} <span class="badge badge-light ml-1">{{ $count }}</span>
                </a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('students.checked-out') }}" class="d-flex flex-wrap gap-2 align-items-end">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <div>
                <label for="lifecycle-checked-out-search" class="form-label text-sm font-medium text-slate-600">Search</label>
                <input id="lifecycle-checked-out-search" type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm"
                    placeholder="Name or CID">
            </div>
            <div class="mb-1">
                <button type="submit" class="btn btn-sm btn-primary" title="Search" aria-label="Search">
                    <i class="fas fa-search"></i>
                </button>
                <a href="{{ route('students.checked-out') }}" class="btn btn-sm btn-secondary" title="Reset" aria-label="Reset">
                    <i class="fas fa-undo-alt"></i>
                </a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Checkout Type</th>
                        <th>Student Details</th>
                        <th>Academic Information</th>
                        <th>Checkout Date</th>
                        <th>Academic Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $i => $rec)
                    <tr>
                        <td>{{ $records->firstItem() + $i }}</td>
                        <td>
                            <span class="badge {{ $badgeClasses[$rec->academic_status] ?? 'badge-secondary' }} text-uppercase">{{ $rec->academic_status }}</span>
                        </td>
                        <td>
                            <div class="font-weight-bold">{{ $rec->student->full_name_en ?? $rec->student->full_name_bn ?? '—' }}</div>
                            <div class="text-muted small">CID: {{ $rec->student->student_cid ?? '—' }}</div>
                            <div class="text-muted small">Phone: {{ $rec->student->guardian_phone ?? $rec->student->father_phone ?? '—' }}</div>
                        </td>
                        <td>
                            <div class="small">Session: {{ $rec->academicSession->name_en ?? '—' }}</div>
                            <div class="small">Class: {{ $rec->schoolClass->name_en ?? '—' }}</div>
                            <div class="small">Section: {{ $rec->section->name_en ?? '—' }}</div>
                            <div class="small">Group: {{ $rec->group->name_en ?? '—' }}</div>
                            <div class="small">Roll: {{ $rec->roll ?? '—' }}</div>
                        </td>
                        @php $checkoutLog = $rec->statusLogs->first(); @endphp
                        <td>
                            {{ $rec->checkout_date ? $rec->checkout_date->format('d M Y') : '—' }}
                            @if($checkoutLog?->last_attended_date)
                                <div class="text-muted small">Last attended {{ $checkoutLog->last_attended_date->format('d M Y') }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-secondary">{{ $rec->academic_status }}</span>
                            @if($rec->notes)<div class="text-muted small" title="{{ $rec->notes }}">{{ \Illuminate\Support\Str::limit($rec->notes, 50) }}</div>@endif
                        </td>
                        <td class="text-center text-nowrap">
                            <x-row-actions>
                                <x-row-actions.item action="{{ route('students.checked-out.restore', $rec->id) }}" icon="fa-undo"
                                    confirm="{{ __('Restore student?') }}" confirm-text="{{ $rec->academic_status === 'dropout'
                                        ? __('The student will become active again in the same class and roll. Fees switched off at dropout (:count) will be switched back on.', ['count' => count($checkoutLog?->fee_ids ?? [])])
                                        : __('The student will become active again. Existing fee records will remain unchanged.') }}"
                                    confirm-action="{{ __('Restore student') }}" confirm-cancel="{{ __('Cancel') }}" confirm-tone="primary">{{ __('Restore') }}</x-row-actions.item>
                                <x-row-actions.item href="{{ route('students.tc', [$rec->student_id, 'style' => 'standard']) }}" icon="fa-file-alt" target="_blank">{{ __('TC') }}</x-row-actions.item>
                                <x-row-actions.item href="{{ route('students.testimonial', [$rec->student_id, 'style' => 'standard']) }}" icon="fa-certificate" target="_blank">{{ __('Testimonial') }}</x-row-actions.item>
                            </x-row-actions>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No checked out students found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
        <div class="p-3">
            {{ $records->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
