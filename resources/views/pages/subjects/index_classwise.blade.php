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
    @endphp

    <div class="container-fluid">
        <x-page-header title="Subjects (Classwise & Groupwise)" :subtitle="__('Subjects arranged by the class and group that take them.')">
            <a href="{{ route('subjects.print', request()->query()) }}" target="_blank" class="btn btn-outline-secondary btn-sm mr-1" title="Print subject list">
                <i class="fas fa-print"></i> Print
            </a>
            <a href="{{ route('subjects.pdf', request()->query()) }}" target="_blank" class="btn btn-outline-secondary btn-sm mr-2" title="Download subject list PDF">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
            <a href="{{ route('subjects.index', array_merge(request()->query(), ['view' => 'list'])) }}" class="btn btn-info btn-sm mr-2">
                <i class="fas fa-list"></i> List View
            </a>
            @if(auth()->user()?->hasPermission('create_subjects'))
                <a href="{{ route('subjects.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Add Subject
                </a>
            @endif
        </x-page-header>

        <div class="row">
            <div class="col-12">
                <div class="card classwise-subjects-card">
                    <div class="card-body">
                        @include('pages.subjects.filter')

                        @if(!empty($tabClassIds))
                            <ul class="nav nav-tabs classwise-tabs" id="classwiseSubjectsTabs" role="tablist">
                                @foreach ($tabClassIds as $classId)
                                    @php
                                        $classData = $classwiseSubjects[$classId] ?? null;
                                        $className = $classes[$classId] ?? ($classData['class']->name_en ?? 'Unnamed Class');
                                        $isActive = (string) $activeClassId === (string) $classId;
                                    @endphp
                                    <li class="nav-item" role="presentation">
                                        <a
                                            class="nav-link {{ $isActive ? 'active' : '' }}"
                                            id="class-tab-{{ $classId }}"
                                            data-toggle="tab"
                                            href="#class-pane-{{ $classId }}"
                                            role="tab"
                                            aria-controls="class-pane-{{ $classId }}"
                                            aria-selected="{{ $isActive ? 'true' : 'false' }}"
                                        >
                                            {{ $className }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="tab-content pt-3" id="classwiseSubjectsTabContent">
                                @foreach ($tabClassIds as $classId)
                                    @php
                                        $classData = $classwiseSubjects[$classId] ?? null;
                                        $className = $classes[$classId] ?? ($classData['class']->name_en ?? 'Unnamed Class');
                                        $isActive = (string) $activeClassId === (string) $classId;
                                    @endphp
                                    <div
                                        class="tab-pane fade {{ $isActive ? 'show active' : '' }}"
                                        id="class-pane-{{ $classId }}"
                                        role="tabpanel"
                                        aria-labelledby="class-tab-{{ $classId }}"
                                    >
                                        <div class="classwise-class-summary d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                            <div>
                                                <h5 class="classwise-class-title mb-1 font-weight-bold">{{ $className }}</h5>
                                                <div class="text-muted small">
                                                    {{ $classData ? collect($classData['groups'])->sum(fn ($group) => $group['subjects']->count()) : 0 }} subjects
                                                </div>
                                            </div>
                                        </div>

                                        @if($classData && !empty($classData['groups']))
                                            @forelse ($classData['groups'] as $groupData)
                                                <div class="subject-group mb-2">
                                                    <div class="subject-group-header" data-group-id="{{ $groupData['group']?->id }}">
                                                        <span class="subject-group-kicker">Group</span>
                                                        <strong class="subject-group-name">{{ $groupData['group']->name_en ?? 'Common' }}</strong>
                                                        <span class="subject-group-count">{{ count($groupData['subjects']) }} {{ count($groupData['subjects']) === 1 ? 'subject' : 'subjects' }}</span>
                                                    </div>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm mb-0 subject-group-table">
                                                                <thead>
                                                                    <tr>
                                                                        <th class="col-order">#</th>
                                                                        <th>Name</th>
                                                                        <th>Code</th>
                                                                        <th>Type</th>
                                                                        <th class="col-num">Full Marks</th>
                                                                        <th class="col-num">Pass Mark</th>
                                                                        <th class="col-num">Pass Mark %</th>
                                                                        <th>Status</th>
                                                                        <th>Tutorial Exam</th>
                                                                        <th class="col-num">Papers</th>
                                                                        <th class="col-actions">Actions</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    @forelse ($groupData['subjects'] as $subject)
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
                                                                            <td class="subject-name">{{ $subject->name }}</td>
                                                                            <td><span class="subject-code">{{ $subject->code }}</span></td>
                                                                            <td><span class="subject-type subject-type-{{ $subject->type === 'optional' ? 'optional' : 'mandatory' }}">{{ ucfirst($subject->type) }}</span></td>
                                                                            <td class="col-num">{{ number_format($fullMarks, 2) }}</td>
                                                                            <td class="col-num">{{ number_format((float) $effectiveMarks['pass_mark'], 2) }}</td>
                                                                            <td class="col-num">{{ number_format($passMarkPercentage, 2) }}%</td>
                                                                            <td>
                                                                                @if($subject->is_active)
                                                                                    <span class="badge badge-success">Active</span>
                                                                                @else
                                                                                    <span class="badge badge-danger">Inactive</span>
                                                                                @endif
                                                                            </td>
                                                                            <td>@include('pages.subjects._tutorial-exam-toggle', ['subject' => $subject])</td>
                                                                            <td class="col-num">{{ $subject->papers_count }}</td>
                                                                            <td class="col-actions">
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
                                                                    @empty
                                                                        <tr>
                                                                            <td colspan="11" class="subject-group-empty">No subjects found</td>
                                                                        </tr>
                                                                    @endforelse
                                                                </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            @empty
                                                <div class="alert alert-info mb-0">No groups/subjects found for this class.</div>
                                            @endforelse
                                        @else
                                            <div class="alert alert-info mb-0">No subjects found for this class.</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="alert alert-info mb-0">No subjects found.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('styles')
    <style>
        .classwise-subjects-card .nav-tabs {
            display: flex;
            flex-wrap: nowrap;
            gap: 0;
            overflow-x: auto;
            overflow-y: hidden;
            padding-bottom: 0.25rem;
            white-space: nowrap;
            border-bottom: 1px solid #dbe3ef;
        }

        .classwise-subjects-card .nav-tabs .nav-item {
            flex: 0 0 auto;
        }

        .classwise-subjects-card .nav-tabs .nav-link {
            border-radius: 3px;
            border: 1px solid #cbd5e1;
            color: #2563eb;
            background: #fff;
            padding: 0.32rem 0.75rem;
            font-size: 0.86rem;
            font-weight: 600;
            transition: background-color 160ms ease, color 160ms ease, border-color 160ms ease;
        }

        .classwise-subjects-card .nav-tabs .nav-link:hover {
            background: #eff6ff;
            color: #1d4ed8;
            border-color: #93c5fd;
        }

        .classwise-subjects-card .nav-tabs .nav-link.active {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
            box-shadow: 0 2px 0 #1d4ed8;
        }

        .subject-order-row { cursor: grab; }
        .subject-order-row.subject-order-dragging { opacity: 0.45; }

        /* Group card: header + flush table, one border. */
        .subject-group {
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            background: #fff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 12px rgba(15, 23, 42, 0.04);
        }
        .subject-group + .subject-group { margin-top: 1rem; }

        .subject-group-header {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.7rem 1rem;
            border-bottom: 1px solid #e2e8f0;
            border-left: 3px solid #2563eb;
            background: #f8fafc;
            color: #0f172a;
        }
        .subject-group-kicker { color: #64748b; font-size: 0.66rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; }
        .subject-group-name { font-size: 0.95rem; font-weight: 700; }
        .subject-group-count { margin-left: auto; padding: 0.12rem 0.55rem; border-radius: 999px; background: #e0e7ff; color: #3730a3; font-size: 0.7rem; font-weight: 700; }

        .content-wrapper .subject-group .table-responsive {
            margin: 0;
            border: 0;
            border-radius: 0;
            background: transparent;
            box-shadow: none;
        }

        .content-wrapper .subject-group table.subject-group-table {
            margin-bottom: 0;
            border: 0;
            background: transparent;
            font-size: 0.82rem;
        }

        /* Scoped past the site-wide `.content-wrapper table.table > :not(caption) > * > *` padding rule. */
        .content-wrapper .subject-group table.subject-group-table > :not(caption) > * > * {
            padding: 0.55rem 0.75rem;
            border: 0;
            border-bottom: 1px solid #eef2f7;
            vertical-align: middle;
            white-space: nowrap;
        }

        .content-wrapper .subject-group table.subject-group-table > thead > tr > th {
            padding-top: 0.6rem;
            padding-bottom: 0.6rem;
            border-bottom: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #64748b;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .subject-group .subject-group-table tbody tr:last-child td { border-bottom: 0; }
        .subject-group .subject-group-table tbody tr { transition: background-color 120ms ease; }
        .subject-group .subject-group-table tbody tr:hover td { background: #f8fafc; }

        .subject-group .col-order { width: 3.5rem; }
        .subject-group .col-num { text-align: right; font-variant-numeric: tabular-nums; }
        .subject-group .col-actions { width: 1%; text-align: right; }
        .subject-group-table .subject-name { color: #0f172a; font-weight: 600; }
        .subject-order-handle { color: #94a3b8; }
        .subject-order-handle i { margin-right: 0.4rem; font-size: 0.7rem; opacity: 0.6; }
        .subject-order-row:hover .subject-order-handle i { opacity: 1; }
        .subject-code { padding: 0.1rem 0.4rem; border-radius: 0.3rem; background: #f1f5f9; color: #334155; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.72rem; }
        .subject-type { font-size: 0.75rem; font-weight: 600; }
        .subject-type-mandatory { color: #334155; }
        .subject-type-optional { color: #b45309; }
        .subject-group-empty { padding: 1.5rem !important; color: #94a3b8; text-align: center; }

        .classwise-class-title {
            font-size: 1.05rem;
        }

        .classwise-class-summary .text-muted {
            font-size: 0.78rem;
        }

        .classwise-subjects-card .nav-tabs::-webkit-scrollbar {
            height: 6px;
        }

        .classwise-subjects-card .nav-tabs::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 999px;
        }

        /* Dark mode */
        html[data-theme='dark'] .classwise-subjects-card .nav-tabs,
        html.dark .classwise-subjects-card .nav-tabs { border-bottom-color: #334155; }
        html[data-theme='dark'] .classwise-subjects-card .nav-tabs .nav-link,
        html.dark .classwise-subjects-card .nav-tabs .nav-link { border-color: #334155; background: #1e293b; color: #93c5fd; }
        html[data-theme='dark'] .classwise-subjects-card .nav-tabs .nav-link:hover,
        html.dark .classwise-subjects-card .nav-tabs .nav-link:hover { border-color: #3b82f6; background: #1e3a8a; color: #dbeafe; }
        html[data-theme='dark'] .classwise-subjects-card .nav-tabs .nav-link.active,
        html.dark .classwise-subjects-card .nav-tabs .nav-link.active { border-color: #2563eb; background: #2563eb; color: #fff; box-shadow: 0 2px 0 #1e40af; }
        html[data-theme='dark'] .classwise-subjects-card .nav-tabs::-webkit-scrollbar-thumb,
        html.dark .classwise-subjects-card .nav-tabs::-webkit-scrollbar-thumb { background: #475569; }
        html[data-theme='dark'] .subject-group,
        html.dark .subject-group { border-color: #263244; background: #0f172a; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3), 0 6px 16px rgba(0, 0, 0, 0.25); }
        html[data-theme='dark'] .subject-group-header,
        html.dark .subject-group-header { border-bottom-color: #263244; border-left-color: #3b82f6; background: #162032; color: #f1f5f9; }
        html[data-theme='dark'] .subject-group-kicker,
        html.dark .subject-group-kicker { color: #94a3b8; }
        html[data-theme='dark'] .subject-group-count,
        html.dark .subject-group-count { background: rgba(99, 102, 241, 0.18); color: #c7d2fe; }
        html[data-theme='dark'] .content-wrapper .subject-group .table-responsive,
        html.dark .content-wrapper .subject-group .table-responsive,
        html[data-theme='dark'] .content-wrapper .subject-group table.subject-group-table,
        html.dark .content-wrapper .subject-group table.subject-group-table { border: 0 !important; background: transparent !important; }
        html[data-theme='dark'] .subject-group .subject-group-table th,
        html[data-theme='dark'] .subject-group .subject-group-table td,
        html.dark .subject-group .subject-group-table th,
        html.dark .subject-group .subject-group-table td { border-color: #1e293b !important; background: transparent; color: #cbd5e1; }
        html[data-theme='dark'] .subject-group .subject-group-table thead th,
        html.dark .subject-group .subject-group-table thead th { border-bottom-color: #263244 !important; background: #131c2e; color: #94a3b8; }
        html[data-theme='dark'] .subject-group .subject-group-table tbody tr:hover td,
        html.dark .subject-group .subject-group-table tbody tr:hover td { background: rgba(148, 163, 184, 0.06); }
        html[data-theme='dark'] .subject-group-table .subject-name,
        html.dark .subject-group-table .subject-name { color: #f1f5f9; }
        html[data-theme='dark'] .subject-order-handle,
        html.dark .subject-order-handle { color: #64748b; }
        html[data-theme='dark'] .subject-code,
        html.dark .subject-code { background: #1e293b; color: #cbd5e1; }
        html[data-theme='dark'] .subject-type-mandatory,
        html.dark .subject-type-mandatory { color: #cbd5e1; }
        html[data-theme='dark'] .subject-type-optional,
        html.dark .subject-type-optional { color: #fbbf24; }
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
