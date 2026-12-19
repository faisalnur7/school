@extends('layouts.master')

@section('contents')
    @php
        $isCreate = $isCreate ?? false;
        $activeAssignments = $isCreate ? collect() : $subject->classAssignments->where('is_active', true);
        $selectedClassIds = array_map('strval', (array) old('school_class_ids', $activeAssignments->pluck('school_class_id')->all()));
        $currentAssignment = $activeAssignments->first() ?? ($isCreate ? null : $subject->classAssignments->first());
        $selectedGroupIds = old('group_ids');
        if ($selectedGroupIds === null && old('group_id') !== null) {
            $selectedGroupIds = [old('group_id')];
        }
        if ($selectedGroupIds === null) {
            $selectedGroupIds = $activeAssignments->whereNotNull('group_id')->pluck('group_id')->all();
        }
        $selectedGroupIds = array_map('strval', (array) $selectedGroupIds);
        $allGroupsSelected = (bool) old('all_groups', $isCreate || $activeAssignments->isEmpty() || $activeAssignments->every(fn ($assignment) => $assignment->group_id === null));
        $selectedGender = old('gender', $currentAssignment?->gender ?? 'all');
        $selectedReligion = old('religion', $currentAssignment?->religion ?? 'all');
        $selectedIsOptional = old('is_optional', $currentAssignment?->is_optional);
        $selectedExclusiveGroupKey = old('exclusive_group_key', $currentAssignment?->exclusive_group_key);
    @endphp
    <div class="container-fluid py-3 subject-edit-page">
        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('subjects.index') }}">{{ __('Subjects') }}</a> / {{ $isCreate ? __('New') : __('Edit') }}</div>
                <h1 class="ds-page-header__title">{{ $isCreate ? __('Create Subject') : __('Edit Subject') }}</h1>
            </div>
            <div class="ds-stat-chips" aria-live="polite">
                <span class="ds-stat-chip">{{ __('Total marks') }} <strong id="hdr_total">{{ number_format((float) $subject->total_marks, 0) }}</strong></span>
                <span class="ds-stat-chip">{{ __('Pass mark') }} <strong id="hdr_pass">{{ number_format((float) $subject->pass_mark, 0) }}</strong></span>
                <span class="ds-stat-chip ds-stat-chip--success">{{ __('Classes') }} <strong id="hdr_classes">{{ count($selectedClassIds) }}</strong></span>
            </div>
        </header>

        <div class="ds-card subject-edit-card">

        <form method="POST" action="{{ $isCreate ? route('subjects.store') : route('subjects.update', $subject->id) }}" id="modernForm">
            @csrf
            @if(!$isCreate)
                @method('PUT')
            @endif
            <input type="hidden" name="assign_to_class" value="1">

            <div class="card-body p-3">
                @if($errors->any())
                    <div id="form-feedback" class="alert alert-danger border-0 mb-3" role="alert" tabindex="-1">
                        <strong><i class="fas fa-exclamation-circle mr-2"></i>{{ trans_choice(':count field needs attention|:count fields need attention', count($errors->keys()), ['count' => count($errors->keys())]) }}</strong>
                        <ul class="mb-0 mt-1 ml-4">
                            @foreach($errors->messages() as $field => $messages)
                                @php $anchor = \Illuminate\Support\Str::before($field, '.'); @endphp
                                @foreach($messages as $message)
                                    <li>@if(in_array($anchor, ['name','code','type','is_active','component_pass_mode','creative_marks','mcq_marks','practical_marks','viva_marks','tutorial_marks','pass_mark_percentage','exclusive_group_key','gender','religion'], true))<a href="#{{ $anchor }}" class="subject-error-link">{{ $message }}</a>@else{{ $message }}@endif</li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(!$isCreate)
                    <div id="edit-impact-note" class="alert alert-warning subject-warning border-0 mb-3" role="note">
                        <i class="fas fa-info-circle mr-2"></i>
                        <strong>{{ __('Changing marks or pass % affects past results.') }}</strong>
                        {{ __('The Terminal Report and Result Sheets use the new values at once. Grades already saved with the marks do not change until the marks are saved again.') }}
                    </div>
                @endif

                @if(!$isCreate && $duplicateAssignments->isNotEmpty())
                    <div id="duplicate-assignment-warning" class="alert alert-warning border-0 mb-3" role="alert">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-exclamation-triangle mr-2 mt-1"></i>
                            <div class="flex-grow-1">
                                <strong>Duplicate class assignment detected.</strong>
                                <div class="mt-1">A class-wide assignment and a group-specific assignment are both active. The class-wide assignment applies to every group.</div>
                                @foreach($duplicateAssignments as $duplicate)
                                    <div class="mt-2 d-flex flex-wrap align-items-center justify-content-between">
                                        <span>
                                            <strong>{{ $duplicate['class']->name_en ?? 'Selected class' }}:</strong>
                                            archive <strong>All Groups</strong> and keep
                                            {{ $duplicate['assignments']->first(fn ($assignment) => $assignment->group_id !== null)?->group?->name_en ?? 'the group-specific assignment' }}.
                                        </span>
                                        <button type="button" class="btn btn-warning btn-sm duplicate-assignment-archive-btn mt-1 ml-2" data-archive-url="{{ route('subjects.archiveAssignment', $duplicate['recommended']) }}">
                                            <i class="fas fa-archive mr-1"></i> Archive All Groups
                                        </button>
                                    </div>
                                @endforeach
                                <small class="d-block mt-2">Historical exam marks will be preserved if the assignment has marks.</small>
                            </div>
                        </div>
                    </div>
                @endif

                @if(!$isCreate && session('unassignment_warning'))
                    <div id="unassignment-warning" class="alert alert-warning subject-warning border-0 mb-3" role="alert">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <strong>{{ __('Existing exam marks found.') }}</strong>
                        <p class="mb-2 mt-1">
                            {{ __('This subject has saved exam marks for:') }}
                            {{ collect(session('unassignment_warning'))->pluck('class_name')->join(', ', ' and ') }}.
                            {{ __('The class assignment will be archived, but the marks will be preserved.') }}
                        </p>
                        <button type="submit" name="confirm_unassignment_with_marks" value="1" class="btn btn-warning btn-sm">
                            <i class="fas fa-check mr-1"></i>{{ __('Continue and preserve marks') }}
                        </button>
                    </div>
                @endif

<div class="subject-section subject-section--basic">
                        <div class="subject-section-heading">
                            <h5 class="subject-section-title">{{ __('Basic information') }}</h5>
                        </div>
                        <div class="subject-grid subject-basic-fields">
                            <div class="form-group subject-grid__wide subject-name-field">
                                <label for="name">{{ __('Subject Name') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" autocomplete="off" autofocus
                                    value="{{ old('name', $subject->name) }}" required placeholder="{{ __('e.g. Bangla 1st Paper') }}">
                            </div>
                            <div class="form-group">
                                <label for="code">{{ __('Subject Code') }} <span class="field-hint">({{ __('optional') }})</span></label>
                                <input type="text" name="code" id="code" class="form-control"
                                    value="{{ old('code', $subject->code) }}" placeholder="{{ __('Unique code') }}">
                            </div>
                            <div class="form-group">
                                <label for="type">{{ __('Type') }} <span class="text-danger">*</span> <span class="subject-inert-tag" title="{{ __('Enrolment is set in Class assignment below.') }}">{{ __('Not used in results') }}</span></label>
                                <select name="type" id="type" class="form-control" required>
                                    <option value="mandatory" {{ old('type', $subject->type) == 'mandatory' ? 'selected' : '' }}>{{ __('Mandatory') }}</option>
                                    <option value="optional" {{ old('type', $subject->type) == 'optional' ? 'selected' : '' }}>{{ __('Optional') }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="is_active">{{ __('Status') }}</label>
                                <select name="is_active" id="is_active" class="form-control">
                                    <option value="1" {{ old('is_active', $isCreate ? '1' : $subject->is_active) == '1' ? 'selected' : '' }}>{{ __('Active') }}</option>
                                    <option value="0" {{ old('is_active', $isCreate ? '1' : $subject->is_active) == '0' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="component_pass_mode">{{ __('Component Pass Mode') }}</label>
                                <select name="component_pass_mode" id="component_pass_mode" class="form-control">
                                    <option value="combined" @selected(old('component_pass_mode', $subject->component_pass_mode ?? 'combined') === 'combined')>{{ __('Combined Pass') }}</option>
                                    <option value="individual" @selected(old('component_pass_mode', $subject->component_pass_mode ?? 'combined') === 'individual')>{{ __('Individual Pass') }}</option>
                                </select>
                            </div>
                        </div>
                        <p class="subject-hint">
                            <strong>{{ __('Mandatory') }}</strong> {{ __('subjects are included automatically; optional subjects must be selected for students.') }}
                            <strong>{{ __('Combined Pass:') }}</strong> {{ __('pass when the combined marks reach the pass mark.') }}
                            <strong>{{ __('Individual Pass:') }}</strong> {{ __('the student must reach the component pass mark in every enabled component.') }}
                            {{ __('For multiple-paper subjects, this mode applies to all papers in the subject.') }}
                        </p>

                        <div class="subject-option-grid">
                            <div class="subject-option-card">
                                <div class="form-check">
                                    <input type="checkbox" name="has_multiple_papers" id="has_multiple_papers"
                                        class="form-check-input" value="1" {{ old('has_multiple_papers', $subject->has_multiple_papers) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="has_multiple_papers">{{ __('Has Multiple Papers (Combined Subject)') }}</label>
                                    <small class="d-block text-muted">{{ __('For subjects with separate papers, such as First Paper and Second Paper. Add each paper in the section that appears.') }}</small>
                                </div>
                            </div>
                            <div class="subject-option-card" id="combine_papers_card" style="display: none;">
                                <div class="form-check">
                                    <input type="checkbox" name="combine_papers_for_result" id="combine_papers_for_result"
                                        class="form-check-input" value="1" {{ old('combine_papers_for_result', $isCreate ? '1' : $subject->combine_papers_for_result) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="combine_papers_for_result">{{ __('Combine Papers for Result') }} <span class="subject-inert-tag">{{ __('Papers are always added up') }}</span></label>
                                    <small class="d-block text-muted">{{ __('Use this when the separate papers should be added together in the final result.') }}</small>
                                </div>
                            </div>
                            <div class="subject-option-card">
                                <div class="form-check">
                                    <input type="hidden" name="include_in_tutorial_exam" value="0">
                                    <input type="checkbox" name="include_in_tutorial_exam" id="include_in_tutorial_exam"
                                        class="form-check-input" value="1"
                                        {{ old('include_in_tutorial_exam', $isCreate ? true : ($subject->include_in_tutorial_exam ?? true)) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="include_in_tutorial_exam">{{ __('Include in Tutorial Exam') }}</label>
                                    <small class="d-block text-muted">{{ __('Uncheck this to hide tutorial mark entry and exclude this subject from tutorial reports.') }}</small>
                                </div>
                            </div>
                        </div>
                        </div>

                        <!-- Papers Management Section -->
                        <div id="papers_section" class="subject-section subject-section--nested" style="display: none;">
                            <hr>
                            <div class="subject-section-heading">
                                <div>
                                    <h5 class="subject-section-title">{{ __('Papers configuration') }}</h5>
                                    <p class="subject-section-help">{{ __('Add and set the marks for each paper that makes up this combined subject.') }}</p>
                                </div>
                                <span class="subject-count-badge" id="paper_count">{{ trans_choice(':count papers', $subject->papers->count(), ['count' => $subject->papers->count()]) }}</span>
                            </div>
                            
                            <p class="subject-split-note" id="paper_split_note" role="note" hidden></p>
                            <div id="papers_container">
                                @foreach($subject->papers as $index => $paper)
                                <div class="paper-item card card-body mb-2" style="border-left: 4px solid #007bff;">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('Paper Name') }} <span class="text-danger">*</span></label>
                                                <input type="text" name="papers[{{ $index }}][id]" value="{{ $paper->id }}" hidden>
                                                <input type="text" name="papers[{{ $index }}][name]" class="form-control" 
                                                    value="{{ old('papers.'.$index.'.name', $paper->name) }}" required 
                                                    placeholder="e.g., Bangla 1st Paper">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>{{ __('Paper Code') }}</label>
                                                <input type="text" name="papers[{{ $index }}][code]" class="form-control" 
                                                    value="{{ old('papers.'.$index.'.code', $paper->code) }}" placeholder="Optional">
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="form-group">
                                                <label>&nbsp;</label>
                                                <div>
                                                    <button type="button" class="btn btn-danger btn-sm remove-paper-btn">
                                                        <i class="fas fa-trash"></i> {{ __('Remove') }}
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>{{ __('Creative Marks') }}</label>
                                                <input type="number" name="papers[{{ $index }}][creative_marks]" class="form-control paper-marks" 
                                                    value="{{ old('papers.'.$index.'.creative_marks', $paper->creative_marks) }}" min="0" step="0.01">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>{{ __('MCQ Marks') }}</label>
                                                <input type="number" name="papers[{{ $index }}][mcq_marks]" class="form-control paper-marks" 
                                                    value="{{ old('papers.'.$index.'.mcq_marks', $paper->mcq_marks) }}" min="0" step="0.01">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>{{ __('Practical Marks') }}</label>
                                                <input type="number" name="papers[{{ $index }}][practical_marks]" class="form-control paper-marks" 
                                                    value="{{ old('papers.'.$index.'.practical_marks', $paper->practical_marks) }}" min="0" step="0.01">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>{{ __('Viva Marks') }}</label>
                                                <input type="number" name="papers[{{ $index }}][viva_marks]" class="form-control paper-marks" 
                                                    value="{{ old('papers.'.$index.'.viva_marks', $paper->viva_marks) }}" min="0" step="0.01">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="form-group">
                                                <label>{{ __('Tutorial Marks') }}</label>
                                                <input type="number" name="papers[{{ $index }}][tutorial_marks]" class="form-control paper-marks" 
                                                    value="{{ old('papers.'.$index.'.tutorial_marks', $paper->tutorial_marks) }}" min="0" step="0.01">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label>{{ __('Pass Mark Percentage') }}</label>
                                                <input type="hidden" name="papers[{{ $index }}][pass_mark]" value="{{ old('papers.'.$index.'.pass_mark', $paper->pass_mark) }}">
                                                <input type="number" name="papers[{{ $index }}][pass_mark_percentage]" class="form-control"
                                                    value="{{ old('papers.'.$index.'.pass_mark_percentage', $paper->total_marks > 0 ? round(($paper->pass_mark / $paper->total_marks) * 100, 2) : 33) }}" min="0" max="100" step="0.01">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                            
                            <button type="button" id="add_paper_btn" class="btn btn-sm btn-success">
                                <i class="fas fa-plus"></i> {{ __('Add Paper') }}
                            </button>
                        </div>

                        <div class="subject-section" id="marks_section">
                        <div class="subject-section-heading">
                            <h5 class="subject-section-title">{{ __('Marks distribution') }}</h5>
                            <span class="subject-section-help">{{ __('Enter the maximum marks for each part and the pass mark.') }}</span>
                        </div>
                        <p class="subject-inert-note" hidden>{{ __('This subject has several papers, so its marks come from the papers above. The values here are not used in results.') }}</p>

                        <div class="subject-grid subject-grid--marks subject-grid--one-line">
                            <div class="form-group">
                                <label for="creative_marks">{{ __('Creative Marks (CQ)') }}</label>
                                <input type="number" name="creative_marks" id="creative_marks" class="form-control marks-input" placeholder="0"
                                    value="{{ old('creative_marks', $subject->creative_marks) }}" min="0" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="mcq_marks">{{ __('MCQ Marks') }}</label>
                                <input type="number" name="mcq_marks" id="mcq_marks" class="form-control marks-input" placeholder="0"
                                    value="{{ old('mcq_marks', $subject->mcq_marks) }}" min="0" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="practical_marks">{{ __('Practical Marks') }}</label>
                                <input type="number" name="practical_marks" id="practical_marks" class="form-control marks-input" placeholder="0"
                                    value="{{ old('practical_marks', $subject->practical_marks) }}" min="0" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="viva_marks">{{ __('Viva Marks') }}</label>
                                <input type="number" name="viva_marks" id="viva_marks" class="form-control marks-input" placeholder="0"
                                    value="{{ old('viva_marks', $subject->viva_marks) }}" min="0" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="tutorial_marks">{{ __('Tutorial Marks') }}</label>
                                <input type="number" name="tutorial_marks" id="tutorial_marks" class="form-control"
                                    value="{{ old('tutorial_marks', $subject->tutorial_marks ?? 0) }}" min="0" step="0.01"
                                    title="{{ __('Used for tutorial exams') }}">
                            </div>
                            <div class="form-group">
                                <label for="pass_mark_percentage">{{ __('Pass Mark Percentage') }}</label>
                                <input type="hidden" name="pass_mark" value="{{ old('pass_mark', $subject->pass_mark) }}">
                                <input type="number" name="pass_mark_percentage" id="pass_mark_percentage" class="form-control"
                                    value="{{ old('pass_mark_percentage', $subject->total_marks > 0 ? round(($subject->pass_mark / $subject->total_marks) * 100, 2) : 33) }}" min="0" max="100" step="0.01">
                            </div>
                            <div class="form-group">
                                <label for="calculated_pass_mark">{{ __('Calculated Pass Mark') }}</label>
                                <input type="text" class="form-control marks-total" id="calculated_pass_mark" readonly
                                    value="{{ number_format((float) $subject->pass_mark, 2) }}">
                            </div>
                            <div class="form-group">
                                <label for="total_marks">{{ __('Total marks') }} <span class="field-hint">({{ __('automatic') }})</span></label>
                                <input type="text" class="form-control marks-total" id="total_marks" readonly
                                    value="{{ number_format($subject->total_marks, 2) }}" disabled>
                            </div>
                        </div>

                        <div class="subject-pass-line" id="pass_line" aria-live="polite"></div>
                        </div>

                        <!-- Class-wise Marks Configuration -->
                        <div class="subject-section" id="class_marks_section">
                        <hr>
                        <div class="subject-section-heading">
                            <div>
                                <h5 class="subject-section-title">{{ __('Class-wise marks') }}</h5>
                                <p class="subject-section-help">{{ __('Use this only when a class needs different marks from the subject default. These values override the general marks above.') }}</p>
                            </div>
                        </div>
                        <p class="subject-inert-note" hidden>{{ __('This subject has several papers, so class-wise marks are not used here. Set them on each paper instead.') }}</p>
                        
                        @if($subject->classConfigs->count() > 0)
                        <div class="table-responsive mb-3 subject-config-table-wrap">
                            <table class="table subject-config-table mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Class</th>
                                        <th scope="col">Creative</th>
                                        <th scope="col">MCQ</th>
                                        <th scope="col">Practical</th>
                                        <th scope="col">Viva</th>
                                        <th scope="col">Tutorial</th>
                                        <th scope="col">Total</th>
                                        <th scope="col">Pass %</th>
                                        <th scope="col">Component Pass</th>
                                        <th scope="col" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($subject->classConfigs as $configIndex => $config)
                                    <tr data-config-id="{{ $config->id }}">
                                        <td>
                                            <input type="hidden" name="class_configs[{{ $configIndex }}][class_id]" value="{{ $config->school_class_id }}">
                                            <span class="config-class-name">
                                                <span class="config-class-dot" aria-hidden="true"></span>
                                                {{ $config->schoolClass->name_en ?? 'Class #'.$config->school_class_id }}
                                            </span>
                                        </td>
                                        <td><input type="number" name="class_configs[{{ $configIndex }}][creative_marks]" class="form-control form-control-sm config-editable-field" value="{{ $config->creative_marks }}" min="0" step="0.01" readonly></td>
                                        <td><input type="number" name="class_configs[{{ $configIndex }}][mcq_marks]" class="form-control form-control-sm config-editable-field" value="{{ $config->mcq_marks }}" min="0" step="0.01" readonly></td>
                                        <td><input type="number" name="class_configs[{{ $configIndex }}][practical_marks]" class="form-control form-control-sm config-editable-field" value="{{ $config->practical_marks }}" min="0" step="0.01" readonly></td>
                                        <td><input type="number" name="class_configs[{{ $configIndex }}][viva_marks]" class="form-control form-control-sm config-editable-field" value="{{ $config->viva_marks }}" min="0" step="0.01" readonly></td>
                                        <td><input type="number" name="class_configs[{{ $configIndex }}][tutorial_marks]" class="form-control form-control-sm config-editable-field" value="{{ $config->tutorial_marks ?? 0 }}" min="0" step="0.01" readonly></td>
                                        <td><strong class="config-total-value">{{ number_format((float) $config->total_marks, 2) }}</strong></td>
                                        <td><input type="number" name="class_configs[{{ $configIndex }}][pass_mark_percentage]" class="form-control form-control-sm config-editable-field" value="{{ $config->total_marks > 0 ? round(($config->pass_mark / $config->total_marks) * 100, 2) : 33 }}" min="0" max="100" step="0.01" readonly></td>
                                        <td>
                                            <select name="class_configs[{{ $configIndex }}][component_pass_mode]" class="form-control form-control-sm config-editable-field">
                                                <option value="combined" @selected(($config->component_pass_mode ?? 'combined') === 'combined')>{{ __('Combined Pass') }}</option>
                                                <option value="individual" @selected(($config->component_pass_mode ?? 'combined') === 'individual')>{{ __('Individual Pass') }}</option>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                <button type="button" class="btn btn-sm btn-outline-primary class-config-edit-btn" aria-label="Edit {{ $config->schoolClass->name_en ?? 'class configuration' }}" title="Edit class configuration">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger class-config-delete-btn" data-delete-url="{{ route('subjects.class-config.remove', [$subject, $config]) }}" aria-label="Remove {{ $config->schoolClass->name_en ?? 'class configuration' }}" title="Remove class configuration">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif

                        <div id="class_configs_container">
                            <!-- Dynamic class configs for editing/adding -->
                        </div>
                        
                        <button type="button" id="add_class_config_btn" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus"></i> {{ __('Add Class Configuration') }}
                        </button>
                        </div>

                        <div class="subject-section subject-assignment-section">
                        <hr>
                        <div class="subject-section-heading">
                            <div>
                                <h5 class="subject-section-title">{{ __('Class assignment') }}</h5>
                                <p class="subject-section-help">{{ __('Choose which classes can use this subject. Existing marks remain safe when an assignment is removed.') }}</p>
                            </div>
                            <span class="subject-count-badge" id="selected_class_count" aria-live="polite">{{ __(':count of :total classes selected', ['count' => count($selectedClassIds), 'total' => count($classes)]) }}</span>
                        </div>

                        <div id="class_assignment_fields">
                            <fieldset class="subject-switch-wrap">
                                <legend class="subject-field-label">{{ __('How do students get this subject?') }}</legend>
                                <div class="subject-switch" role="radiogroup">
                                    <input type="radio" name="is_optional" id="is_optional_no" value="0" @checked(! $selectedIsOptional)>
                                    <label for="is_optional_no" class="subject-switch__option">
                                        <span class="subject-switch__icon"><i class="fas fa-users" aria-hidden="true"></i></span>
                                        <span>
                                            <strong>{{ __('Everyone in the class') }}</strong>
                                            <small>{{ __('Added to every student automatically when you save.') }}</small>
                                        </span>
                                    </label>
                                    <input type="radio" name="is_optional" id="is_optional_yes" value="1" @checked($selectedIsOptional)>
                                    <label for="is_optional_yes" class="subject-switch__option">
                                        <span class="subject-switch__icon"><i class="fas fa-hand-pointer" aria-hidden="true"></i></span>
                                        <span>
                                            <strong>{{ __('Students choose') }}</strong>
                                            <small>{{ __('Nobody is added automatically. Pick the students on the student subjects page.') }}</small>
                                        </span>
                                    </label>
                                </div>
                            </fieldset>

                            <div class="row" id="choice_group_row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <span class="subject-field-label d-block mb-2">{{ __('Choice group') }} <span class="field-hint">({{ __('optional') }})</span></span>
                                        {{-- The cards have no name: only the text input below is submitted, exactly as before. --}}
                                        <div class="subject-choice-grid" id="choice_group_cards" role="group" aria-label="{{ __('Choice group') }}">
                                            @foreach(($choiceGroups ?? []) as $groupKey => $groupMembers)
                                                <label class="subject-choice-card" data-key="{{ $groupKey }}">
                                                    <input type="checkbox" class="choice-card-input" value="{{ $groupKey }}">
                                                    <span class="subject-choice-card__icon"><i class="fas fa-check"></i></span>
                                                    <span class="subject-choice-card__body">
                                                        <strong>{{ $groupKey }}</strong>
                                                        <span class="subject-choice-members">
                                                            @forelse($groupMembers as $memberName)
                                                                <span class="subject-choice-tag">{{ $memberName }}</span>
                                                            @empty
                                                                <small class="text-muted">{{ __('No other subjects yet') }}</small>
                                                            @endforelse
                                                        </span>
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                        <div class="subject-choice-new">
                                            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" id="choice_group_new_btn" aria-pressed="false" aria-controls="exclusive_group_key">
                                                <i class="fas fa-plus" aria-hidden="true"></i> {{ __('New group') }}
                                            </button>
                                            <input type="text" name="exclusive_group_key" id="exclusive_group_key" class="form-control" style="display: none;"
                                                value="{{ $selectedExclusiveGroupKey }}" placeholder="e.g., science_core_choice" maxlength="100">
                                        </div>
                                        <small class="form-text text-muted" id="choice_group_help">{{ __('Students can pick only one subject from the same group.') }}</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="subject-field-label">{{ __('Select classes') }}</span>
                                            <div class="subject-selection-actions">
                                                <button type="button" class="btn btn-link btn-sm p-0" id="select_all_classes">{{ __('Select all') }}</button>
                                                <span aria-hidden="true">·</span>
                                                <button type="button" class="btn btn-link btn-sm p-0" id="clear_all_classes">{{ __('Clear all') }}</button>
                                            </div>
                                        </div>
                                        <div class="subject-class-grid" role="group" aria-label="Select classes">
                                            @foreach($classes as $id => $name)
                                                <label class="subject-class-item">
                                                    <input type="checkbox" id="school_class_{{ $id }}" name="school_class_ids[]" value="{{ $id }}"
                                                        {{ in_array((string) $id, $selectedClassIds, true) ? 'checked' : '' }}>
                                                    <span class="subject-class-item__icon">
                                                        <i class="fas fa-check"></i>
                                                    </span>
                                                    <span class="subject-class-item__label">{{ $name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        <small class="text-muted">{{ __('Choose every class that should use this subject. Unchecked classes will be unassigned after saving.') }}</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label>{{ __('Apply to groups') }} <span class="field-hint">({{ __('optional') }})</span></label>
                                        <div class="subject-group-grid" role="group" aria-label="Select groups">
                                            <label class="subject-group-item subject-group-item--all">
                                                <input type="checkbox" name="all_groups" value="1" {{ $allGroupsSelected ? 'checked' : '' }}>
                                                <span class="subject-group-item__icon"><i class="fas fa-check"></i></span>
                                                <span class="subject-group-item__label">{{ __('All Groups') }}</span>
                                            </label>
                                            @foreach($groups as $id => $name)
                                                <label class="subject-group-item">
                                                    <input type="checkbox" name="group_ids[]" value="{{ $id }}" {{ in_array((string) $id, $selectedGroupIds, true) ? 'checked' : '' }}>
                                                    <span class="subject-group-item__icon"><i class="fas fa-check"></i></span>
                                                    <span class="subject-group-item__label">{{ $name }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        <small class="text-muted">{{ __('Choose one or more groups. Select All Groups to include every group.') }}</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="gender">{{ __('Apply to gender') }}</label>
                                        <select name="gender" id="gender" class="form-control">
                                            <option value="all" {{ $selectedGender === 'all' ? 'selected' : '' }}>{{ __('All Students') }}</option>
                                            <option value="male" {{ $selectedGender === 'male' ? 'selected' : '' }}>{{ __('Male Only') }}</option>
                                            <option value="female" {{ $selectedGender === 'female' ? 'selected' : '' }}>{{ __('Female Only') }}</option>
                                        </select>
                                        <small class="form-text text-muted">{{ __('Choose All Students unless this subject is only for male or female students.') }}</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="religion">{{ __('Apply to religion') }}</label>
                                        <select name="religion" id="religion" class="form-control">
                                            <option value="all" {{ $selectedReligion === 'all' ? 'selected' : '' }}>{{ __('All Religions') }}</option>
                                            <option value="islam" {{ $selectedReligion === 'islam' ? 'selected' : '' }}>{{ __('Islam') }}</option>
                                            <option value="hindu" {{ $selectedReligion === 'hindu' ? 'selected' : '' }}>{{ __('Hindu') }}</option>
                                            <option value="christian" {{ $selectedReligion === 'christian' ? 'selected' : '' }}>{{ __('Christian') }}</option>
                                            <option value="buddhist" {{ $selectedReligion === 'buddhist' ? 'selected' : '' }}>{{ __('Buddhist') }}</option>
                                            <option value="other" {{ $selectedReligion === 'other' ? 'selected' : '' }}>{{ __('Other') }}</option>
                                        </select>
                                        <small class="form-text text-muted">{{ __('Choose All Religions unless this subject is only for students of a specific religion.') }}</small>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                        </div>
            </div>

            <div class="subject-edit-footer">
                <a href="{{ route('subjects.index') }}" class="ds-btn ds-btn--secondary">{{ __('Cancel') }}</a>
                <button type="submit" class="ds-btn ds-btn--primary" id="save_subject_btn">
                    <i class="fas fa-check" aria-hidden="true"></i>{{ $isCreate ? __('Create Subject') : __('Save changes') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('styles')
@include('components.form-styles')
<style>
    /* Compact form page: see docs/design/compact-admin-ui.md. Colours come from tokens, so dark mode needs no overrides. */
    .subject-edit-page { flex: 0 0 100%; width: 100%; max-width: none; margin: 0; }
    .subject-edit-card { overflow: visible; }
    .subject-edit-card > form > .card-body { padding: 0 !important; }
    .subject-edit-card > form > .card-body > .alert { margin: var(--sp-3) var(--sp-4) 0; }

    .subject-edit-page label { margin: 0 0 var(--sp-1); color: var(--c-text-muted); font-size: var(--fs-xs); font-weight: var(--fw-semibold); }
    .subject-edit-page .form-group { margin: 0; min-width: 0; }
    .subject-edit-page .form-control,
    .subject-edit-page select.form-control {
        width: 100%; min-height: 36px; height: 36px; padding: 0 var(--sp-3);
        border: 1px solid var(--c-border); border-radius: var(--r-sm);
        background: var(--c-surface); color: var(--c-text); font-size: var(--fs-md); box-shadow: none;
    }
    .subject-edit-page .form-control:focus { border-color: var(--c-primary); box-shadow: 0 0 0 3px var(--c-primary-soft); }
    .subject-edit-page .form-control[readonly], .subject-edit-page .form-control:disabled { background: var(--c-surface-muted); color: var(--c-text); opacity: 1; }
    .subject-edit-page .form-check-input { position: static; width: 16px; height: 16px; min-height: 16px; margin: 3px 0 0; padding: 0; flex: 0 0 auto; }
    .subject-edit-page .text-muted { color: var(--c-text-muted) !important; }
    .field-hint { color: var(--c-text-muted); font-weight: var(--fw-medium); opacity: .8; }

    /* Sections: one divided card instead of nested boxes */
    .subject-section { padding: var(--sp-4); border-bottom: 1px solid var(--c-border); }
    .subject-section--nested { background: var(--c-surface-muted); }
    .subject-section hr { display: none; }
    .subject-section-heading { display: flex; align-items: baseline; justify-content: space-between; flex-wrap: wrap; gap: var(--sp-1) var(--sp-3); margin: 0 0 var(--sp-3); }
    .subject-section-heading > div { display: flex; align-items: baseline; flex-wrap: wrap; gap: var(--sp-1) var(--sp-3); }
    .subject-edit-card > form { counter-reset: subject-step; }
    .subject-section:not(.subject-section--nested) .subject-section-title { counter-increment: subject-step; }
    .subject-section-title { display: inline-flex; align-items: center; gap: var(--sp-2); margin: 0; font-size: var(--fs-lg, 1.05rem); font-weight: var(--fw-semibold); color: var(--c-text); }
    .subject-section:not(.subject-section--nested) .subject-section-title::before {
        content: counter(subject-step); display: inline-flex; align-items: center; justify-content: center; flex: 0 0 24px; width: 24px; height: 24px;
        border-radius: 50%; background: var(--c-primary); color: var(--c-on-primary); font-size: var(--fs-sm); font-weight: var(--fw-semibold);
    }
    .subject-section { position: relative; }
    .subject-section--basic { border-top: 3px solid var(--c-primary); border-radius: var(--r-lg) var(--r-lg) 0 0; }
    .subject-name-field .form-control { height: 44px; min-height: 44px; font-size: 1.05rem; font-weight: var(--fw-semibold); }
    .subject-grid--result { align-items: end; }
    .subject-edit-page #total_marks.marks-total, .subject-edit-page #calculated_pass_mark.marks-total { height: 44px; font-size: 1.25rem; }
    .subject-switch-wrap { margin: 0 0 var(--sp-4); padding: 0; border: 0; min-width: 0; }
    .subject-switch-wrap legend { width: auto; margin: 0 0 var(--sp-2); padding: 0; }
    .subject-switch { display: grid; grid-template-columns: 1fr 1fr; gap: var(--sp-3); }
    .subject-switch input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .subject-switch__option {
        display: flex; align-items: flex-start; gap: var(--sp-3); margin: 0; padding: var(--sp-3);
        border: 1px solid var(--c-border); border-radius: var(--r-md); background: var(--c-surface);
        color: var(--c-text); cursor: pointer; font-size: var(--fs-md); font-weight: var(--fw-regular, 400);
        transition: border-color .12s ease, background-color .12s ease;
    }
    .subject-switch__option:hover { border-color: var(--c-primary); }
    .subject-switch__option strong { display: block; font-size: var(--fs-md); font-weight: var(--fw-semibold); }
    .subject-switch__option small { display: block; margin-top: 2px; color: var(--c-text-muted); font-size: var(--fs-sm); line-height: 1.4; }
    .subject-switch__icon { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 32px; height: 32px; border-radius: var(--r-sm); background: var(--c-surface-muted); color: var(--c-text-muted); }
    .subject-switch input:checked + .subject-switch__option { border-color: var(--c-primary); background: var(--c-primary-soft); box-shadow: inset 0 0 0 1px var(--c-primary); }
    .subject-switch input:checked + .subject-switch__option .subject-switch__icon { background: var(--c-primary); color: var(--c-on-primary); }
    .subject-switch input:focus-visible + .subject-switch__option { outline: 2px solid var(--c-focus); outline-offset: 2px; }
    @media (max-width: 575.98px) { .subject-switch { grid-template-columns: 1fr; } }
    .subject-error-link { color: inherit; text-decoration: underline; }
    .subject-edit-footer .ds-btn--primary { min-height: 40px; padding: 0 var(--sp-5, 24px); font-weight: var(--fw-semibold); }
    .subject-section-help { margin: 0; color: var(--c-text-muted); font-size: var(--fs-sm); }
    .subject-hint { margin: var(--sp-3) 0 0; color: var(--c-text-muted); font-size: var(--fs-sm); line-height: 1.5; }
    .subject-count-badge { display: inline-flex; align-items: center; padding: 2px var(--sp-3); border-radius: 999px; background: var(--c-primary-soft); color: var(--c-primary); font-size: var(--fs-xs); font-weight: var(--fw-semibold); white-space: nowrap; }

    /* Field grids */
    .subject-grid { display: grid; gap: var(--sp-3); grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); align-items: start; }
    .subject-grid + .subject-grid { margin-top: var(--sp-3); }
    .subject-grid__wide { grid-column: span 2; }
    .subject-grid--marks { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); align-items: end; }
    /* Five marks, pass %, pass mark and total: eight fields on one line on wide screens, wrapping on narrow ones */
    @media (min-width: 1200px) {
        .subject-grid--one-line { grid-template-columns: repeat(8, minmax(0, 1fr)); }
    }
    .subject-grid--marks .form-control { height: 44px; min-height: 44px; }
    .marks-total { font-weight: var(--fw-semibold); font-variant-numeric: tabular-nums; text-align: right; }
    .subject-edit-page #total_marks.marks-total, .subject-edit-page #calculated_pass_mark.marks-total { background: var(--c-primary-soft); border-color: transparent; color: var(--c-primary); }

    /* Option toggles */
    .subject-option-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: var(--sp-3); margin-top: var(--sp-3); }
    .subject-option-card { padding: var(--sp-3); border: 1px solid var(--c-border); border-radius: var(--r-sm); background: var(--c-surface); }
    .subject-option-card:has(input[type="checkbox"]:checked) { border-color: var(--c-primary); background: var(--c-primary-soft); }
    .subject-option-card .form-check { display: grid; grid-template-columns: 16px 1fr; column-gap: var(--sp-2); margin: 0; padding: 0; }
    .subject-option-card .form-check > input[type="hidden"] { display: none; }
    .subject-option-card .form-check-label { margin: 0; color: var(--c-text); font-size: var(--fs-md); font-weight: var(--fw-semibold); cursor: pointer; }
    .subject-option-card small { grid-column: 2; margin-top: 2px; font-size: var(--fs-sm); line-height: 1.4; }

    .subject-warning { border-left: 4px solid var(--c-warning) !important; background: var(--c-warning-soft); color: var(--c-text); }

    /* Class and group pickers */
    .subject-selection-actions { display: inline-flex; align-items: center; gap: var(--sp-2); font-size: var(--fs-sm); color: var(--c-text-muted); }
    .subject-selection-actions .btn-link { min-height: 0; color: var(--c-primary); font-weight: var(--fw-semibold); text-decoration: none; }
    .subject-selection-actions .btn-link:hover { text-decoration: underline; }
    .subject-field-label { color: var(--c-text-muted); font-size: var(--fs-xs); font-weight: var(--fw-semibold); }
    .subject-class-grid, .subject-group-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: var(--sp-2); padding: 0; }
    .subject-class-item, .subject-group-item {
        position: relative; display: flex; align-items: center; gap: var(--sp-2); min-height: 38px; margin: 0; padding: var(--sp-2) var(--sp-3);
        border: 1px solid var(--c-border); border-radius: var(--r-sm); background: var(--c-surface); cursor: pointer;
        transition: border-color .12s ease, background-color .12s ease;
    }
    .subject-class-item:hover, .subject-group-item:hover { border-color: var(--c-primary); }
    .subject-class-item:has(input:checked), .subject-group-item:has(input:checked) { border-color: var(--c-primary); background: var(--c-primary-soft); }
    .subject-group-item input { position: absolute; opacity: 0; pointer-events: none; }
    .subject-class-item__icon, .subject-group-item__icon {
        display: inline-flex; align-items: center; justify-content: center; flex: 0 0 18px; width: 18px; height: 18px;
        border: 1.5px solid var(--c-slate-300); border-radius: 4px; background: var(--c-surface); color: var(--c-on-primary); font-size: .6rem;
    }
    .subject-class-item input:checked + .subject-class-item__icon,
    .subject-group-item input:checked + .subject-group-item__icon { border-color: var(--c-primary); background: var(--c-primary); }
    .subject-class-item input:not(:checked) + .subject-class-item__icon i,
    .subject-group-item input:not(:checked) + .subject-group-item__icon i { visibility: hidden; }
    .subject-class-item input:focus-visible + .subject-class-item__icon,
    .subject-group-item input:focus-visible + .subject-group-item__icon { outline: 2px solid var(--c-focus); outline-offset: 2px; }
    .subject-class-item__label, .subject-group-item__label { color: var(--c-text); font-size: var(--fs-md); font-weight: var(--fw-medium); }

    /* Paper and class-config rows (also built by the page script) */
    .paper-item, .class-config-item {
        margin: 0 0 var(--sp-2) !important; padding: var(--sp-3) !important;
        border: 1px solid var(--c-border) !important; border-left: 3px solid var(--c-primary) !important;
        border-radius: var(--r-sm) !important; background: var(--c-surface); box-shadow: none !important;
    }
    /* The rows are Bootstrap grids with fixed column widths; a fluid grid keeps every field the same width and fits one line on wide screens */
    .paper-item > .row, .class-config-item > .row {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: var(--sp-3); margin: 0; align-items: end;
    }
    .paper-item > .row > [class*="col-"], .class-config-item > .row > [class*="col-"] { width: auto; max-width: none; flex: none; padding: 0; }
    .paper-item > .row > .col-md-4:first-child { grid-column: span 2; }
    .paper-item label[for], .paper-item .form-group > label:empty { margin: 0; }
    .remove-paper-btn, .remove-class-config-btn {
        display: inline-flex; align-items: center; gap: var(--sp-2); min-height: 36px; padding: 0 var(--sp-3) !important;
        border: 1px solid var(--c-danger) !important; border-radius: var(--r-sm); background: transparent !important; color: var(--c-danger) !important;
        font-size: var(--fs-sm); font-weight: var(--fw-semibold); box-shadow: none !important; background-image: none !important;
    }
    .remove-paper-btn:hover, .remove-class-config-btn:hover { background: var(--c-danger-soft) !important; }
    #add_paper_btn, #add_class_config_btn {
        display: inline-flex; align-items: center; gap: var(--sp-2); min-height: 36px; padding: 0 var(--sp-3);
        border: 1px solid var(--c-primary); border-radius: var(--r-sm); background: transparent !important; background-image: none !important;
        color: var(--c-primary) !important; font-size: var(--fs-sm); font-weight: var(--fw-semibold); box-shadow: none !important;
    }
    #add_paper_btn:hover, #add_class_config_btn:hover { background: var(--c-primary-soft) !important; }
    .subject-config-table-wrap { overflow-x: auto; border: 1px solid var(--c-border); border-radius: var(--r-sm); background: var(--c-surface); }
    .subject-config-table { min-width: 920px; margin: 0; border-collapse: separate; border-spacing: 0; color: var(--c-text); }
    .subject-config-table thead th { padding: var(--sp-2) var(--sp-3); border: 0; border-bottom: 1px solid var(--c-border); background: var(--c-surface-muted); color: var(--c-text-muted); font-size: var(--fs-xs); font-weight: var(--fw-semibold); letter-spacing: .04em; text-transform: uppercase; white-space: nowrap; }
    .subject-config-table tbody td { padding: 7px var(--sp-3); border: 0; border-bottom: 1px solid var(--c-border); font-size: var(--fs-md); vertical-align: middle; white-space: nowrap; }
    .subject-config-table tbody tr:last-child td { border-bottom: 0; }
    .subject-config-table tbody tr:hover { background: var(--c-surface-muted); }
    .subject-config-table th:not(:first-child):not(:last-child), .subject-config-table td:not(:first-child):not(:last-child) { text-align: right; }
    .config-class-name { display: inline-flex; align-items: center; gap: var(--sp-2); color: var(--c-text); font-weight: var(--fw-semibold); }
    .config-class-dot { width: 8px; height: 8px; flex: 0 0 8px; border-radius: 50%; background: var(--c-primary); }
    .config-total-value { display: inline-block; min-width: 4rem; padding: 2px var(--sp-2); border-radius: var(--r-sm); background: var(--c-primary-soft); color: var(--c-primary); text-align: right; }
    .config-pass-value { color: var(--c-text); font-weight: var(--fw-semibold); }
    .config-remove-btn { width: 32px; min-width: 32px !important; height: 32px; min-height: 32px !important; padding: 0 !important; box-shadow: none !important; }

    /* Sticky action bar */
    /* The layout's overflow-x: hidden on body and .content-wrapper makes them scroll boxes, so sticky never stuck. clip hides the same overflow without that. */
    body:has(.subject-edit-footer), body:has(.subject-edit-footer) .content-wrapper { overflow-x: clip !important; }
    /* Stays at the bottom of the screen on every screen size. bottom: -1px lets the script see when it is floating. */
    .subject-edit-footer {
        position: sticky; bottom: -1px; z-index: 20; display: flex; justify-content: flex-end; gap: var(--sp-2);
        padding: var(--sp-2) var(--sp-4); border-top: 1px solid var(--c-border); border-radius: 0 0 var(--r-lg) var(--r-lg);
        background: var(--c-surface); box-shadow: 0 -2px 6px rgba(15, 23, 42, .04);
        transition: box-shadow .15s ease;
    }
    .subject-edit-footer.is-floating { border-radius: 0; box-shadow: 0 -8px 24px rgba(15, 23, 42, .14); }

    .subject-choice-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: var(--sp-2); }
    .subject-choice-card { position: relative; display: flex; align-items: flex-start; gap: var(--sp-2); margin: 0; padding: var(--sp-3); border: 1px solid var(--c-border); border-radius: var(--r-sm); background: var(--c-surface); color: var(--c-text); cursor: pointer; transition: border-color .12s ease, background-color .12s ease; }
    .subject-choice-card:hover { border-color: var(--c-primary); }
    .subject-choice-card:has(input:checked) { border-color: var(--c-primary); background: var(--c-primary-soft); }
    .subject-choice-card input { position: absolute; opacity: 0; pointer-events: none; }
    .subject-choice-card__icon { display: inline-flex; align-items: center; justify-content: center; flex: 0 0 18px; width: 18px; height: 18px; margin-top: 1px; border: 1.5px solid var(--c-slate-300); border-radius: 4px; background: var(--c-surface); color: var(--c-on-primary); font-size: .6rem; }
    .subject-choice-card input:checked + .subject-choice-card__icon { border-color: var(--c-primary); background: var(--c-primary); }
    .subject-choice-card input:not(:checked) + .subject-choice-card__icon i { visibility: hidden; }
    .subject-choice-card input:focus-visible + .subject-choice-card__icon { outline: 2px solid var(--c-focus); outline-offset: 2px; }
    .subject-choice-new { display: flex; flex-wrap: wrap; align-items: center; gap: var(--sp-2); margin-top: var(--sp-2); }
    .subject-choice-new .form-control { flex: 1 1 260px; max-width: 420px; }
    .subject-choice-new .ds-btn[aria-pressed="true"] { border-color: var(--c-primary); background: var(--c-primary-soft); color: var(--c-primary) !important; }
    .subject-choice-card__body { display: flex; flex-direction: column; gap: var(--sp-1); min-width: 0; }
    .subject-choice-card__body > strong { color: var(--c-text); font-size: var(--fs-md); font-weight: var(--fw-semibold); overflow-wrap: anywhere; }
    .subject-choice-members { display: flex; flex-wrap: wrap; gap: var(--sp-1) var(--sp-2); }
    .subject-choice-tag { padding: 2px var(--sp-3); border-radius: 999px; background: var(--c-primary-soft); color: var(--c-primary); font-size: var(--fs-xs); font-weight: var(--fw-semibold); }
    .subject-choice-tag--this { background: var(--c-surface-muted); border: 1px dashed var(--c-border); color: var(--c-text-muted); }

    /* Hints that never change what is saved */
    .subject-inert-tag { display: inline-block; margin-left: var(--sp-1); padding: 1px var(--sp-2); border: 1px solid var(--c-border); border-radius: 999px; background: var(--c-surface-muted); color: var(--c-text-muted); font-size: var(--fs-xs); font-weight: var(--fw-medium); letter-spacing: 0; text-transform: none; vertical-align: 1px; }
    .subject-inert-note, .subject-split-note { margin: 0 0 var(--sp-3); padding: var(--sp-2) var(--sp-3); border-radius: var(--r-sm); background: var(--c-info-soft); color: var(--c-text); font-size: var(--fs-sm); }
    .subject-section--inert > :not(.subject-section-heading):not(.subject-inert-note) { opacity: .45; filter: grayscale(.6); user-select: none; }
    .subject-pass-line { margin: var(--sp-3) 0 0; padding: var(--sp-2) var(--sp-3); border-radius: var(--r-sm); background: var(--c-primary-soft); color: var(--c-text); font-size: var(--fs-sm); }
    .subject-pass-line:empty { display: none; }
    .subject-pass-line strong { color: var(--c-primary); font-variant-numeric: tabular-nums; }
    .subject-pass-line__parts { display: flex; flex-wrap: wrap; gap: var(--sp-1) var(--sp-4); margin-top: 2px; color: var(--c-text-muted); }

    @media (max-width: 767.98px) {
        .subject-section { padding: var(--sp-3); }
        .subject-grid__wide { grid-column: auto; }
        .subject-class-grid, .subject-group-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .subject-selection-actions { width: 100%; justify-content: flex-end; }
        .subject-edit-footer .ds-btn { flex: 1 1 0; }
    }

    /* Phones: 44px touch targets, 16px text so iOS does not zoom on focus, and no layout that depends on a 16px checkbox */
    @media (max-width: 767.98px) {
        .subject-edit-page .form-control, .subject-edit-page select.form-control { height: var(--tap-min, 44px); min-height: var(--tap-min, 44px); font-size: 16px; }
        .subject-edit-page .subject-name-field .form-control { height: 48px; min-height: 48px; }
        .subject-edit-page .form-check-input { width: 24px; height: 24px; min-width: 24px; min-height: 24px; margin: 0; }
        .subject-option-card .form-check { grid-template-columns: 24px 1fr; column-gap: var(--sp-3); align-items: start; }
        .subject-option-card .form-check-label { line-height: 24px; }
        .subject-option-card small { grid-column: 2; }
        .subject-grid--marks { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .subject-class-item, .subject-group-item { min-height: var(--tap-min, 44px); }
        .subject-selection-actions .btn-link { min-height: var(--tap-min, 44px); padding: 0 var(--sp-3) !important; }
        .subject-choice-grid { grid-template-columns: 1fr; }
        .subject-choice-new .ds-btn { min-height: var(--tap-min, 44px); }
        .subject-choice-new .form-control { flex: 1 1 100%; max-width: none; }
        .paper-item > .row, .class-config-item > .row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .paper-item > .row > .col-md-4:first-child, .class-config-item > .row > .col-md-3:first-child { grid-column: 1 / -1; }
        .remove-paper-btn, .remove-class-config-btn, #add_paper_btn, #add_class_config_btn { min-height: var(--tap-min, 44px); width: 100%; justify-content: center; }
        .subject-edit-footer { padding-bottom: max(var(--sp-2), env(safe-area-inset-bottom)); }
        .subject-edit-footer .ds-btn { min-height: var(--tap-min, 44px); }
        .subject-switch__option { padding: var(--sp-3) var(--sp-3); min-height: var(--tap-min, 44px); }
    }
</style>
@endsection

@section('scripts')
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
<script>
    $(function () {
        const $classInputs = $('input[type="checkbox"][name="school_class_ids[]"]');
        const $allGroupsInput = $('input[name="all_groups"]');
        const $groupInputs = $('input[name="group_ids[]"]');
        const $papersSection = $('#papers_section');
        const $papersContainer = $('#papers_container');
        const $saveButton = $('#save_subject_btn');
        const translations = {
            classesSelected: @json(__(':count of :total classes selected')),
            paper: @json(__('paper')),
            papers: @json(__('papers')),
            totalPreview: @json(__('Total marks preview: :total')),
            saving: @json(__('Saving...')),
            thisSubject: @json(__('This subject')),
            passLine: @json(__('Pass at :pct% = :pass out of :total.')),
            passLineEmpty: @json(__('Enter the marks above to see the pass mark.')),
            passIndividual: @json(__('Individual Pass: the student must also reach each part’s pass mark.')),
            splitNote: @json(__('The papers have different mark splits (:splits). Each paper is passed or failed on its own rules. If this is intended, nothing needs to change.')),
            removePaperConfirm: @json(__('Remove this existing paper? Any saved marks for it should be reviewed first.')),
        };

        const $saveBar = $('.subject-edit-footer');
        function syncSaveBar() {
            const bar = $saveBar.get(0);
            if (bar) {
                $saveBar.toggleClass('is-floating', bar.getBoundingClientRect().bottom >= window.innerHeight);
            }
        }
        $(window).on('scroll resize', syncSaveBar);
        $(document).on('input change click', syncSaveBar);
        syncSaveBar();

        function syncHeaderSummary() {
            setTimeout(function () {
                $('#hdr_total').text(Math.round(parseFloat(String($('#total_marks').val()).replace(/,/g, '')) || 0));
                $('#hdr_pass').text(Math.round(parseFloat(String($('#calculated_pass_mark').val()).replace(/,/g, '')) || 0));
                $('#hdr_classes').text($classInputs.filter(':checked').length);
            }, 0);
        }
        $(document).on('input change click', '.marks-input, #pass_mark_percentage, #has_multiple_papers, #papers_container input, #select_all_classes, #clear_all_classes, input[name="school_class_ids[]"]', syncHeaderSummary);
        syncHeaderSummary();

        function syncChoiceGroup() {
            const choose = $('#is_optional_yes').is(':checked');
            $('#choice_group_row').toggle(choose);
            $('#exclusive_group_key').prop('disabled', ! choose);
        }
        $('input[name="is_optional"]').on('change', syncChoiceGroup);
        syncChoiceGroup();

        // Choice group cards: tick one to use that group, tick it again to clear. They only fill the text input, which is what gets saved.
        const $choiceCards = $('#choice_group_cards .choice-card-input');
        const $choiceInput = $('#exclusive_group_key');

        function markThisSubject() {
            $('#choice_group_cards .subject-choice-tag--this').remove();
            const $checked = $choiceCards.filter(':checked');
            if (! $checked.length) {
                return;
            }
            $('<span class="subject-choice-tag subject-choice-tag--this">')
                .text('+ ' + ($('#name').val() || translations.thisSubject))
                .appendTo($checked.closest('.subject-choice-card').find('.subject-choice-members'));
        }

        const $newGroupBtn = $('#choice_group_new_btn');

        function showNewGroup(show) {
            $newGroupBtn.attr('aria-pressed', show ? 'true' : 'false');
            $choiceInput.toggle(show);
        }

        function initChoiceCards() {
            const current = $.trim($choiceInput.val());
            if (current !== '') {
                const $match = $choiceCards.filter(function () { return this.value === current; });
                if ($match.length) {
                    $match.prop('checked', true);
                } else {
                    showNewGroup(true);
                }
            }
            markThisSubject();
        }

        $choiceCards.on('change', function () {
            const $card = $(this);
            showNewGroup(false);
            if ($card.is(':checked')) {
                $choiceCards.not($card).prop('checked', false);
                $choiceInput.val($card.val());
            } else {
                $choiceInput.val('');
            }
            markThisSubject();
        });

        $newGroupBtn.on('click', function () {
            if ($newGroupBtn.attr('aria-pressed') === 'true') {
                showNewGroup(false);
                $choiceInput.val('');
                return;
            }
            $choiceCards.prop('checked', false);
            $choiceInput.val('');
            showNewGroup(true);
            $choiceInput.trigger('focus');
            markThisSubject();
        });
        $('#name').on('input', markThisSubject);
        initChoiceCards();

        function updateClassCount() {
            const count = $classInputs.filter(':checked').length;
            const total = $classInputs.length;
            $('#selected_class_count').text(translations.classesSelected.replace(':count', count).replace(':total', total));
        }

        $classInputs.on('change', updateClassCount);
        updateClassCount();

        $allGroupsInput.on('change', function () {
            if ($(this).is(':checked')) {
                $groupInputs.prop('checked', false);
            }
        });

        $groupInputs.on('change', function () {
            if ($(this).is(':checked')) {
                $allGroupsInput.prop('checked', false);
            }
        });

        $('#select_all_classes').on('click', function () {
            $classInputs.prop('checked', true).trigger('change');
        });

        $('#clear_all_classes').on('click', function () {
            $classInputs.prop('checked', false).trigger('change');
        });

        const $hasMultiplePapers = $('#has_multiple_papers');

        function updatePaperCount() {
            const count = $papersContainer.children('.paper-item').length;
            $('#paper_count').text(count + ' ' + (count === 1 ? translations.paper : translations.papers));
        }

        function syncPaperSection() {
            const isVisible = $hasMultiplePapers.is(':checked');
            $papersSection.toggle(isVisible).attr('aria-hidden', isVisible ? 'false' : 'true');
            // Only hidden, never disabled, so its saved value does not change
            $('#combine_papers_card').toggle(isVisible);
            // Greyed out and skipped by the keyboard, but never disabled, so the saved values stay the same
            $('#marks_section, #class_marks_section').each(function () {
                $(this).toggleClass('subject-section--inert', isVisible);
                $(this).children('.subject-inert-note').prop('hidden', ! isVisible);
                $(this).children(':not(.subject-section-heading):not(.subject-inert-note)').prop('inert', isVisible);
            });
            updatePaperCount();
            if (typeof syncPaperSplitNote === 'function') { syncPaperSplitNote(); }
        }

        $hasMultiplePapers.on('change', syncPaperSection);
        syncPaperSection();

        let nextPaperIndex = $papersContainer.children('.paper-item').length;
        $('#add_paper_btn').on('click', function () {
            const index = nextPaperIndex++;
            $papersContainer.append(`
                <div class="paper-item card card-body mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <strong class="paper-title">Paper ${index + 1}</strong>
                        <button type="button" class="btn btn-danger btn-sm remove-paper-btn">
                            <i class="fas fa-trash mr-1"></i>Remove
                        </button>
                    </div>
                    <div class="row">
                        <div class="col-md-4"><div class="form-group">
                            <label for="paper_${index}_name">Paper name <span class="text-danger">*</span></label>
                            <input type="text" id="paper_${index}_name" name="papers[${index}][name]" class="form-control" required placeholder="e.g., Bangla 1st Paper">
                        </div></div>
                        <div class="col-md-4"><div class="form-group">
                            <label for="paper_${index}_code">Paper code</label>
                            <input type="text" id="paper_${index}_code" name="papers[${index}][code]" class="form-control" placeholder="Optional">
                        </div></div>
                        <div class="col-md-4"><div class="form-group">
                            <label for="paper_${index}_pass_percentage">Pass mark percentage</label>
                            <input type="hidden" name="papers[${index}][pass_mark]" value="0">
                            <input type="number" id="paper_${index}_pass_percentage" name="papers[${index}][pass_mark_percentage]" class="form-control" min="0" max="100" step="0.01" value="33">
                        </div></div>
                        <div class="col-md-3"><div class="form-group">
                            <label for="paper_${index}_creative">Creative marks</label>
                            <input type="number" id="paper_${index}_creative" name="papers[${index}][creative_marks]" class="form-control paper-marks" min="0" step="0.01" value="0">
                        </div></div>
                        <div class="col-md-3"><div class="form-group">
                            <label for="paper_${index}_mcq">MCQ marks</label>
                            <input type="number" id="paper_${index}_mcq" name="papers[${index}][mcq_marks]" class="form-control paper-marks" min="0" step="0.01" value="0">
                        </div></div>
                        <div class="col-md-3"><div class="form-group">
                            <label for="paper_${index}_practical">Practical marks</label>
                            <input type="number" id="paper_${index}_practical" name="papers[${index}][practical_marks]" class="form-control paper-marks" min="0" step="0.01" value="0">
                        </div></div>
                        <div class="col-md-3"><div class="form-group">
                            <label for="paper_${index}_viva">Viva marks</label>
                            <input type="number" id="paper_${index}_viva" name="papers[${index}][viva_marks]" class="form-control paper-marks" min="0" step="0.01" value="0">
                        </div></div>
                        <div class="col-md-3"><div class="form-group">
                            <label for="paper_${index}_tutorial">Tutorial marks</label>
                            <input type="number" id="paper_${index}_tutorial" name="papers[${index}][tutorial_marks]" class="form-control paper-marks" min="0" step="0.01" value="0">
                        </div></div>
                    </div>
                </div>
            `);
            updatePaperCount();
        });

        $(document).on('click', '.remove-paper-btn', function () {
            const $paper = $(this).closest('.paper-item');
            const existingPaperId = $paper.find('input[name$="[id]"]').val();
            if (existingPaperId && !window.confirm(translations.removePaperConfirm)) {
                return;
            }
            $paper.remove();
            updatePaperCount();
        });

        function updateTotalMarks() {
            let total = 0;
            $('.marks-input').each(function () {
                total += parseFloat($(this).val()) || 0;
            });
            $('#total_marks').val(total.toFixed(2));
            const percentage = parseFloat($('#pass_mark_percentage').val()) || 0;
            $('#calculated_pass_mark').val((total * percentage / 100).toFixed(2));
            renderPassLine(total, percentage);
        }

        function fmtNum(n) {
            return String(Math.round(n * 100) / 100);
        }

        function renderPassLine(total, percentage) {
            const $line = $('#pass_line');
            if (total <= 0) {
                $line.text(translations.passLineEmpty);
                return;
            }
            let html = $('<div>').text(translations.passLine
                .replace(':pct', fmtNum(percentage)).replace(':pass', '@@P').replace(':total', '@@T')).html()
                .replace('@@P', '<strong>' + fmtNum(total * percentage / 100) + '</strong>')
                .replace('@@T', '<strong>' + fmtNum(total) + '</strong>');
            if ($('#component_pass_mode').val() === 'individual') {
                html += ' <span class="text-muted">' + $('<div>').text(translations.passIndividual).html() + '</span>';
                const parts = [['CQ', '#creative_marks'], ['MCQ', '#mcq_marks'], ['Practical', '#practical_marks'], ['Viva', '#viva_marks']]
                    .map(function (c) { return [c[0], parseFloat($(c[1]).val()) || 0]; })
                    .filter(function (c) { return c[1] > 0; })
                    .map(function (c) { return '<span>' + c[0] + ' ' + fmtNum(c[1] * percentage / 100) + ' / ' + fmtNum(c[1]) + '</span>'; });
                if (parts.length) {
                    html += '<div class="subject-pass-line__parts">' + parts.join('') + '</div>';
                }
            }
            $line.html(html);
        }

        $('#component_pass_mode').on('change', updateTotalMarks);

        function syncPaperSplitNote() {
            const rows = $papersContainer.children('.paper-item').map(function () {
                return [[parseFloat($(this).find('input[name$="[creative_marks]"]').val()) || 0, parseFloat($(this).find('input[name$="[mcq_marks]"]').val()) || 0]];
            }).get();
            const differs = rows.length > 1 && rows.some(function (r) { return r[0] !== rows[0][0] || r[1] !== rows[0][1]; });
            const text = rows.map(function (r, i) { return (i + 1) + ': CQ ' + fmtNum(r[0]) + ' / MCQ ' + fmtNum(r[1]); }).join('; ');
            $('#paper_split_note').prop('hidden', ! (differs && $hasMultiplePapers.is(':checked')))
                .text(translations.splitNote.replace(':splits', text));
        }
        $(document).on('input', '#papers_container input', syncPaperSplitNote);
        $(document).on('click', '#add_paper_btn, .remove-paper-btn', function () { setTimeout(syncPaperSplitNote, 0); });
        syncPaperSplitNote();

        $(document).on('input', '.marks-input, #pass_mark_percentage', updateTotalMarks);
        updateTotalMarks();

        if ($('.is-invalid').length > 0) {
            $('html, body').animate({
                scrollTop: $('.is-invalid').first().offset().top - 50
            }, 300);
        }

        // Class config management (ported from gcsc_old)
        const $classConfigsContainer = $('#class_configs_container');
        let nextClassConfigIndex = {{ $subject->classConfigs->count() }};
        $('#add_class_config_btn').on('click', function() {
            const index = nextClassConfigIndex++;
            const configHtml = `
                <div class="class-config-item card card-body mb-2">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Class *</label>
                                <select name="class_configs[${index}][class_id]" class="form-control" required>
                                    <option value="">Select Class</option>
                                    @foreach($classes as $id => $name)
                                        <option value="{{ $id }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Creative Marks</label>
                                <input type="number" name="class_configs[${index}][creative_marks]" class="form-control"
                                    value="0" min="0" step="0.01" placeholder="Default: {{ $subject->creative_marks ?? 0 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>MCQ Marks</label>
                                <input type="number" name="class_configs[${index}][mcq_marks]" class="form-control"
                                    value="0" min="0" step="0.01" placeholder="Default: {{ $subject->mcq_marks ?? 0 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Practical Marks</label>
                                <input type="number" name="class_configs[${index}][practical_marks]" class="form-control"
                                    value="0" min="0" step="0.01" placeholder="Default: {{ $subject->practical_marks ?? 0 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Viva Marks</label>
                                <input type="number" name="class_configs[${index}][viva_marks]" class="form-control"
                                    value="0" min="0" step="0.01" placeholder="Default: {{ $subject->viva_marks ?? 0 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tutorial Marks</label>
                                <input type="number" name="class_configs[${index}][tutorial_marks]" class="form-control"
                                    value="0" min="0" step="0.01" placeholder="Default: {{ $subject->tutorial_marks ?? 0 }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ __('Component Pass Mode') }}</label>
                                <select name="class_configs[${index}][component_pass_mode]" class="form-control">
                                    <option value="combined">{{ __('Combined Pass') }}</option>
                                    <option value="individual">{{ __('Individual Pass') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Pass Mark Percentage</label>
                                <input type="number" name="class_configs[${index}][pass_mark_percentage]" class="form-control"
                                    value="33" min="0" max="100" step="0.01" placeholder="Default: 33">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="button" class="btn btn-danger btn-sm remove-class-config-btn">
                                    <i class="fas fa-trash"></i> Remove
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            $classConfigsContainer.append(configHtml);
        });

        $(document).on('click', '.remove-class-config-btn', function() {
            $(this).closest('.class-config-item').remove();
        });

        $(document).on('click', '.class-config-edit-btn', function () {
            const $button = $(this);
            const $row = $button.closest('tr');
            const isEditing = $button.attr('aria-pressed') === 'true';

            $row.find('.config-editable-field').prop('readonly', isEditing);
            $button.attr('aria-pressed', isEditing ? 'false' : 'true')
                .toggleClass('btn-primary', !isEditing)
                .toggleClass('btn-outline-primary', isEditing)
                .attr('title', isEditing ? 'Edit class configuration' : 'Editing enabled');
        });

        $(document).on('click', '.class-config-delete-btn', function () {
            const button = this;
            const url = button.dataset.deleteUrl;
            const token = document.querySelector('#modernForm input[name="_token"]')?.value;

            const removeConfiguration = function () {
                button.disabled = true;
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: new URLSearchParams({ _token: token }),
                }).then(function (response) {
                    if (!response.ok) throw new Error('Configuration could not be removed.');
                    window.location.reload();
                }).catch(function () {
                    button.disabled = false;
                    if (window.Swal) {
                        Swal.fire({ icon: 'error', title: 'Could not remove configuration', text: 'Please try again.' });
                    }
                });
            };

            if (!window.Swal) {
                if (window.confirm('Remove this class-wise marks configuration?')) removeConfiguration();
                return;
            }

            Swal.fire({
                title: 'Remove class-wise marks?',
                text: 'This class will use the subject\'s general marks again. Saved exam marks will remain unchanged.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, remove it',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                focusCancel: true,
            }).then(function (result) {
                if (result.isConfirmed) removeConfiguration();
            });
        });

        $(document).on('click', '.duplicate-assignment-archive-btn', function () {
            const button = this;
            const url = button.dataset.archiveUrl;
            const token = document.querySelector('#modernForm input[name="_token"]')?.value;

            const archiveAssignment = function () {
                button.disabled = true;
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    body: new URLSearchParams({ _token: token }),
                }).then(function (response) {
                    if (!response.ok) throw new Error('Assignment could not be archived.');
                    window.location.reload();
                }).catch(function () {
                    button.disabled = false;
                    if (window.Swal) {
                        Swal.fire({ icon: 'error', title: 'Could not archive assignment', text: 'Please try again.' });
                    }
                });
            };

            if (!window.Swal) {
                if (window.confirm('Archive the All Groups assignment?')) archiveAssignment();
                return;
            }

            Swal.fire({
                title: 'Archive All Groups assignment?',
                text: 'The more specific group assignment will remain active. Historical exam marks will be preserved.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, archive it',
                cancelButtonText: 'Cancel',
                reverseButtons: true,
                focusCancel: true,
            }).then(function (result) {
                if (result.isConfirmed) archiveAssignment();
            });
        });

        let formChanged = false;
        $('#modernForm').on('input change', 'input, select, textarea', function () {
            formChanged = true;
        }).on('submit', function () {
            formChanged = false;
            $saveButton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>' + translations.saving);
        });

        window.addEventListener('beforeunload', function (event) {
            if (formChanged) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    });
</script>
@endsection
