@extends('layouts.master')

@section('styles')
    <style>
        .students-directory {
            width: 100%;
        }

        .students-directory .students-page-shell {
            width: 100%;
            padding: 0.25rem 0 1.5rem;
        }

        .students-directory .students-page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .students-directory .students-title {
            margin: 0;
            font-size: 2rem;
            line-height: 1.1;
            font-weight: 700;
            color: #111827;
            letter-spacing: -0.03em;
        }

        .students-directory .students-subtitle {
            margin: 0.35rem 0 0;
            font-size: 0.95rem;
            color: #6b7280;
        }

        .students-directory .students-directory-subtitle {
            margin-top: 2px;
            font-size: 12px;
            line-height: 1.4;
            color: #6b7280;
        }

        .students-directory .students-toolbar {
            background: #ffffff;
            border: 1px solid #e7e5e4;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
            padding: 0.9rem;
            margin-bottom: 1rem;
        }

        .students-directory .students-filter-form {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .students-directory .students-filter-row {
            display: grid;
            grid-template-columns: minmax(220px, 2.2fr) repeat(5, minmax(120px, 1fr)) auto auto;
            gap: 0.75rem;
            align-items: center;
        }

        .students-directory .students-filter-row > * {
            min-width: 0;
        }

        .students-directory .students-search-field {
            position: relative;
        }

        .students-directory .students-search-field i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 0.88rem;
            pointer-events: none;
        }

        .students-directory .students-search-input,
        .students-directory .students-filter-select,
        .students-directory .students-filter-input {
            width: 100%;
            min-height: 46px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #111827;
            font-size: 0.92rem;
            box-shadow: none;
        }

        .students-directory .students-search-input {
            padding-left: 2.5rem;
        }

        .students-directory .students-search-input:focus,
        .students-directory .students-filter-select:focus,
        .students-directory .students-filter-input:focus {
            border-color: #cbd5e1;
            box-shadow: 0 0 0 4px rgba(15, 23, 42, 0.05);
        }

        .students-directory .students-filter-actions {
            display: inline-flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.65rem;
            flex-wrap: wrap;
        }

        .students-directory .students-filter-actions--submit {
            justify-content: flex-start;
        }

        .students-directory .students-more-filters {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #fff;
            color: #374151;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 0.7rem 0.95rem;
            white-space: nowrap;
        }

        .students-directory .students-more-filters:hover {
            background: #f8fafc;
            color: #111827;
        }

        .students-directory .students-filter-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.35rem;
            height: 1.35rem;
            padding: 0 0.35rem;
            border-radius: 999px;
            background: #111827;
            color: #fff;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .students-directory .students-advanced-filters {
            display: none;
            border-top: 1px solid #f1f5f9;
            padding-top: 0.9rem;
        }

        .students-directory .students-advanced-filters:not(.hidden) {
            display: block;
        }

        .students-directory .students-advanced-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .students-directory .students-advanced-grid > * {
            min-width: 0;
        }

        .students-directory .students-filter-group label {
            display: block;
            margin-bottom: 0.35rem;
            font-size: 0.77rem;
            font-weight: 700;
            color: #6b7280;
        }

        .students-directory .students-filter-group--wide {
            grid-column: span 2;
        }

        .students-directory .students-pdf-panel {
            margin-top: 0.35rem;
            border: 1px solid #dbe4f0;
            border-radius: 12px;
            padding: 1rem 1rem 1.1rem;
            background: linear-gradient(180deg, #ffffff 0%, #fbfcfe 100%);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }

        .students-directory .students-pdf-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .students-directory .students-pdf-copy {
            min-width: 0;
        }

        .students-directory .students-pdf-title {
            margin: 0;
            font-size: 0.98rem;
            font-weight: 700;
            color: #111827;
        }

        .students-directory .students-pdf-subtitle {
            display: block;
            margin-top: 0.25rem;
            font-size: 0.83rem;
            line-height: 1.45;
        }

        .students-directory .students-pdf-toggle {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding-top: 0.1rem;
            white-space: nowrap;
            font-size: 0.9rem;
            font-weight: 700;
            color: #334155;
        }

        .students-directory .students-pdf-toggle .form-check-input {
            margin-top: 0;
        }

        .students-directory .students-pdf-checks {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.95rem 1rem;
        }

        .students-directory .students-pdf-option {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            margin: 0;
            min-width: 0;
        }

        .students-directory .students-pdf-option .form-check-input {
            flex: 0 0 auto;
            margin-top: 0.1rem;
            margin-left: 0;
        }

        .students-directory .students-pdf-panel .form-check-input {
            appearance: none;
            -webkit-appearance: none;
            width: 1.05rem;
            height: 1.05rem;
            border: 2px solid #111111;
            border-radius: 999px;
            background-color: #ffffff;
            background-repeat: no-repeat;
            background-position: center;
            background-size: 0.72rem 0.72rem;
            box-shadow: none;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .students-directory .students-pdf-panel .form-check-input:checked {
            background-color: #111111;
            border-color: #111111;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none'%3E%3Cpath d='M6.2 11.2 2.9 8l-1.1 1.1 4.4 4.4L14.2 5.5 13.1 4.4 6.2 11.2Z' fill='%23ffffff'/%3E%3C/svg%3E");
        }

        .students-directory .students-pdf-panel .form-check-input:focus {
            outline: none;
            box-shadow: 0 0 0 4px rgba(17, 17, 17, 0.12);
        }

        .students-directory .students-pdf-panel .form-check-input:hover {
            border-color: #000000;
        }

        .students-directory .students-pdf-option .form-check-label {
            margin-bottom: 0;
            font-size: 0.88rem;
            font-weight: 600;
            color: #1f2937;
        }

        .students-directory .students-table-shell {
            background: #fff;
            border: 1px solid #e7e5e4;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
            overflow: hidden;
        }

        .students-directory .students-table-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem 1rem 0.85rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .students-directory .students-table-title {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 700;
            color: #111827;
        }

        .students-directory .students-table-meta {
            margin-top: 0.2rem;
            font-size: 0.88rem;
            color: #6b7280;
        }

        .students-directory .students-count-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.7rem;
            height: 1.7rem;
            padding: 0 0.5rem;
            margin-left: 0.4rem;
            border-radius: 999px;
            background: #f3f4f6;
            color: #111827;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .students-directory .students-header-actions {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
        }

        .students-directory .students-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-height: 44px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.88rem;
            padding: 0.7rem 1rem;
            box-shadow: none;
        }

        .students-directory .students-action-btn.btn-dark {
            background: #111111;
            border-color: #111111;
        }

        .students-directory .students-action-btn.btn-outline-secondary {
            border-color: #d6d3d1;
            color: #374151;
            background: #fff;
        }

        .students-directory .students-action-btn.btn-outline-secondary:hover {
            background: #f8fafc;
            color: #111827;
        }

        .students-directory .students-pdf-action i {
            color: var(--c-danger);
        }

        .students-directory .students-group-row td {
            padding: 0.75rem 1rem;
            font-size: 0.84rem;
            font-weight: 700;
            color: #1f2937;
            background: #f8fafc;
            border-bottom: 1px solid #e5e7eb;
        }

        .students-directory .students-group-row--section td {
            padding-left: 1.3rem;
            background: #f9fafb;
        }

        .students-directory .students-group-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 0.5rem;
            padding: 0.22rem 0.55rem;
            border-radius: 999px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .students-directory .students-group-badge--section {
            background: #e0f2fe;
            color: #0369a1;
        }

        .students-directory .students-group-meta {
            margin-left: 0.5rem;
            color: #6b7280;
            font-size: 0.78rem;
            font-weight: 600;
        }

        .students-directory .students-serial {
            color: #6b7280;
            font-weight: 600;
            width: 56px;
        }

        .students-directory .student-row-main {
            display: flex;
            align-items: flex-start;
            gap: 0.85rem;
            min-width: 420px;
        }

        .students-directory .student-avatar {
            width: 72px;
            height: 96px;
            border-radius: 14px;
            background: linear-gradient(135deg, #111827 0%, #374151 100%);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            font-weight: 700;
            flex-shrink: 0;
        }

        .students-directory img.student-avatar {
            object-fit: contain;
            background: #f8fafc;
            padding: 2px;
        }

        .students-directory .student-name {
            font-size: 0.96rem;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }

        .students-directory .student-subline,
        .students-directory .student-meta-stack,
        .students-directory .student-contact-stack,
        .students-directory .student-guardian-stack {
            display: flex;
            flex-direction: column;
            gap: 0.28rem;
        }

        .students-directory .student-subline {
            color: #6b7280;
            font-size: 0.83rem;
        }

        .students-directory .student-inline-meta,
        .students-directory .student-meta-item,
        .students-directory .student-contact-item {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            color: #6b7280;
            font-size: 0.82rem;
        }

        .students-directory .student-inline-meta i,
        .students-directory .student-meta-item i,
        .students-directory .student-contact-item i {
            color: #9ca3af;
            width: 14px;
            text-align: center;
        }

        .students-directory .student-chip {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.24rem 0.55rem;
            font-size: 0.72rem;
            font-weight: 700;
            line-height: 1.2;
            white-space: nowrap;
        }

        .students-directory .student-chip--dark {
            background: #111827;
            color: #fff;
        }

        .students-directory .student-chip--light {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
        }

        .students-directory .student-chip--info {
            background: #eef2ff;
            color: #4338ca;
        }

        .students-directory .student-chip--success {
            background: #ecfdf5;
            color: #047857;
        }

        .students-directory .student-chip--warning {
            background: #fff7ed;
            color: #c2410c;
        }

        .students-directory .student-status-cell {
            width: 100px;
            text-align: center;
        }

        .students-directory .student-status-form {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .students-directory .student-switch {
            position: relative;
            display: inline-flex;
            align-items: center;
        }

        .students-directory .student-switch input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .students-directory .student-switch-track {
            position: relative;
            width: 46px;
            height: 26px;
            border-radius: 999px;
            background: #e5e7eb;
            transition: background-color 0.2s ease;
            cursor: pointer;
            display: inline-block;
        }

        .students-directory .student-switch-track::after {
            content: "";
            position: absolute;
            top: 3px;
            left: 3px;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            background: #fff;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.15);
            transition: transform 0.2s ease;
        }

        .students-directory .student-switch input:checked + .student-switch-track {
            background: #111827;
        }

        .students-directory .student-switch input:checked + .student-switch-track::after {
            transform: translateX(20px);
        }

        .students-directory .students-empty {
            padding: 3.25rem 1rem;
            text-align: center;
            color: #6b7280;
        }

        .students-directory .students-empty i {
            font-size: 2.6rem;
            color: #cbd5e1;
            margin-bottom: 0.9rem;
        }

        .students-directory .students-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1rem;
            border-top: 1px solid #f1f5f9;
            color: #6b7280;
            font-size: 0.9rem;
        }

        .students-directory .students-pagination nav {
            margin: 0;
        }

        .students-directory .students-pagination .pagination {
            margin: 0;
            gap: 0.35rem;
            flex-wrap: wrap;
        }

        .students-directory .students-pagination .page-link {
            border: 1px solid #e5e7eb;
            color: #374151;
            border-radius: 10px !important;
            min-width: 38px;
            text-align: center;
            box-shadow: none;
        }

        .students-directory .students-pagination .page-item.active .page-link {
            background: #111827;
            border-color: #111827;
            color: #fff;
        }

        @media (max-width: 1199.98px) {
            .students-directory .students-filter-row {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .students-directory .students-filter-actions {
                justify-content: flex-start;
            }

            .students-directory .students-advanced-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .students-directory .students-pdf-checks {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 767.98px) {
            /* One 12px gutter inside the card, lined up with the card title,
               instead of card body + list wrapper + group box padding stacked. */
            .content-wrapper .students-directory .card .card-body.students-card-body {
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            .students-directory .students-mobile-list {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }

            .students-directory .students-mobile-section {
                padding: 0.5rem !important;
            }

            .students-directory .students-card-header {
                flex-direction: column;
                align-items: stretch;
                gap: 0.85rem;
            }

            .students-directory .students-card-copy {
                width: 100%;
            }

            .students-directory .students-page-header,
            .students-directory .students-table-header,
            .students-directory .students-footer,
            .students-directory .students-pdf-header {
                flex-direction: column;
                align-items: stretch;
            }

            .students-directory .students-title {
                font-size: 1.6rem;
            }

            .students-directory .students-filter-row,
            .students-directory .students-advanced-grid {
                grid-template-columns: 1fr;
            }

            /* Phones: keep search + actions visible; the selects open with the Filters button. */
            .students-directory .students-filter-form:not(.is-mobile-filters-open) .students-filter-row > .students-filter-select,
            .students-directory .students-filter-form:not(.is-mobile-filters-open) .students-filter-row > .students-filter-select + .select2-container {
                display: none !important;
            }

            .students-directory .students-filter-actions--submit {
                flex-direction: row;
            }

            .students-directory .students-filter-actions--submit > * {
                flex: 1 1 0;
            }

            .students-directory .students-filter-form:not(.is-mobile-filters-open) .students-advanced-filters {
                display: none !important;
            }

            .students-directory .students-filter-row {
                grid-template-columns: 1fr 1fr;
            }

            .students-directory .students-filter-row > .students-search-field {
                grid-column: 1 / -1;
            }

            .students-directory .students-filter-form.is-mobile-filters-open .students-filter-row > .students-filter-select,
            .students-directory .students-filter-form.is-mobile-filters-open .students-filter-row > .select2-container {
                grid-column: 1 / -1;
                width: 100% !important;
            }

            .students-directory .students-pdf-checks {
                grid-template-columns: 1fr;
            }

            .students-directory .students-filter-group--wide {
                grid-column: span 1;
            }

            .students-directory .students-header-actions,
            .students-directory .students-filter-actions {
                width: 100%;
            }

            .students-directory .students-header-actions > *,
            .students-directory .students-filter-actions > * {
                width: 100%;
                justify-content: center;
            }
        }

        html[data-theme='dark'] .students-directory {
            color: #e2e8f0;
        }

        html[data-theme='dark'] .students-directory .students-title,
        html[data-theme='dark'] .students-directory .students-table-title,
        html[data-theme='dark'] .students-directory .students-pdf-title,
        html[data-theme='dark'] .students-directory .student-name {
            color: #f8fafc;
        }

        html[data-theme='dark'] .students-directory .students-directory-subtitle {
            color: #cbd5e1;
        }

        html[data-theme='dark'] .students-directory .students-subtitle,
        html[data-theme='dark'] .students-directory .students-table-meta,
        html[data-theme='dark'] .students-directory .students-pdf-subtitle,
        html[data-theme='dark'] .students-directory .students-footer,
        html[data-theme='dark'] .students-directory .student-subline,
        html[data-theme='dark'] .students-directory .student-inline-meta,
        html[data-theme='dark'] .students-directory .student-meta-item,
        html[data-theme='dark'] .students-directory .student-contact-item,
        html[data-theme='dark'] .students-directory .students-filter-group label {
            color: #94a3b8;
        }

        html[data-theme='dark'] .students-directory .students-toolbar,
        html[data-theme='dark'] .students-directory .students-table-shell,
        html[data-theme='dark'] .students-directory .students-pdf-panel {
            background: linear-gradient(180deg, rgba(17, 24, 39, 0.98) 0%, rgba(15, 23, 42, 0.96) 100%);
            border-color: rgba(148, 163, 184, 0.18);
            box-shadow: 0 10px 24px rgba(2, 6, 23, 0.26);
        }

        html[data-theme='dark'] .students-directory .students-table-header,
        html[data-theme='dark'] .students-directory .students-footer {
            border-color: rgba(148, 163, 184, 0.14);
        }

        html[data-theme='dark'] .students-directory .students-advanced-filters {
            border-top-color: rgba(148, 163, 184, 0.14);
        }

        html[data-theme='dark'] .students-directory .students-search-input,
        html[data-theme='dark'] .students-directory .students-filter-select,
        html[data-theme='dark'] .students-directory .students-filter-input {
            border-color: rgba(148, 163, 184, 0.2);
            background: rgba(15, 23, 42, 0.96);
            color: #e2e8f0;
        }

        html[data-theme='dark'] .students-directory .students-search-input::placeholder,
        html[data-theme='dark'] .students-directory .students-filter-input::placeholder {
            color: #94a3b8;
        }

        html[data-theme='dark'] .students-directory .students-search-field i,
        html[data-theme='dark'] .students-directory .student-inline-meta i,
        html[data-theme='dark'] .students-directory .student-meta-item i,
        html[data-theme='dark'] .students-directory .student-contact-item i {
            color: #94a3b8;
        }

        html[data-theme='dark'] .students-directory .students-search-input:focus,
        html[data-theme='dark'] .students-directory .students-filter-select:focus,
        html[data-theme='dark'] .students-directory .students-filter-input:focus {
            border-color: rgba(96, 165, 250, 0.35);
            box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.12);
        }

        html[data-theme='dark'] .students-directory .students-more-filters {
            border-color: rgba(148, 163, 184, 0.18);
            background: rgba(15, 23, 42, 0.96);
            color: #e2e8f0;
        }

        html[data-theme='dark'] .students-directory .students-more-filters:hover {
            background: #1e293b;
            color: #f8fafc;
        }

        html[data-theme='dark'] .students-directory .students-filter-count,
        html[data-theme='dark'] .students-directory .students-count-pill {
            background: #1e293b;
            color: #f8fafc;
        }

        html[data-theme='dark'] .students-directory .students-pdf-title {
            color: #f8fafc;
        }

        html[data-theme='dark'] .students-directory .students-pdf-subtitle {
            color: #94a3b8;
        }

        html[data-theme='dark'] .students-directory .students-pdf-toggle,
        html[data-theme='dark'] .students-directory .students-pdf-option .form-check-label {
            color: #e2e8f0;
        }

        html[data-theme='dark'] .students-directory .students-pdf-panel .form-check-input {
            background-color: rgba(15, 23, 42, 0.96);
            border-color: #64748b;
        }

        html[data-theme='dark'] .students-directory .students-pdf-panel .form-check-input:checked {
            background-color: #60a5fa;
            border-color: #60a5fa;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='none'%3E%3Cpath d='M6.2 11.2 2.9 8l-1.1 1.1 4.4 4.4L14.2 5.5 13.1 4.4 6.2 11.2Z' fill='%230b1220'/%3E%3C/svg%3E");
        }

        html[data-theme='dark'] .students-directory .students-pdf-panel .form-check-input:focus {
            box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.14);
        }

        html[data-theme='dark'] .students-directory .students-pdf-panel .form-check-input:hover {
            border-color: #93c5fd;
        }

        html[data-theme='dark'] .students-directory .students-group-row td {
            background: rgba(15, 23, 42, 0.96);
            border-bottom-color: rgba(148, 163, 184, 0.16);
            color: #e2e8f0;
        }

        html[data-theme='dark'] .students-directory .students-group-row--section td {
            background: rgba(15, 23, 42, 0.9);
        }

        html[data-theme='dark'] .students-directory .students-group-badge {
            background: rgba(96, 165, 250, 0.16);
            color: #bfdbfe;
        }

        html[data-theme='dark'] .students-directory .students-group-badge--section {
            background: rgba(14, 165, 233, 0.16);
            color: #bae6fd;
        }

        html[data-theme='dark'] .students-directory .students-group-meta {
            color: #94a3b8;
        }

        html[data-theme='dark'] .students-directory .student-chip--light {
            background: rgba(15, 23, 42, 0.94);
            border-color: rgba(148, 163, 184, 0.2);
            color: #e2e8f0;
        }

        html[data-theme='dark'] .students-directory .student-chip--dark {
            background: #e2e8f0;
            color: #0f172a;
        }

        html[data-theme='dark'] .students-directory .student-chip--info {
            background: rgba(96, 165, 250, 0.16);
            color: #bfdbfe;
        }

        html[data-theme='dark'] .students-directory .student-chip--success {
            background: rgba(34, 197, 94, 0.16);
            color: #bbf7d0;
        }

        html[data-theme='dark'] .students-directory .student-chip--warning {
            background: rgba(245, 158, 11, 0.16);
            color: #fde68a;
        }

        html[data-theme='dark'] .students-directory .student-switch-track {
            background: #334155;
        }

        html[data-theme='dark'] .students-directory .student-switch-track::after {
            background: #f8fafc;
        }

        html[data-theme='dark'] .students-directory .student-switch input:checked + .student-switch-track {
            background: #2563eb;
        }

        html[data-theme='dark'] .students-directory .students-action-btn.btn-dark {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        html[data-theme='dark'] .students-directory .students-action-btn.btn-outline-secondary {
            border-color: rgba(148, 163, 184, 0.28);
            background: rgba(15, 23, 42, 0.96);
            color: #e2e8f0;
        }

        html[data-theme='dark'] .students-directory .students-action-btn.btn-outline-secondary:hover {
            background: #1e293b;
            border-color: rgba(148, 163, 184, 0.36);
            color: #f8fafc;
        }

        html[data-theme='dark'] .students-directory .students-empty {
            color: #94a3b8;
        }

        html[data-theme='dark'] .students-directory .students-empty i {
            color: #64748b;
        }

        html[data-theme='dark'] .students-directory .students-pagination .page-link {
            background: rgba(15, 23, 42, 0.96);
            border-color: rgba(148, 163, 184, 0.2);
            color: #cbd5e1;
        }

        html[data-theme='dark'] .students-directory .students-pagination .page-item.active .page-link {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        /* ================================================================
           Student list table: dense, scannable rows. Colours come from the
           --be-* tokens in backend_style.css, so dark mode follows them.
           ================================================================ */
        .students-directory {
            --sl-accent: #2563eb;
            --sl-accent-soft: rgba(37, 99, 235, 0.08);
            --sl-class-bg: #f1f5f9;
            --sl-section-bg: #f8fafc;
        }

        html[data-theme='dark'] .students-directory,
        html.dark .students-directory {
            --sl-accent: #60a5fa;
            --sl-accent-soft: rgba(96, 165, 250, 0.12);
            --sl-class-bg: #172033;
            --sl-section-bg: #131c2e;
        }

        .content-wrapper .students-directory .students-card-body > .students-table-wrap {
            margin: 0;
            border: 0;
            border-top: 1px solid var(--be-border-soft);
            border-radius: 0;
        }

        .content-wrapper .students-directory table.students-table {
            min-width: 980px;
            font-size: 0.82rem;
        }

        .content-wrapper .students-directory table.students-table > thead > tr > th {
            padding: 0.6rem 0.85rem;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .content-wrapper .students-directory table.students-table > tbody > tr > td {
            padding: 0.7rem 0.85rem;
            vertical-align: middle;
        }

        .content-wrapper .students-directory table.students-table > :not(caption) > tr > :first-child {
            padding-left: 1.25rem;
        }

        .content-wrapper .students-directory table.students-table > :not(caption) > tr > :last-child {
            padding-right: 1.25rem;
        }

        /* Group bands */
        .content-wrapper .students-directory table.students-table > tbody > tr.students-group-row > td {
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
            background: var(--sl-class-bg);
            border-bottom: 1px solid var(--be-border-soft);
            color: var(--be-text-strong);
        }

        .content-wrapper .students-directory table.students-table > tbody > tr.students-group-row--class > td {
            box-shadow: inset 3px 0 0 var(--sl-accent);
            border-top: 1px solid var(--be-border);
        }

        .content-wrapper .students-directory table.students-table > tbody > tr.students-group-row--class:first-child > td {
            border-top: 0;
        }

        .content-wrapper .students-directory table.students-table > tbody > tr.students-group-row--section > td {
            background: var(--sl-section-bg);
            padding-left: 2.25rem;
        }

        .content-wrapper .students-directory table.students-table > tbody > tr.students-group-row:hover {
            background: transparent;
        }

        .students-directory .students-group-line {
            display: flex;
            align-items: baseline;
            gap: 0.5rem;
        }

        .students-directory .students-group-kicker {
            color: var(--be-text-muted);
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .students-directory .students-group-name {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--be-text-strong);
        }

        .students-directory .students-group-row--section .students-group-name {
            font-size: 0.84rem;
        }

        .content-wrapper .students-directory .students-group-meta {
            margin-left: 0.15rem;
            color: var(--be-text-muted);
            font-size: 0.74rem;
            font-weight: 500;
        }

        .content-wrapper .students-directory .students-group-meta::before {
            content: "·";
            margin-right: 0.5rem;
        }

        /* Rows */
        .content-wrapper .students-directory table.students-table .students-serial {
            width: 48px;
            color: var(--be-text-faint, var(--be-text-muted));
            font-size: 0.75rem;
            font-weight: 600;
        }

        .content-wrapper .students-directory table.students-table tr.is-checked-out > td:not(.students-col-actions):not(.student-status-cell) {
            opacity: 0.62;
        }

        .content-wrapper .students-directory .student-row-main {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 260px;
        }

        .content-wrapper .students-directory .student-avatar-link {
            flex-shrink: 0;
            line-height: 0;
        }

        .content-wrapper .students-directory table.students-table .student-avatar {
            width: 40px;
            height: 48px;
            border-radius: 10px;
            background: var(--sl-accent-soft);
            color: var(--sl-accent);
            font-size: 0.95rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: inset 0 0 0 1px var(--be-border-soft);
        }

        .content-wrapper .students-directory table.students-table img.student-avatar {
            object-fit: cover;
            object-position: top;
            padding: 0;
            background: var(--be-surface-sunken);
        }

        .students-directory .student-identity {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            column-gap: 0.4rem;
            row-gap: 0.1rem;
            min-width: 0;
        }

        .content-wrapper .students-directory a.student-name {
            color: var(--be-text-strong) !important;
            font-size: 0.88rem;
            font-weight: 700;
            line-height: 1.25;
            text-decoration: none;
        }

        .content-wrapper .students-directory a.student-name:hover {
            color: var(--sl-accent) !important;
        }

        .students-directory .student-name-bn {
            flex-basis: 100%;
            color: var(--be-text-secondary);
            font-size: 0.78rem;
            line-height: 1.3;
        }

        .students-directory .student-facts {
            flex-basis: 100%;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.15rem 0;
            margin-top: 0.15rem;
            color: var(--be-text-muted);
            font-size: 0.74rem;
        }

        .students-directory .student-facts > span + span::before {
            content: "·";
            margin: 0 0.4rem;
            color: var(--be-text-faint, var(--be-text-muted));
        }

        .students-directory .student-cid {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--be-text-secondary);
        }

        .students-directory .student-cid::before {
            content: "ID ";
            font-family: inherit;
            color: var(--be-text-muted);
            font-weight: 500;
        }

        .students-directory .student-blood {
            color: #dc2626;
            font-weight: 600;
        }

        html[data-theme='dark'] .students-directory .student-blood,
        html.dark .students-directory .student-blood {
            color: #f87171;
        }

        .students-directory .student-muted {
            display: block;
            color: var(--be-text-muted);
            font-size: 0.75rem;
            line-height: 1.4;
        }

        .students-directory .student-roll {
            display: inline-flex;
            align-items: baseline;
            gap: 0.3rem;
            margin-bottom: 0.15rem;
            color: var(--be-text-strong);
            font-size: 0.95rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .students-directory .student-roll small {
            color: var(--be-text-muted);
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .content-wrapper .students-directory a.student-phone,
        .content-wrapper .students-directory a.student-email {
            display: flex;
            align-items: baseline;
            gap: 0.45rem;
            color: var(--be-text) !important;
            font-size: 0.8rem;
            line-height: 1.55;
            font-variant-numeric: tabular-nums;
            text-decoration: none;
            white-space: nowrap;
        }

        .content-wrapper .students-directory a.student-phone:hover,
        .content-wrapper .students-directory a.student-email:hover {
            color: var(--sl-accent) !important;
        }

        .students-directory .student-phone-label {
            min-width: 3.6rem;
            color: var(--be-text-muted);
            font-size: 0.7rem;
            font-weight: 600;
        }

        .content-wrapper .students-directory a.student-email {
            display: block;
            max-width: 220px;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--be-text-secondary) !important;
            font-size: 0.75rem;
        }

        .students-directory .students-col-guardian .student-chip {
            margin-bottom: 0.2rem;
        }

        .students-directory .student-guardian-name {
            display: block;
            color: var(--be-text);
            font-size: 0.8rem;
            font-weight: 600;
        }

        .students-directory .student-added {
            font-size: 0.7rem;
        }

        /* Chips: soft tints that work on both themes */
        .content-wrapper .students-directory table.students-table .student-chip {
            padding: 0.14rem 0.5rem;
            border: 0;
            font-size: 0.68rem;
            font-weight: 700;
        }

        .content-wrapper .students-directory table.students-table .student-chip--info { background: rgba(79, 70, 229, 0.1); color: #4338ca; }
        .content-wrapper .students-directory table.students-table .student-chip--success { background: rgba(5, 150, 105, 0.1); color: #047857; }
        .content-wrapper .students-directory table.students-table .student-chip--warning { background: rgba(234, 88, 12, 0.1); color: #c2410c; }

        html[data-theme='dark'] .content-wrapper .students-directory table.students-table .student-chip--info { background: rgba(129, 140, 248, 0.16); color: #c7d2fe; }
        html[data-theme='dark'] .content-wrapper .students-directory table.students-table .student-chip--success { background: rgba(52, 211, 153, 0.14); color: #a7f3d0; }
        html[data-theme='dark'] .content-wrapper .students-directory table.students-table .student-chip--warning { background: rgba(251, 146, 60, 0.15); color: #fed7aa; }

        /* Status */
        .content-wrapper .students-directory table.students-table .student-status-cell {
            width: 96px;
        }

        .students-directory .student-status-form {
            flex-direction: column;
            gap: 0.2rem;
        }

        .students-directory .student-status-text {
            color: var(--be-text-muted);
            font-size: 0.66rem;
            font-weight: 600;
            letter-spacing: 0.03em;
        }

        .content-wrapper .students-directory table.students-table .student-switch-track {
            width: 36px;
            height: 20px;
            background: var(--be-border);
        }

        .content-wrapper .students-directory table.students-table .student-switch-track::after {
            top: 2px;
            left: 2px;
            width: 16px;
            height: 16px;
        }

        .content-wrapper .students-directory table.students-table .student-switch input:checked + .student-switch-track {
            background: #16a34a;
        }

        .content-wrapper .students-directory table.students-table .student-switch input:checked + .student-switch-track::after {
            transform: translateX(16px);
        }

        .content-wrapper .students-directory table.students-table .student-switch input:focus-visible + .student-switch-track {
            box-shadow: 0 0 0 3px var(--sl-accent-soft), 0 0 0 1px var(--sl-accent);
        }

        /* Actions: quiet ghost buttons that colour on hover */
        .content-wrapper .students-directory table.students-table .students-col-actions {
            width: 1%;
            white-space: nowrap;
        }

        .content-wrapper .students-directory table.students-table > tbody > tr.students-row:hover {
            background: var(--be-row-hover);
        }

        /* Footer */
        .content-wrapper .students-directory .students-footer {
            padding: 0.85rem 1.25rem 0;
            border-top: 1px solid var(--be-border-soft);
            color: var(--be-text-muted);
            font-size: 0.8rem;
        }

        .content-wrapper .students-directory .students-card-body {
            padding-bottom: 0.85rem !important;
        }

        /* Beat the sitewide dark link colour (admin.css) for list links. */
        html[data-theme='dark'] .content-wrapper .students-directory a.student-name:not(#_),
        html[data-theme='dark'] .content-wrapper .students-directory a.student-phone:not(#_) {
            color: var(--be-text-strong) !important;
        }

        html[data-theme='dark'] .content-wrapper .students-directory a.student-email:not(#_) {
            color: var(--be-text-secondary) !important;
        }

        html[data-theme='dark'] .content-wrapper .students-directory a.student-name:not(#_):hover,
        html[data-theme='dark'] .content-wrapper .students-directory a.student-phone:not(#_):hover,
        html[data-theme='dark'] .content-wrapper .students-directory a.student-email:not(#_):hover {
            color: var(--sl-accent) !important;
        }
    </style>
@endsection

@section('contents')
    <div class="students-directory">
        <div class="students-page-shell">
            <x-page-header :title="__('Student Directory')" :count="$students->total()" :subtitle="__('Browse current student records and manage each profile from one place.')">
                <button type="button" class="ds-btn ds-btn--secondary ds-btn--icon students-pdf-action" data-toggle="modal" data-target="#studentsPdfModal"
                    title="{{ __('Download PDF list') }}" aria-label="{{ __('Download PDF list') }}">
                    <i class="fas fa-file-pdf" aria-hidden="true"></i>
                </button>
                <a href="{{ route('students.admission') }}" class="ds-btn ds-btn--primary">
                    <i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add Student') }}
                </a>
            </x-page-header>

            @if(session('error'))
                <div class="ds-alert-inline" role="alert" style="margin-bottom: var(--sp-3);">{{ session('error') }}</div>
            @elseif(session('success'))
                <div class="ds-alert-inline" role="status" style="margin-bottom: var(--sp-3); background: var(--c-success-soft); color: var(--c-success);">{{ session('success') }}</div>
            @endif

            @include('pages.students.filter')
            @include('pages.students.table')
        </div>
    </div>
@endsection

@section('scripts')
    @include('scripts.student.filter_scripts')
    @include('scripts.common.load_academic_information')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Phones: the filter selects sit behind the "Filters" button (see .is-mobile-filters-open CSS).
            const filterForm = document.querySelector('.students-filter-form');
            document.querySelectorAll('[data-students-filters-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    filterForm?.classList.toggle('is-mobile-filters-open');
                    button.setAttribute('aria-expanded', filterForm?.classList.contains('is-mobile-filters-open') ? 'true' : 'false');
                });
            });

            // PDF column picker (modal). The selection is remembered per browser.
            const storageKey = 'students-pdf-columns';
            const toggleAll = document.getElementById('pdf-columns-toggle-all');
            const checkboxes = Array.from(document.querySelectorAll('.pdf-column-checkbox'));

            if (!toggleAll || !checkboxes.length) {
                return;
            }

            try {
                const saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
                if (Array.isArray(saved) && saved.length) {
                    checkboxes.forEach((checkbox) => { checkbox.checked = saved.includes(checkbox.value); });
                }
            } catch (error) { /* storage unavailable: keep defaults */ }

            const persist = () => {
                try {
                    localStorage.setItem(storageKey, JSON.stringify(checkboxes.filter((c) => c.checked).map((c) => c.value)));
                } catch (error) { /* ignore */ }
            };

            const syncToggleState = () => {
                toggleAll.checked = checkboxes.every((checkbox) => checkbox.checked);
            };

            toggleAll.addEventListener('change', function () {
                checkboxes.forEach((checkbox) => {
                    checkbox.checked = toggleAll.checked;
                });
                persist();
            });

            checkboxes.forEach((checkbox) => {
                checkbox.addEventListener('change', function () {
                    syncToggleState();
                    persist();
                });
            });

            document.querySelector('[data-students-pdf-form]')?.addEventListener('submit', function () {
                if (window.jQuery) {
                    window.jQuery('#studentsPdfModal').modal('hide');
                }
            });

            syncToggleState();
        });
    </script>
@endsection
