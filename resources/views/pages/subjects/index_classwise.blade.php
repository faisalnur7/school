@extends('layouts.master')

@section('contents')
    @php
        $tabClassIds = array_keys($classes ?? []);
        foreach (array_keys($classwiseSubjects ?? []) as $classId) {
            if (!in_array($classId, $tabClassIds, true)) {
                $tabClassIds[] = $classId;
            }
        }

        $activeClassId = request('school_class_id') ?: ($tabClassIds[0] ?? null);
        $classSubjectCounts = [];
        foreach ($tabClassIds as $classId) {
            $classSubjectCounts[$classId] = isset($classwiseSubjects[$classId])
                ? collect($classwiseSubjects[$classId]['groups'])->sum(fn ($group) => $group['subjects']->count())
                : 0;
        }
    @endphp

    <div class="container-fluid py-3">
        <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
            <div>
                <div class="ds-crumb"><a href="{{ route('academics.hub') }}">{{ __('Academics') }}</a> / {{ __('Subjects') }}</div>
                <h1 class="ds-page-header__title">{{ __('Subjects') }}</h1>
            </div>
            <div class="ds-stat-chips">
                <span class="ds-stat-chip">{{ __('Classes') }} <strong>{{ number_format(count($tabClassIds)) }}</strong></span>
                <span class="ds-stat-chip">{{ __('Assignments') }} <strong>{{ number_format(array_sum($classSubjectCounts)) }}</strong></span>
                <a href="{{ route('subjects.print', request()->query()) }}" target="_blank" class="ds-btn ds-btn--secondary" title="Print subject list"><i class="fas fa-print" aria-hidden="true"></i>{{ __('Print') }}</a>
                <a href="{{ route('subjects.pdf', request()->query()) }}" target="_blank" class="ds-btn ds-btn--secondary" title="Download subject list PDF"><i class="fas fa-file-pdf" aria-hidden="true"></i>{{ __('PDF') }}</a>
                <a href="{{ route('subjects.index', array_merge(request()->query(), ['view' => 'list'])) }}" class="ds-btn ds-btn--secondary"><i class="fas fa-list" aria-hidden="true"></i>{{ __('List view') }}</a>
                @if(auth()->user()?->hasPermission('create_subjects'))
                    <a href="{{ route('subjects.create') }}" class="ds-btn ds-btn--primary"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add subject') }}</a>
                @endif
            </div>
        </header>

        @include('hr._alerts')

        <div class="ds-card classwise-subjects-card">
            @if(!empty($tabClassIds))
                <nav class="ds-tabs" id="classwiseSubjectsTabs" role="tablist" aria-label="{{ __('Class') }}">
                    @foreach ($tabClassIds as $classId)
                        @php
                            $classData = $classwiseSubjects[$classId] ?? null;
                            $className = $classes[$classId] ?? ($classData['class']->name_en ?? 'Unnamed Class');
                            $isActive = (string) $activeClassId === (string) $classId;
                        @endphp
                        <a class="ds-tab {{ $isActive ? 'active' : '' }}"
                           id="class-tab-{{ $classId }}"
                           data-toggle="tab"
                           href="#class-pane-{{ $classId }}"
                           role="tab"
                           aria-controls="class-pane-{{ $classId }}"
                           aria-selected="{{ $isActive ? 'true' : 'false' }}">
                            {{ $className }} <span class="ds-tab__count">{{ $classSubjectCounts[$classId] }}</span>
                        </a>
                    @endforeach
                </nav>
            @endif

            @include('pages.subjects.filter')

            @if(!empty($tabClassIds))
                <div class="tab-content classwise-panes" id="classwiseSubjectsTabContent">
                    @foreach ($tabClassIds as $classId)
                        @php
                            $classData = $classwiseSubjects[$classId] ?? null;
                            $isActive = (string) $activeClassId === (string) $classId;
                        @endphp
                        <div class="tab-pane fade {{ $isActive ? 'show active' : '' }}" id="class-pane-{{ $classId }}" role="tabpanel" aria-labelledby="class-tab-{{ $classId }}">
                            @if($classData && !empty($classData['groups']))
                                @foreach ($classData['groups'] as $groupData)
                                    <div class="subject-group">
                                        <div class="subject-group-header" data-group-id="{{ $groupData['group']?->id }}">
                                            <span class="subject-group-kicker">{{ __('Group') }}</span>
                                            <strong class="subject-group-name">{{ $groupData['group']->name_en ?? 'Common' }}</strong>
                                            <span class="subject-group-count">{{ count($groupData['subjects']) }} {{ count($groupData['subjects']) === 1 ? 'subject' : 'subjects' }}</span>
                                        </div>
                                        <div class="ds-table-wrap">
                                            <table class="ds-table ds-table--compact subject-group-table">
                                                <thead>
                                                    <tr>
                                                        <th class="col-order">#</th>
                                                        <th data-stack-title>Name</th>
                                                        <th>Type</th>
                                                        <th class="col-num">Full Marks</th>
                                                        <th class="col-num">Pass Mark</th>
                                                        <th class="col-num">Pass Mark %</th>
                                                        <th class="col-num">Papers</th>
                                                        <th>Tutorial Exam</th>
                                                        <th>Status</th>
                                                        <th class="ds-actions">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($groupData['subjects'] as $subject)
                                                        @php
                                                            $effectiveMarks = $subject->getEffectiveMarksForClass((int) $classId);
                                                            $fullMarks = (float) $effectiveMarks['total_marks'];
                                                            $passMarkPercentage = $fullMarks > 0
                                                                ? ((float) $effectiveMarks['pass_mark'] / $fullMarks) * 100
                                                                : 0;
                                                            $assignment = $subject->classAssignments->first(fn ($item) =>
                                                                (int) $item->school_class_id === (int) $classId
                                                                && (($groupData['group']?->id === null && $item->group_id === null)
                                                                    || (int) $item->group_id === (int) $groupData['group']?->id)
                                                            );
                                                        @endphp
                                                        <tr draggable="true" class="subject-order-row" data-assignment-id="{{ $assignment?->id }}">
                                                            <td class="col-order subject-order-handle" title="Drag to reorder"><i class="fas fa-grip-vertical" aria-hidden="true"></i><span>{{ $assignment?->sort_order ?? '-' }}</span></td>
                                                            <td style="min-width: 180px;">
                                                                <span class="subject-name" style="font-weight: var(--fw-semibold)">{{ $subject->name }}</span>
                                                                @if($subject->code)<span class="ds-sub"><span class="ds-code">{{ $subject->code }}</span></span>@endif
                                                            </td>
                                                            <td><span class="ds-tag {{ $subject->type === 'optional' ? 'ds-tag--warning' : '' }}">{{ ucfirst($subject->type) }}</span></td>
                                                            <td class="col-num">{{ number_format($fullMarks, 2) }}</td>
                                                            <td class="col-num">{{ number_format((float) $effectiveMarks['pass_mark'], 2) }}</td>
                                                            <td class="col-num">{{ number_format($passMarkPercentage, 2) }}%</td>
                                                            <td class="col-num {{ $subject->papers_count ? '' : 'ds-muted' }}">{{ $subject->papers_count ?: '—' }}</td>
                                                            <td>@include('pages.subjects._tutorial-exam-toggle', ['subject' => $subject])</td>
                                                            <td><span class="ds-tag {{ $subject->is_active ? 'ds-tag--success' : '' }}">{{ $subject->is_active ? 'Active' : 'Inactive' }}</span></td>
                                                            <td class="ds-actions">
                                                                <x-row-actions :label="__('Actions for :name', ['name' => $subject->name])">
                                                                    @if(auth()->user()?->hasPermission('view_subjects'))
                                                                        <x-row-actions.item :href="route('subjects.show', $subject->id)" icon="fa-eye">{{ __('View') }}</x-row-actions.item>
                                                                    @endif
                                                                    @if(auth()->user()?->hasPermission('edit_subjects'))
                                                                        <x-row-actions.item :href="route('subjects.edit', $subject->id)" icon="fa-pen">{{ __('Edit') }}</x-row-actions.item>
                                                                    @endif
                                                                </x-row-actions>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="ds-table__empty">{{ __('No subjects found for this class.') }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="ds-table__empty">{{ __('No subjects found.') }}</div>
            @endif
        </div>
    </div>
@endsection

@section('styles')
    <style>
        /* Bootstrap's tab plugin toggles .active; give it the same look as .is-active. */
        .classwise-subjects-card .ds-tab.active { color: var(--c-primary) !important; border-bottom-color: var(--c-primary); }
        .classwise-subjects-card .ds-tab.active .ds-tab__count { background: var(--c-primary-soft); color: var(--c-primary); }
        .subject-group + .subject-group { border-top: 1px solid var(--c-border); }
        .subject-group-header { display: flex; align-items: center; gap: var(--sp-2); padding: var(--sp-2) var(--sp-3); background: var(--c-surface-2, var(--c-bg)); border-bottom: 1px solid var(--c-border); font-size: 13px; }
        .subject-group-kicker { color: var(--c-text-muted); font-size: 11px; text-transform: uppercase; letter-spacing: .04em; }
        .subject-group-name { color: var(--c-text); }
        .subject-group-count { margin-left: auto; color: var(--c-text-muted); font-size: 12px; }
        .subject-group-table .col-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .subject-group-table .col-order { width: 56px; white-space: nowrap; }
        .subject-order-row { cursor: grab; }
        .subject-order-handle { color: var(--c-text-muted); }
        .subject-order-handle i { margin-right: 6px; font-size: 11px; opacity: .6; }
        .subject-order-dragging { opacity: .5; background: var(--c-primary-soft); }
    </style>
@endsection

@section('scripts')
    <script>
        (function ($) {
            const tabs = $('#classwiseSubjectsTabs');

            if (!tabs.length) return;

            const hasTab = function (href) {
                return Boolean(href) && tabs.find('a[data-toggle="tab"][href="' + href + '"]').length > 0;
            };

            // Bootstrap only clears the previous tab inside .nav/.list-group; .ds-tabs is neither,
            // so every tab you visit would stay highlighted.
            tabs.on('show.bs.tab', 'a[data-toggle="tab"]', function (event) {
                tabs.find('a[data-toggle="tab"]').not(event.target).removeClass('active').attr('aria-selected', 'false');
                $(event.target).attr('aria-selected', 'true');
            });

            if (!@json(request()->filled('school_class_id'))) {
                try {
                    const rememberedTab = localStorage.getItem('subjects.classwise.activeTab');
                    if (hasTab(rememberedTab)) {
                        tabs.find('a[data-toggle="tab"][href="' + rememberedTab + '"]').tab('show');
                    }
                } catch (error) {
                    // Ignore unavailable or restricted browser storage.
                }
            }

            tabs.on('shown.bs.tab', 'a[data-toggle="tab"]', function (event) {
                try {
                    localStorage.setItem('subjects.classwise.activeTab', event.target.getAttribute('href'));
                } catch (error) {
                    // Ignore unavailable or restricted browser storage.
                }
            });
        })(jQuery);

        document.querySelectorAll('.subject-order-row').forEach(function (row) {
            row.addEventListener('dragstart', function () {
                row.classList.add('subject-order-dragging');
            });
            row.addEventListener('dragend', function () {
                row.classList.remove('subject-order-dragging');
                const tbody = row.closest('tbody');
                const ids = Array.from(tbody.querySelectorAll('.subject-order-row'))
                    .map(item => item.dataset.assignmentId)
                    .filter(Boolean);
                if (!ids.length) return;
                fetch('{{ route('subjects.reorder') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        school_class_id: row.closest('.tab-pane').id.replace('class-pane-', ''),
                        group_id: row.closest('.subject-group').querySelector('[data-group-id]')?.dataset.groupId || null,
                        assignment_ids: ids,
                    }),
                }).then(response => {
                    if (!response.ok) window.location.reload();
                });
            });
            row.addEventListener('dragover', function (event) {
                event.preventDefault();
                const dragging = row.closest('tbody').querySelector('.subject-order-dragging');
                if (dragging && dragging !== row) {
                    row.parentNode.insertBefore(dragging, row);
                }
            });
        });
    </script>
@endsection

@section('scripts')
    @include('scripts.common.load_academic_information')
@endsection
