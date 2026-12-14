@extends('layouts.master')

@section('contents')
@php
    $feeSetsByClass = collect($feeSets ?? [])->groupBy(function ($feeSet) {
        return $feeSet->school_class_id ?? 'all';
    });
    $firstClassId = optional($classes->first())->id;
    $activeFeeSetTab = request('school_class_id') ? (string) request('school_class_id') : (string) $firstClassId;
@endphp
<div class="container-fluid px-3 py-3">
    <x-page-header title="Create Fee Set" :subtitle="__('Bundle fee categories with amounts for a class and session.')">
        <button type="button" class="btn btn-outline-secondary btn-sm mr-2" data-toggle="modal" data-target="#duplicateFeeSetsModal">
            <i class="fas fa-copy mr-1"></i> Duplicate
        </button>
        <a href="{{ route('fee-sets.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left mr-1"></i> Back
        </a>
    </x-page-header>

    <div class="row">
        <!-- Create Form on Left -->
        <div class="col-md-5">
            <div class="card shadow-sm border-0">

                <form method="POST" action="{{ route('fee-sets.store') }}" id="modernForm">
                    @csrf

                    <div class="card-body p-3">
                        @if($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show border-0 mb-3" role="alert">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <strong>Errors:</strong>
                                <ul class="mb-0 mt-1 ml-4">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        {{-- Fee Set Info --}}
                        <div class="form-group">
                            <label for="fee-sets-create-name" class="form-label small font-weight-600 mb-1">Name (English) <span class="text-danger">*</span></label>
                            <input id="fee-sets-create-name" type="text" name="name" class="form-control form-control-sm @error('name') is-invalid @enderror" required>
                            @error('name')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>

                        <div class="form-group">
                            <label for="fee-sets-create-bn-name" class="form-label small font-weight-600 mb-1">Name (Bangla)</label>
                            <input id="fee-sets-create-bn-name" type="text" name="bn_name" class="form-control form-control-sm @error('bn_name') is-invalid @enderror">
                            @error('bn_name')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>

                        <div class="form-group">
                            <label for="fee-sets-create-academic-session-id" class="form-label small font-weight-600 mb-1">Academic Session <span class="text-danger">*</span></label>
                            <select id="fee-sets-create-academic-session-id" name="academic_session_id" class="form-control form-control-sm @error('academic_session_id') is-invalid @enderror" required>
                                <option value="">Select Session</option>
                                @foreach ($sessions as $session)
                                    <option value="{{ $session->id }}" {{ old('academic_session_id') == $session->id ? 'selected' : '' }}>
                                        {{ $session->name_en }}
                                    </option>
                                @endforeach
                            </select>
                            @error('academic_session_id')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small font-weight-600 mb-1">Class</label>
                                <select name="school_class_id" id="schoolClass" class="form-control form-control-sm @error('school_class_id') is-invalid @enderror">
                                    <option value="">Select Class</option>
                                    @foreach ($classes as $class)
                                        <option value="{{ $class->id }}" {{ old('school_class_id') == $class->id ? 'selected' : '' }}>
                                            {{ $class->name_en }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('school_class_id')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small font-weight-600 mb-1">Group</label>
                                <select name="group_id" id="groupSelect" class="form-control form-control-sm @error('group_id') is-invalid @enderror">
                                    <option value="">Select Group</option>
                                    @foreach ($groups as $group)
                                        <option value="{{ $group->id }}" {{ old('group_id') == $group->id ? 'selected' : '' }}>
                                            {{ $group->name_en }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('group_id')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label small font-weight-600 mb-1">Frequency <span class="text-danger">*</span></label>
                            <select name="frequency" id="frequencySelect" class="form-control form-control-sm @error('frequency') is-invalid @enderror" required>
                                <option value="monthly" {{ old('frequency', 'monthly') == 'monthly' ? 'selected' : '' }}>Monthly (Every Month)</option>
                                <option value="yearly" {{ old('frequency') == 'yearly' ? 'selected' : '' }}>Yearly (Once a Year)</option>
                                <option value="others" {{ old('frequency') == 'others' ? 'selected' : '' }}>Others (Specific Month)</option>
                            </select>
                            @error('frequency')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>

                        <div class="form-group" id="yearlyDueDateSelector" style="display:none;">
                            <label for="fee-sets-create-due-date" class="form-label small font-weight-600 mb-1">Yearly Due Date <span class="text-danger">*</span></label>
                            <input id="fee-sets-create-due-date" type="date" name="due_date" class="form-control form-control-sm @error('due_date') is-invalid @enderror" value="{{ old('due_date') }}">
                            @error('due_date')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>

                        <div class="form-group" id="monthSelector" style="display:none;">
                            <label class="form-label small font-weight-600 mb-1">Select Month <span class="text-danger">*</span></label>
                            @php
                                $months = [
                                    1=>'January',  2=>'February', 3=>'March',    4=>'April',
                                    5=>'May',      6=>'June',     7=>'July',      8=>'August',
                                    9=>'September',10=>'October', 11=>'November', 12=>'December'
                                ];
                            @endphp
                            <select name="month" class="form-control form-control-sm">
                                <option value="">Select Month</option>
                                @foreach($months as $num => $name)
                                    <option value="{{ $num }}" {{ old('month') == $num ? 'selected' : '' }}>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="fee-sets-create-description" class="form-label small font-weight-600 mb-1">Description</label>
                            <textarea id="fee-sets-create-description" name="description" class="form-control form-control-sm @error('description') is-invalid @enderror" rows="2" placeholder="Enter description...">{{ old('description') }}</textarea>
                            @error('description')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>

                        <hr class="my-3">

                        {{-- FEE SET ITEMS --}}
                        <h5 class="mb-3 small font-weight-bold">
                            <i class="fas fa-list mr-2"></i>Fee Categories & Amounts
                        </h5>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0" id="feeItemsTable">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="small">Fee Category</th>
                                        <th class="small text-center" style="width: 30%;">Amount</th>
                                        <th class="small text-center" style="width: 10%;">Action</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr>
                                        <td>
                                            <select name="fee_category_id[]" class="form-control form-control-sm" required>
                                                <option value="">Select Category</option>
                                                @foreach ($feeCategories as $category)
                                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>

                                        <td>
                                            <input type="number" step="0.01" name="amount[]" class="form-control form-control-sm" required>
                                        </td>

                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-success addRow" aria-label="{{ __('Add') }}" title="{{ __('Add') }}">
                                                <i class="fas fa-plus" aria-hidden="true"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card-footer bg-light border-top py-2 px-3">
                        <div class="d-flex justify-content-between gap-2">
                            <a href="{{ route('fee-sets.index') }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-times mr-1"></i>Cancel
                            </a>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-save mr-1"></i>Create Fee Set
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="modal fade" id="duplicateFeeSetsModal" tabindex="-1" role="dialog" aria-labelledby="duplicateFeeSetsModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content ds-card">
                        <div class="ds-card__header">
                            <div>
                                <h2 class="ds-card__title" id="duplicateFeeSetsModalLabel">{{ __('Duplicate Fee Sets') }}</h2>
                                <span class="ds-sub">{{ __('All fee sets and their categories are copied to the target session.') }}</span>
                            </div>
                            <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                        </div>
                        <form method="POST" action="{{ route('fee-sets.duplicate') }}">
                            @csrf
                            <div class="modal-body ds-section">
                                <div class="ds-field">
                                    <label class="ds-field__label" for="fee-sets-create-source-session-id">{{ __('Copy from session') }} <b>*</b></label>
                                    <select id="fee-sets-create-source-session-id" name="source_session_id" class="ds-input" required>
                                        <option value="">{{ __('Select source session') }}</option>
                                        @foreach ($sessions as $session)
                                            <option value="{{ $session->id }}">{{ $session->name_en }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="ds-field">
                                    <label class="ds-field__label" for="fee-sets-create-target-session-id">{{ __('Copy to session') }} <b>*</b></label>
                                    <select id="fee-sets-create-target-session-id" name="target_session_id" class="ds-input" required>
                                        <option value="">{{ __('Select target session') }}</option>
                                        @foreach ($sessions as $session)
                                            <option value="{{ $session->id }}">{{ $session->name_en }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="ds-card__footer ds-modal-footer">
                                <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                                <button type="submit" class="ds-btn ds-btn--primary duplicate-fee-sets-submit">{{ __('Duplicate Fee Sets') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fee Sets List on Right -->
        <div class="col-md-7 mb-3">
            <div class="card shadow-sm border-0 classwise-fee-sets-card">
                <div class="card-header bg-white border-bottom-0 pb-0">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div>
                            <h4 class="mb-1 font-weight-bold">Fee Sets by Class</h4>
                            <div class="text-muted small">Switch between classes to review the fee structure.</div>
                        </div>
                        <form method="GET" action="{{ route('fee-sets.index') }}" id="feeSetSessionFilterForm" class="fee-session-filter form-inline mt-2 mt-md-0">
                            @if(request('school_class_id'))<input type="hidden" name="school_class_id" value="{{ request('school_class_id') }}">@endif
                            <label for="feeSetSessionFilter" class="small font-weight-bold text-muted mr-2 mb-0">Session</label>
                            <select id="feeSetSessionFilter" name="academic_session_id" class="form-control form-control-sm">
                                <option value="">All sessions</option>
                                @foreach($sessions as $session)
                                    <option value="{{ $session->id }}" @selected($sessionId == $session->id)>{{ $session->name_en }}</option>
                                @endforeach
                            </select>
                            @if($sessionId)<a href="{{ route('fee-sets.index', request('school_class_id') ? ['school_class_id' => request('school_class_id')] : []) }}" class="btn btn-sm btn-outline-secondary">Clear</a>@endif
                        </form>
                    </div>
                </div>

                    <div class="card-body pt-3">
                        <ul class="nav nav-tabs classwise-tabs mb-3" id="feeSetClassTabs" role="tablist">
                            @foreach ($classes as $class)
                                @php $classId = (string) $class->id; @endphp
                                <li class="nav-item" role="presentation">
                                    <a
                                        class="nav-link {{ $activeFeeSetTab === $classId ? 'active' : '' }}"
                                        id="fee-set-tab-{{ $classId }}"
                                        data-toggle="tab"
                                        href="#fee-set-pane-{{ $classId }}"
                                        role="tab"
                                        aria-controls="fee-set-pane-{{ $classId }}"
                                        aria-selected="{{ $activeFeeSetTab === $classId ? 'true' : 'false' }}"
                                    >
                                        {{ $class->name_en }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <div class="tab-content">
                            @foreach ($classes as $class)
                                @php
                                    $classId = (string) $class->id;
                                    $classFeeSets = $feeSetsByClass->get($class->id, collect());
                                @endphp
                                <div
                                    class="tab-pane fade {{ $activeFeeSetTab === $classId ? 'show active' : '' }}"
                                    id="fee-set-pane-{{ $classId }}"
                                    role="tabpanel"
                                    aria-labelledby="fee-set-tab-{{ $classId }}"
                                >
                                    @include('pages.fee_sets.table', [
                                        'feeSets' => $classFeeSets,
                                        'showHeader' => false,
                                    ])
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
    </div>
</div>
@endsection

@section('styles')
@include('components.form-styles')
<style>
    .row.g-2 {
        margin-right: -0.5rem;
        margin-left: -0.5rem;
    }

    .row.g-2 > [class*="col-"] {
        padding-right: 0.5rem;
        padding-left: 0.5rem;
    }

    .classwise-fee-sets-card .classwise-tabs {
        display: flex;
        flex-wrap: nowrap;
        gap: 0;
        white-space: normal;
        overflow-x: auto;
        padding-bottom: 0;
        border-bottom: 0;
    }

    .classwise-fee-sets-card .classwise-tabs .nav-item {
        flex: 0 0 auto;
    }

    .classwise-fee-sets-card .classwise-tabs .nav-link {
        border-radius: 0.25rem;
        border: 1px solid #cbd5e1;
        color: #2563eb;
        background: #fff;
        padding: 0.45rem 0.85rem;
        font-size: 0.86rem;
        margin: 0;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .classwise-fee-sets-card .classwise-tabs .nav-item + .nav-item .nav-link {
        margin-left: -1px;
    }

    .classwise-fee-sets-card .classwise-tabs .nav-item:first-child .nav-link {
        border-top-left-radius: 0.3rem;
        border-bottom-left-radius: 0.3rem;
    }

    .classwise-fee-sets-card .classwise-tabs .nav-item:last-child .nav-link {
        border-top-right-radius: 0.3rem;
        border-bottom-right-radius: 0.3rem;
    }

    .classwise-fee-sets-card .classwise-tabs .nav-link.active {
        background: #2563eb;
        color: #fff;
        border-color: #2563eb;
    }

    .classwise-fee-sets-card .classwise-tabs .nav-link:hover {
        border-color: #2563eb;
        color: #fff;
        background: #3b82f6;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.18);
    }

    .classwise-fee-sets-card .fee-session-filter {
        display: flex;
        align-items: center;
        flex-wrap: nowrap;
        gap: 0.5rem;
    }

    .classwise-fee-sets-card .fee-session-filter .mr-2 {
        margin-right: 0 !important;
    }

    .classwise-fee-sets-card .fee-session-filter select {
        min-width: 130px;
    }

    .classwise-fee-sets-card .fee-set-table-card--embedded {
        border: 1px solid #e2e8f0;
        border-radius: 0.9rem;
        box-shadow: none;
        overflow: hidden;
    }

    .classwise-fee-sets-card .fee-set-table-card--embedded .card-body {
        padding-bottom: 0 !important;
    }

    .classwise-fee-sets-card .fee-set-table-card--embedded .table {
        font-size: 0.9rem;
    }

    .classwise-fee-sets-card .fee-set-table-card--embedded .table th {
        color: #334155;
        font-size: 0.78rem;
        letter-spacing: 0.01em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .classwise-fee-sets-card .fee-set-table-card--embedded .table td,
    .classwise-fee-sets-card .fee-set-table-card--embedded .table th {
        padding: 0.8rem 0.95rem;
        vertical-align: middle;
    }

    @media (max-width: 767.98px) {
        .classwise-fee-sets-card .card-header > .d-flex {
            align-items: flex-start !important;
        }

        .classwise-fee-sets-card .fee-session-filter {
            width: 100%;
        }

        .classwise-fee-sets-card .fee-session-filter select {
            flex: 1 1 auto;
        }
    }
</style>
@endsection

@section('scripts')
<script>
    $(function () {
        // Frequency selector - Show/hide month field
        $('#frequencySelect').on('change', function() {
            const freq = $(this).val();
            
            // Show month selector only for 'others' frequency
            $('#monthSelector').toggle(freq === 'others');
            $('#yearlyDueDateSelector').toggle(freq === 'yearly');
        }).trigger('change');

        $('#feeSetSessionFilter').on('change', function() {
            $('#feeSetSessionFilterForm').trigger('submit');
        });

        // Add row functionality
        $(document).on('click', '.addRow', function() {
            const newRow = `
                <tr>
                    <td>
                        <select name="fee_category_id[]" class="form-control form-control-sm" required>
                            <option value="">Select Category</option>
                            @foreach ($feeCategories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <input type="number" step="0.01" name="amount[]" class="form-control form-control-sm" required>
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-danger removeRow" aria-label="{{ __('Delete') }}" title="{{ __('Delete') }}">
                            <i class="fas fa-trash" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            `;
            $('#feeItemsTable tbody').append(newRow);
        });

        // Remove row functionality
        $(document).on('click', '.removeRow', function() {
            if ($('#feeItemsTable tbody tr').length > 1) {
                $(this).closest('tr').remove();
            } else {
                alert('At least one fee category is required');
            }
        });

        // Auto-scroll to first error
        if ($('.is-invalid').length > 0) {
            $('html, body').animate({
                scrollTop: $('.is-invalid').first().offset().top - 50
            }, 300);
        }
    });
</script>
@endsection
