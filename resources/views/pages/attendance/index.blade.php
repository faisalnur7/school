@extends('layouts.master')

@section('contents')
    <div class="container-fluid py-2 ds-att">
        @foreach (['success' => 'success', 'error' => 'danger'] as $key => $tone)
            @if (session($key))
                <div class="alert alert-{{ $tone }} alert-dismissible fade show py-2 mb-2">
                    {{ session($key) }}
                    <button type="button" class="close py-2" data-dismiss="alert" aria-label="{{ __('Close') }}"><span>&times;</span></button>
                </div>
            @endif
        @endforeach

        <header class="ds-page-header ds-att__head">
            <div>
                <div class="ds-crumb">{{ __('Attendance') }}</div>
                <h1 class="ds-page-header__title">{{ __('Student Attendance') }}</h1>
            </div>
        </header>

        <div class="ds-card">
            <div class="ds-toolbar ds-att__filters">
                <select id="att_session_id" class="ds-input" aria-label="{{ __('Session') }}">
                    <option value="">{{ __('Session') }}</option>
                    @foreach ($sessions as $session)
                        <option value="{{ $session->id }}" @selected((string) $selectedSessionId === (string) $session->id)>{{ $session->name_en }}</option>
                    @endforeach
                </select>
                <select id="classSelect" class="ds-input" aria-label="{{ __('Class') }}">
                    <option value="">{{ __('Class') }}</option>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) $selectedClassId === (string) $class->id)>{{ $class->name_en }}</option>
                    @endforeach
                </select>
                <select id="sectionSelect" class="ds-input" aria-label="{{ __('Section') }}">
                    <option value="">{{ __('Section') }}</option>
                </select>
                <input type="date" id="att_date" class="ds-input ds-att__date" value="{{ $defaultDate }}" aria-label="{{ __('Date') }}">
                <button type="button" id="btnLoadStudents" class="ds-btn ds-btn--primary">{{ __('Load Students') }}</button>
            </div>

            <div id="attendanceStudentsWrap">
                <div class="ds-att__note">{{ __('Pick a session, class, section and date, then load the students.') }}</div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(function () {
            const $wrap = $('#attendanceStudentsWrap');
            let autoLoad = {{ request()->filled('session_id') && request()->filled('school_class_id') && request()->filled('section_id') && request()->filled('date') ? 'true' : 'false' }};

            function note(message, tone) {
                $wrap.empty().append($('<div>', { class: 'ds-att__note ' + (tone || ''), text: message }));
            }

            function syncCounts() {
                const $boxes = $wrap.find('input[name="present_ids[]"]');
                const present = $boxes.filter(':checked').length;
                $('#attPresentCount').text(present);
                $('#attAbsentCount').text($boxes.length - present);
                $('#attendanceSelectAll')
                    .prop('checked', $boxes.length > 0 && present === $boxes.length)
                    .prop('indeterminate', present > 0 && present < $boxes.length);
            }

            function loadSections(classId, selected) {
                const $section = $('#sectionSelect');
                const reset = () => {
                    $section.empty().append(new Option(@js(__('Section')), ''));
                    if (window.refreshSelect2) refreshSelect2($section);
                };
                reset();
                if (!classId) return;

                $.getJSON(@js(route('load_section_groups')), { school_class_id: classId }).done(function (data) {
                    (data.sections || []).forEach(function (s) {
                        $section.append(new Option(s.name_en, s.id, false, String(s.id) === String(selected)));
                    });
                    if (window.refreshSelect2) refreshSelect2($section);
                    if (autoLoad && $section.val() && $('#att_session_id').val()) {
                        autoLoad = false;
                        $('#btnLoadStudents').trigger('click');
                    }
                });
            }

            $('#classSelect').on('change', function () {
                loadSections(this.value);
            });

            $('#btnLoadStudents').on('click', function () {
                note(@js(__('Loading students…')));
                $.get(@js(route('attendance.load')), {
                    session_id: $('#att_session_id').val(),
                    class_id: $('#classSelect').val(),
                    section_id: $('#sectionSelect').val(),
                    date: $('#att_date').val()
                }).done(function (html) {
                    $wrap.html(html);
                    syncCounts();
                }).fail(function (xhr) {
                    note(xhr.responseJSON?.message || @js(__('Failed to load students.')), 'is-error');
                });
            });

            $wrap.on('change', 'input[name="present_ids[]"]', syncCounts);
            $wrap.on('change', '#attendanceSelectAll', function () {
                $wrap.find('input[name="present_ids[]"]').prop('checked', this.checked);
                syncCounts();
            });

            if ($('#classSelect').val()) {
                loadSections($('#classSelect').val(), @js($selectedSectionId));
            }
        });
    </script>
@endsection
