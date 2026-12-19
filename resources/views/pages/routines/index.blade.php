@extends('layouts.master')

@section('contents')
@if($viewType === 'teacherwise-playground')
@include('pages.routines._teacherwise-playground')
@else
@include('pages.routines._reports')
@endif
@endsection

@section('styles')
<style>
    .teacherwise-playground-dropzone.is-invalid-drop { background: #fff1f2; box-shadow: inset 0 0 0 2px #ef4444; }

    /* Teacherwise playground: compact style. Theme tokens only, so dark mode follows the theme. */
    .tw-page [hidden] { display: none !important; }
    .tw-page .ds-toolbar__note { display: inline-flex; align-items: center; gap: 6px; min-width: 0; margin-left: 0; cursor: help; }
    .tw-page .ds-toolbar__note span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tw-label { margin: 0; color: var(--c-text-muted); font-size: var(--fs-xs); font-weight: var(--fw-bold); letter-spacing: .05em; text-transform: uppercase; }
    .tw-actions { display: flex; flex-wrap: wrap; gap: var(--sp-2); margin-left: auto; }
    .tw-badge { padding: 0 7px; border-radius: 999px; background: color-mix(in srgb, currentColor 22%, transparent); font-size: 11.5px; font-variant-numeric: tabular-nums; }

    .teacherwise-subject-palette { display: grid; gap: 6px; padding: 8px var(--sp-3); border-bottom: 1px solid var(--c-border); background: var(--c-surface-muted); }
    .tw-palette-row { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .teacherwise-palette-label { flex: 0 0 64px; color: var(--c-text-muted); font-size: var(--fs-xs); font-weight: var(--fw-bold); letter-spacing: .05em; text-transform: uppercase; }
    .teacherwise-palette-tabs, .teacherwise-section-options { display: flex; gap: 6px; }
    .teacherwise-palette-tabs { align-items: center; min-width: 0; overflow-x: auto; scrollbar-width: thin; padding: 1px 0; }
    .tw-class-item { display: inline-flex; flex: 0 0 auto; align-items: center; border-radius: 999px; }
    .tw-class-item.is-open { gap: 4px; padding: 2px; background: var(--c-primary-soft); }
    .tw-class-item.is-open .teacherwise-section-options { align-items: center; gap: 4px; padding-left: 6px; border-left: 1px solid var(--c-border); }
    .tw-no-sections { padding: 0 8px; color: var(--c-text-muted); font-size: var(--fs-xs); white-space: nowrap; }
    .teacherwise-class-tab, .teacherwise-section-tab {
        flex: 0 0 auto; height: 30px; padding: 0 12px; border: 1px solid var(--c-border); border-radius: 999px;
        background: var(--c-surface); color: var(--c-text); font-size: 12.5px; font-weight: var(--fw-semibold); white-space: nowrap; cursor: pointer;
    }
    .teacherwise-section-tab { min-width: 30px; padding: 0 10px; }
    .teacherwise-class-tab:hover, .teacherwise-section-tab:hover { border-color: var(--c-primary); }
    .teacherwise-class-tab[aria-selected='true'], .teacherwise-section-tab.is-selected { border-color: var(--c-primary); background: var(--c-primary); color: var(--c-on-primary); }
    .teacherwise-class-tab:focus-visible, .teacherwise-section-tab:focus-visible, .teacherwise-subject-source:focus-visible { outline: 2px solid var(--c-focus); outline-offset: 2px; }
    /* Subjects: a raised panel, grouped by category */
    .tw-subject-panel { padding: 6px 12px 4px; border: 1px solid var(--c-border); border-radius: 10px; background: var(--c-surface); box-shadow: var(--shadow-card); }
    .tw-subject-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 12px; }
    .tw-subject-title { display: inline-flex; align-items: center; gap: 6px; color: var(--c-text); font-size: 13px; font-weight: var(--fw-bold); }
    .tw-subject-title i { color: var(--c-primary); }
    .tw-subject-hint { color: var(--c-text-muted); font-size: var(--fs-xs); }
    .teacherwise-subject-options { display: grid; margin-top: 2px; }
    .tw-cat { --cat: var(--c-text-muted); display: grid; grid-template-columns: 128px minmax(0, 1fr); gap: 3px 10px; align-items: start; padding: 5px 0; border-top: 1px solid var(--c-border); }
    .tw-cat:first-child { border-top: 0; }
    .tw-cat--core { --cat: var(--c-primary); }
    .tw-cat--religion { --cat: var(--c-accent); }
    .tw-cat--science { --cat: var(--c-info); }
    .tw-cat--humanities { --cat: var(--c-warning); }
    .tw-cat--business { --cat: var(--c-slate-500); }
    .tw-cat-label { display: flex; align-items: center; gap: 6px; padding-top: 5px; color: var(--c-text); font-size: 11px; font-weight: var(--fw-bold); letter-spacing: .04em; text-transform: uppercase; }
    .tw-cat-label small { color: var(--c-text-muted); font-size: 11px; font-weight: 600; }
    .tw-cat-dot { flex: 0 0 8px; width: 8px; height: 8px; border-radius: 50%; background: var(--cat); }
    .tw-cat-chips { display: flex; flex-wrap: wrap; gap: 5px; }
    .teacherwise-subject-source {
        display: inline-flex; align-items: center; gap: 6px; height: 28px; padding: 0 9px; border-radius: 7px; cursor: grab;
        border: 1px solid color-mix(in srgb, var(--cat) 38%, var(--c-border)); background: color-mix(in srgb, var(--cat) 9%, var(--c-surface));
        color: var(--c-text); font-size: 12.5px; box-shadow: 0 1px 1px rgba(15, 23, 42, .05); transition: transform .12s ease, box-shadow .12s ease, border-color .12s ease;
    }
    .teacherwise-subject-source strong { font-weight: var(--fw-semibold); }
    .teacherwise-subject-source i { color: var(--cat); font-size: 10px; }
    .teacherwise-subject-source:hover { border-color: var(--cat); box-shadow: 0 3px 8px rgba(15, 23, 42, .12); transform: translateY(-1px); }
    .teacherwise-subject-source:active { cursor: grabbing; transform: none; }
    .tw-opt { padding: 0 5px; border-radius: 999px; background: var(--c-surface); color: var(--c-text-muted); font-size: 9.5px; font-style: normal; font-weight: var(--fw-bold); letter-spacing: .02em; line-height: 15px; text-transform: uppercase; }
    .teacherwise-palette-empty { display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 6px; padding: 10px; border: 1px dashed var(--c-border); border-radius: 8px; color: var(--c-text-muted); font-size: 12.5px; }

    .teacherwise-playground-scroll { max-height: calc(100vh - 300px); min-height: 360px; overflow: auto; }
    .tw-board { width: 100%; min-width: 980px; border-collapse: separate; border-spacing: 0; table-layout: fixed; }
    .tw-board th, .tw-board td { border-right: 1px solid var(--c-border); border-bottom: 1px solid var(--c-border); }
    .tw-board tr > :last-child { border-right: 0; }
    .tw-board tbody tr:last-child > * { border-bottom: 0; }
    .tw-board thead th { position: sticky; top: 0; z-index: 3; padding: 8px 10px; background: var(--c-surface-muted); color: var(--c-text); text-align: left; vertical-align: middle; }
    .tw-board .tw-head-teacher { left: 0; z-index: 4; width: 220px; color: var(--c-text-muted); font-size: var(--fs-xs); letter-spacing: .05em; text-transform: uppercase; }
    .tw-head-period span { display: block; font-size: 12.5px; font-weight: var(--fw-bold); }
    .tw-head-period small { display: block; color: var(--c-text-muted); font-size: 11.5px; font-weight: 500; font-variant-numeric: tabular-nums; }
    .tw-teacher-cell { position: sticky; left: 0; z-index: 2; padding: 8px 12px; background: var(--c-surface); text-align: left; vertical-align: middle; }
    .tw-teacher { display: flex; align-items: center; gap: 10px; }
    .tw-teacher .ds-avatar { flex: 0 0 32px; width: 32px; height: 32px; border-radius: 50%; }
    .tw-teacher-info { flex: 1; min-width: 0; }
    .tw-teacher-name { display: block; overflow: hidden; font-size: 13px; font-weight: var(--fw-semibold); text-overflow: ellipsis; white-space: nowrap; }
    .teacherwise-teacher-class-count { display: block; color: var(--c-text-muted); font-size: 11.5px; font-weight: 500; }
    .tw-teacher-info .ds-meter { display: block; width: 100%; margin-top: 4px; }

    .teacherwise-playground-dropzone { min-height: 64px; padding: 6px; background: var(--c-surface); vertical-align: top; }
    .teacherwise-playground-dropzone.is-over { background: var(--c-primary-soft); box-shadow: inset 0 0 0 2px var(--c-primary); }
    .teacherwise-playground-dropzone.is-invalid-drop { background: var(--c-danger-soft); box-shadow: inset 0 0 0 2px var(--c-danger); }
    .teacherwise-playground-cell-grid { display: flex; flex-direction: column; gap: 4px; min-height: 48px; }
    .tw-free {
        display: flex; flex: 1; align-items: center; justify-content: center; min-height: 44px; border: 1px dashed var(--c-border);
        border-radius: 7px; color: var(--c-text-muted); font-size: 11.5px; opacity: .7;
    }
    .tw-free:not(:only-child) { display: none; }
    .teacherwise-playground-dropzone:hover .tw-free { border-color: var(--c-primary); color: var(--c-primary); opacity: 1; }

    .tw-group { min-width: 0; padding: 5px 6px 6px; border: 1px solid var(--c-border); border-radius: 7px; background: var(--c-surface-muted); }
    .tw-group-head strong { display: block; overflow: hidden; color: var(--c-text); font-size: 12px; font-weight: var(--fw-semibold); line-height: 1.25; text-overflow: ellipsis; white-space: nowrap; }
    .tw-group-head span { display: block; overflow: hidden; color: var(--c-text-muted); font-size: 11px; line-height: 1.25; text-overflow: ellipsis; white-space: nowrap; }
    .tw-days { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 3px; margin-top: 4px; }
    .teacherwise-playground-card {
        display: flex; align-items: center; justify-content: space-between; gap: 1px; min-width: 0; height: 22px; padding: 0 2px 0 6px; border: 1px solid var(--c-border);
        border-radius: 6px; background: var(--c-surface); color: var(--c-text-muted); font-size: 10.5px; font-weight: var(--fw-bold);
        letter-spacing: .03em; text-transform: uppercase; cursor: grab;
    }
    .teacherwise-playground-card:active { cursor: grabbing; }
    .teacherwise-playground-card.is-dragging { opacity: .45; }
    .teacherwise-playground-card.is-changed { border-color: var(--c-warning); background: var(--c-warning-soft); }
    .teacherwise-card-remove {
        display: grid; flex: 0 0 14px; place-items: center; width: 14px; height: 14px; padding: 0; border: 0; border-radius: 4px;
        background: transparent; color: var(--c-danger); font-size: 9px; opacity: .55;
    }
    .teacherwise-playground-card:hover .teacherwise-card-remove, .teacherwise-card-remove:focus-visible { opacity: 1; outline: 0; }
    .teacherwise-card-remove:hover { background: var(--c-danger-soft); }
    .teacherwise-playground-row { cursor: grab; }
    .teacherwise-playground-row:active { cursor: grabbing; }
    .teacherwise-playground-row.is-dragging { opacity: .45; }
    .teacherwise-playground-row.is-drag-over > * { box-shadow: inset 0 3px 0 var(--c-primary); }

    .tw-legend { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; padding: 10px var(--sp-3); border-top: 1px solid var(--c-border); color: var(--c-text-muted); font-size: var(--fs-xs); }
    .tw-swatch { display: inline-block; width: 14px; height: 14px; margin-right: 6px; vertical-align: -3px; border: 1px solid var(--c-warning); border-radius: 4px; background: var(--c-warning-soft); }

    .tw-armed { position: sticky; top: 0; z-index: 6; display: flex; align-items: center; gap: 8px; padding: 8px var(--sp-3); border-bottom: 1px solid var(--c-primary); background: var(--c-primary-soft); color: var(--c-primary); font-size: 13px; }
    .tw-armed strong { color: var(--c-text); }
    .tw-armed .ds-btn { margin-left: auto; }
    .teacherwise-subject-source.is-armed { background: var(--c-primary); border-color: var(--c-primary); color: var(--c-on-primary); box-shadow: 0 0 0 3px var(--c-primary-soft); }
    .teacherwise-subject-source.is-armed i { color: inherit; }
    .teacherwise-playground-card.is-armed { background: var(--c-primary); border-color: var(--c-primary); color: var(--c-on-primary); box-shadow: 0 0 0 3px var(--c-primary-soft); }
    .tw-row-move { display: none; gap: 4px; margin-top: 6px; }
    .tw-row-btn { width: 32px; height: 28px; border: 1px solid var(--c-border); border-radius: 6px; background: var(--c-surface); color: var(--c-text-muted); cursor: pointer; }
    .tw-row-btn:hover, .tw-row-btn:focus-visible { border-color: var(--c-primary); color: var(--c-primary); }
    @media (hover: none), (max-width: 991.98px) {
        .tw-row-move { display: flex; }
        .teacherwise-card-remove { opacity: 1; }
    }
    @media (hover: none) { .teacherwise-card-remove { flex-basis: 22px; width: 22px; height: 22px; font-size: 11px; } }
    body.tw-is-armed .teacherwise-playground-dropzone { cursor: copy; }
    body.tw-is-armed .tw-free { border-color: var(--c-primary); color: var(--c-primary); }

    /* Tablets and phones: narrower teacher column, scrollable strips, tap-friendly targets. */
    @media (max-width: 991.98px) {
        .tw-board { width: max-content; min-width: 100%; table-layout: auto; }
        .tw-board .tw-head-teacher, .tw-teacher-cell { width: 150px; min-width: 150px; max-width: 150px; }
        .tw-board .tw-head-period, .teacherwise-playground-dropzone { min-width: 160px; }
    }
    @media (max-width: 767.98px) {
        .tw-page.container-fluid { padding-left: 8px; padding-right: 8px; }
        .tw-page .ds-toolbar__note { display: none; }
        .tw-actions { display: grid; grid-template-columns: 1fr 1fr; width: 100%; margin-left: 0; }
        .tw-actions .ds-btn { justify-content: center; min-height: 40px; }
        .tw-actions #teacherwise-save-btn { grid-column: 1 / -1; }
        .tw-page .ds-toolbar .tw-label { display: none; }
        .tw-palette-row { flex-wrap: wrap; gap: 4px; }
        .teacherwise-palette-label { flex: 0 0 100%; }
        .teacherwise-palette-tabs { flex: 1 1 100%; flex-wrap: nowrap; padding-bottom: 4px; -webkit-overflow-scrolling: touch; }
        .teacherwise-class-tab, .teacherwise-section-tab { height: 34px; }
        .teacherwise-subject-source { min-height: 34px; }
        .tw-cat { grid-template-columns: 1fr; }
        .tw-cat-label { padding-top: 0; }
        .teacherwise-playground-scroll { max-height: 70vh; min-height: 240px; -webkit-overflow-scrolling: touch; }
        .tw-board .tw-head-teacher, .tw-teacher-cell { width: 112px; min-width: 112px; max-width: 112px; }
        .tw-teacher-cell { padding: 6px 8px; }
        .tw-teacher .ds-avatar { display: none; }
        .tw-teacher-name { white-space: normal; line-height: 1.2; font-size: 12.5px; }
        .tw-board .tw-head-period, .teacherwise-playground-dropzone { min-width: 148px; }
        .tw-day { min-height: 36px; }
        .tw-legend { gap: 8px 12px; }
        .tw-armed { top: 0; }
    }

    .teacherwise-teacher-list { max-height: 55vh; overflow-y: auto; }

    /* Place-subject dialog */
    .tw-place .ds-card__header .ds-sub { display: block; margin-top: 2px; }
    .tw-place-summary { margin-bottom: var(--sp-4); padding: 12px 14px; border: 1px solid var(--c-border); border-radius: 10px; background: var(--c-primary-soft); }
    .tw-place-subject span { display: block; color: var(--c-text); font-size: 18px; font-weight: var(--fw-bold); line-height: 1.25; }
    .tw-place-subject small { display: block; margin-top: 2px; color: var(--c-primary); font-size: 13px; font-weight: var(--fw-semibold); }
    .tw-place-meta { display: flex; flex-wrap: wrap; gap: 4px 28px; margin: 10px 0 0; padding-top: 10px; border-top: 1px solid var(--c-border); }
    .tw-place-meta dt { margin: 0; color: var(--c-text-muted); font-size: var(--fs-xs); font-weight: var(--fw-bold); letter-spacing: .05em; text-transform: uppercase; }
    .tw-place-meta dd { margin: 0; color: var(--c-text); font-size: 13px; font-weight: var(--fw-semibold); }
    .tw-place-days-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
    .tw-place-days { display: grid; grid-template-columns: repeat(auto-fit, minmax(64px, 1fr)); gap: 8px; }
    .tw-day {
        min-height: 44px; border: 1px solid var(--c-border); border-radius: 8px; background: var(--c-surface);
        color: var(--c-text); font-size: 13px; font-weight: var(--fw-semibold); cursor: pointer;
    }
    .tw-day:hover { border-color: var(--c-primary); }
    .tw-day:focus-visible { outline: 2px solid var(--c-focus); outline-offset: 2px; }
    .tw-day.is-selected { border-color: var(--c-primary); background: var(--c-primary); color: var(--c-on-primary); }
    .tw-day:disabled, .tw-day.is-unavailable {
        border-style: dashed; background: var(--c-surface-muted); color: var(--c-text-muted); text-decoration: line-through; cursor: not-allowed; opacity: .7;
    }
    .tw-place-footer { display: flex; align-items: center; justify-content: space-between; gap: var(--sp-3); }
    .tw-place-footer > div { display: flex; gap: var(--sp-2); }

    @media (max-width: 1100px) {
        .routines-filter-row {
            flex-wrap: wrap;
        }

        .routines-filter-field {
            flex: 1 1 calc(33.333% - 0.7rem);
        }

        .routines-filter-actions {
            margin-left: auto;
        }
    }

    @media (max-width: 767.98px) {
        .routines-filter-field {
            flex: 1 1 100%;
        }

        .routines-filter-actions {
            width: 100%;
            justify-content: flex-end;
        }
    }

    /* Shared board styles (Timetable and Teacherwise views). */
    .cp-page [hidden] { display: none !important; }

    .cp-board-scroll { max-height: calc(100vh - 280px); min-height: 300px; overflow: auto; }
    .cp-board { width: 100%; min-width: 860px; border-collapse: separate; border-spacing: 0; table-layout: fixed; }
    .cp-board th, .cp-board td { border-right: 1px solid var(--c-border); border-bottom: 1px solid var(--c-border); }
    .cp-board tr > :last-child { border-right: 0; }
    .cp-board tbody tr:last-child > * { border-bottom: 0; }
    .cp-board thead th { position: sticky; top: 0; z-index: 3; padding: 8px 10px; background: var(--c-surface-muted); color: var(--c-text); text-align: left; vertical-align: middle; }
    .cp-board .cp-head-day { left: 0; z-index: 4; width: 110px; color: var(--c-text-muted); font-size: var(--fs-xs); letter-spacing: .05em; text-transform: uppercase; }
    .cp-head-period span { display: block; font-size: 12.5px; font-weight: var(--fw-bold); }
    .cp-head-period small { display: block; color: var(--c-text-muted); font-size: 11.5px; font-weight: 500; font-variant-numeric: tabular-nums; }
    .cp-day-cell { position: sticky; left: 0; z-index: 2; padding: 8px 12px; background: var(--c-surface); font-size: 13px; font-weight: var(--fw-semibold); text-align: left; vertical-align: middle; }
    @media (hover: none) { .routine-card-actions { position: static; order: 4; justify-self: end; margin-top: 2px; background: transparent; box-shadow: none; opacity: 1; } }
    @media (max-width: 991.98px) {
        .cp-board-scroll { max-height: none; }
    }
    /* Timetable and Teacherwise views: compact style. */
    .rr-board { table-layout: fixed; min-width: 980px; }
    .rr-cell { padding: 6px; vertical-align: top; background: var(--c-surface); }
    .rr-entry { display: grid; gap: 1px; min-width: 0; padding: 5px 8px; border: 1px solid var(--c-border); border-radius: 7px; background: var(--c-surface-muted); }
    .rr-entry + .rr-entry { margin-top: 4px; }
    .rr-entry strong { overflow: hidden; color: var(--c-text); font-size: 12px; font-weight: var(--fw-semibold); line-height: 1.25; text-overflow: ellipsis; white-space: nowrap; }
    .rr-entry span, .rr-entry small { overflow: hidden; color: var(--c-text-muted); font-size: 11px; line-height: 1.25; text-overflow: ellipsis; white-space: nowrap; }
    .rr-entry small { color: var(--c-primary); font-weight: var(--fw-semibold); }
    .rr-none { display: block; padding: 8px 0; color: var(--c-text-muted); text-align: center; opacity: .6; }
    .rr-board .cp-day-cell, .rr-board .tw-teacher-cell { border-right: 1px solid var(--c-border); }
</style>
<script src="{{ asset('assets/plugins/sweetalert2/sweetalert2.all.min.js') }}"></script>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const classSelect = document.querySelector('select[name="school_class_id"]');
    const sectionSelect = document.getElementById('routine-section-filter');
    if (!classSelect || !sectionSelect) return;

    const selectedClassId = () => {
        const select2Value = window.jQuery ? $(classSelect).val() : '';
        const select2Data = window.jQuery && $(classSelect).hasClass('select2-hidden-accessible')
            ? ($(classSelect).select2('data')[0]?.id || '')
            : '';

        return String(classSelect.value || select2Value || select2Data || classSelect.options[classSelect.selectedIndex]?.value || '');
    };

    const refreshSelect2 = () => {
        if (window.jQuery && typeof window.refreshSelect2 === 'function') {
            window.refreshSelect2($(sectionSelect));
        }
    };

    const loadSections = (classId, selectedSectionId = '') => {
        if (!classId) {
            sectionSelect.innerHTML = '<option value="">Choose a class first</option>';
            sectionSelect.value = '';
            sectionSelect.disabled = true;
            refreshSelect2();
            return;
        }

        sectionSelect.innerHTML = '<option value="">Loading sections...</option>';
        sectionSelect.value = '';
        sectionSelect.disabled = true;
        refreshSelect2();

        fetch(`{{ route('load_section_groups') }}?school_class_id=${encodeURIComponent(classId)}`, {
            headers: { 'Accept': 'application/json' },
        })
            .then((response) => {
                if (!response.ok) throw new Error('Failed to load sections');
                return response.json();
            })
            .then((data) => {
                const sections = Array.isArray(data?.sections) ? data.sections : [];
                sectionSelect.innerHTML = '<option value="">All sections</option>';
                sections.forEach((section) => {
                    const option = document.createElement('option');
                    option.value = section.id;
                    option.textContent = section.name_en;
                    if (String(selectedSectionId) === String(section.id)) option.selected = true;
                    sectionSelect.appendChild(option);
                });
                sectionSelect.disabled = false;
                refreshSelect2();
            })
            .catch(() => {
                sectionSelect.innerHTML = '<option value="">Unable to load sections</option>';
                sectionSelect.disabled = true;
                refreshSelect2();
                if (window.toastr) toastr.error('Sections could not be loaded for this class.');
            });
    };

    const initialClassId = selectedClassId();
    const initialSectionId = @json(request('section_id'));

    if (window.jQuery) {
        $(document).on('change.routineSections select2:select.routineSections select2:clear.routineSections', 'select[name="school_class_id"]', function () {
            loadSections(selectedClassId(), '');
        });
    } else {
        classSelect.addEventListener('change', () => loadSections(selectedClassId(), ''));
    }

    loadSections(initialClassId, initialSectionId);
});
</script>
@if($viewType === 'teacherwise-playground')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const board = document.getElementById('teacherwise-playground');
    if (!board) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const saveButton = document.getElementById('teacherwise-save-btn');
    const resetButton = document.getElementById('teacherwise-reset-btn');
    const subjectModal = $('#teacherwise-subject-modal');
    const modalSubject = document.getElementById('teacherwise-modal-subject');
    const modalContext = document.getElementById('teacherwise-modal-context');
    const modalPeriod = document.getElementById('teacherwise-modal-period');
    const modalCount = document.getElementById('teacherwise-modal-count');
    const modalAddButton = document.getElementById('teacherwise-modal-add');
    const modalDays = [...document.querySelectorAll('.teacherwise-modal-day')];
    const modalSelectAll = document.getElementById('teacherwise-modal-select-all');
    const syncModalSelectAll = () => {
        if (!modalSelectAll) return;
        const available = modalDays.filter((button) => !button.disabled);
        modalSelectAll.disabled = available.length === 0;
        modalSelectAll.checked = available.length > 0 && available.every((button) => button.classList.contains('is-selected'));
        const picked = available.filter((button) => button.classList.contains('is-selected')).length;
        if (modalCount) modalCount.textContent = picked ? `${picked} ${picked === 1 ? 'day' : 'days'} selected` : 'No days selected';
        if (modalAddButton) modalAddButton.disabled = picked === 0;
    };
    const paletteEmpty = document.getElementById('teacherwise-palette-empty');
    let pendingSubject = null;
    let dirty = false;
    let draggedTeacherRow = null;
    let draggedTeacherRowOriginalIndex = null;
    const deletedRoutineIds = new Set();

    let orderChanged = false;
    const setText = (id, value) => { const el = document.getElementById(id); if (el) el.textContent = value; };
    // Lesson counts, load bars and the unsaved counter follow every edit.
    const refreshStats = () => {
        const rows = [...document.querySelectorAll('.teacherwise-playground-row')].filter((row) => !row.hidden);
        const counts = rows.map((row) => row.querySelectorAll('.teacherwise-playground-card').length);
        const busiest = Math.max(1, ...counts);
        rows.forEach((row, index) => {
            const label = row.querySelector('[data-tw-lessons]');
            if (label) label.textContent = `${counts[index]} ${counts[index] === 1 ? 'class' : 'classes'}`;
            const fill = row.querySelector('[data-tw-load]');
            if (fill) fill.style.width = `${Math.round(counts[index] / busiest * 100)}%`;
        });
        setText('tw-lesson-count', counts.reduce((sum, count) => sum + count, 0).toLocaleString());
        const unsaved = board.querySelectorAll('.teacherwise-playground-card.is-changed').length + deletedRoutineIds.size + (orderChanged ? 1 : 0);
        setText('tw-unsaved-count', unsaved);
        setText('tw-save-count', unsaved);
        document.getElementById('tw-unsaved-chip')?.toggleAttribute('hidden', unsaved === 0);
        document.getElementById('tw-save-count')?.toggleAttribute('hidden', unsaved === 0);
    };
    const markDirty = () => { dirty = true; refreshStats(); };
    const cellGrid = (cell) => cell?.querySelector('.teacherwise-playground-cell-grid') || cell;
    const dayRank = (card) => modalDays.findIndex((button) => button.dataset.day === card.dataset.day);
    // Lessons sit in one chip per subject and section; each day is its own card inside it.
    const placeCard = (cell, card) => {
        const grid = cellGrid(cell);
        const keys = ['subjectId', 'classId', 'sectionId'];
        let group = [...grid.querySelectorAll('.tw-group')].find((item) => keys.every((key) => item.dataset[key] === card.dataset[key]));
        if (!group) {
            group = document.createElement('div');
            group.className = 'tw-group';
            keys.forEach((key) => { group.dataset[key] = card.dataset[key]; });
            const head = document.createElement('div');
            head.className = 'tw-group-head';
            const name = document.createElement('strong');
            name.textContent = card.dataset.subjectName;
            const label = document.createElement('span');
            label.textContent = card.dataset.sectionLabel;
            head.append(name, label);
            const days = document.createElement('div');
            days.className = 'tw-days';
            group.append(head, days);
            grid.append(group);
        }
        const previous = card.closest('.tw-group');
        const days = group.querySelector('.tw-days');
        days.append(card);
        [...days.children].sort((left, right) => dayRank(left) - dayRank(right)).forEach((item) => days.append(item));
        if (previous && previous !== group && !previous.querySelector('.teacherwise-playground-card')) previous.remove();
    };
    const detachCard = (card) => {
        const group = card.closest('.tw-group');
        card.remove();
        if (group && !group.querySelector('.teacherwise-playground-card')) group.remove();
    };
    const allPlaygroundCards = () => [...board.querySelectorAll('.teacherwise-playground-card')];
    const flashInvalidDrop = (cell) => {
        cell?.classList.remove('is-invalid-drop');
        void cell?.offsetWidth;
        cell?.classList.add('is-invalid-drop');
        window.setTimeout(() => cell?.classList.remove('is-invalid-drop'), 900);
    };
    const hasSectionConflict = (cardData, targetCell, day, exceptCard = null) => allPlaygroundCards().some((card) =>
        card !== exceptCard
        && card.dataset.classId === String(cardData.classId)
        && card.dataset.sectionId === String(cardData.sectionId)
        && card.dataset.day === day
        && card.closest('.teacherwise-playground-dropzone')?.dataset.periodId === targetCell.dataset.periodId
    );
    const hasTeacherConflict = (targetCell, day, exceptCard = null) => [...targetCell.querySelectorAll('.teacherwise-playground-card')].some((card) =>
        card !== exceptCard && card.dataset.day === day
    );
    const rejectDrop = (cell, message) => {
        flashInvalidDrop(cell);
        notify(message, 'error');
    };

    const notify = (message, type = 'warning') => {
        if (window.toastr) toastr[type](message);
        else window.alert(message);
    };

    const bindTeacherRowDrag = (row) => {
        row.addEventListener('dragstart', (event) => {
            if (event.target.closest('.teacherwise-playground-card, button')) {
                event.stopPropagation();
                return;
            }

            draggedTeacherRow = row;
            draggedTeacherRowOriginalIndex = [...row.parentElement.children].indexOf(row);
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('application/x-teacher-row', row.dataset.teacherId);
            row.classList.add('is-dragging');
        });

        row.addEventListener('dragover', (event) => {
            if (!draggedTeacherRow || draggedTeacherRow === row) return;

            event.preventDefault();
            const after = event.clientY > row.getBoundingClientRect().top + row.getBoundingClientRect().height / 2;
            row.parentElement.insertBefore(draggedTeacherRow, after ? row.nextSibling : row);
            document.querySelectorAll('.teacherwise-playground-row').forEach((item) => item.classList.toggle('is-drag-over', item === row));
        });

        row.addEventListener('dragend', () => {
            if (draggedTeacherRow === row && draggedTeacherRowOriginalIndex !== [...row.parentElement.children].indexOf(row)) {
                orderChanged = true;
                markDirty();
            }
            row.classList.remove('is-dragging');
            document.querySelectorAll('.teacherwise-playground-row').forEach((item) => item.classList.remove('is-drag-over'));
            draggedTeacherRow = null;
            draggedTeacherRowOriginalIndex = null;
        });
    };

    document.querySelectorAll('.teacherwise-playground-row').forEach(bindTeacherRowDrag);

    const selectedDays = () => modalDays.filter((button) => !button.disabled && button.classList.contains('is-selected')).map((button) => button.dataset.day);
    const setSelectedDays = (days) => {
        const selected = new Set(days);
        modalDays.forEach((button) => {
            const active = selected.has(button.dataset.day);
            button.classList.toggle('is-selected', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        syncModalSelectAll();
    };

    const setOccupiedDays = (occupiedDays) => {
        modalDays.forEach((button) => {
            const occupied = occupiedDays.has(button.dataset.day);
            button.disabled = occupied;
            button.classList.toggle('is-unavailable', occupied);
            if (occupied) {
                button.classList.remove('is-selected');
                button.setAttribute('aria-pressed', 'false');
                button.title = 'This teacher already has a routine on this day in this period';
            } else {
                button.removeAttribute('title');
            }
        });
        syncModalSelectAll();
    };

    const cardTemplate = (data, day) => {
        const card = document.createElement('div');
        card.className = 'teacherwise-playground-card is-changed';
        card.draggable = true;
        card.dataset.routineId = `new-${Date.now()}-${Math.random().toString(36).slice(2)}`;
        card.dataset.clientOnly = '1';
        card.dataset.day = day;
        card.dataset.periodId = data.periodId;
        card.dataset.subjectId = data.subjectId;
        card.dataset.classId = data.classId;
        card.dataset.sectionId = data.sectionId;
        card.dataset.subjectName = data.subjectName;
        card.dataset.sectionLabel = `${data.className} - ${data.sectionName}`;
        card.innerHTML = `<span class="tw-day-label"></span><button type="button" class="teacherwise-card-remove" title="Remove lesson" aria-label="Remove lesson"><i class="fas fa-times" aria-hidden="true"></i></button>`;
        card.querySelector('.tw-day-label').textContent = day.slice(0, 3);
        bindCardDrag(card);
        return card;
    };

    const bindCardDrag = (card) => {
        card.addEventListener('dragstart', (event) => {
            if (event.target.closest('button')) { event.preventDefault(); return; }
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.dataset.routineId);
            card.classList.add('is-dragging');
        });
        card.addEventListener('dragend', () => card.classList.remove('is-dragging'));
    };

    document.querySelectorAll('.teacherwise-playground-card').forEach(bindCardDrag);
    refreshStats();

    board.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.teacherwise-card-remove');
        if (!removeButton) return;
        event.preventDefault();
        const card = removeButton.closest('.teacherwise-playground-card');
        Swal.fire({
            title: 'Remove routine?',
            text: 'This routine will be removed from the draft. Save the playground to apply the change.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, remove it',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            focusCancel: true,
        }).then((result) => {
            if (!result.isConfirmed) return;
            if (card?.dataset.clientOnly !== '1' && card?.dataset.routineId) {
                deletedRoutineIds.add(Number(card.dataset.routineId));
            }
            if (card) detachCard(card);
            markDirty();
        });
    });

    // Tap-to-move: tap a day pill to pick the lesson up, then tap the period it should go to.
    board.addEventListener('click', (event) => {
        const card = event.target.closest('.teacherwise-playground-card');
        if (!card || event.target.closest('.teacherwise-card-remove') || armedSource) return;
        if (armedCard && armedCard !== card) return; // lands on the cell handler as a move
        if (armedCard === card) { disarm(); return; }
        event.stopPropagation();
        disarm();
        armedCard = card;
        card.classList.add('is-armed');
        document.body.classList.add('tw-is-armed');
        if (armedVerb) armedVerb.textContent = armedVerb.dataset.move;
        if (armedName) armedName.textContent = `${card.dataset.subjectName} (${card.dataset.day.slice(0, 3)})`;
        if (armedBar) armedBar.hidden = false;
    });

    // Up/down buttons reorder teacher rows where dragging a row is not practical.
    board.addEventListener('click', (event) => {
        const button = event.target.closest('.tw-row-btn');
        if (!button) return;
        event.stopPropagation();
        const row = button.closest('.teacherwise-playground-row');
        const step = Number(button.dataset.step);
        let sibling = step < 0 ? row.previousElementSibling : row.nextElementSibling;
        while (sibling && (sibling.hidden || !sibling.classList.contains('teacherwise-playground-row'))) {
            sibling = step < 0 ? sibling.previousElementSibling : sibling.nextElementSibling;
        }
        if (!sibling) return;
        row.parentElement.insertBefore(row, step < 0 ? sibling : sibling.nextSibling);
        orderChanged = true;
        markDirty();
        row.scrollIntoView({ block: 'nearest' });
        button.focus();
    });

    // Class routine print/PDF follow the class and section picked in the strip.
    const syncClassRoutineLinks = () => {
        const section = document.querySelector('.teacherwise-section-tab.is-selected');
        ['tw-class-print', 'tw-class-pdf'].forEach((id) => {
            const link = document.getElementById(id);
            if (!link) return;
            if (!section) {
                link.setAttribute('href', '#');
                link.setAttribute('aria-disabled', 'true');
                link.title = 'Choose a class and section in the strip first';
                return;
            }
            const params = new URLSearchParams({
                academic_session_id: document.getElementById('teacherwise-playground')?.dataset.sessionId || '',
                school_class_id: section.dataset.classId || '',
                section_id: section.dataset.sectionId,
                view: 'timetable',
            });
            link.setAttribute('href', `${link.dataset.route}?${params}`);
            link.removeAttribute('aria-disabled');
            link.title = '';
        });
    };
    document.addEventListener('click', (event) => {
        const link = event.target.closest('[aria-disabled="true"][id^="tw-class-"]');
        if (link) { event.preventDefault(); notify('Choose a class and section in the strip first.'); }
    }, true);

    document.querySelectorAll('.teacherwise-class-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            const classId = tab.dataset.classId;
            document.querySelectorAll('.teacherwise-class-tab').forEach((item) => item.setAttribute('aria-selected', item === tab ? 'true' : 'false'));
            document.querySelectorAll('.teacherwise-section-options, .teacherwise-subject-options').forEach((panel) => { panel.hidden = panel.dataset.classId !== classId; });
            document.querySelectorAll('.teacherwise-section-tab').forEach((item) => item.classList.remove('is-selected'));
            document.querySelectorAll('.teacherwise-subject-options').forEach((panel) => { panel.hidden = true; });
            document.querySelectorAll('.tw-class-item').forEach((item) => item.classList.toggle('is-open', item.dataset.classId === classId));
            paletteEmpty.hidden = false;
            syncClassRoutineLinks();
            // A class with a single section needs no second click.
            const sectionTabs = tab.parentElement.querySelectorAll('.teacherwise-section-tab');
            if (sectionTabs.length === 1) sectionTabs[0].click();
        });
    });

    document.querySelectorAll('.teacherwise-section-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.teacherwise-section-tab').forEach((item) => item.classList.toggle('is-selected', item === tab));
            document.querySelectorAll('.teacherwise-subject-options').forEach((panel) => { panel.hidden = panel.dataset.classId !== tab.dataset.classId; });
            paletteEmpty.hidden = true;
            syncClassRoutineLinks();
        });
    });

    document.querySelector('.teacherwise-class-tab')?.click();

    const subjectPayload = (source) => {
        const section = document.querySelector('.teacherwise-section-tab.is-selected');
        if (!section) return null;
        return {
            type: 'subject',
            subjectId: source.dataset.subjectId,
            subjectName: source.dataset.subjectName,
            classId: source.dataset.classId,
            className: source.dataset.className,
            sectionId: section.dataset.sectionId,
            sectionName: section.textContent.trim(),
        };
    };

    // Tap-to-place: touch screens have no reliable drag and drop, so a tapped subject is "armed"
    // and the next tapped period cell opens the same Place-subject dialog a drop would.
    const armedBar = document.getElementById('tw-armed-bar');
    const armedName = document.getElementById('tw-armed-name');
    const armedVerb = document.getElementById('tw-armed-verb');
    let armedSource = null;
    let armedCard = null;
    const disarm = () => {
        armedSource?.classList.remove('is-armed');
        armedCard?.classList.remove('is-armed');
        armedSource = null;
        armedCard = null;
        document.body.classList.remove('tw-is-armed');
        if (armedBar) armedBar.hidden = true;
    };
    document.getElementById('tw-armed-cancel')?.addEventListener('click', disarm);
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && (armedSource || armedCard)) disarm(); });

    document.querySelectorAll('.teacherwise-subject-source').forEach((source) => {
        source.addEventListener('dragstart', (event) => {
            const data = subjectPayload(source);
            if (!data) {
                event.preventDefault();
                notify('Select a section before placing a subject.');
                return;
            }
            event.dataTransfer.effectAllowed = 'copy';
            event.dataTransfer.setData('text/plain', JSON.stringify(data));
        });
        source.addEventListener('click', () => {
            if (armedSource === source) { disarm(); return; }
            if (!subjectPayload(source)) { notify('Select a section before placing a subject.'); return; }
            disarm();
            armedSource = source;
            source.classList.add('is-armed');
            document.body.classList.add('tw-is-armed');
            if (armedVerb) armedVerb.textContent = armedVerb.dataset.place;
            if (armedName) armedName.textContent = source.dataset.subjectName;
            if (armedBar) armedBar.hidden = false;
        });
    });

    const moveCard = (cell, card) => {
        const sourceCell = card.closest('.teacherwise-playground-dropzone');
        if (sourceCell === cell) return false;
        if (hasTeacherConflict(cell, card.dataset.day, card)) {
            rejectDrop(cell, 'This teacher already has a routine on the same day and period.');
            return false;
        }
        if (hasSectionConflict(card.dataset, cell, card.dataset.day, card)) {
            rejectDrop(cell, 'A section can have only one routine in the same period and day.');
            return false;
        }
        placeCard(cell, card);
        card.classList.add('is-changed');
        markDirty();
        return true;
    };

    const openPlaceDialog = (cell, data) => {
        const occupiedDays = new Set([...cell.querySelectorAll('.teacherwise-playground-card')].map((card) => card.dataset.day));
        if (occupiedDays.size >= modalDays.length) {
            rejectDrop(cell, 'This teacher already has routines on all available days in this period.');
            return;
        }
        pendingSubject = {...data, periodId: cell.dataset.periodId, cell};
        modalSubject.replaceChildren(
            Object.assign(document.createElement('span'), { textContent: data.subjectName }),
            Object.assign(document.createElement('small'), { textContent: `${data.className} - ${data.sectionName}` }),
        );
        modalContext.textContent = cell.closest('tr')?.querySelector('.tw-teacher-name')?.textContent.trim() || 'Teacher';
        const periodHead = board.querySelectorAll('.tw-head-period')[cell.cellIndex - 1];
        modalPeriod.textContent = periodHead ? `${periodHead.querySelector('span').textContent} · ${periodHead.querySelector('small').textContent}` : '';
        setSelectedDays([]);
        setOccupiedDays(occupiedDays);
        subjectModal.modal('show');
    };

    document.querySelectorAll('.teacherwise-playground-dropzone').forEach((cell) => {
        cell.addEventListener('click', (event) => {
            if (armedCard && !event.target.closest('button, a')) {
                const card = armedCard;
                if (moveCard(cell, card)) disarm();
                return;
            }
            if (!armedSource || event.target.closest('button, a')) return;
            const data = subjectPayload(armedSource);
            if (!data) { disarm(); return; }
            openPlaceDialog(cell, data);
        });
        cell.addEventListener('dragover', (event) => {
            event.preventDefault();
            cell.classList.add('is-over');
        });
        cell.addEventListener('dragleave', (event) => {
            if (!cell.contains(event.relatedTarget)) cell.classList.remove('is-over');
        });
        cell.addEventListener('drop', (event) => {
            event.preventDefault();
            cell.classList.remove('is-over');
            const payload = event.dataTransfer.getData('text/plain');
            let data;
            try { data = JSON.parse(payload); } catch { data = null; }
            if (data?.type === 'subject') {
                openPlaceDialog(cell, data);
                return;
            }
            const card = document.querySelector(`.teacherwise-playground-card[data-routine-id="${CSS.escape(payload)}"]`);
            if (card) moveCard(cell, card);
        });
    });

    modalDays.forEach((button) => button.addEventListener('click', () => {
        button.classList.toggle('is-selected');
        button.setAttribute('aria-pressed', button.classList.contains('is-selected') ? 'true' : 'false');
        syncModalSelectAll();
    }));

    modalSelectAll?.addEventListener('change', () => {
        modalDays.forEach((button) => {
            if (button.disabled) return;
            button.classList.toggle('is-selected', modalSelectAll.checked);
            button.setAttribute('aria-pressed', modalSelectAll.checked ? 'true' : 'false');
        });
        syncModalSelectAll();
    });

    document.getElementById('teacherwise-modal-add')?.addEventListener('click', () => {
        if (!pendingSubject) return;
        const days = selectedDays();
        if (!days.length) { notify('Select at least one teaching day.'); return; }
        for (const day of days) {
            if (hasTeacherConflict(pendingSubject.cell, day)) {
                rejectDrop(pendingSubject.cell, 'This teacher already has a routine on the same day and period.');
                return;
            }
            if (hasSectionConflict(pendingSubject, pendingSubject.cell, day)) {
                rejectDrop(pendingSubject.cell, 'A section can have only one routine in the same period and day.');
                return;
            }
        }
        days.forEach((day) => placeCard(pendingSubject.cell, cardTemplate(pendingSubject, day)));
        markDirty();
        pendingSubject = null;
        subjectModal.modal('hide');
    });

    saveButton?.addEventListener('click', async () => {
        const originalHtml = saveButton.innerHTML;
        saveButton.disabled = true;
        saveButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Saving...';
        const items = [...document.querySelectorAll('.teacherwise-playground-card')].map((card) => {
            const cell = card.closest('.teacherwise-playground-dropzone');
            return {
                id: card.dataset.clientOnly === '1' ? null : Number(card.dataset.routineId),
                teacher_id: cell.dataset.teacherId || null,
                time_schedule_id: Number(cell.dataset.periodId),
                subject_id: Number(card.dataset.subjectId),
                school_class_id: Number(card.dataset.classId),
                section_id: Number(card.dataset.sectionId),
                day: card.dataset.day,
            };
        });
        const teacherOrder = [...document.querySelectorAll('.teacherwise-playground-row')]
            .map((row) => Number(row.dataset.teacherId))
            .filter(Boolean);

        try {
            const response = await fetch(board.dataset.saveUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                body: JSON.stringify({academic_session_id: Number(board.dataset.sessionId), teacher_order: teacherOrder, items, deleted_routine_ids: [...deletedRoutineIds]}),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'The teacherwise routine could not be saved.');
            dirty = false;
            if (window.toastr) toastr.success(result.message || 'Teacherwise routine saved successfully.');
            window.setTimeout(() => window.location.reload(), 450);
        } catch (error) {
            if (window.toastr) toastr.error(error.message);
            else window.alert(error.message);
        } finally {
            saveButton.disabled = false;
            saveButton.innerHTML = originalHtml;
        }
    });

    resetButton?.addEventListener('click', () => {
        if (!dirty || window.confirm('Discard all unsaved teacherwise changes?')) window.location.reload();
    });

    // The session picker is a select2 control, so listen with jQuery.
    $('#teacherwise-session-select').on('change', function () { this.form.submit(); });

    const teachersModal = document.getElementById('teacherwise-teachers-modal');
    if (teachersModal) {
        const toggles = [...teachersModal.querySelectorAll('.teacherwise-teacher-toggle')];
        const countLabel = document.getElementById('teacherwise-teachers-count');
        const teachersSaveButton = document.getElementById('teacherwise-teachers-save');
        const updateCount = () => {
            countLabel.textContent = `${toggles.filter((toggle) => toggle.checked).length} of ${toggles.length} shown`;
        };
        toggles.forEach((toggle) => toggle.addEventListener('change', updateCount));
        document.getElementById('teacherwise-teachers-all')?.addEventListener('click', () => { toggles.forEach((toggle) => { toggle.checked = true; }); updateCount(); });
        document.getElementById('teacherwise-teachers-none')?.addEventListener('click', () => { toggles.forEach((toggle) => { toggle.checked = false; }); updateCount(); });
        updateCount();

        teachersSaveButton?.addEventListener('click', async () => {
            if (dirty && !window.confirm('Saving the teacher list reloads the page and discards unsaved routine changes. Continue?')) return;
            const originalHtml = teachersSaveButton.innerHTML;
            teachersSaveButton.disabled = true;
            teachersSaveButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Saving...';
            try {
                const response = await fetch(teachersModal.dataset.saveUrl, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                    body: JSON.stringify({visible_teacher_ids: toggles.filter((toggle) => toggle.checked).map((toggle) => Number(toggle.value))}),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(result.message || 'The teacher list could not be saved.');
                dirty = false;
                if (window.toastr) toastr.success(result.message || 'Teacher list updated.');
                window.setTimeout(() => window.location.reload(), 450);
            } catch (error) {
                if (window.toastr) toastr.error(error.message);
                else window.alert(error.message);
                teachersSaveButton.disabled = false;
                teachersSaveButton.innerHTML = originalHtml;
            }
        });
    }

    window.addEventListener('beforeunload', (event) => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
});
</script>
@endif
@endsection
