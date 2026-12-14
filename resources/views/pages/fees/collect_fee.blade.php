@extends('layouts.master')

@section('styles')
    <style>
        html.individual-fee-modal-open,
        body.individual-fee-modal-open {
            overflow: hidden !important;
        }

        body.individual-fee-modal-open {
            position: fixed;
            width: 100%;
        }

        .fee-collect-page {
            --mobile-sheet-surface: #ffffff;
            --mobile-sheet-subtle: #f8fafc;
            --mobile-sheet-border: #e2e8f0;
            --mobile-sheet-primary: var(--c-primary, #0b6b3a);
            --mobile-sheet-primary-text: #ffffff;
            --mobile-sheet-muted: #64748b;
            --mobile-sheet-total: var(--c-primary, #0b6b3a);
            color: #334155;
        }

        .fee-collect-page .card {
            border: 1px solid #e7e5e4;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }

        .fee-collect-page .card .card-header {
            background: #fff !important;
            border-bottom: 1px solid #eef2f7 !important;
            padding: 1rem 1.25rem !important;
        }

        .fee-collect-page .card .card-header .fw-bold,
        .fee-collect-page .card .card-header .text-white,
        .fee-collect-page .card .card-header strong,
        .fee-collect-page .card .card-header span:not(.badge),
        .fee-collect-page .card .card-header div {
            color: #334155 !important;
        }

        .fee-collect-page .card .card-body {
            padding: 1rem !important;
            background: #fff;
        }

        .fee-collect-page .category-panel-card > .card-header {
            padding: 0.75rem 1rem !important;
        }

        .fee-collect-page .card form .card-footer,
        .fee-collect-page #feeForm .card-footer {
            display: block !important;
            padding: 1.25rem !important;
            background: #fff !important;
            border-top: 1px solid #eef2f7 !important;
        }

        .fee-collect-page .card form .card-footer .btn,
        .fee-collect-page #feeForm .card-footer .btn {
            min-width: 0 !important;
        }

        .fee-collect-page .panel-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b !important;
        }

        .fee-collect-page .collect-btn {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            text-align: center;
        }

        .fee-collect-page #mainTabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
        }

        .fee-collect-page #mainTabs::-webkit-scrollbar {
            display: none;
        }

        .fee-collect-page #mainTabs .nav-item {
            flex: 0 0 auto;
        }

        .fee-collect-page #mainTabs .nav-link {
            white-space: nowrap;
        }

        .fee-collect-page .discount-row {
            margin-bottom: 1rem;
            display: grid;
            grid-template-columns: 1fr auto;
            row-gap: 0.35rem;
            align-items: center;
            padding: 0.55rem;
            border: 1px solid #dbe4ee;
            border-radius: 12px;
            background: #f8fafc;
        }

        .fee-collect-page .discount-row .mobile-discount-head {
            display: contents !important;
            margin-bottom: 0 !important;
        }

        .fee-collect-page .discount-row .mobile-discount-head > :first-child {
            grid-column: 1;
            grid-row: 1;
            align-self: start;
            padding-top: 0.55rem;
            white-space: nowrap;
        }

        .fee-collect-page .discount-row .mobile-discount-controls {
            grid-column: 2;
            grid-row: 1;
            display: flex;
            align-items: center;
            gap: 0 !important;
            margin-left: auto !important;
        }

        .fee-collect-page .discount-row #discountInput {
            width: 78px !important;
            min-width: 78px;
            min-height: 34px;
            padding: 0.2rem 0.5rem;
            border: 1px solid #dbe4ee;
            border-radius: 8px 0 0 8px;
            background: #fff;
            text-align: right;
            font-size: 0.72rem;
            font-weight: 700;
        }

        .fee-collect-page .discount-row .discount-type-btn {
            min-width: 38px;
            height: 36px;
            padding: 0.15rem 0.4rem;
            border: 1px solid #dbe4ee;
            background: #fff;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .fee-collect-page .discount-row .discount-type-btn.active {
            border-color: var(--c-primary);
            background: var(--c-primary);
            color: #fff;
        }

        .fee-collect-page .discount-row #btnFlat {
            border-radius: 0;
        }

        .fee-collect-page .discount-row #btnPercent {
            border-radius: 0 8px 8px 0;
        }

        .fee-collect-page .discount-row > .d-flex:last-child {
            grid-column: 1 / -1;
            display: flex !important;
            justify-content: space-between !important;
            margin-top: 0 !important;
            margin-bottom: 0 !important;
        }

        .fee-collect-page .discount-row .discount-amount-line {
            color: #15803d !important;
            font-size: 0.72rem;
            font-weight: 800;
        }

        .fee-collect-page .payment-meta-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem 1rem;
        }

        .fee-collect-page .payment-meta-row .mobile-payment-amount,
        .fee-collect-page .payment-meta-row > .mb-3 {
            min-width: 0;
        }

        @media (max-width: 575.98px) {
            .fee-collect-page .payment-meta-row {
                display: block;
            }

            .fee-collect-page .payment-meta-row > .mb-3 {
                margin-bottom: 0.75rem !important;
            }
        }

        .fee-collect-page .discount-type-btn {
            min-width: 44px;
        }

        .fee-collect-page .cat-badge.badge,
        .fee-collect-page .inv-cat-item > .badge,
        .fee-collect-page #cartBadge {
            min-width: 2.1rem;
            padding: 0.35rem 0.6rem !important;
            font-size: 0.8125rem !important;
            line-height: 1 !important;
            font-weight: 700 !important;
        }

        .fee-collect-page .inv-due-card > .badge {
            min-width: auto;
            padding: 0.28rem 0.55rem !important;
            font-size: 0.8rem !important;
            line-height: 1 !important;
            font-weight: 700 !important;
            white-space: nowrap;
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .fee-collect-page .cat-item,
        .fee-collect-page .inv-cat-item,
        .fee-collect-page .inv-due-card,
        .fee-collect-page .fee-card,
        .fee-collect-page .inv-item-card,
        .fee-collect-page .cart-row {
            border-radius: 14px !important;
        }

        .fee-collect-page .inv-item-card--out {
            opacity: .58;
            background: #f8fafc !important;
            border-color: #dbe4ee !important;
        }

        .fee-collect-page .inv-item-card--out:hover {
            transform: none !important;
            box-shadow: none !important;
            cursor: not-allowed !important;
        }

        .fee-collect-page .scroll-area {
            padding-right: 0.15rem;
        }

        .fee-collect-page .cart-row {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) auto;
            grid-template-areas:
                "main remove"
                "controls controls";
            gap: 0.3rem 0.55rem;
            padding: 0.6rem 0.65rem !important;
            align-items: start;
            align-content: start;
        }

        .fee-collect-page .cart-row > .flex-grow-1,
        .fee-collect-page .cart-row-main {
            grid-area: main;
            min-width: 0;
        }

        .fee-collect-page .cart-row > .text-end,
        .fee-collect-page .cart-row-controls {
            grid-area: controls;
            width: 100%;
            min-width: 0 !important;
            text-align: left !important;
        }

        .fee-collect-page .cart-row-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.35rem 0.5rem;
        }

        .fee-collect-page .cart-row .remove-btn,
        .fee-collect-page .cart-row-remove {
            /* grid-area: remove; */
            /* align-self: start; */
            /* justify-self: end; */
            width: 25px;
            height: 25px;
            padding: 0 !important;
            line-height: 1;
            border: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
            display: inline-flex !important;
            /* border-radius: 999px !important; */
            align-items: center;
            justify-content: center;
            font-size: 13px;
            margin-left: 0 !important;
        }

        .fee-collect-page .cart-line-title {
            display: block;
            font-size: 13px;
            line-height: 1.25;
            font-weight: 600;
            color: #111827;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        .fee-collect-page .cart-line-subtitle {
            display: block;
            margin-top: 0.15rem;
            font-size: 11px;
            line-height: 1.2;
            color: #64748b;
        }

        .fee-collect-page .cart-line-total {
            font-size: 13px;
            white-space: nowrap;
        }

        .fee-collect-page .cart-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.4rem 0.6rem;
        }

        .fee-collect-page #cartItems {
            gap: 0.5rem !important;
        }

        .fee-collect-page .cart-control-group {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            min-width: 0;
            flex: 1 1 120px;
        }

        .fee-collect-page .cart-control-label {
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            white-space: nowrap;
        }

        .fee-collect-page .cart-control-group .input-group {
            flex: 1 1 auto;
            min-width: 0;
        }

        .fee-collect-page .cart-control-group .form-control,
        .fee-collect-page .cart-control-group .input-group-text {
            padding-top: 0.28rem;
            padding-bottom: 0.28rem;
            font-size: 0.8rem;
        }

        .fee-collect-page .cart-control-group .form-control {
            min-width: 0;
        }

        .fee-collect-page .cart-control-group--qty .form-control {
            max-width: 54px;
            text-align: center;
        }

        .fee-collect-page .cart-qty-stepper {
            display: inline-flex;
            align-items: stretch;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            overflow: hidden;
            background: #fff;
        }

        .fee-collect-page .cart-qty-stepper-btn {
            width: 28px;
            border: 0;
            background: #f8fafc;
            color: #475569;
            font-size: 14px;
            font-weight: 700;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }

        .fee-collect-page .cart-qty-stepper-btn:hover:not(:disabled) {
            background: var(--c-primary-soft);
            color: var(--c-primary);
        }

        .fee-collect-page .cart-qty-stepper-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .fee-collect-page .cart-qty-stepper-input {
            width: 38px !important;
            border: 0 !important;
            border-left: 1px solid #cbd5e1 !important;
            border-right: 1px solid #cbd5e1 !important;
            border-radius: 0 !important;
            box-shadow: none !important;
            text-align: center;
            padding-left: 0.15rem !important;
            padding-right: 0.15rem !important;
            -moz-appearance: textfield;
            appearance: textfield;
        }

        .fee-collect-page .cart-qty-stepper-input::-webkit-outer-spin-button,
        .fee-collect-page .cart-qty-stepper-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .fee-collect-page .cart-control-group--paid .input-group {
            max-width: 128px;
        }

        .fee-collect-page .cart-row--inventory {
            display: flex !important;
            flex-direction: column;
            gap: 8px;
            position: relative;
            background: #f2fbf5 !important;
            border: 1px solid #cfe7d8 !important;
            border-radius: 12px !important;
            padding: 8px 10px !important;
        }

        .fee-collect-page .cart-row--inventory .cart-row-main {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            gap: 0.08rem;
            padding-right: 1.35rem;
            width: 100%;
        }

        .fee-collect-page .cart-row--inventory .cart-row-remove {
            position: absolute;
            top: 0.35rem;
            right: 0.45rem;
            width: 24px;
            height: 24px;
            display: grid !important;
            place-items: center;
            color: #6b7a90 !important;
            font-size: 13px;
            border: 0 !important;
            border-radius: 6px !important;
            background: transparent !important;
        }

        .fee-collect-page .cart-row--inventory .cart-line-title {
            font-size: 0.875rem;
            line-height: 1.35;
            font-weight: 600;
        }

        .fee-collect-page .cart-row--inventory .cart-line-subtitle {
            display: none !important;
        }

        .fee-collect-page .cart-row--inventory .cart-row-controls {
            display: flex !important;
            flex-wrap: nowrap;
            gap: 8px;
            align-items: center;
            width: 100%;
        }

        .fee-collect-page .cart-row--inventory .cart-control-group {
            flex-direction: row;
            align-items: center;
            min-width: 0;
        }

        .fee-collect-page .cart-row--inventory .cart-control-group--unit,
        .fee-collect-page .cart-row--inventory .cart-control-group--paid {
            flex: 1 1 0;
            width: auto;
        }

        .fee-collect-page .cart-row--inventory .cart-control-group--qty {
            flex: 0 0 auto;
            width: auto;
        }

        .fee-collect-page .cart-row--inventory .cart-control-group--paid .form-control {
            width: 74px;
            height: 30px;
            flex: 0 0 74px;
            border: 1px solid #cfe7d8 !important;
            border-radius: 8px !important;
            background: #fff !important;
            padding: 0 8px;
            font-size: 13.5px;
            font-weight: 600;
            text-align: right;
        }

        .fee-collect-page .assigned-fees-card {
            background: linear-gradient(180deg, #ffffff 0%, #fbfdff 100%);
        }

        .fee-collect-page .assigned-fees-toolbar {
            gap: 0.75rem 1rem;
            flex-wrap: nowrap !important;
        }

        .fee-collect-page .assigned-fees-toolbar .btn {
            min-width: 0;
            border-radius: 999px;
            font-weight: 700;
        }

        .fee-collect-page .assigned-fees-actions {
            display: flex;
            flex: 0 0 auto;
            flex-wrap: nowrap;
            align-items: center;
            gap: 0.5rem;
            white-space: nowrap;
        }

        .fee-collect-page .assigned-fees-actions > .btn,
        .fee-collect-page .assigned-fees-bulk-actions > .btn {
            min-height: 40px;
            padding: 0.55rem 0.75rem;
            white-space: nowrap;
        }

        .fee-collect-page .assigned-fees-bulk-actions {
            display: flex;
            flex: 0 0 auto;
            flex-wrap: nowrap;
            align-items: center;
            gap: 0.5rem;
        }

        .fee-collect-page .assigned-fees-tabs-wrap {
            border-bottom: 1px solid #eef2f7;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        }

        .fee-collect-page .assigned-fees-tabs {
            display: flex;
            flex-wrap: nowrap;
            gap: 0.5rem;
            overflow-x: auto;
            padding: 0.25rem 0 0.5rem;
            scrollbar-width: none;
        }

        .fee-collect-page .assigned-fees-tabs::-webkit-scrollbar {
            display: none;
        }

        .fee-collect-page .assigned-fees-tabs .nav-item {
            flex: 0 0 auto;
        }

        .fee-collect-page .assigned-fees-tabs .nav-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid #dbe4ee;
            border-radius: 999px;
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            white-space: nowrap;
            padding: 0.68rem 1rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .fee-collect-page .assigned-fees-tabs .nav-link:hover {
            color: #0f172a;
            border-color: #cbd5e1;
            background: #fff;
        }

        .fee-collect-page .assigned-fees-tabs .nav-link.active {
            color: #111827;
            background: var(--c-primary-soft);
            border-color: var(--c-border);
            box-shadow: 0 10px 24px rgba(11, 107, 58, 0.12);
        }

        .fee-collect-page .assigned-fees-tabs .badge {
            background: #fff;
            color: var(--c-primary);
            border: 1px solid var(--c-border);
        }

        .fee-collect-page .assigned-fees-pane {
            display: none;
            padding: 1rem 0 0;
        }

        .fee-collect-page .assigned-fees-pane.active {
            display: block;
        }

        .fee-collect-page .assigned-fees-summary {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.75rem;
            margin-bottom: 0.95rem;
        }

        .fee-collect-page .assigned-fees-summary-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 0.9rem 1rem;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.04);
        }

        .fee-collect-page .assigned-fees-summary-label {
            display: block;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 0.35rem;
        }

        .fee-collect-page .assigned-fees-summary-value {
            font-size: 1.1rem;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.2;
        }

        .fee-collect-page .assigned-fees-table-shell {
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.04);
        }

        .fee-collect-page .assigned-fees-table-responsive {
            overflow: visible;
        }

        .fee-collect-page .assigned-fees-table {
            margin-bottom: 0;
        }

        .fee-collect-page .assigned-fees-table thead th {
            background: #f8fafc;
            color: #64748b;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            border-bottom: 1px solid #e2e8f0 !important;
            vertical-align: middle;
        }

        .fee-collect-page .assigned-fees-table tbody td {
            border-top: 1px solid #eef2f7;
            vertical-align: middle;
        }

        .fee-collect-page .assigned-fees-table tbody tr:hover {
            background: #f8fafc;
        }

        .fee-collect-page .assigned-fee-active-text {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .fee-collect-page .assigned-fees-save-count {
            color: inherit !important;
            margin-left: 0.25rem;
        }

        .fee-collect-page .assigned-fees-save:disabled {
            opacity: 0.45;
            box-shadow: none !important;
        }

        .fee-collect-page .assigned-fees-pill-group {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-top: 0.35rem;
        }

        .fee-collect-page .assigned-fees-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.25rem 0.55rem;
            font-size: 0.72rem;
            font-weight: 700;
            background: var(--c-primary-soft);
            color: var(--c-primary);
            border: 1px solid var(--c-border);
        }

        .fee-collect-page .assigned-fees-pill--muted {
            background: #f8fafc;
            color: #475569;
            border-color: #dbe4ee;
        }

        .fee-collect-page .assigned-fees-empty {
            padding: 2.25rem 1rem;
            text-align: center;
            color: #64748b;
        }

        @media (max-width: 991.98px) {
            .fee-collect-page .assigned-fees-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 575.98px) {
            .fee-collect-page .assigned-fees-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.6rem;
            }

            .fee-collect-page .assigned-fees-card {
                overflow: visible;
            }

            .fee-collect-page .assigned-fees-toolbar {
                width: 100%;
                display: block !important;
            }

            .fee-collect-page .assigned-fees-toolbar > .flex-grow-1 {
                width: 100%;
            }

            .fee-collect-page .assigned-fees-card > .card-header {
                padding: 0.75rem !important;
            }

            .fee-collect-page .assigned-fees-actions {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.5rem;
                margin-top: 0 !important;
                margin-left: 0 !important;
                width: 100%;
            }

            .fee-collect-page .assigned-fees-actions .btn {
                width: 100%;
                min-height: 42px;
            }

            .fee-collect-page .assigned-fees-actions > .btn,
            .fee-collect-page .assigned-fees-bulk-actions > .btn {
                height: 42px;
                min-height: 42px;
                padding: 0.55rem 0.75rem !important;
                line-height: 1;
                border-radius: 12px !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .fee-collect-page .assigned-fees-bulk-actions {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.5rem;
            }

            .fee-collect-page .assigned-fees-bulk-actions > .btn {
                margin-top: 0 !important;
            }

            .fee-collect-page .assigned-fees-bulk-actions {
                grid-column: 1 / -1;
                order: -1;
            }

            .fee-collect-page .assigned-fees-actions > .assigned-fees-add {
                background: transparent !important;
                color: var(--c-primary, #0b6b3a) !important;
                border: 1px solid var(--c-primary, #0b6b3a) !important;
                box-shadow: none !important;
            }

            .fee-collect-page .assigned-fees-actions .btn {
                font-size: 0.875rem;
            }

            .fee-collect-page .assigned-fees-actions > .btn,
            .fee-collect-page .assigned-fees-bulk-actions > .btn {
                height: 44px;
                min-height: 44px;
            }

            .fee-collect-page .assigned-fees-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.5rem;
            }

            .fee-collect-page .assigned-fees-save {
                position: sticky;
                top: 0.5rem;
                z-index: 4;
                box-shadow: 0 8px 18px rgba(15, 23, 42, 0.14);
            }

            .fee-collect-page .assigned-fees-tabs-wrap {
                position: sticky;
                top: var(--mobile-tabs-top, 0px);
                z-index: 3;
                padding: 0.25rem !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
                background: #f1f5f9;
                border-radius: 12px;
                backdrop-filter: blur(10px);
            }

            .fee-collect-page .assigned-fees-pane {
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            .fee-collect-page .assigned-fees-summary,
            .fee-collect-page .assigned-fees-table-shell {
                width: 100%;
                margin-left: 0 !important;
                margin-right: 0 !important;
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            .fee-collect-page .assigned-fees-tabs {
                padding: 0 !important;
                gap: 0.25rem !important;
                border-bottom: 0;
            }

            .fee-collect-page .assigned-fees-tabs .nav-link,
            .fee-collect-page .assigned-fees-tabs .nav-link:hover,
            .fee-collect-page .assigned-fees-tabs .nav-link.active {
                border: 0 !important;
                border-radius: 8px !important;
                background: transparent !important;
                box-shadow: none !important;
                padding: 0.55rem 0.8rem;
            }

            .fee-collect-page .assigned-fees-tabs .nav-link.active {
                background: #ffffff !important;
                color: #111827;
                box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12) !important;
            }

            .fee-collect-page .assigned-fees-tabs .nav-item {
                min-width: 0;
                max-width: 9rem;
            }

            .fee-collect-page .assigned-fees-tabs .nav-link {
                min-width: 0;
                max-width: 10rem;
                min-height: 40px;
                font-size: 0.8125rem;
            }

            .fee-collect-page .assigned-fees-tabs .nav-link > span:first-child {
                min-width: 0;
                max-width: 8.5rem;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .fee-collect-page .assigned-fees-summary-card {
                padding: 0.75rem 0.8rem;
                border-radius: 14px;
            }

            .fee-collect-page .assigned-fees-summary-value {
                font-size: 1rem;
            }

        }

        /* Status / lock pills (the student-profile badge styles aren't loaded on this page) */
        .fee-collect-page .assigned-fees-table .student-profile-badge {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.2rem 0.6rem;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.3;
            white-space: nowrap;
            border: 1px solid transparent;
        }

        .fee-collect-page .assigned-fees-table .student-profile-badge--success {
            background: #ecfdf3;
            color: #15803d;
            border-color: #bbf7d0;
        }

        .fee-collect-page .assigned-fees-table .student-profile-badge--warning {
            background: #fffbeb;
            color: #b45309;
            border-color: #fde68a;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-table .student-profile-badge--success {
            background: rgba(34, 197, 94, 0.12);
            color: #86efac;
            border-color: rgba(34, 197, 94, 0.3);
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-table .student-profile-badge--warning {
            background: rgba(245, 158, 11, 0.12);
            color: #fcd34d;
            border-color: rgba(245, 158, 11, 0.3);
        }

        /* Fees tab below 1024px: one card per fee instead of a 9-column table that
           pushed Due, Status, Active and Edit off the right edge. */
        @media (max-width: 1023.98px) {
            .fee-collect-page .assigned-fees-table-shell {
                border: 0;
                border-radius: 0;
                background: transparent;
                box-shadow: none;
                overflow: visible;
            }

            .fee-collect-page .assigned-fees-table-responsive {
                overflow: visible;
            }

            .fee-collect-page .assigned-fees-table {
                display: block;
                width: 100%;
            }

            .fee-collect-page .assigned-fees-table thead {
                display: none;
            }

            .fee-collect-page .assigned-fees-table tbody {
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                gap: 0.625rem;
            }

            .fee-collect-page .assigned-fees-table tbody tr {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                grid-template-areas:
                    "name name status"
                    "date date date"
                    "amount paid due"
                    "action action action";
                column-gap: 0.75rem;
                row-gap: 0.5rem;
                padding: 0.875rem 1rem;
                background: #fff;
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            }

            .fee-collect-page .assigned-fees-table tbody tr:hover {
                background: #fff !important;
            }

            .fee-collect-page .assigned-fees-table .assigned-fee-locked-note {
                display: none;
            }

            .fee-collect-page .assigned-fees-table tbody td {
                display: block;
                min-width: 0;
                padding: 0 !important;
                border: 0 !important;
                background: transparent;
                font-size: 0.875rem;
                text-align: left !important;
                white-space: normal;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-name {
                grid-area: name;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-name .fw-semibold {
                font-size: 0.9375rem;
                font-weight: 700;
                line-height: 1.3;
            }

            .fee-collect-page .assigned-fees-table .assigned-fees-remarks {
                font-size: 0.8125rem;
                margin-top: 0.125rem;
            }

            .fee-collect-page .assigned-fees-table .assigned-fees-pill {
                font-size: 0.75rem;
            }

            .fee-collect-page .assigned-fees-table .assigned-fees-pill-group--same-as-tab {
                display: none;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-date {
                grid-area: date;
                color: #64748b;
                font-size: 0.8125rem;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-date::before {
                content: "{{ __('Due by') }} ";
            }

            .fee-collect-page .assigned-fees-table tbody td.af-amount {
                grid-area: amount;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-paid {
                grid-area: paid;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-due {
                grid-area: due;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-amount,
            .fee-collect-page .assigned-fees-table tbody td.af-paid,
            .fee-collect-page .assigned-fees-table tbody td.af-due {
                padding-top: 0.5rem !important;
                border-top: 1px solid #eef2f7 !important;
                font-weight: 700;
                font-variant-numeric: tabular-nums;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-amount::before,
            .fee-collect-page .assigned-fees-table tbody td.af-paid::before,
            .fee-collect-page .assigned-fees-table tbody td.af-due::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 0.125rem;
                color: #64748b;
                font-size: 0.6875rem;
                font-weight: 700;
                letter-spacing: 0.06em;
                text-transform: uppercase;
            }

            .fee-collect-page .assigned-fees-table tbody td.af-status {
                grid-area: status;
                justify-self: end;
                align-self: start;
            }


            .fee-collect-page .assigned-fees-table tbody td.af-action {
                grid-area: action;
                justify-self: end;
                align-self: center;
            }

            .fee-collect-page .assigned-fees-table td.af-action > .d-flex {
                justify-content: flex-end;
                gap: 0.5rem !important;
            }

            .fee-collect-page .assigned-fees-table td.af-action .btn {
                min-height: 40px !important;
                padding: 0.4rem 0.75rem !important;
                border-radius: 10px !important;
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
            }

            /* Switch with a visible label and a 44px tall tap area */
            .fee-collect-page .assigned-fees-table td.af-status .custom-switch {
                min-height: 44px;
                display: flex;
                align-items: center;
            }

            .fee-collect-page .assigned-fees-table td.af-status .custom-control-label {
                padding: 10px 0;
                font-size: 0.875rem;
                font-weight: 600;
                color: #334155;
                cursor: pointer;
            }

            .fee-collect-page .assigned-fees-table td.af-status .custom-control-label::before {
                top: calc(10px + 0.25rem);
            }

            .fee-collect-page .assigned-fees-table td.af-status .custom-control-label::after {
                top: calc(10px + 0.25rem + 2px);
            }

            .fee-collect-page .assigned-fees-table .assigned-fee-active-text {
                position: static;
                width: auto;
                height: auto;
                margin: 0;
                overflow: visible;
                clip: auto;
            }

            html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody tr,
            html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody tr:hover {
                background: #111827 !important;
                border-color: rgba(148, 163, 184, 0.18);
            }

            html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td.af-amount,
            html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td.af-paid,
            html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td.af-due {
                border-top-color: rgba(148, 163, 184, 0.14) !important;
            }

            html[data-theme='dark'] .fee-collect-page .assigned-fees-table td.af-status .custom-control-label {
                color: #e2e8f0;
            }

            html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td.af-date {
                color: #94a3b8 !important;
            }
        }

        /* Tablets: two cards per row */
        @media (min-width: 640px) and (max-width: 1023.98px) {
            .fee-collect-page .assigned-fees-table tbody {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        .fee-collect-page .cart-row-controls .cart-line-total {
            margin-left: auto;
            padding-left: 0.25rem;
        }

        .fee-collect-page .history-summary {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 0.25rem 0.35rem;
        }

        .fee-collect-page .table-responsive {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            border: 0;
            border-radius: 0;
            margin: 0;
        }

        .fee-collect-page .table-responsive > .table {
            min-width: 1050px;
        }

        .fee-collect-page .table th,
        .fee-collect-page .table td {
            white-space: nowrap;
        }

        /* Payment history. Desktop: 8 content-sized columns (the old fixed widths added up
           to 1272px and pushed Paid, Collected by and Action out of the card). */
        .fee-collect-page .payment-history-table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            container-type: inline-size;
            container-name: payment-history;
        }

        .fee-collect-page .payment-history-table-wrap > .payment-history-table {
            width: 100%;
            min-width: 0 !important;
            table-layout: auto;
        }

        .fee-collect-page .payment-history-table thead th {
            white-space: nowrap;
            vertical-align: middle;
        }

        .fee-collect-page .payment-history-table th,
        .fee-collect-page .payment-history-table td {
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
        }

        /* Two-word headers wrap at the space, never mid-word */
        .fee-collect-page .payment-history-table thead th:nth-child(7) {
            white-space: normal;
            word-break: normal;
            min-width: 6rem;
        }

        .fee-collect-page .payment-history-table tbody td {
            vertical-align: middle;
            font-size: 13px;
        }

        .fee-collect-page .payment-history-table td.payment-history-receipt,
        .fee-collect-page .payment-history-table td.payment-history-date,
        .fee-collect-page .payment-history-table td.payment-history-gross,
        .fee-collect-page .payment-history-table td.payment-history-paid,
        .fee-collect-page .payment-history-table td.payment-history-actions {
            white-space: nowrap;
        }

        .fee-collect-page .payment-history-table .payment-history-receipt-no {
            font-size: 12px;
            background: #f1f5f9;
            padding: 3px 8px;
            border-radius: 6px;
            color: var(--c-primary);
            white-space: nowrap;
        }

        .fee-collect-page .payment-history-amount {
            font-family: var(--font-mono, ui-monospace, SFMono-Regular, Menlo, monospace);
            font-weight: 700;
            font-size: 14px;
            font-variant-numeric: tabular-nums;
        }

        /* The panel header says "Amounts in BDT"; cards repeat the unit */
        .fee-collect-page .payment-history-unit {
            display: none;
            margin-left: 0.2rem;
            color: #64748b;
            font-size: 11px;
        }

        .fee-collect-page .payment-history-table td.payment-history-items {
            white-space: normal !important;
            min-width: 140px;
        }

        .fee-collect-page .payment-history-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem 0.4rem;
            align-items: center;
        }

        .fee-collect-page .payment-history-tag {
            display: inline-flex;
            align-items: center;
            max-width: 100%;
            white-space: nowrap;
            line-height: 1.1;
            padding: 0.38rem 0.58rem;
            font-size: 11px;
        }

        .fee-collect-page .payment-history-deduction {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            white-space: nowrap;
        }

        .fee-collect-page .payment-history-deduction-label {
            color: #64748b;
        }

        .fee-collect-page .payment-history-deduction-amount {
            font-weight: 700;
            color: #059669;
            font-variant-numeric: tabular-nums;
        }

        .fee-collect-page .payment-history-deduction-amount.is-discount {
            color: #b45309;
        }

        .fee-collect-page .payment-history-action-group {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .fee-collect-page .payment-history-action-group form {
            margin: 0;
        }

        .fee-collect-page .payment-history-table .payment-history-action-btn {
            width: 34px;
            height: 34px;
            padding: 0;
            border-radius: 8px;
        }

        /* Cards when the history panel is narrower than the table needs, whether
           because of a phone, a tablet or the open sidebar. */
        @container payment-history (max-width: 919.98px) {
            .fee-collect-page .payment-history-table {
                padding: 0.75rem;
            }

            .fee-collect-page .payment-history-unit {
                display: inline;
            }

            .fee-collect-page .payment-history-table,
            .fee-collect-page .payment-history-table tbody {
                display: block;
                width: 100%;
            }

            .fee-collect-page .payment-history-table thead {
                display: none;
            }

            .fee-collect-page .payment-history-table tbody {
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                gap: 0.625rem;
            }

            .fee-collect-page .payment-history-table tbody tr {
                display: grid;
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                grid-template-areas:
                    "receipt paid"
                    "items items"
                    "method gross"
                    "actions actions";
                column-gap: 0.75rem;
                row-gap: 0.5rem;
                padding: 0.875rem 1rem;
                background: #fff;
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            }

            .fee-collect-page .payment-history-table tbody tr:hover {
                background: #fff !important;
            }

            .fee-collect-page .payment-history-table tbody td {
                display: block;
                min-width: 0 !important;
                padding: 0 !important;
                border: 0 !important;
                background: transparent;
                font-size: 0.875rem;
                text-align: left !important;
                white-space: normal;
            }

            .fee-collect-page .payment-history-table td.payment-history-receipt {
                grid-area: receipt;
                align-self: center;
            }

            .fee-collect-page .payment-history-table .payment-history-receipt-no {
                font-size: 0.8125rem;
            }

            .fee-collect-page .payment-history-table td.payment-history-actions {
                grid-area: actions;
                justify-self: end;
                align-self: center;
            }

            .fee-collect-page .payment-history-table .payment-history-action-btn {
                width: 40px;
                height: 40px;
                border-radius: 10px;
            }

            .fee-collect-page .payment-history-table td.payment-history-date {
                grid-area: date;
                font-size: 0.8125rem;
            }

            .fee-collect-page .payment-history-table td.payment-history-items {
                grid-area: items;
            }

            .fee-collect-page .payment-history-tag {
                font-size: 0.75rem;
                white-space: normal;
            }

            .fee-collect-page .payment-history-table td.payment-history-gross {
                grid-area: gross;
            }

            .fee-collect-page .payment-history-table td.payment-history-paid {
                grid-area: paid;
            }

            .fee-collect-page .payment-history-table td.payment-history-gross,
            .fee-collect-page .payment-history-table td.payment-history-paid {
                padding-top: 0.5rem !important;
                border-top: 1px solid #eef2f7 !important;
            }

            .fee-collect-page .payment-history-table td.payment-history-deductions {
                grid-area: deductions;
            }

            .fee-collect-page .payment-history-table td.payment-history-deductions.is-empty {
                display: none;
            }

            .fee-collect-page .payment-history-table td.payment-history-collector {
                grid-area: collector;
                font-size: 0.8125rem;
            }

            .fee-collect-page .payment-history-table td[data-label]::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 0.125rem;
                color: #64748b;
                font-size: 0.6875rem;
                font-weight: 700;
                letter-spacing: 0.06em;
                text-transform: uppercase;
            }

            .fee-collect-page .payment-history-table td.payment-history-collector::before {
                display: inline;
                margin-right: 0.35rem;
            }

            .fee-collect-page .payment-history-table td.payment-history-empty {
                grid-column: 1 / -1;
                text-align: center !important;
            }

            .fee-collect-page .payment-history-table tbody tr:has(> .payment-history-empty) {
                display: block;
            }

            html[data-theme='dark'] .fee-collect-page .payment-history-table tbody tr,
            html[data-theme='dark'] .fee-collect-page .payment-history-table tbody tr:hover {
                background: #111827 !important;
                border-color: rgba(148, 163, 184, 0.18);
            }

            html[data-theme='dark'] .fee-collect-page .payment-history-table td.payment-history-gross,
            html[data-theme='dark'] .fee-collect-page .payment-history-table td.payment-history-paid {
                border-top-color: rgba(148, 163, 184, 0.14) !important;
            }
        }

        /* Wider panels: two cards per row */
        @container payment-history (min-width: 600px) and (max-width: 919.98px) {
            .fee-collect-page .payment-history-table tbody {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        /* The header's inline #f1f5f9 border drew a bright line in dark mode */
        html[data-theme='dark'] .fee-collect-page #tabHistory .card-header {
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .payment-history-table .payment-history-receipt-no {
            background: #1e293b;
            color: var(--c-primary);
        }

        html[data-theme='dark'] .fee-collect-page .payment-history-table .payment-history-amount[style*="var(--c-primary)"] {
            color: var(--c-primary) !important;
        }

        html[data-theme='dark'] .fee-collect-page .payment-history-table .payment-history-amount[style*="#64748b"] {
            color: #cbd5e1 !important;
        }

        .fee-collect-page .mobile-collect-shell,
        .fee-collect-page .mobile-cart-backdrop {
            display: none;
        }

        .fee-collect-page .mobile-select-chip,
        .fee-collect-page .mobile-summary-card,
        .fee-collect-page .mobile-topbar,
        .fee-collect-page .mobile-selection-row,
        .fee-collect-page .mobile-selection-footer,
        .fee-collect-page .mobile-cart-toggle,
        .fee-collect-page .mobile-cart-summary {
            border-radius: 18px;
        }

        .fee-collect-page .min-w-0 {
            min-width: 0 !important;
        }

        .fee-collect-page .mobile-selection-row {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            border: 1px solid #e2e8f0;
            background: #fff;
            padding: 0.9rem 1rem;
            text-align: left;
            transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.15s ease;
        }

        .fee-collect-page .mobile-selection-row:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .fee-collect-page .mobile-selection-row.is-selected {
            border-color: var(--c-primary);
            background: var(--c-primary-soft);
            box-shadow: none;
        }

        .fee-collect-page .mobile-selection-row.is-added {
            border-style: dashed;
            opacity: 0.8;
        }

        .fee-collect-page .mobile-selection-row .mobile-selection-mark {
            flex: 0 0 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 4.5rem;
            padding: 0.35rem 0.55rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #eff6ff;
            color: var(--c-primary);
        }

        .fee-collect-page .mobile-selection-row.is-added .mobile-selection-mark {
            background: #ecfdf5;
            color: #059669;
        }

        .fee-collect-page .mobile-selection-title {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
            margin-bottom: 0.15rem;
        }

        .fee-collect-page .mobile-selection-subtitle {
            font-size: 0.78rem;
            color: #64748b;
            line-height: 1.25;
        }

        .fee-collect-page .mobile-selection-price {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--c-primary);
            white-space: nowrap;
        }

        .fee-collect-page .mobile-select-chip {
            flex: 0 0 auto;
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            gap: 0.1rem;
            min-width: 130px;
            border: 1px solid #dbe4ee;
            background: #fff;
            color: #0f172a;
            padding: 0.72rem 0.85rem;
            text-align: left;
            scroll-snap-align: start;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }

        .fee-collect-page .mobile-select-chip strong {
            font-size: 0.92rem;
            line-height: 1.15;
        }

        .fee-collect-page .mobile-select-chip small {
            color: #64748b;
            font-size: 0.74rem;
        }

        .fee-collect-page .mobile-select-chip.is-active {
            border-color: var(--c-primary);
            background: var(--c-primary-soft);
            color: var(--c-text);
        }

        .fee-collect-page .mobile-summary-card {
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border: 1px solid #e2e8f0;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
            padding: 0.95rem 1rem;
        }

        .fee-collect-page .mobile-topbar {
            background: rgba(255, 255, 255, 0.95);
            border: 1px solid #e2e8f0;
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.06);
            backdrop-filter: blur(10px);
        }

        .fee-collect-page .mobile-topbar .mobile-topbar-row {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .fee-collect-page .mobile-topbar .mobile-topbar-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex: 0 0 auto;
        }

        .fee-collect-page .mobile-topbar .mobile-icon-btn {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            border: 1px solid #dbe4ee;
            background: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #334155;
        }

        .fee-collect-page .mobile-topbar .student-name {
            font-size: 1rem;
            line-height: 1.2;
        }

        .fee-collect-page .mobile-topbar .label-tag {
            margin-bottom: 0.1rem;
            font-size: 0.7rem;
        }

        .fee-collect-page .mobile-meta-row {
            display: flex;
            gap: 0.45rem;
            overflow-x: auto;
            padding-bottom: 0.1rem;
            scroll-snap-type: x proximity;
            scrollbar-width: none;
        }

        .fee-collect-page .mobile-meta-row::-webkit-scrollbar {
            display: none;
        }

        .fee-collect-page .mobile-meta-chip {
            flex: 0 0 auto;
            white-space: nowrap;
            scroll-snap-align: start;
            border: 1px solid #dbe4ee;
            background: #fff;
            color: #475569;
            padding: 0.45rem 0.7rem;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .fee-collect-page .mobile-switch-row {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .fee-collect-page .mobile-switch-row .form-control,
        .fee-collect-page .mobile-switch-row .btn {
            min-height: 44px;
        }

        .fee-collect-page .mobile-switch-row .form-control {
            border-radius: 14px;
            font-size: 16px;
        }

        .fee-collect-page .mobile-switch-row .btn,
        .fee-collect-page .mobile-selection-modal .mobile-selection-footer .selection-action {
            background: var(--c-primary);
            border-color: var(--c-primary);
            color: var(--c-on-primary);
        }

        .fee-collect-page .mobile-switch-row .btn {
            border-radius: 14px;
            min-width: 88px;
        }

        .fee-collect-page .mobile-chip-scroll {
            display: flex;
            align-items: stretch;
            gap: 0.6rem;
            overflow-x: auto;
            padding-bottom: 0.15rem;
            scroll-snap-type: x proximity;
            scrollbar-width: none;
        }

        .fee-collect-page .mobile-chip-scroll::-webkit-scrollbar {
            display: none;
        }

        .fee-collect-page .mobile-chip-scroll::after {
            content: '';
            flex: 0 0 8px;
        }

        .fee-collect-page .mobile-summary-line {
            font-size: 0.86rem;
            color: #475569;
            line-height: 1.35;
        }

        .fee-collect-page .mobile-summary-line strong {
            color: #0f172a;
        }

        .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle {
            width: 100%;
            border: 1px solid #ede9e9;
            background: linear-gradient(135deg, #ffffff 0%, #f3f4f6 100%);
            color: #0f172a;
            padding: 0.3rem 1rem;
            text-align: left;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle-wrap {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }

        .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle strong {
            font-size: 1rem;
            line-height: 1.2;
        }

        .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle small {
            color: #475569;
            font-size: 0.74rem;
        }

        .fee-collect-page .mobile-cart-summary {
            display: flex;
            width: 100%;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            color: #0f172a;
        }

        .fee-collect-page .mobile-cart-summary .mobile-cart-count {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .fee-collect-page .mobile-cart-summary .mobile-cart-total {
            font-size: 1.05rem;
            font-weight: 800;
            white-space: nowrap;
            color: #111827;
        }

        .fee-collect-page .mobile-cart-handle {
            display: block;
            width: 32px;
            height: 4px;
            margin: 0 auto 0.7rem;
            border-radius: 999px;
            background: #cbd5e1;
        }

        .fee-collect-page .mobile-cart-eyebrow {
            display: block;
            margin-bottom: 0.2rem;
            color: #64748b;
            font-size: 0.62rem;
            font-weight: 800;
            letter-spacing: 0.08em;
            line-height: 1;
        }

        .fee-collect-page .mobile-cart-copy {
            display: flex;
            min-width: 0;
            flex-direction: column;
            align-items: flex-start;
        }

        .fee-collect-page .mobile-cart-badge {
            display: none;
            align-items: center;
            min-height: 24px;
            padding: 0.25rem 0.55rem;
            border: 1px solid #dbeafe;
            border-radius: 999px;
            background: #eff6ff;
            color: #2563eb;
            font-size: 0.68rem;
            font-weight: 800;
            white-space: nowrap;
        }

        .fee-collect-page .mobile-selection-modal .modal-dialog {
            margin: 0;
            max-width: none;
            width: 100%;
            height: 100%;
        }

        .fee-collect-page .mobile-selection-modal .modal-content {
            min-height: 100vh;
            min-height: 100dvh;
            border: 0;
            border-radius: 0;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
        }

        .fee-collect-page .mobile-selection-modal .modal-header,
        .fee-collect-page .mobile-selection-modal .modal-footer {
            background: #fff;
            border-color: #e2e8f0;
        }

        .fee-collect-page .mobile-selection-modal .modal-body {
            padding: 1rem;
            overflow-y: auto;
            flex: 1 1 auto;
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-search {
            border-radius: 14px;
            min-height: 44px;
            font-size: 16px;
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-category {
            color: #64748b;
            font-size: 0.74rem;
            line-height: 1.1;
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-footer {
            position: sticky;
            bottom: 0;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
            padding: 0.9rem 1rem;
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-footer .selection-meta {
            font-size: 0.82rem;
            color: #475569;
            flex: 1 1 140px;
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .fee-collect-page .mobile-selection-modal .selection-count {
            color: #64748b;
            font-size: 0.74rem;
        }

        .fee-collect-page .mobile-selection-modal .selection-total {
            color: #0f172a;
            font-size: 0.9rem;
            font-weight: 800;
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-mark {
            width: 26px;
            height: 26px;
            min-width: 26px;
            padding: 0;
            border: 1px solid #cbd5e1;
            background: transparent;
            color: #64748b;
            font-size: 0;
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-mark::before {
            content: '+';
            font-size: 1rem;
            font-weight: 500;
            line-height: 1;
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-mark.is-selected {
            border-color: var(--c-primary);
            background: var(--c-primary);
            color: var(--c-on-primary);
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-mark.is-selected::before {
            content: '✓';
            font-size: 0.85rem;
            font-weight: 800;
        }

        .fee-collect-page .mobile-selection-modal .mobile-selection-footer .selection-action {
            min-height: 48px;
            border-radius: 14px;
            min-width: 160px;
        }

        .fee-collect-page .mobile-cart-backdrop {
            position: fixed;
            inset: 0;
            z-index: 1040;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(1px);
        }

        .fee-collect-page .mobile-cart-backdrop.is-visible {
            display: block;
        }

        body.mobile-cart-open {
            overflow: hidden;
        }

        .fee-collect-page .mobile-quick-actions {
            display: grid;
            grid-template-columns: 1fr;
            gap: 0.75rem;
        }

        @media (min-width: 1024px) {
            .fee-collect-page .mobile-collect-shell,
            .fee-collect-page .mobile-quick-actions,
            .fee-collect-page .mobile-cart-backdrop {
                display: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet {
                position: static !important;
                inset: auto !important;
                left: auto !important;
                right: auto !important;
                bottom: auto !important;
                transform: none !important;
                transition: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                overflow: visible !important;
                max-height: none !important;
                width: auto !important;
                z-index: auto !important;
            }

            .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle {
                display: none !important;
            }

            .fee-collect-page .mobile-cart-toggle-wrap {
                display: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet .card-body,
            .fee-collect-page .mobile-checkout-sheet .card-footer {
                display: block !important;
                max-height: none !important;
            }
        }

        @media (max-width: 991.98px) {
            .fee-collect-page {
                padding-left: 0.75rem;
                padding-right: 0.75rem;
            }

            .fee-collect-page .student-header-card .card-inner {
                padding: 1rem;
                gap: 0.75rem;
                align-items: flex-start;
            }

            .fee-collect-page .student-identity {
                width: 100%;
            }

            .fee-collect-page .student-name {
                white-space: normal;
            }

            .fee-collect-page .meta-chips {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .fee-collect-page .chip {
                min-width: 0;
                width: 100%;
            }

            .fee-collect-page .chip--switch {
                grid-column: 1 / -1;
            }

            .fee-collect-page .chip--switch .d-flex {
                flex-direction: column;
                align-items: stretch !important;
            }

            .fee-collect-page .chip--switch .form-control,
            .fee-collect-page .chip--switch .btn {
                width: 100%;
            }

            .fee-collect-page .scroll-area {
                max-height: none !important;
            }

            .fee-collect-page .history-summary {
                width: 100%;
                justify-content: flex-start;
                margin-left: 0 !important;
                margin-top: 0.5rem;
            }
        }

        @media (max-width: 1023.98px) {
            .fee-collect-page {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
                padding-bottom: 6.5rem;
            }

            .fee-collect-page .student-header-card {
                display: none !important;
            }

            .fee-collect-page .desktop-collect-layout > .fcp-items-col,
            .fee-collect-page .desktop-collect-layout > .fcp-cats-col {
                display: none !important;
            }

            .fee-collect-page .mobile-collect-shell {
                display: block;
                margin-bottom: 0.9rem;
            }

            .fee-collect-page #mainTabs {
                position: sticky;
                top: var(--mobile-tabs-top, 0px);
                z-index: 1035;
                gap: 0.25rem !important;
                margin-bottom: 0.85rem !important;
                padding: 0.25rem;
                background: #f1f5f9;
                border: 0;
                border-radius: 12px;
                backdrop-filter: blur(8px);
                margin-left: -0.5rem;
                margin-right: -0.5rem;
            }

            .fee-collect-page #mainTabs .nav-link,
            .fee-collect-page #mainTabs .nav-link:hover,
            .fee-collect-page #mainTabs .nav-link.active {
                border: 0 !important;
                border-radius: 8px !important;
                background: transparent !important;
                box-shadow: none !important;
                padding: 0.55rem 0.8rem;
            }

            .fee-collect-page #mainTabs .nav-link.active {
                background: #ffffff !important;
                color: #111827;
                box-shadow: 0 1px 3px rgba(15, 23, 42, 0.12) !important;
            }

            .fee-collect-page .mobile-topbar {
                display: block;
                position: sticky;
                top: 0;
                z-index: 1040;
                margin-bottom: 0.75rem;
                background: #ffffff !important;
                border: 1px solid #e2e8f0;
                border-radius: 16px;
                box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
            }

            .fee-collect-page .mobile-topbar .mobile-topbar-row {
                gap: 0.5rem;
            }

            .fee-collect-page .mobile-topbar .mobile-icon-btn {
                width: 40px;
                height: 40px;
                min-width: 40px;
                border-radius: 12px;
            }

            .fee-collect-page .mobile-meta-row {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.4rem;
                overflow: visible;
            }

            .fee-collect-page .mobile-meta-chip {
                min-width: 0;
                overflow: hidden;
                padding: 0.45rem 0.6rem;
                border-radius: 10px;
                text-align: left;
                text-overflow: ellipsis;
                font-size: 0.75rem;
            }

            .fee-collect-page .mobile-summary-card {
                margin-top: 0.75rem;
            }

            .fee-collect-page .mobile-checkout-sheet {
                border: 1px solid var(--mobile-sheet-border);
                border-bottom: 0;
                position: fixed;
                left: 0;
                right: 0;
                bottom: 0;
                --mobile-collapsed-sheet-height: 80px;
                padding: 0;
                padding-bottom: env(safe-area-inset-bottom);
                z-index: 1045;
                transition: transform 0.24s ease, box-shadow 0.24s ease;
                box-shadow: 0 -16px 40px rgba(23, 32, 51, 0.18);
                border-radius: 28px 28px 0 0;
                overflow: hidden;
                height: 90dvh;
                max-height: 90dvh;
                transform: translateY(calc(100% - var(--mobile-collapsed-sheet-height)));
            }

            .fee-collect-page .mobile-checkout-sheet.is-open {
                transform: translateY(0);
                max-height: 90dvh;
            }

            body.modal-open .fee-collect-page .mobile-checkout-sheet {
                z-index: 1030;
            }

            .fee-collect-page .mobile-checkout-sheet > .card,
            .fee-collect-page .mobile-checkout-sheet #feeForm {
                min-height: 0;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open > .card,
            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm {
                display: flex;
                flex-direction: column;
                min-height: 0;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm {
                flex: 1 1 auto;
                min-height: 0;
            }

            .fee-collect-page .mobile-checkout-sheet > .card {
                background: var(--mobile-sheet-surface);
                color: var(--mobile-sheet-primary-text);
            }

            .fee-collect-page .mobile-checkout-sheet:not(.is-open) #feeForm {
                display: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet .card-header {
                padding: 0 !important;
                border: 0 !important;
                background: transparent !important;
            }

            .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle strong {
                font-size: 1.1rem;
                line-height: 1.1;
            }

            .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle small {
                font-size: 0.72rem;
            }

            .fee-collect-page .mobile-checkout-sheet .mobile-cart-chevron {
                display: inline-flex;
                width: 34px;
                height: 34px;
                flex: 0 0 34px;
                align-items: center;
                justify-content: center;
                border: 1px solid #dbe4ee !important;
                border-radius: 50%;
                background: #fff !important;
                color: #334155;
                font-size: 0.95rem;
                font-family: inherit;
                line-height: 1;
                padding: 0;
                appearance: none;
                -webkit-appearance: none;
                box-shadow: none !important;
                cursor: pointer;
                vertical-align: middle;
            }

            .fee-collect-page .mobile-checkout-sheet .mobile-cart-chevron:hover,
            .fee-collect-page .mobile-checkout-sheet .mobile-cart-chevron:focus {
                border-color: #cbd5e1 !important;
                background: #fff !important;
                box-shadow: none !important;
                outline: none;
            }

            .fee-collect-page .mobile-checkout-sheet .card-footer .collect-btn {
                text-transform: none;
            }

            .fee-collect-page .mobile-checkout-sheet .card-footer .collect-btn:disabled {
                background: #e2e8f0 !important;
                color: #475569 !important;
                opacity: 1;
            }

            .fee-collect-page .mobile-checkout-sheet .card-header > .d-flex.align-items-center.gap-2 {
                display: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-empty-cart {
                min-height: 0;
                padding: 1.15rem 0.75rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .card-header {
                position: sticky;
                top: 0;
                z-index: 3;
                background: #fff !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .card-body {
                display: flex !important;
                flex: 1 1 auto;
                min-height: 0;
                max-height: none;
                overflow: hidden;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .card-body .scroll-area {
                flex: 1 1 auto;
                min-height: 0;
                max-height: none !important;
                overflow-y: auto;
                scrollbar-width: thin;
                scrollbar-color: rgba(100, 116, 139, 0.75) transparent;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-cart-toggle {
                border-radius: 22px 22px 0 0;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-cart-toggle-wrap {
                padding-bottom: 0.75rem;
                border-bottom: 1px solid #eef2f7;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-cart-badge,
            .fee-collect-page .mobile-checkout-sheet.is-open #mobileCartTotal {
                display: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #mobileCartCount {
                color: #0f172a;
                font-size: 1rem !important;
                font-weight: 700;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .card-footer {
                position: static;
                flex: 0 0 auto;
                min-height: 0;
                overflow: visible;
                display: block !important;
                border-top: 1px solid #e2e8f0 !important;
                box-shadow: 0 -8px 22px rgba(15, 23, 42, 0.06);
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .card-footer .collect-btn:disabled {
                background: #e2e8f0 !important;
                color: #475569 !important;
            }

            /* Compact mobile checkout spacing: preserve touch targets, remove excess whitespace. */

            .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle-wrap {
                margin-top: 0 !important;
                padding: 0.45rem 0.75rem 0.55rem;
                gap: 0.45rem;
            }

            .fee-collect-page .mobile-checkout-sheet .mobile-cart-handle {
                width: 28px;
                height: 3px;
                margin-bottom: 0.45rem;
            }

            .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle {
                padding: 0;
                border: 0;
                background: transparent;
                min-height: 58px;
            }

            .fee-collect-page .mobile-checkout-sheet .card-body {
                max-height: calc(100dvh - 210px);
                overflow-y: auto;
                padding-bottom: 1rem !important;
                display: none !important;
                padding: 0.45rem 0.75rem 0.5rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet .card-footer {
                position: sticky;
                bottom: 0;
                z-index: 2;
                display: none !important;
                padding: 0.5rem 0.75rem calc(0.5rem + env(safe-area-inset-bottom)) !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm .card-footer > .mb-3 {
                margin-bottom: 0.45rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm .card-footer > .d-flex {
                margin-bottom: 0.35rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm .card-footer > hr {
                margin: 0.45rem 0 !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm .discount-row {
                padding: 0.45rem !important;
                margin-bottom: 0.45rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm .cart-row {
                gap: 0.2rem 0.35rem;
                padding: 0.45rem 0.5rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #feeItems,
            .fee-collect-page .mobile-checkout-sheet.is-open #cartItems {
                gap: 0.3rem !important;
            }

            /* 16px stops iOS Safari zooming the page on focus; 44px is the touch-target floor. */

            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm .form-control,
            .fee-collect-page .mobile-checkout-sheet.is-open #feeForm .input-group-text {
                min-height: 44px;
                padding-top: 0.35rem;
                padding-bottom: 0.35rem;
                font-size: 16px !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #cartItems .cart-row {
                position: relative;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #cartItems .cart-row-main {
                padding-right: 2.75rem;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #cartItems .cart-row-remove {
                position: absolute !important;
                top: 0 !important;
                right: 0 !important;
                width: 44px !important;
                height: 44px !important;
                display: grid !important;
                place-items: center;
                font-size: 15px !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .card-footer .collect-btn {
                position: sticky;
                bottom: 0;
                z-index: 4;
                border-radius: 16px !important;
                background: var(--c-primary) !important;
                color: var(--c-on-primary) !important;
                box-shadow: none;
                min-height: 46px;
                padding-top: 0.55rem !important;
                padding-bottom: 0.55rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row {
                min-height: 34px;
                align-items: center;
                padding: 0 0.15rem 0.4rem !important;
                margin-bottom: 0.45rem !important;
                border-bottom: 1px solid #e2e8f0;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row > span:first-child,
            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card > .d-flex > span:first-child {
                color: #64748b !important;
                font-size: 0.65rem !important;
                font-weight: 800 !important;
                letter-spacing: 0.08em;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row #subtotalAmount {
                color: #64748b !important;
                font-size: 1.15rem !important;
                font-weight: 800 !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row > span:first-child,
            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row > span:first-child,
            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount > label {
                font-size: 0.68rem !important;
                font-weight: 800 !important;
                letter-spacing: 0.08em;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card > .d-flex {
                margin-bottom: 0.45rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card .discount-type-btn {
                min-width: 44px;
                height: 44px;
                padding: 0.15rem 0.5rem;
                border: 1px solid #dbe4ee;
                border-radius: 8px;
                background: #fff;
                color: #475569;
                font-size: 0.72rem;
                font-weight: 800;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card .discount-type-btn.active {
                border-color: var(--c-primary);
                background: var(--c-primary);
                color: var(--c-on-primary);
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-controls #discountInput {
                width: 96px !important;
                min-width: 96px;
                min-height: 44px;
                padding: 0.2rem 0.6rem;
                text-align: right;
                font-size: 16px;
                font-weight: 700;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-controls .discount-type-btn {
                min-width: 44px;
                height: 44px;
                padding: 0.15rem 0.5rem;
                font-size: 0.8rem;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-controls .discount-type-btn + .discount-type-btn {
                margin-left: -1px;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-controls #btnFlat {
                border-radius: 8px 0 0 8px;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-controls #btnPercent {
                border-radius: 0 8px 8px 0;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card #discountInput {
                min-height: 44px;
                border: 1px solid #dbe4ee;
                border-radius: 8px;
                background: #fff;
                font-size: 16px;
                font-weight: 600;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card .discount-amount-line {
                color: #16a34a !important;
                font-size: 0.72rem;
                font-weight: 800;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-head {
                min-width: 0;
                margin-bottom: 0.35rem !important;
                display: contents !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-head > :first-child {
                flex: 0 0 auto;
                white-space: nowrap;
                grid-column: 1;
                align-self: start;
                padding-top: 0.55rem;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-controls {
                min-width: 0;
                margin-left: auto !important;
                gap: 0 !important;
                grid-column: 2;
                grid-row: 1;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card > .d-flex:last-child {
                grid-column: 1 / -1;
                display: flex !important;
                justify-content: space-between !important;
                margin-top: 0 !important;
                margin-bottom: 0 !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card > .d-flex:last-child .text-muted {
                font-size: 0.78rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row > div {
                display: flex;
                align-items: baseline;
                gap: 0.25rem;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row > div > span:first-child {
                font-size: 0.8rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount #paymentAmount {
                min-height: 48px;
                margin-top: 0.25rem;
                border-radius: 10px !important;
                font-size: 0.95rem !important;
                font-weight: 700;
                letter-spacing: 0.02em;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount small {
                display: block;
                margin-top: 0.35rem;
                font-size: 0.74rem !important;
                line-height: 1.35;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .payment-meta-row {
                display: block !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount {
                margin-bottom: 0.75rem !important;
                display: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .payment-meta-row > .mb-3,
            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount {
                margin-bottom: 0.35rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .payment-meta-row #paymentDate {
                height: 44px;
                min-height: 44px !important;
                margin-top: 0.15rem;
                padding: 0.25rem 0.6rem;
                font-size: 16px !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card {
                border: 1px solid #dbe4ee;
                border-radius: 12px;
                background: #f8fafc;
                display: grid;
                grid-template-columns: 1fr auto;
                row-gap: 0.35rem;
                align-items: center;
                margin-bottom: 0.35rem !important;
                padding: 0.45rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card:not(.has-discount) > .d-flex:last-child {
                display: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row {
                align-items: center;
                border-bottom: 1px solid #e2e8f0;
                position: relative;
                margin-top: 1.05rem !important;
                min-height: 48px;
                margin: 0.35rem 0 0.45rem !important;
                padding: 0.1rem 0.15rem 0.35rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row #totalAmount {
                color: var(--mobile-sheet-total) !important;
                font-weight: 800 !important;
                line-height: 0.95;
                font-size: 1.6rem !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open #descriptionInput {
                min-height: 56px;
                height: 56px;
                padding: 0.5rem 0.6rem;
                font-size: 16px !important;
            }

            .fee-collect-page .mobile-checkout-sheet.is-open .mobile-cart-toggle .mobile-cart-chevron {
                transform: rotate(180deg);
            }

            .fee-collect-page .mobile-cart-backdrop.is-visible {
                display: block;
            }

            .fee-collect-page .mobile-topbar .student-name {
                font-size: 0.95rem;
            }

            .fee-collect-page .mobile-selection-modal .modal-dialog {
                margin: 0;
            }
        }

        @media (max-width: 575.98px) {
            .fee-collect-page {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }

            .fee-collect-page .mobile-checkout-sheet,
            .fee-collect-page .mobile-checkout-sheet > .card,
            .fee-collect-page .mobile-checkout-sheet #cartItems,
            .fee-collect-page .mobile-checkout-sheet #cartItems .payment-card {
                width: 100% !important;
                max-width: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet > .card {
                margin-left: 0 !important;
                margin-right: 0 !important;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row {
                width: 100% !important;
                max-width: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row .gross-line-amount {
                display: none !important;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row .inv-subtotal-display,
            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row .due-line-amount {
                display: block !important;
                flex: 1 1 100%;
                margin-left: 0;
                text-align: right;
                font-size: 0.9rem;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row .inv-subtotal-display::before,
            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row .due-line-amount::before {
                content: "Line total  BDT ";
                color: #64748b;
                font-size: 0.75rem;
                font-weight: 600;
                white-space: pre;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row .cart-row-remove {
                grid-area: remove;
                align-self: start;
                justify-self: end;
                border: 0 !important;
                padding: 0 !important;
                background: transparent !important;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory {
                display: flex !important;
                flex-direction: column;
                gap: 8px;
                position: relative;
                background: #f2fbf5 !important;
                border: 1px solid #cfe7d8 !important;
                border-radius: 12px !important;
                padding: 8px 10px !important;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-row-main {
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                justify-content: center;
                gap: 0.08rem;
                padding-right: 0.25rem;
                width: 100%;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-row-remove {
                position: absolute;
                top: 0;
                right: 0;
                width: 44px;
                height: 44px;
                display: grid !important;
                place-items: center;
                color: #6b7a90 !important;
                font-size: 13px;
                border: 0 !important;
                border-radius: 6px !important;
                background: transparent !important;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-line-title {
                padding-right: 2.5rem;
                font-size: 0.875rem;
                line-height: 1.35;
                font-weight: 600;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-line-subtitle {
                display: none !important;
                font-size: 0.63rem;
                line-height: 1.15;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-row-controls {
                display: flex !important;
                flex-wrap: wrap;
                gap: 8px;
                align-items: center;
                width: 100%;
                flex-direction: row !important;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group {
                flex-direction: row !important;
                align-items: center;
                min-width: 0;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-label {
                color: #6b7a90;
                font-size: 12px;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group--unit .mono {
                color: #14213d !important;
                font-size: 12px !important;
                font-weight: 600;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-qty-stepper {
                height: 44px;
                border-color: #cfe7d8;
                border-radius: 8px;
                background: #fff;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-qty-stepper-btn {
                width: 40px;
                font-size: 18px;
                background: transparent;
                color: #6b7a90;
                border-radius: 7px;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-qty-stepper-input {
                width: 40px !important;
                height: auto !important;
                min-height: 0 !important;
                align-self: stretch;
                flex: 0 0 40px;
                border-left-color: #cfe7d8 !important;
                border-right-color: #cfe7d8 !important;
                color: #14213d;
                font-size: 16px !important;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group--paid .form-control {
                width: 84px;
                height: 44px;
                flex: 0 0 84px;
                border: 1px solid #cfe7d8 !important;
                border-radius: 8px !important;
                background: #fff !important;
                color: #14213d;
                padding: 0 8px;
                font-size: 16px !important;
                font-weight: 600;
                text-align: right;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group--unit {
                flex: 1 1 0;
                width: auto;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group--qty {
                flex: 0 0 auto;
                width: auto;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group--paid {
                flex: 1 1 0;
                width: auto;
            }

            .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group--paid .input-group {
                width: 100%;
            }

            .fee-collect-page .student-header-card .card-inner {
                padding: 0.85rem;
            }

            .fee-collect-page .meta-chips {
                grid-template-columns: 1fr;
            }

            .fee-collect-page .back-btn {
                width: 100%;
                justify-content: center;
            }

            .fee-collect-page #mainTabs .nav-link {
                padding: 0.65rem 0.9rem;
                font-size: 0.95rem;
            }

            .fee-collect-page .card .card-header,
            .fee-collect-page .card .card-body,
            .fee-collect-page .card form .card-footer {
                padding-left: 0.9rem !important;
                padding-right: 0.9rem !important;
            }

            .fee-collect-page .cart-row {
                grid-template-columns: minmax(0, 1fr) auto;
                gap: 0.28rem 0.45rem;
                padding: 0.55rem 0.6rem !important;
            }

            .fee-collect-page #cartItems {
                gap: 0.4rem !important;
            }

            .fee-collect-page .cart-controls {
                justify-content: flex-start;
            }

            .fee-collect-page .cart-row-controls {
                flex-direction: column;
                align-items: stretch;
            }

            .fee-collect-page .cart-control-group {
                flex: 1 1 100%;
                width: 100%;
            }

            .fee-collect-page .cart-control-group--qty {
                width: auto;
                flex: 0 0 auto;
            }

            .fee-collect-page .cart-control-group--paid .input-group {
                max-width: 100%;
            }

            .fee-collect-page .cart-row-controls .cart-line-total {
                margin-left: 0;
                align-self: flex-end;
            }

            .fee-collect-page .history-summary {
                font-size: 0.8rem;
            }

            .fee-collect-page .mobile-topbar .mobile-topbar-row {
                align-items: flex-start;
            }

            .fee-collect-page .mobile-chip-scroll {
                flex-direction: column;
                align-items: stretch;
                gap: 0.45rem;
                overflow-x: visible;
                padding-bottom: 0;
            }

            .fee-collect-page .mobile-chip-scroll .mobile-select-chip {
                width: 100%;
                min-width: 0;
                flex: 0 0 auto;
            }

            .fee-collect-page .mobile-chip-scroll::after {
                display: none;
            }

            .fee-collect-page .mobile-select-chip {
                min-width: 118px;
                padding: 0.68rem 0.78rem;
            }

            .fee-collect-page .mobile-selection-modal .modal-body {
                padding: 0.9rem;
            }

            .fee-collect-page .mobile-selection-modal #mobileSelectionList {
                display: flex !important;
                flex-direction: column !important;
                gap: 0.35rem !important;
            }

            .fee-collect-page .mobile-selection-modal .mobile-selection-row {
                display: flex;
                align-items: center;
                gap: 0.45rem;
                padding: 0.55rem 0.7rem;
                border-radius: 12px;
            }

            .fee-collect-page .mobile-selection-modal .mobile-selection-title {
                font-size: 0.8rem;
                line-height: 1.15;
                margin-bottom: 0.08rem;
            }

            .fee-collect-page .mobile-selection-modal .mobile-selection-subtitle,
            .fee-collect-page .mobile-selection-modal .mobile-selection-price {
                font-size: 0.65rem;
                line-height: 1.15;
            }

            .fee-collect-page .mobile-selection-modal .mobile-selection-mark {
                min-width: 3.8rem;
                padding: 0.28rem 0.45rem;
                font-size: 0.62rem;
            }

            .fee-collect-page .mobile-selection-modal .mobile-selection-footer {
                padding: 0.8rem 0.9rem;
            }
        }

        @media (min-width: 768px) and (max-width: 1023.98px) {
            .fee-collect-page .mobile-selection-modal .modal-dialog {
                width: min(92vw, 860px);
                margin: 1rem auto;
                height: auto;
            }

            .fee-collect-page .mobile-selection-modal .modal-content {
                min-height: auto;
                border-radius: 24px;
                overflow: hidden;
            }

            .fee-collect-page .mobile-checkout-sheet {
                width: min(100%, 860px);
                left: 50%;
                right: auto;
                transform: translateX(-50%) translateY(calc(100% - var(--mobile-collapsed-sheet-height)));
            }

            .fee-collect-page .mobile-checkout-sheet.is-open {
                transform: translateX(-50%) translateY(0);
            }
        }

        @media (max-width: 1023.98px) {
            .fee-collect-page .student-search-trigger {
                min-width: 0;
            }
        }

        .fee-collect-page .mobile-only {
            display: none;
        }

        @media (max-width: 1023.98px) {
            .fee-collect-page .mobile-only {
                display: block;
            }
        }

        .fee-collect-page .student-search-trigger {
            border-radius: 12px;
            min-width: 118px;
        }

        .fee-collect-page .student-search-modal .modal-header,
        .fee-collect-page .student-search-modal .modal-footer {
            border-color: #eef2f7;
        }

        .fee-collect-page .student-search-results {
            min-height: 120px;
        }

        .fee-collect-page .student-search-table thead th {
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            border-top: 0;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.55rem 0.75rem;
            white-space: nowrap;
        }

        .fee-collect-page .student-search-table tbody td {
            padding: 0.45rem 0.75rem;
            font-size: 0.9rem;
            color: #0f172a;
            white-space: nowrap;
        }

        .fee-collect-page .student-search-row {
            cursor: pointer;
            transition: background-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        }

        .fee-collect-page .student-search-row:hover,
        .fee-collect-page .student-search-row:focus {
            background: #eff6ff;
            box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.18);
            outline: none;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-modal .modal-content {
            background: #111827;
            color: #e2e8f0;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-modal .modal-header,
        html[data-theme='dark'] .fee-collect-page .student-search-modal .modal-footer {
            border-color: rgba(148, 163, 184, 0.18);
        }

        html[data-theme='dark'] .fee-collect-page .student-search-table thead th {
            border-bottom-color: rgba(148, 163, 184, 0.18);
            color: #cbd5e1;
            background: rgba(15, 23, 42, 0.96);
        }

        html[data-theme='dark'] .fee-collect-page .student-search-table tbody td {
            color: #e2e8f0;
            border-color: rgba(148, 163, 184, 0.14);
        }

        html[data-theme='dark'] .fee-collect-page .student-search-row:hover,
        html[data-theme='dark'] .fee-collect-page .student-search-row:focus {
            background: rgba(30, 41, 59, 0.95);
        }

        html[data-theme='dark'] .fee-collect-page {
            color: #e2e8f0;
            background: #0b1020;
        }

        html[data-theme='dark'] .fee-collect-page .student-header-card,
        html[data-theme='dark'] .fee-collect-page .card,
        html[data-theme='dark'] .fee-collect-page .modal-content {
            background: #0f172a !important;
            border-color: rgba(148, 163, 184, 0.18) !important;
            box-shadow: 0 12px 28px rgba(2, 6, 23, 0.38) !important;
        }

        html[data-theme='dark'] .fee-collect-page .student-header-card .card-inner,
        html[data-theme='dark'] .fee-collect-page .card .card-body,
        html[data-theme='dark'] .fee-collect-page .card form .card-footer,
        html[data-theme='dark'] .fee-collect-page #feeForm .card-footer {
            background: #0f172a !important;
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .card .card-header,
        html[data-theme='dark'] .fee-collect-page .card-header.bg-white,
        html[data-theme='dark'] .fee-collect-page .card-footer.bg-white,
        html[data-theme='dark'] .fee-collect-page .fee-card.bg-white {
            background: #0b1120 !important;
            color: #e2e8f0 !important;
            border-color: rgba(148, 163, 184, 0.14) !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-tabs-wrap {
            background: #0b1120 !important;
            border-bottom-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-tabs .nav-link {
            background: #111827 !important;
            color: #cbd5e1 !important;
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-tabs .nav-link.active {
            background: #f8fafc !important;
            color: #111827 !important;
            border-color: rgba(248, 250, 252, 0.65) !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-summary-card,
        html[data-theme='dark'] .fee-collect-page .assigned-fees-table-shell {
            background: #111827 !important;
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-table thead th {
            background: #0b1120 !important;
            color: #94a3b8 !important;
            border-bottom-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td {
            background: #111827 !important;
            color: #e2e8f0 !important;
            border-top-color: rgba(148, 163, 184, 0.14) !important;
        }

        /* The rule above would otherwise turn Paid/Due white */
        html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td.text-success {
            color: #4ade80 !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td.text-danger {
            color: #f87171 !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td.text-muted,
        html[data-theme='dark'] .fee-collect-page .assigned-fees-table tbody td .text-muted {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-summary-label {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-summary-value {
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-pill {
            background: #1e293b !important;
            color: var(--c-border) !important;
            border-color: var(--c-border) !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-pill--muted {
            background: #0f172a !important;
            color: #cbd5e1 !important;
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .card form .card-footer *,
        html[data-theme='dark'] .fee-collect-page #feeForm .card-footer * {
            border-color: rgba(148, 163, 184, 0.14) !important;
        }

        html[data-theme='dark'] .fee-collect-page .discount-row,
        html[data-theme='dark'] .fee-collect-page #discountSection {
            background: #0f172a !important;
            border: 1px solid rgba(148, 163, 184, 0.18) !important;
            border-radius: 14px !important;
            padding: 0.85rem !important;
        }

        html[data-theme='dark'] .fee-collect-page #discountSection {
            box-shadow: inset 0 0 0 1px rgba(30, 41, 59, 0.55) !important;
        }

        html[data-theme='dark'] .fee-collect-page .discount-row .d-flex.align-items-center.gap-2.mb-2 {
            margin-bottom: 0.55rem !important;
        }

        html[data-theme='dark'] .fee-collect-page .discount-type-btn {
            background: #111827 !important;
            color: #cbd5e1 !important;
            border: 1px solid rgba(148, 163, 184, 0.24) !important;
        }

        html[data-theme='dark'] .fee-collect-page .discount-type-btn.active {
            background: var(--c-primary) !important;
            color: var(--c-on-primary) !important;
            border-color: var(--c-primary) !important;
        }

        html[data-theme='dark'] .fee-collect-page #subtotalAmount,
        html[data-theme='dark'] .fee-collect-page #totalAmount,
        html[data-theme='dark'] .fee-collect-page .discount-amount-line {
            color: #cbd5e1 !important;
        }

        html[data-theme='dark'] .fee-collect-page #discountInput,
        html[data-theme='dark'] .fee-collect-page #paymentAmount,
        html[data-theme='dark'] .fee-collect-page #descriptionInput {
            background: #0b1120 !important;
            border-color: rgba(148, 163, 184, 0.24) !important;
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page #discountInput {
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.03) !important;
        }

        html[data-theme='dark'] .fee-collect-page #paymentAmount::placeholder,
        html[data-theme='dark'] .fee-collect-page #discountInput::placeholder,
        html[data-theme='dark'] .fee-collect-page #descriptionInput::placeholder {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .discount-row .form-label,
        html[data-theme='dark'] .fee-collect-page .discount-row .text-muted,
        html[data-theme='dark'] .fee-collect-page .discount-row .mono.text-muted,
        html[data-theme='dark'] .fee-collect-page .discount-row small {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page hr {
            border-top-color: rgba(148, 163, 184, 0.22) !important;
        }

        html[data-theme='dark'] .fee-collect-page .card-footer .d-flex.justify-content-between.align-items-baseline {
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .card-footer .d-flex.justify-content-between.align-items-center.mt-2 {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .card-footer .collect-btn {
            background: var(--c-primary) !important;
            color: var(--c-on-primary) !important;
            border: 0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .student-header-card .card-inner {
            border-bottom: 1px solid rgba(148, 163, 184, 0.14);
        }

        html[data-theme='dark'] .fee-collect-page .back-btn,
        html[data-theme='dark'] .fee-collect-page .btn-outline-primary,
        html[data-theme='dark'] .fee-collect-page .btn-outline-secondary {
            background: #111827 !important;
            border-color: var(--c-border) !important;
            color: #e2e8f0 !important;
            box-shadow: none !important;
        }

        html[data-theme='dark'] .fee-collect-page .back-btn:hover,
        html[data-theme='dark'] .fee-collect-page .btn-outline-primary:hover,
        html[data-theme='dark'] .fee-collect-page .btn-outline-secondary:hover {
            background: #1e293b !important;
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .label-tag,
        html[data-theme='dark'] .fee-collect-page .student-name,
        html[data-theme='dark'] .fee-collect-page .panel-eyebrow,
        html[data-theme='dark'] .fee-collect-page .cart-control-label,
        html[data-theme='dark'] .fee-collect-page .cart-line-subtitle,
        html[data-theme='dark'] .fee-collect-page .text-muted,
        html[data-theme='dark'] .fee-collect-page small,
        html[data-theme='dark'] .fee-collect-page .history-summary,
        html[data-theme='dark'] .fee-collect-page .student-search-modal .text-muted {
            color: #cbd5e1 !important;
        }

        html[data-theme='dark'] .fee-collect-page .meta-chips .chip,
        html[data-theme='dark'] .fee-collect-page .chip--switch,
        html[data-theme='dark'] .fee-collect-page .student-search-table thead th,
        html[data-theme='dark'] .fee-collect-page .student-search-table tbody td {
            background: #111827 !important;
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .meta-chips .chip-value,
        html[data-theme='dark'] .fee-collect-page .chip--switch .form-control,
        html[data-theme='dark'] .fee-collect-page .chip--switch .form-control::placeholder {
            color: #ffffff !important;
            -webkit-text-fill-color: #ffffff !important;
        }

        html[data-theme='dark'] .fee-collect-page .chip,
        html[data-theme='dark'] .fee-collect-page .chip--switch,
        html[data-theme='dark'] .fee-collect-page .student-search-modal .modal-header,
        html[data-theme='dark'] .fee-collect-page .student-search-modal .modal-footer,
        html[data-theme='dark'] .fee-collect-page .nav-tabs {
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .chip,
        html[data-theme='dark'] .fee-collect-page .student-search-table,
        html[data-theme='dark'] .fee-collect-page .payment-history-table,
        html[data-theme='dark'] .fee-collect-page .table-responsive,
        html[data-theme='dark'] .fee-collect-page .cart-qty-stepper,
        html[data-theme='dark'] .fee-collect-page .input-group,
        html[data-theme='dark'] .fee-collect-page .form-control,
        html[data-theme='dark'] .fee-collect-page textarea.form-control,
        html[data-theme='dark'] .fee-collect-page select.form-control {
            background: #111827 !important;
            color: #e2e8f0 !important;
            border-color: rgba(148, 163, 184, 0.2) !important;
        }

        html[data-theme='dark'] .fee-collect-page .form-control::placeholder,
        html[data-theme='dark'] .fee-collect-page textarea.form-control::placeholder {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .input-group-text,
        html[data-theme='dark'] .fee-collect-page .cart-qty-stepper-btn {
            background: #0b1120 !important;
            color: #cbd5e1 !important;
            border-color: rgba(148, 163, 184, 0.2) !important;
        }

        html[data-theme='dark'] .fee-collect-page .nav-tabs {
            border-bottom-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .nav-tabs .nav-link {
            background: #0f172a !important;
            color: #93c5fd !important;
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .nav-tabs .nav-link.active {
            background: #f8fafc !important;
            color: #111827 !important;
            border-color: rgba(248, 250, 252, 0.65) !important;
        }

        html[data-theme='dark'] .fee-collect-page .fee-card,
        html[data-theme='dark'] .fee-collect-page .inv-cat-item,
        html[data-theme='dark'] .fee-collect-page .inv-due-card,
        html[data-theme='dark'] .fee-collect-page .inv-item-card,
        html[data-theme='dark'] .fee-collect-page .cat-item,
        html[data-theme='dark'] .fee-collect-page .cart-row,
        html[data-theme='dark'] .fee-collect-page .student-search-row {
            background: #111827 !important;
            color: #e2e8f0 !important;
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .fee-card:hover,
        html[data-theme='dark'] .fee-collect-page .inv-cat-item:hover,
        html[data-theme='dark'] .fee-collect-page .inv-due-card:hover,
        html[data-theme='dark'] .fee-collect-page .inv-item-card:hover,
        html[data-theme='dark'] .fee-collect-page .cat-item:hover,
        html[data-theme='dark'] .fee-collect-page .cart-row:hover,
        html[data-theme='dark'] .fee-collect-page .student-search-row:hover {
            background: #1e293b !important;
        }

        html[data-theme='dark'] .fee-collect-page .inv-item-card--out {
            background: #0f172a !important;
            border-color: rgba(148, 163, 184, 0.14) !important;
            opacity: 0.55;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-modal .table-responsive,
        html[data-theme='dark'] .fee-collect-page .student-search-modal .student-search-table {
            background: #0f172a !important;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-table thead th {
            background: #0b1120 !important;
            color: #cbd5e1 !important;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-table tbody td {
            background: #111827 !important;
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-row:hover,
        html[data-theme='dark'] .fee-collect-page .student-search-row:focus {
            background: #1e293b !important;
            box-shadow: inset 0 0 0 1px rgba(96, 165, 250, 0.35) !important;
        }

        html[data-theme='dark'] .fee-collect-page .text-dark {
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .badge {
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-trigger {
            background: #111827 !important;
            color: #e2e8f0 !important;
            border-color: var(--c-border) !important;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-modal .modal-content {
            background: #0f172a !important;
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .student-search-modal .modal-body {
            background: #0f172a !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle {
            background: linear-gradient(135deg, #111827 0%, #0f172a 100%);
            color: #ffffff;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet .mobile-cart-toggle small {
            color: rgba(255, 255, 255, 0.72);
        }

        html[data-theme='dark'] .fee-collect-page .mobile-cart-summary {
            color: #ffffff;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-cart-summary .mobile-cart-total {
            color: #ffffff;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-cart-summary .mobile-cart-count {
            color: rgba(255, 255, 255, 0.82);
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row {
            border-bottom-color: rgba(148, 163, 184, 0.22) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row #subtotalAmount {
            color: #cbd5e1 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card {
            background: linear-gradient(135deg, #17202c 0%, #111827 100%) !important;
            border-color: rgba(96, 165, 250, 0.65) !important;
            box-shadow: 0 0 18px rgba(14, 165, 233, 0.24), inset 0 0 0 1px rgba(148, 163, 184, 0.08) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card #discountInput {
            background: #1a2332 !important;
            border-color: rgba(148, 163, 184, 0.42) !important;
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-card .discount-type-btn.active {
            background: var(--c-primary) !important;
            border-color: var(--c-primary) !important;
            color: var(--c-on-primary) !important;
            box-shadow: none !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row {
            border-bottom-color: rgba(148, 163, 184, 0.24) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row #totalAmount {
            color: var(--c-primary) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount #paymentAmount {
            background: #17202c !important;
            border-color: rgba(148, 163, 184, 0.42) !important;
            color: #e2e8f0 !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet {
            --mobile-sheet-surface: #0f172a;
            --mobile-sheet-subtle: #111827;
            --mobile-sheet-border: rgba(148, 163, 184, 0.24);
            --mobile-sheet-primary: var(--c-primary, #22a565);
            --mobile-sheet-primary-text: #f8fafc;
            --mobile-sheet-muted: #94a3b8;
            --mobile-sheet-total: var(--c-primary, #22a565);
            background: var(--mobile-sheet-surface);
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet > .card,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet .card-header,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet .card-footer {
            background: var(--mobile-sheet-surface) !important;
            border-color: var(--mobile-sheet-border) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet .mobile-empty-cart {
            color: var(--mobile-sheet-muted) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet .mobile-cart-chevron {
            border-color: var(--mobile-sheet-border);
            color: var(--mobile-sheet-primary-text);
            background: var(--mobile-sheet-subtle);
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-discount-controls .discount-type-btn {
            background: var(--mobile-sheet-subtle);
            border-color: var(--mobile-sheet-border);
            color: #cbd5e1;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row {
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row > span:first-child,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row > span:first-child,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-total-due-row > div > span:first-child,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount label,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount small {
            color: #cbd5e1 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-subtotal-row #subtotalAmount {
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open .mobile-payment-amount #paymentAmount,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open #paymentDate,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet.is-open #descriptionInput {
            background: #111827 !important;
            border-color: rgba(148, 163, 184, 0.34) !important;
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet .collect-btn {
            background: var(--c-primary) !important;
            border: 1px solid var(--c-primary) !important;
            color: var(--c-on-primary) !important;
            box-shadow: none !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet .collect-btn:disabled {
            background: #334155 !important;
            border-color: #475569 !important;
            color: #cbd5e1 !important;
            opacity: 1 !important;
        }

        @media (max-width: 991.98px) {
            .fee-collect-page .mobile-chip-scroll {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.45rem;
                overflow-x: visible;
                padding-bottom: 0;
            }

            .fee-collect-page .mobile-chip-scroll .mobile-select-chip {
                width: 100%;
                min-width: 0;
                flex: none;
            }

            .fee-collect-page .mobile-chip-scroll::after {
                display: none;
            }

        }

        @media (max-width: 575.98px) {
            .fee-collect-page .mobile-selection-modal #mobileSelectionList {
                display: flex !important;
                flex-direction: column !important;
                gap: 0.45rem !important;
            }

            .fee-collect-page .mobile-selection-modal .mobile-selection-row {
                width: 100% !important;
                max-width: 100%;
                flex: 0 0 auto;
            }
        }

        html[data-theme='dark'] .fee-collect-page .mobile-topbar,
        html[data-theme='dark'] .fee-collect-page .mobile-summary-card {
            background: #0f172a !important;
            border-color: rgba(148, 163, 184, 0.22) !important;
            color: #e2e8f0 !important;
            box-shadow: 0 10px 24px rgba(2, 6, 23, 0.32) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-topbar .mobile-icon-btn {
            background: #111827 !important;
            border-color: rgba(96, 165, 250, 0.42) !important;
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-meta-chip {
            background: #111827 !important;
            border-color: rgba(148, 163, 184, 0.22) !important;
            color: #cbd5e1 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-switch-row .form-control {
            background: #111827 !important;
            border-color: rgba(148, 163, 184, 0.28) !important;
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-switch-row .btn {
            background: var(--c-primary) !important;
            border-color: var(--c-primary) !important;
            color: var(--c-on-primary) !important;
        }

        html[data-theme='dark'] .fee-collect-page #mainTabs {
            background: #0b1120 !important;
            border-color: rgba(148, 163, 184, 0.18) !important;
        }

        html[data-theme='dark'] .fee-collect-page #mainTabs .nav-link {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page #mainTabs .nav-link.active {
            background: #1e293b !important;
            color: #f8fafc !important;
            box-shadow: 0 1px 4px rgba(2, 6, 23, 0.4) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-select-chip {
            background: #111827 !important;
            border-color: rgba(148, 163, 184, 0.24) !important;
            color: #e2e8f0 !important;
            box-shadow: 0 4px 14px rgba(2, 6, 23, 0.28) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-select-chip strong {
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-select-chip small,
        html[data-theme='dark'] .fee-collect-page .mobile-summary-line {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-select-chip.is-active {
            background: var(--c-primary-soft) !important;
            border-color: var(--c-primary) !important;
            color: var(--c-text) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .modal-header,
        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .modal-body,
        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .modal-footer {
            background: #0f172a !important;
            border-color: rgba(148, 163, 184, 0.22) !important;
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-search {
            background: #111827 !important;
            border-color: rgba(148, 163, 184, 0.28) !important;
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-category {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .modal-content {
            background: #171f2b !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-row {
            background: #111827 !important;
            border-color: rgba(148, 163, 184, 0.24) !important;
            color: #e2e8f0 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-row.is-selected {
            background: var(--c-primary-soft) !important;
            border-color: var(--c-primary) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-title,
        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-price {
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-subtitle {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-mark {
            border-color: rgba(96, 165, 250, 0.28) !important;
            background: transparent !important;
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .mobile-selection-mark.is-selected {
            border-color: var(--c-primary) !important;
            background: var(--c-primary) !important;
            color: var(--c-on-primary) !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .selection-count {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-selection-modal .selection-total {
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .cart-line-title {
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .cart-line-subtitle,
        html[data-theme='dark'] .fee-collect-page .cart-control-label {
            color: #94a3b8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .cart-row .input-group-text,
        html[data-theme='dark'] .fee-collect-page .cart-row .form-control,
        html[data-theme='dark'] .fee-collect-page .cart-row .cart-qty-stepper {
            background: #0b1120 !important;
            border-color: rgba(148, 163, 184, 0.28) !important;
            color: #f8fafc !important;
        }

        html[data-theme='dark'] .fee-collect-page .cart-row .cart-qty-stepper-btn {
            background: #1e293b !important;
            color: #cbd5e1 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory {
            background: #14261d !important;
            border-color: #25402f !important;
            color: #eef2f8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-line-title,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group--unit .mono {
            color: #eef2f8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-label,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-row-remove {
            color: #92a39a !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-qty-stepper,
        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-control-group--paid .form-control {
            background: #0f1a14 !important;
            border-color: #25402f !important;
            color: #eef2f8 !important;
        }

        html[data-theme='dark'] .fee-collect-page .mobile-checkout-sheet #cartItems .cart-row--inventory .cart-qty-stepper-btn {
            background: transparent !important;
            color: #92a39a !important;
        }

        html[data-theme='dark'] .fee-collect-page .payment-history-table .payment-history-items .badge {
            background: #1e293b !important;
            border-color: rgba(96, 165, 250, 0.35) !important;
            color: #dbeafe !important;
        }

        html[data-theme='dark'] .fee-collect-page .payment-history-table a {
            color: var(--c-primary) !important;
        }

        /* ══════════════════════════════════════════════════════════════════
           Compact admin alignment (UI audit 2026-12-07). Tokens only, so light
           and dark mode both follow the app's green brand colour.
        ══════════════════════════════════════════════════════════════════ */

        /* Header: crumb, name, one meta line, Student ID switch */
        .fee-collect-page .fcp-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1rem;
        }

        .fee-collect-page .fcp-header__identity {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
        }

        .fee-collect-page .fcp-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--c-primary-soft);
            color: var(--c-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
            flex-shrink: 0;
        }

        .fee-collect-page .fcp-header__title {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            line-height: 1.25;
            color: var(--c-text);
            white-space: normal;
        }

        .fee-collect-page .fcp-header__meta {
            margin-top: 2px;
            font-size: 13px;
            color: var(--c-text-muted);
        }

        .fee-collect-page .fcp-header__actions {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .fee-collect-page .fcp-cid-input {
            width: 150px;
            height: 36px;
            border-radius: 10px;
            font-size: 14px;
        }

        @media (max-width: 1023.98px) {
            .fee-collect-page .fcp-header:not(.fcp-header--plain) {
                display: none !important;
            }
        }

        /* No student selected */
        .fee-collect-page .fcp-empty-state {
            display: flex;
            justify-content: center;
            padding: 2.5rem 1rem;
        }

        .fee-collect-page .fcp-empty-state__body {
            width: 100%;
            max-width: 440px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            text-align: center;
        }

        .fee-collect-page .fcp-empty-state__icon {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--c-primary-soft);
            color: var(--c-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .fee-collect-page .fcp-empty-state__title {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: var(--c-text);
        }

        .fee-collect-page .fcp-empty-state__text {
            margin: -0.5rem 0 0;
            font-size: 14px;
            color: var(--c-text-muted);
        }

        .fee-collect-page .fcp-empty-state__form {
            display: flex;
            gap: 0.5rem;
            width: 100%;
        }

        .fee-collect-page .fcp-empty-state__form .fcp-cid-input {
            flex: 1 1 auto;
            width: auto;
            height: 40px;
        }

        .fee-collect-page .fcp-empty-state__or {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            font-size: 12px;
            color: var(--c-text-muted);
        }

        .fee-collect-page .fcp-empty-state__or::before,
        .fee-collect-page .fcp-empty-state__or::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--c-border);
        }

        .fee-collect-page .fcp-empty-state__search {
            width: 100%;
        }

        /* Counts and labels */
        .fee-collect-page .fcp-tab-count {
            display: inline-block;
            margin-left: 0.3rem;
            min-width: 1.4rem;
            padding: 0 0.45rem;
            border-radius: 999px;
            background: var(--c-surface-muted);
            color: var(--c-text-muted);
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            text-align: center;
        }

        .fee-collect-page #mainTabs .nav-link.active .fcp-tab-count {
            background: var(--c-primary-soft);
            color: var(--c-primary);
        }

        .fee-collect-page .fcp-count-badge {
            background: var(--c-surface-muted) !important;
            color: var(--c-text-muted) !important;
            border: 1px solid var(--c-border);
            font-weight: 600;
        }

        .fee-collect-page .fcp-count-badge--primary {
            background: var(--c-primary-soft) !important;
            color: var(--c-primary) !important;
            border-color: transparent;
        }

        .fee-collect-page .panel-eyebrow {
            font-size: 12px;
        }

        .fee-collect-page .fcp-field-label {
            margin-bottom: 0.3rem;
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 0;
            text-transform: none;
            color: var(--c-text-muted);
        }

        .fee-collect-page .fcp-sum-label {
            font-size: 13px;
            font-weight: 500;
            color: var(--c-text-muted);
        }

        .fee-collect-page .fcp-sum-label--strong {
            font-size: 14px;
            font-weight: 600;
            color: var(--c-text);
        }

        .fee-collect-page .fcp-group-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--c-text-muted);
        }

        .fee-collect-page .fcp-tag-danger {
            background: var(--c-danger-soft);
            color: #b91c1c;
        }

        html[data-theme='dark'] .fee-collect-page .fcp-tag-danger {
            color: #fca5a5;
        }

        /* Amounts use the body font with even-width digits, not a typewriter font */
        .fee-collect-page .mono,
        .fee-collect-page .fcp-num,
        .fee-collect-page .payment-history-amount {
            font-family: inherit !important;
            font-variant-numeric: tabular-nums;
        }

        .fee-collect-page .payment-history-table .payment-history-receipt-no {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            color: var(--c-primary);
        }

        /* Fee and item cards */
        .fee-collect-page .fcp-fee-amount {
            color: var(--c-primary);
        }

        .fee-collect-page .fee-card-badge {
            display: inline-block;
            padding: 1px 8px;
            border-radius: 999px;
            background: var(--c-primary-soft);
            color: var(--c-primary);
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            white-space: nowrap;
        }

        .fee-collect-page .fee-card.in-cart,
        .fee-collect-page .inv-item-card.in-cart,
        .fee-collect-page .inv-due-card.in-cart {
            opacity: 1 !important;
            border-color: var(--c-primary) !important;
            background: var(--c-primary-soft) !important;
        }

        html[data-theme='dark'] .fee-collect-page .fee-card.in-cart,
        html[data-theme='dark'] .fee-collect-page .inv-item-card.in-cart,
        html[data-theme='dark'] .fee-collect-page .inv-due-card.in-cart {
            background: var(--c-primary-soft) !important;
        }

        .fee-collect-page .fee-card.in-cart .fee-card-badge {
            background: var(--c-primary);
            color: var(--c-on-primary);
        }

        .fee-collect-page .cat-item,
        .fee-collect-page .inv-cat-item {
            min-width: 0;
            gap: 0.5rem;
        }

        .fee-collect-page .cat-name {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .fee-collect-page .cat-item > .badge,
        .fee-collect-page .inv-cat-item > .badge {
            flex-shrink: 0;
        }

        .fee-collect-page .mobile-select-chip {
            min-width: 0;
        }

        .fee-collect-page .mobile-select-chip strong {
            display: block;
            max-width: 100%;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* Cart rows wrap instead of cutting off the amount */
        .fee-collect-page .cart-row-main {
            min-width: 0;
        }

        .fee-collect-page .cart-row-controls .cart-line-total {
            margin-left: auto;
            white-space: nowrap;
            color: var(--c-primary) !important;
        }

        .fee-collect-page .cart-row--inventory .cart-control-group--paid {
            flex: 1 1 90px;
            min-width: 0;
        }

        .fee-collect-page .cart-row--inventory .cart-control-group--paid .input-group,
        .fee-collect-page .cart-row--inventory .cart-control-group--paid input {
            min-width: 0;
            width: 100%;
        }

        @media (prefers-reduced-motion: reduce) {
            .fee-collect-page .cart-row {
                animation: none !important;
            }
        }

        /* Totals and the Collect button use the brand colour */
        .fee-collect-page #totalAmount {
            color: var(--c-primary);
        }

        html[data-theme='dark'] .fee-collect-page #totalAmount {
            color: var(--c-primary) !important;
        }

        .fee-collect-page .collect-btn {
            background: var(--c-primary);
            color: var(--c-on-primary) !important;
            border: 0;
        }

        .fee-collect-page .collect-btn:hover:not(:disabled) {
            background: var(--c-primary-hover);
        }

        .fee-collect-page .collect-btn:disabled {
            background: #e2e8f0;
            color: #475569 !important;
            opacity: 1;
        }

        /* Fees tab */
        .fee-collect-page .assigned-fee-active-text.is-inactive {
            color: var(--c-text-muted);
            font-weight: 500;
        }

        .fee-collect-page .assigned-fees-waiver,
        .fee-collect-page .assigned-fees-sub {
            display: block;
            margin-top: 1px;
            font-size: 12px;
            font-weight: 400;
            color: var(--c-text-muted);
            white-space: nowrap;
        }

        .fee-collect-page .assigned-fees-paid-amount {
            color: var(--c-primary) !important;
        }

        .fee-collect-page .assigned-fees-due-amount {
            color: #b91c1c !important;
        }

        html[data-theme='dark'] .fee-collect-page .assigned-fees-due-amount {
            color: #f87171 !important;
        }

        .fee-collect-page .assigned-fees-row--inactive > td {
            background: var(--c-surface-muted);
        }

        .fee-collect-page .assigned-fees-table .assigned-fees-pill-group--same-as-tab {
            display: none;
        }

        .fee-collect-page .assigned-fees-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            scrollbar-width: none;
        }

        .fee-collect-page .assigned-fees-tabs .nav-item {
            flex: 0 0 auto;
        }

        .fee-collect-page .fcp-unsaved-bar {
            display: none;
        }

        /* Collect tab: category tabs, search, one table, plain payment panel */
        .fee-collect-page .fcp-items-card {
            border: 1px solid var(--c-border) !important;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            background: var(--c-surface);
        }

        /* Collect tab sidebar: a quiet list, one clear selected state, all from theme tokens */
        html body .fee-collect-page .fcp-cats-card {
            border: 1px solid var(--c-border) !important;
            background: var(--c-surface) !important;
            box-shadow: none !important;
            overflow: hidden;
        }

        html body .fee-collect-page .fcp-cats-card > .card-header {
            padding: 12px 14px !important;
            background: transparent !important;
            border-bottom: 1px solid var(--c-border) !important;
        }

        html body .fee-collect-page .fcp-cats-card > .card-header .fs-5 {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 7px;
            background: var(--c-primary-soft);
            color: var(--c-primary) !important;
            font-size: 12px !important;
        }

        html body .fee-collect-page .fcp-cats-card > .card-header .fs-5 i {
            color: inherit !important;
        }

        html body .fee-collect-page .fcp-cats-card > .card-header .panel-eyebrow {
            color: var(--c-text-muted) !important;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .08em;
        }

        html body .fee-collect-page .fcp-cats-card > .card-body {
            padding: 8px !important;
        }

        html body .fee-collect-page .fcp-cats-card .card-body > .d-flex {
            gap: 2px !important;
        }

        html body .fee-collect-page .fcp-cats-col .cat-item,
        html body .fee-collect-page .fcp-cats-col .inv-cat-item {
            position: relative;
            cursor: pointer;
            padding: 9px 10px !important;
            border: 0 !important;
            border-radius: 8px !important;
            background: transparent !important;
            color: var(--c-text) !important;
            font-size: 13px;
            font-weight: 500;
            transition: background .12s, color .12s;
        }

        html body .fee-collect-page .fcp-cats-col .cat-item .cat-name,
        html body .fee-collect-page .fcp-cats-col .inv-cat-item > span:first-child {
            color: inherit !important;
            font-weight: inherit !important;
        }

        html body .fee-collect-page .fcp-cats-col .cat-item:hover,
        html body .fee-collect-page .fcp-cats-col .inv-cat-item:hover {
            background: var(--c-bg) !important;
            transform: none !important;
            box-shadow: none !important;
        }

        html body .fee-collect-page .fcp-cats-col .cat-item:focus-visible,
        html body .fee-collect-page .fcp-cats-col .inv-cat-item:focus-visible {
            outline: 2px solid var(--c-primary);
            outline-offset: -2px;
        }

        html body .fee-collect-page .fcp-cats-col .cat-item.active,
        html body .fee-collect-page .fcp-cats-col .inv-cat-item.active {
            background: var(--c-primary-soft) !important;
            color: var(--c-primary) !important;
            font-weight: 600;
            box-shadow: none !important;
        }

        /* The layout's overflow-x: hidden turns body and .content-wrapper into scroll boxes, which stops sticky; clip hides the same overflow without that. */
        body:has(.fcp-cats-sticky),
        body:has(.fcp-cats-sticky) .content-wrapper {
            overflow-x: clip !important;
        }

        html body .fee-collect-page .fcp-cats-sticky {
            position: sticky;
            top: 12px;
            max-height: calc(100vh - 24px);
            overflow-y: auto;
            scrollbar-width: thin;
        }

        /* "All due" is the overview, so it keeps a little space from the individual categories */
        html body .fee-collect-page .fcp-cats-col .cat-item[data-cat="__due"] {
            margin-bottom: 8px;
        }

        html body .fee-collect-page .fcp-cats-col .cat-item .badge,
        html body .fee-collect-page .fcp-cats-col .inv-cat-item .badge {
            min-width: 1.75rem;
            padding: 0.25rem 0.5rem !important;
            background: var(--c-bg) !important;
            color: var(--c-text-muted) !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            font-variant-numeric: tabular-nums;
        }

        html body .fee-collect-page .fcp-cats-col .cat-item.active .badge,
        html body .fee-collect-page .fcp-cats-col .inv-cat-item.active .badge {
            background: var(--c-primary) !important;
            color: var(--c-on-primary) !important;
        }

        .fee-collect-page .fcp-items-toolbar {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 12px;
            border-bottom: 1px solid var(--c-border);
        }

        .fee-collect-page .fcp-items-search {
            flex: 1;
            height: 34px;
            font-size: 13px;
            border-radius: 10px;
        }

        .fee-collect-page .fcp-items-toolbar .ds-btn {
            height: 34px;
        }

        .fee-collect-page .fcp-items-order {
            margin-left: 4px;
            font-size: 12px;
            color: var(--c-text-muted);
            white-space: nowrap;
        }

        .fee-collect-page .fcp-items-scroll {
            flex: 1;
            min-height: 220px;
            max-height: 62vh;
            overflow: auto;
        }

        .fee-collect-page .fcp-items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .fee-collect-page .fcp-items-table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            padding: 8px 12px;
            background: var(--c-surface-muted);
            border-bottom: 1px solid var(--c-border);
            color: var(--c-text-muted);
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            text-align: left;
            white-space: nowrap;
        }

        .fee-collect-page .fcp-items-table thead th.text-end {
            text-align: right;
        }

        .fee-collect-page .fcp-items-table tbody td {
            padding: 7px 12px;
            border-bottom: 1px solid var(--c-border);
            font-size: 13px;
            vertical-align: middle;
        }

        .fee-collect-page .fcp-items-table tbody tr.fee-card,
        .fee-collect-page .fcp-items-table tbody tr.inv-due-card,
        .fee-collect-page .fcp-items-table tbody tr.inv-item-card {
            border: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            color: var(--c-text) !important;
            box-shadow: none !important;
            transform: none !important;
            cursor: pointer;
            margin: 0;
            padding: 0;
            transition: background-color 0.12s ease;
        }

        /* A row that is already in the cart stays clickable so it can be unticked. */
        .fee-collect-page .fcp-items-table tbody tr.in-cart {
            pointer-events: auto;
            opacity: 1 !important;
        }

        .fee-collect-page .fcp-items-table tbody tr.fee-card:hover,
        .fee-collect-page .fcp-items-table tbody tr.inv-due-card:hover,
        .fee-collect-page .fcp-items-table tbody tr.inv-item-card:hover {
            background: var(--c-surface-muted) !important;
        }

        .fee-collect-page .fcp-items-table tbody tr.in-cart,
        .fee-collect-page .fcp-items-table tbody tr.in-cart:hover {
            background: var(--c-primary-soft) !important;
        }

        .fee-collect-page .fcp-items-table tbody tr.inv-item-card--out {
            color: var(--c-text-muted) !important;
            cursor: not-allowed;
            opacity: 1;
        }

        .fee-collect-page .fcp-check-cell {
            width: 40px;
        }

        .fee-collect-page .fcp-items-table input[type='checkbox'] {
            width: 16px;
            height: 16px;
            margin: 0;
            accent-color: var(--c-primary);
            cursor: pointer;
        }

        .fee-collect-page .fcp-items-table .fcp-fee-amount {
            color: var(--c-text);
            font-size: 13px;
            font-weight: 600;
        }

        .fee-collect-page .fcp-row-name {
            font-weight: 600;
        }

        .fee-collect-page .fcp-nowrap {
            white-space: nowrap;
        }

        .fee-collect-page .fcp-no-rows {
            padding: 40px 12px !important;
            text-align: center;
            color: var(--c-text-muted);
        }

        .fee-collect-page.payment-request-locked .fcp-items-table tbody tr {
            cursor: default;
        }

        .fee-collect-page .fcp-cart-count {
            font-size: 12px;
            color: var(--c-text-muted);
            font-weight: 400;
        }

        .fee-collect-page #cartBadge.fcp-cart-count {
            min-width: 0;
            padding: 0 !important;
            font-size: 12px !important;
            font-weight: 400 !important;
        }

        .fee-collect-page .fcp-remaining {
            display: flex;
            justify-content: space-between;
            margin: -0.5rem 0 1rem;
            font-size: 12px;
            color: var(--c-text-muted);
        }

        .fee-collect-page .payment-meta-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 8px;
        }

        .fee-collect-page .cart-line-discount,
        .fee-collect-page .cart-line-gross {
            display: block;
            font-size: 11px;
        }

        .fee-collect-page .cart-line-discount {
            color: var(--c-primary);
        }

        .fee-collect-page .cart-line-gross {
            text-decoration: line-through;
        }

        .fee-collect-page .cart-line-breakdown {
            font-size: 12px;
            color: var(--c-text-muted);
        }

        /* Fees tab: chips, underline tabs, one toolbar row, plain table */
        .fee-collect-page .fcp-panel-head,
        .fee-collect-page .fcp-fees-toolbar {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--c-border);
        }

        .fee-collect-page .fcp-fees-toolbar {
            padding: 10px 16px;
        }

        .fee-collect-page .fcp-panel-title {
            margin: 0 8px 0 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--c-text);
        }

        .fee-collect-page .fcp-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 28px;
            padding: 0 10px;
            border-radius: 999px;
            font-size: 12px;
            background: var(--c-surface);
            border: 1px solid var(--c-border);
            color: var(--c-text-muted);
            white-space: nowrap;
        }

        .fee-collect-page .fcp-chip strong {
            color: var(--c-text);
            font-weight: 600;
            font-variant-numeric: tabular-nums;
        }

        .fee-collect-page .fcp-chip--danger {
            background: var(--c-danger-soft);
            border-color: #fecaca;
            color: #b91c1c;
        }

        .fee-collect-page .fcp-chip--danger strong {
            color: #991b1b;
        }

        html[data-theme='dark'] .fee-collect-page .fcp-chip--danger,
        html[data-theme='dark'] .fee-collect-page .fcp-chip--danger strong {
            color: #fca5a5;
        }

        .fee-collect-page .fcp-fees-save-group {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .fee-collect-page .fcp-fees-dirty {
            font-size: 13px;
            color: var(--c-text-muted);
        }

        .fee-collect-page .js-discard-fees[hidden] {
            display: none !important;
        }

        .fee-collect-page .fcp-sub {
            display: block;
            font-size: 12px;
            color: var(--c-text-muted);
            font-weight: 400;
            margin-top: 1px;
        }

        .fee-collect-page .assigned-fees-tabs-wrap {
            background: none;
            border-bottom: 1px solid var(--c-border);
            padding: 0 12px !important;
        }

        .fee-collect-page .assigned-fees-tabs {
            gap: 2px;
            padding: 0;
            overflow-y: hidden;
            scrollbar-width: none;
        }

        .fee-collect-page .assigned-fees-tabs .nav-link,
        .fee-collect-page .assigned-fees-tabs .nav-link:hover,
        .fee-collect-page .assigned-fees-tabs .nav-link.active {
            border: 0;
            border-bottom: 2px solid transparent;
            border-radius: 0;
            background: none;
            box-shadow: none;
            padding: 10px 12px;
            margin-bottom: -1px;
            font-size: 13px;
            font-weight: 500;
            color: var(--c-text-muted);
        }

        .fee-collect-page .assigned-fees-tabs .nav-link:hover {
            color: var(--c-text);
        }

        .fee-collect-page .assigned-fees-tabs .nav-link.active {
            color: var(--c-primary);
            font-weight: 600;
            border-bottom-color: var(--c-primary);
        }

        .fee-collect-page .assigned-fees-tabs .badge {
            background: var(--c-surface-muted);
            color: var(--c-text-muted);
            border: 0;
            font-weight: 500;
        }

        .fee-collect-page .assigned-fees-tabs .nav-link.active .badge {
            background: var(--c-primary-soft);
            color: var(--c-primary);
        }

        .fee-collect-page .assigned-fees-table .custom-control-input:checked ~ .custom-control-label::before {
            background-color: var(--c-primary);
            border-color: var(--c-primary);
        }

        .fee-collect-page .assigned-fees-table .custom-control-input:focus ~ .custom-control-label::before {
            box-shadow: 0 0 0 0.2rem var(--c-primary-soft);
        }

        /* The lock icon needs space from its label, and the tag sits level with the switches. */
        .fee-collect-page .af-status .ds-tag {
            gap: 6px;
            margin: 0;
        }

        .fee-collect-page .fcp-arrears {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px 16px;
            padding: 10px 14px;
            margin-bottom: 16px;
            border: 1px solid #fecaca;
            border-radius: 12px;
            background: var(--c-danger-soft);
            color: #991b1b;
            font-size: 13px;
            font-weight: 600;
        }

        .fee-collect-page .fcp-arrears__text {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .fee-collect-page .fcp-session-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px 12px;
            margin-bottom: 12px;
            font-size: 13px;
        }

        .fee-collect-page .fcp-session-bar label {
            margin: 0;
            font-weight: 600;
            color: var(--c-text);
        }

        .fee-collect-page .fcp-session-bar select {
            width: auto;
            min-width: 160px;
            height: 34px;
            padding: 4px 32px 4px 12px;
            font-size: 13px;
        }

        .fee-collect-page .fcp-session-bar__note {
            color: var(--c-text-muted, #64748b);
        }

        .fee-collect-page .fcp-session-bar__back {
            font-weight: 600;
        }

        html[data-theme='dark'] .fee-collect-page .fcp-session-bar select {
            background-color: var(--c-surface-muted);
            color: var(--c-text);
        }

        html[data-theme='dark'] .fee-collect-page .fcp-arrears {
            border-color: #7f1d1d;
            color: #fca5a5;
        }

        .fee-collect-page .fcp-history-sessions {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            padding: 8px 16px 0;
        }

        .fee-collect-page .fcp-history-session {
            border: 0;
            border-bottom: 2px solid transparent;
            background: none;
            padding: 6px 12px;
            font-size: 13px;
            color: var(--c-text-muted);
        }

        .fee-collect-page .fcp-history-session.active {
            border-bottom-color: var(--c-primary);
            color: var(--c-primary);
            font-weight: 600;
        }

        .fee-collect-page .fcp-fees-note {
            padding: 10px 16px;
            font-size: 12px;
            color: var(--c-text-muted);
        }

        .fee-collect-page .assigned-fees-pane {
            padding: 0;
        }

        .fee-collect-page .assigned-fees-card {
            background: var(--c-surface);
        }

        @media (min-width: 1024px) {
            .fee-collect-page .assigned-fees-table-shell {
                border: 0;
                border-radius: 0;
                box-shadow: none;
            }
        }

        @media (max-width: 1023.98px) {
            .fee-collect-page .fcp-fees-save-group {
                display: none;
            }

            .fee-collect-page .assigned-fees-tabs .nav-link,
            .fee-collect-page .assigned-fees-tabs .nav-link.active {
                background: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }

            .fee-collect-page .assigned-fees-table td.af-action .ds-btn {
                min-height: 40px;
            }

            .fee-collect-page .fcp-panel-head,
            .fee-collect-page .fcp-fees-toolbar {
                padding: 10px 12px;
            }
        }

        /* History tab: receipt, items, method, amount, paid */
        .fee-collect-page .fcp-history-order {
            font-size: 12px;
            color: var(--c-text-muted);
        }

        .fee-collect-page .payment-history-table .payment-history-receipt-no {
            background: none;
            padding: 0;
            font-weight: 600;
            font-size: 13px;
        }

        .fee-collect-page .payment-history-table .payment-history-items-text {
            font-weight: 600;
        }

        .fee-collect-page .payment-history-table td.payment-history-items {
            min-width: 260px;
            max-width: 460px;
        }

        .fee-collect-page .payment-history-table td.payment-history-gross .payment-history-deduction {
            justify-content: flex-end;
        }

        @container payment-history (max-width: 919.98px) {
            .fee-collect-page .payment-history-table tbody tr {
                grid-template-columns: minmax(0, 1fr) auto;
            }

            .fee-collect-page .payment-history-table td.payment-history-receipt {
                grid-area: receipt;
            }

            .fee-collect-page .payment-history-table td.payment-history-paid {
                grid-area: paid;
                padding-top: 0 !important;
                border-top: 0 !important;
                text-align: right !important;
            }

            .fee-collect-page .payment-history-table td.payment-history-paid::before {
                display: none;
            }

            .fee-collect-page .payment-history-table td.payment-history-method {
                grid-area: method;
                align-self: center;
            }

            .fee-collect-page .payment-history-table td.payment-history-gross {
                grid-area: gross;
                padding-top: 0 !important;
                border-top: 0 !important;
                text-align: right !important;
            }

            .fee-collect-page .payment-history-table td.payment-history-actions {
                grid-area: actions;
                justify-self: stretch;
            }

            .fee-collect-page .payment-history-table .payment-history-action-group {
                display: flex;
                gap: 8px;
            }

            .fee-collect-page .payment-history-table .payment-history-receipt-btn {
                flex: 1;
                min-height: 44px;
            }
        }

        /* History tab */
        .fee-collect-page .payment-history-head th {
            background: var(--c-surface-muted);
            color: var(--c-text-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .fee-collect-page .payment-history-amount--muted {
            color: var(--c-text-muted);
        }

        .fee-collect-page .payment-history-amount--paid,
        .fee-collect-page .payment-history-deduction-amount {
            color: var(--c-primary);
        }

        .fee-collect-page .payment-history-deduction-amount.is-discount {
            color: #b45309;
        }

        html[data-theme='dark'] .fee-collect-page .payment-history-deduction-amount.is-discount {
            color: #fbbf24;
        }

        .fee-collect-page .payment-history-action-group {
            gap: 8px;
        }

        .fee-collect-page .payment-history-receipt-btn {
            white-space: nowrap;
        }

        /* Phones: 44px tap targets and a Save bar at the bottom of the Fees tab */
        @media (max-width: 1023.98px) {
            .fee-collect-page #mainTabs .nav-link,
            .fee-collect-page .assigned-fees-tabs .nav-link {
                min-height: 44px;
                display: inline-flex;
                align-items: center;
            }

            .fee-collect-page .mobile-icon-btn {
                width: 44px !important;
                height: 44px !important;
                min-width: 44px;
            }

            .fee-collect-page .assigned-fees-table td.af-action .btn {
                min-height: 44px !important;
            }

            .fee-collect-page .payment-history-receipt-btn {
                min-height: 44px;
            }

            .fee-collect-page .payment-history-actions .row-actions__toggle {
                width: 44px;
                height: 44px;
            }
        }

        @media (max-width: 767.98px) {
            .fee-collect-page .fcp-unsaved-bar:not([hidden]) {
                display: flex;
                position: sticky;
                bottom: 0;
                z-index: 5;
                align-items: center;
                gap: 0.75rem;
                margin: 0.75rem -0.5rem 0;
                padding: 0.75rem 1rem calc(0.75rem + env(safe-area-inset-bottom));
                background: var(--c-surface);
                border-top: 1px solid var(--c-border);
                box-shadow: 0 -6px 16px rgba(15, 23, 42, 0.08);
            }

            .fee-collect-page .fcp-unsaved-bar__text {
                flex: 1 1 auto;
                font-size: 14px;
                font-weight: 600;
                color: var(--c-text);
            }

            .fee-collect-page .fcp-unsaved-bar .btn {
                min-height: 44px;
            }
        }

    </style>
@endsection

@section('contents')
    <div class="container-fluid py-3 pl-0 pr-1 py-lg-4 px-lg-4 fee-collect-page">
        @php
            $feeSets = $pendingFees->groupBy('fee_set_id');
            $info = $student?->academicInformations?->firstWhere('is_current', true) ?? $student?->academicInformations?->sortByDesc('id')->first();
            $previousDues = $previousDues ?? collect();
            $viewingPreviousSession = $viewingPreviousSession ?? false;
            $sessionNames = collect($sessions ?? [])->pluck('name_en', 'id');
            $selectedSessionName = $sessionNames[$selectedSessionId ?? 0] ?? null;
            $nameWords = $student?->full_name_en ? preg_split('/\s+/u', trim($student->full_name_en)) : [];
            $studentInitials = $nameWords
                ? mb_strtoupper(mb_substr($nameWords[0], 0, 1) . (count($nameWords) > 1 ? mb_substr(end($nameWords), 0, 1) : ''))
                : '—';
            // Back goes to the student list (or the open payment request), never to this page:
            // after a payment, a student switch or a save, url()->previous() is this page itself.
            $backUrl = $paymentRequest ? route('payment-requests.show', $paymentRequest) : route('fees.collect');
            $mobileDueCount = isset($inventoryDueItems) ? $inventoryDueItems->flatten(1)->count() : 0;
            $lockedPaymentRequestItems = ($paymentRequest?->items ?? collect())->map(fn ($item) => [
                'item_type' => $item->item_type,
                'fee_id' => $item->fee_id,
                'inventory_item_id' => $item->inventory_item_id,
                'quantity' => (int) $item->quantity,
                'requested_amount' => (float) $item->requested_amount,
                'unit_price' => (float) $item->unit_price,
            ])->values();
        @endphp

        @if ($paymentRequest)
            <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <span><i class="fas fa-lock mr-1"></i>{{ __('Immutable mobile payment request') }} · {{ __('The cart cannot be edited.') }}</span>
                <a href="{{ route('payment-requests.show', $paymentRequest) }}" class="btn btn-sm btn-outline-primary">{{ __('View Request') }}</a>
            </div>
        @endif

        @if ($student)
        {{-- ── Student header ── --}}
        <header class="fcp-header">
            <div class="fcp-header__identity">
                <span class="fcp-avatar" aria-hidden="true">{{ $studentInitials }}</span>
                <div class="min-w-0">
                    <div class="ds-crumb">
                        <a href="{{ route('fees.collect') }}">{{ __('Fees') }}</a> /
                        <a href="{{ $backUrl }}" class="fcp-back-link">{{ $paymentRequest ? __('Payment request') : __('Collect fees') }}</a>
                    </div>
                    <h1 class="fcp-header__title student-name">{{ $student->full_name_en }}</h1>
                    <div class="fcp-header__meta">
                        {{ $student->student_cid ?? '—' }}
                        · {{ __('Class') }} {{ $info?->schoolClass?->name_en ?? '—' }}
                        · {{ __('Section') }} {{ $info?->section?->name_en ?? '—' }}
                        · {{ __('Group') }} {{ $info?->group?->name_en ?? '—' }}
                    </div>
                </div>
            </div>
            <div class="fcp-header__actions" role="search">
                <label for="studentCidSwitch" class="sr-only">{{ __('Student ID') }}</label>
                <input type="text" id="studentCidSwitch" class="form-control fcp-cid-input"
                    value="{{ $student->student_cid ?? '' }}" placeholder="{{ __('Student ID') }}" autocomplete="off" />
                <button type="button" id="studentCidSwitchBtn" class="ds-btn ds-btn--secondary">{{ __('Switch') }}</button>
                <button type="button" class="ds-btn ds-btn--secondary student-search-trigger" data-toggle="modal" data-target="#studentSearchModal">
                    <i class="fas fa-search" aria-hidden="true"></i> {{ __('Find by name') }}
                </button>
            </div>
        </header>

        <div class="mobile-collect-shell mobile-only">
            <div class="mobile-topbar card p-3 mb-3">
                <div class="mobile-topbar-row">
                    <a href="{{ $backUrl }}" class="mobile-icon-btn" aria-label="{{ __('Back') }}">
                        <svg width="18" height="18" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M10 3L5 8L10 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </a>
                    <button type="button" class="mobile-icon-btn student-search-trigger" data-toggle="modal" data-target="#studentSearchModal" aria-label="{{ __('Find by name') }}">
                        <i class="fas fa-search" aria-hidden="true"></i>
                    </button>
                    <div class="flex-grow-1 min-w-0">
                        <p class="label-tag">{{ __('Student') }}</p>
                        <h5 class="student-name mb-0 text-truncate">{{ $student->full_name_en }}</h5>
                    </div>
                    <div class="avatar-ring flex-shrink-0">
                        <span class="avatar-initials">{{ $studentInitials }}</span>
                    </div>
                </div>
                <div class="mobile-meta-row mt-3">
                    <span class="mobile-meta-chip">{{ __('ID') }} {{ $student->student_cid ?? '—' }}</span>
                    <span class="mobile-meta-chip">{{ __('Class') }} {{ $info?->schoolClass?->name_en ?? '—' }}</span>
                    <span class="mobile-meta-chip">{{ __('Section') }} {{ $info?->section?->name_en ?? '—' }}</span>
                    <span class="mobile-meta-chip">{{ __('Group') }} {{ $info?->group?->name_en ?? '—' }}</span>
                </div>
                <div class="mobile-switch-row mt-3">
                    <label for="studentCidSwitchMobile" class="sr-only">{{ __('Student ID') }}</label>
                    <input type="text" id="studentCidSwitchMobile" class="form-control student-cid-switch-input"
                        value="{{ $student->student_cid ?? '' }}" placeholder="{{ __('Student ID') }}" autocomplete="off" />
                    <button type="button" id="studentCidSwitchBtnMobile" class="btn btn-primary">
                        {{ __('Switch') }}
                    </button>
                </div>
            </div>

        </div>
        @else
        {{-- ── No student yet: one search card instead of an empty point of sale ── --}}
        <header class="fcp-header fcp-header--plain">
            <div>
                <div class="ds-crumb"><a href="{{ route('fees.collect') }}">{{ __('Fees') }}</a> / <a href="{{ route('fees.collect') }}">{{ __('Collect fees') }}</a></div>
                <h1 class="fcp-header__title">{{ __('Collect payment') }}</h1>
            </div>
        </header>
        <div class="ds-card fcp-empty-state">
            <div class="fcp-empty-state__body">
                <span class="fcp-empty-state__icon" aria-hidden="true"><i class="fas fa-user-graduate"></i></span>
                <h2 class="fcp-empty-state__title">{{ __('Find a student to collect fees') }}</h2>
                <p class="fcp-empty-state__text">{{ __('Enter their Student ID, or search by name, class or section.') }}</p>
                <div class="fcp-empty-state__form" role="search">
                    <label for="studentCidSwitch" class="sr-only">{{ __('Student ID') }}</label>
                    <input type="text" id="studentCidSwitch" class="form-control fcp-cid-input"
                        value="" placeholder="{{ __('Student ID') }}" autocomplete="off" />
                    <button type="button" id="studentCidSwitchBtn" class="ds-btn ds-btn--secondary">{{ __('Switch') }}</button>
                </div>
                <div class="fcp-empty-state__or"><span>{{ __('or') }}</span></div>
                <button type="button" class="ds-btn ds-btn--primary student-search-trigger fcp-empty-state__search" data-toggle="modal" data-target="#studentSearchModal">
                    <i class="fas fa-search" aria-hidden="true"></i> {{ __('Search student') }}
                </button>
            </div>
        </div>
        @endif

        <div class="modal fade student-search-modal" id="studentSearchModal" tabindex="-1" role="dialog" aria-labelledby="studentSearchModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
                <div class="modal-content ds-card">
                    <div class="ds-card__header">
                        <div>
                            <h2 class="ds-card__title" id="studentSearchModalLabel">{{ __('Search student') }}</h2>
                            <small class="ds-muted">{{ __('Filter students and pick one to collect payment.') }}</small>
                        </div>
                        <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                    </div>
                    <div class="modal-body ds-section">
                        <form id="studentSearchForm">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-2">
                                    <label for="fees-collect-fee-student-id" class="ds-field__label">{{ __('Student ID') }}</label>
                                    <input id="fees-collect-fee-student-id" type="text" name="student_id" class="ds-input" placeholder="{{ __('Student ID') }}">
                                </div>
                                <div class="col-md-2">
                                    <label for="fees-collect-fee-academic-session-id" class="ds-field__label">{{ __('Session') }}</label>
                                    <select id="fees-collect-fee-academic-session-id" name="academic_session_id" class="ds-input">
                                        <option value="">{{ __('All') }}</option>
                                        @foreach($sessions ?? collect() as $session)
                                            <option value="{{ $session->id }}">{{ $session->name_en }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="studentSearchClass" class="ds-field__label">{{ __('Class') }}</label>
                                    <select name="school_class_id" id="studentSearchClass" class="ds-input">
                                        <option value="">{{ __('All') }}</option>
                                        @foreach($classes ?? collect() as $class)
                                            <option value="{{ $class->id }}">{{ $class->name_en }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="studentSearchSection" class="ds-field__label">{{ __('Section') }}</label>
                                    <select name="section_id" id="studentSearchSection" class="ds-input" disabled>
                                        <option value="">{{ __('All') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label for="fees-collect-fee-group-id" class="ds-field__label">{{ __('Group') }}</label>
                                    <select id="fees-collect-fee-group-id" name="group_id" class="ds-input">
                                        <option value="">{{ __('All') }}</option>
                                        @foreach($groups ?? collect() as $group)
                                            <option value="{{ $group->id }}">{{ $group->name_en }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="ds-btn ds-btn--primary w-100">
                                        <i class="fas fa-search" aria-hidden="true"></i> {{ __('Search') }}
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="student-search-results mt-4" id="studentSearchResults">
                            <div class="text-center ds-muted py-4">
                                <i class="fas fa-search fa-2x mb-2" aria-hidden="true"></i>
                                <p class="mb-0">{{ __('Use the filters above to search for a student.') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade mobile-selection-modal" id="mobileSelectionModal" tabindex="-1" role="dialog" aria-labelledby="mobileSelectionTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <div class="min-w-0">
                            <h5 class="modal-title mb-0" id="mobileSelectionTitle">{{ __('Select items') }}</h5>
                            <div class="mobile-selection-category" id="mobileSelectionCategory">{{ __('Items') }}</div>
                        </div>
                        <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <input type="search" id="mobileSelectionSearch" class="form-control mobile-selection-search" placeholder="{{ __('Search items') }}" aria-label="{{ __('Search items') }}">
                        </div>
                        <div id="mobileSelectionList" class="d-flex flex-column gap-2"></div>
                    </div>
                    <div class="modal-footer mobile-selection-footer">
                        <div class="selection-meta" id="mobileSelectionMeta">
                            <span class="selection-count">{{ __(':count selected', ['count' => 0]) }}</span>
                            <span class="selection-total">৳ 0.00</span>
                        </div>
                        <button type="button" class="ds-btn ds-btn--primary selection-action" id="mobileSelectionAddBtn" disabled>
                            {{ __('Add to cart') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>


        @if ($student)
        {{-- ── Session switch: the current session shows unless another is picked ── --}}
        @php $sessionOptionIds = collect($sessionOptionIds ?? []); @endphp
        @if ($sessionOptionIds->count() > 1 && ! $paymentRequest)
            <div class="fcp-session-bar">
                <label for="sessionSwitch">{{ __('Session') }}</label>
                <select id="sessionSwitch" class="custom-select no-select2"
                    data-url="{{ route('fees.collect_payment', ['student_id' => $student->id]) }}">
                    @foreach ($sessionOptionIds->sortDesc() as $optionId)
                        <option value="{{ $optionId }}" {{ (int) $optionId === (int) $selectedSessionId ? 'selected' : '' }}>{{ $sessionNames[$optionId] ?? '—' }}{{ (int) $optionId === (int) $currentSessionId ? ' ' . __('(current)') : '' }}</option>
                    @endforeach
                </select>
                @if ((int) $selectedSessionId !== (int) $currentSessionId)
                    <span class="fcp-session-bar__note">{{ __('Showing :session, not the current session.', ['session' => $sessionNames[$selectedSessionId] ?? '—']) }}</span>
                    <a class="fcp-session-bar__back" href="{{ route('fees.collect_payment', ['student_id' => $student->id]) }}">{{ __('Back to :session', ['session' => $sessionNames[$currentSessionId] ?? __('current')]) }}</a>
                @endif
            </div>
        @endif

        {{-- ── Dues from earlier sessions ── --}}
        @if ($previousDues->isNotEmpty())
            <div class="fcp-arrears" role="alert">
                <div class="fcp-arrears__text">
                    <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                    <div>
                        @foreach ($previousDues as $dueSessionId => $dueAmount)
                            @php $dueWords = ['amount' => '৳ ' . number_format($dueAmount, 2), 'session' => $sessionNames[$dueSessionId] ?? '—']; @endphp
                            <div>{{ (int) $dueSessionId === (int) $selectedSessionId
                                ? __('Collecting :session dues: :amount outstanding.', $dueWords)
                                : __(':amount is due from :session. Select :session to collect it.', $dueWords) }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- ── Tabs ── --}}
        <ul class="nav nav-tabs mb-4 px-2" id="mainTabs">
            <li class="nav-item">
                <a class="nav-link active fw-semibold" href="#tabCollect">
                    <i class="fas fa-credit-card mr-1" aria-hidden="true"></i> {{ __('Collect') }}
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-semibold" href="#tabAssignedFees">
                    <i class="fas fa-receipt mr-1" aria-hidden="true"></i> {{ __('Fees') }}
                    <span class="ds-tab__count fcp-tab-count">{{ isset($assignedFees) ? $assignedFees->count() : 0 }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link fw-semibold" href="#tabHistory">
                    <i class="fas fa-history mr-1" aria-hidden="true"></i> {{ __('History') }}
                    <span class="ds-tab__count fcp-tab-count">{{ $payments->count() }}</span>
                </a>
            </li>
        </ul>

        <div class="tab-content">

            {{-- ══════════════════════════════════════
                 TAB 1 — COLLECT PAYMENT
            ══════════════════════════════════════ --}}
            <div class="tab-pane fade show active" id="tabCollect">
                <div class="mobile-quick-actions mobile-only mb-3">
                    <div class="card mobile-summary-card mb-0">
                        <div class="mobile-chip-scroll">
                            @foreach ($feeSets as $feeSetId => $fees)
                                <button type="button" class="mobile-select-chip"
                                    data-selection-kind="fee"
                                    data-selection-key="{{ $feeSetId }}"
                                    data-selection-title="{{ $fees->first()->feeSet->name }}"
                                    title="{{ $fees->first()->feeSet->name }}"
                                    aria-label="{{ __('Open :name', ['name' => $fees->first()->feeSet->name]) }}">
                                    @php $feeSetDue = (float) $fees->sum('calculated_net_amount'); @endphp
                                    <strong>{{ $fees->first()->feeSet->name }}</strong>
                                    <small>{{ trans_choice(':count fee|:count fees', $fees->count(), ['count' => $fees->count()]) }} · {{ __(':amount due', ['amount' => '৳ ' . number_format($feeSetDue, fmod($feeSetDue, 1) ? 2 : 0)]) }}</small>
                                </button>
                            @endforeach
                            @foreach($inventoryCategories as $cat)
                                <button type="button" class="mobile-select-chip"
                                    data-selection-kind="inventory"
                                    data-selection-key="{{ $cat->id }}"
                                    data-selection-title="{{ $cat->name }}"
                                    title="{{ $cat->name }}"
                                    aria-label="{{ __('Open :name', ['name' => $cat->name]) }}">
                                    <strong>{{ $cat->name }}</strong>
                                    <small>{{ trans_choice(':count item|:count items', $cat->items->count(), ['count' => $cat->items->count()]) }}</small>
                                </button>
                            @endforeach
                            @if($mobileDueCount > 0)
                                <button type="button" class="mobile-select-chip"
                                    data-selection-kind="due"
                                    data-selection-key="all"
                                    data-selection-title="{{ __('Inventory dues') }}"
                                    aria-label="{{ __('Open :name', ['name' => __('Inventory dues')]) }}">
                                    <strong>{{ __('Inventory dues') }}</strong>
                                    <small>{{ trans_choice(':count due|:count dues', $mobileDueCount, ['count' => $mobileDueCount]) }}</small>
                                </button>
                            @endif
                        </div>
                    </div>

                </div>

                @php
                    $feeRowsOldestFirst = $pendingFees->sortBy('due_date')->values();
                    $dueRowsFlat = collect($inventoryDueItems ?? [])->flatMap(fn ($group) => $group);
                    $dueRowAmount = fn ($dueItem) => (float) ($dueItem->due_amount ?? max(0, $dueItem->subtotal - ($dueItem->paid_amount ?? 0)));
                    $totalDueAmount = (float) $pendingFees->sum('calculated_net_amount') + (float) $dueRowsFlat->sum(fn ($dueItem) => $dueRowAmount($dueItem));
                    $dueTabCount = $feeRowsOldestFirst->count() + $dueRowsFlat->count();
                @endphp
                <div class="desktop-collect-layout row g-4">

                    {{-- LEFT: categories (fee sets and inventory) --}}
                    <div class="col-12 col-lg-3 col-xl-2 fcp-cats-col">
                      <div class="fcp-cats-sticky">
                        <div class="card border-0 shadow-sm rounded-4 mb-3 category-panel-card fcp-cats-card">
                            <div class="card-header bg-white border-bottom py-3 px-4" style="border-color:#f1f5f9!important">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-5"><i class="fas fa-folder" aria-hidden="true"></i></span>
                                    <span class="panel-eyebrow">{{ __('Fee Categories') }}</span>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                <div class="d-flex flex-column gap-2" id="categoryList">
                                    <div role="button" tabindex="0" class="cat-item d-flex justify-content-between align-items-center rounded-3 px-3 py-2"
                                        data-cat="__due">
                                        <span class="cat-name text-secondary fw-medium">{{ __('All due') }}</span>
                                        <span class="cat-badge badge rounded-pill mono">{{ $dueTabCount }}</span>
                                    </div>
                                    @foreach ($feeSets as $feeSetId => $fees)
                                        <div role="button" tabindex="0" class="cat-item d-flex justify-content-between align-items-center rounded-3 px-3 py-2"
                                            data-cat="{{ $feeSetId }}">
                                            <span class="cat-name text-secondary fw-medium">{{ $fees->first()->feeSet->name }}</span>
                                            <span class="cat-badge badge rounded-pill mono">{{ $fees->count() }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        @unless ($viewingPreviousSession && ! $paymentRequest)
                        <div id="invPanel" class="card border-0 shadow-sm rounded-4 category-panel-card fcp-cats-card">
                            <div class="card-header bg-white border-bottom py-3 px-4" style="border-color:#f1f5f9!important">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-5"><i class="fas fa-box" aria-hidden="true"></i></span>
                                    <span class="panel-eyebrow">{{ __('Inventory') }}</span>
                                </div>
                            </div>
                            <div class="card-body p-3">
                                @if ($inventoryCategories->isNotEmpty())
                                    <div class="d-flex flex-column gap-2" id="invCategoryList">
                                        @foreach ($inventoryCategories as $cat)
                                            <div role="button" tabindex="0" class="inv-cat-item d-flex justify-content-between align-items-center rounded-3 px-3 py-2"
                                                data-inv-cat="{{ $cat->id }}">
                                                <span class="text-secondary fw-medium">{{ $cat->name }}</span>
                                                <span class="badge rounded-pill mono">{{ $cat->items->count() }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-muted mb-0" style="font-size:12px">{{ __('No inventory items available.') }}</p>
                                @endif
                            </div>
                        </div>
                        @endunless
                      </div>
                    </div>

                    {{-- MIDDLE: search and one table of fees and items --}}
                    <div class="col-12 col-lg-5 col-xl-6 fcp-items-col">
                        <div class="card border-0 shadow-sm rounded-4 h-100 fcp-items-card">
                            <div class="fcp-items-toolbar">
                                <input type="search" id="itemSearch" class="form-control fcp-items-search" autocomplete="off"
                                    aria-label="{{ __('Search fees and items') }}" placeholder="{{ __('Search fees and items…') }}">
                                <button type="button" class="ds-btn ds-btn--secondary" id="selectDueBtn"
                                    data-select-label="{{ __('Select all due') }}" data-deselect-label="{{ __('Deselect all') }}">{{ __('Select all due') }}</button>
                                <span class="fcp-items-order">{{ __('Oldest first') }}</span>
                            </div>

                            <div class="fcp-items-scroll">
                                <table class="fcp-items-table" data-no-stack>
                                    <thead>
                                        <tr>
                                            <th class="fcp-check-cell"><input type="checkbox" id="selectAllRows" aria-label="{{ __('Select all rows shown') }}"></th>
                                            <th>{{ __('Fee / item') }}</th>
                                            <th>{{ __('Due date') }}</th>
                                            <th>{{ __('Status') }}</th>
                                            <th class="text-end">{{ __('Amount (৳)') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody id="itemRows">

                                        {{-- Fees, oldest due date first --}}
                                        @foreach ($feeRowsOldestFirst as $fee)
                                            @php
                                                $feeSetName = $fee->feeSet->frequency == 'monthly'
                                                    ? Carbon\Carbon::parse($fee->due_date)->format('F - Y')
                                                    : $fee->feeSet->name;
                                                $feeDueDate = \Carbon\Carbon::parse($fee->due_date);
                                                if ($feeDueDate->isPast() && ! $feeDueDate->isToday()) {
                                                    $feeStatus = ['ds-tag--danger', __('Overdue')];
                                                } elseif ($feeDueDate->lte(now()->addDays(14))) {
                                                    $feeStatus = ['ds-tag--warning', __('Due soon')];
                                                } else {
                                                    $feeStatus = ['', __('Upcoming')];
                                                }
                                                $feeWaiverShown = (float) ($fee->total_scholarship_discount ?? 0);
                                            @endphp
                                            <tr class="fee-card" data-row
                                                data-cat="{{ $fee->fee_set_id }}"
                                                data-id="{{ $fee->id }}"
                                                data-amount="{{ $fee->calculated_net_amount }}"
                                                data-gross="{{ $fee->amount }}"
                                                data-discount="{{ $fee->total_scholarship_discount ?? 0 }}"
                                                data-discount-label="{{ $fee->discount_label ?? 'Fee Discount' }}"
                                                data-name="{{ $feeSetName }}"
                                                data-search="{{ \Illuminate\Support\Str::lower($feeSetName . ' ' . $fee->feeSet->name) }}"
                                                data-due-label="{{ __('Due') }} {{ $feeDueDate->format('d M Y') }}"
                                                data-items='@json($fee->feeSet->items->map(fn($i) => ['category' => $i->category->name, 'amount' => $i->amount]))'
                                                style="display:none">
                                                <td class="fcp-check-cell"><input type="checkbox" class="fcp-row-check" aria-label="{{ __('Add') }} {{ $feeSetName }}"></td>
                                                <td>
                                                    <span class="fcp-row-name">{{ $feeSetName }}</span>
                                                    @if ($fee->feeSet->frequency == 'monthly')
                                                        <span class="fcp-sub">{{ $fee->feeSet->name }}</span>
                                                    @endif
                                                    @if (!empty($fee->category_transports))
                                                        @foreach ($fee->category_transports as $catTransport)
                                                            <span class="fcp-sub fee-card-tag">{{ $catTransport['category'] }}: +৳{{ number_format($catTransport['amount'], 2) }}</span>
                                                        @endforeach
                                                    @endif
                                                </td>
                                                <td class="fcp-nowrap fcp-fee-due">{{ $feeDueDate->format('d M Y') }}</td>
                                                <td><span class="ds-tag {{ $feeStatus[0] }}">{{ $feeStatus[1] }}</span></td>
                                                <td class="text-end">
                                                    <span class="fcp-num fcp-fee-amount">{{ number_format($fee->calculated_net_amount, 2) }}</span>
                                                    @if ($feeWaiverShown > 0)
                                                        <span class="fcp-sub">{{ __('after :amount waiver', ['amount' => number_format($feeWaiverShown, 2)]) }}</span>
                                                    @endif
                                                    <span class="fee-card-badge d-none" data-add-label="{{ __('+ Add') }}" data-added-label="{{ __('✓ Added') }}">{{ __('+ Add') }}</span>
                                                </td>
                                            </tr>
                                        @endforeach

                                        {{-- Unpaid balances on earlier inventory sales --}}
                                        @foreach ($inventoryDueItems ?? [] as $dueGroup)
                                            @php
                                                $firstDue = $dueGroup->first();
                                                $dueCategoryName = $firstDue?->inventoryItem?->category?->name ?? 'Inventory';
                                            @endphp
                                            @foreach ($dueGroup as $dueItem)
                                                @php $dueAmount = $dueRowAmount($dueItem); $dueItemName = $dueItem->inventoryItem->name ?? 'Inventory Item'; @endphp
                                                <tr class="inv-due-card" data-row
                                                    data-due-id="{{ $dueItem->id }}"
                                                    data-due-name="{{ $dueItemName }}"
                                                    data-due-category="{{ $dueCategoryName }}"
                                                    data-due-amount="{{ $dueAmount }}"
                                                    data-search="{{ \Illuminate\Support\Str::lower($dueItemName . ' ' . $dueCategoryName) }}"
                                                    style="display:none">
                                                    <td class="fcp-check-cell"><input type="checkbox" class="fcp-row-check" aria-label="{{ __('Add') }} {{ $dueItemName }}"></td>
                                                    <td>
                                                        <span class="fcp-row-name">{{ $dueItemName }}</span>
                                                        <span class="fcp-sub">{{ $dueCategoryName }}</span>
                                                    </td>
                                                    <td class="fcp-nowrap">{{ optional($dueItem->created_at)->format('d M Y') ?? '—' }}</td>
                                                    <td><span class="ds-tag ds-tag--danger">{{ __('Unpaid balance') }}</span></td>
                                                    <td class="text-end"><span class="fcp-num fcp-fee-amount">{{ number_format($dueAmount, 2) }}</span></td>
                                                </tr>
                                            @endforeach
                                        @endforeach

                                        {{-- Inventory items for sale --}}
                                        @foreach ($inventoryCategories as $cat)
                                            @foreach ($cat->items as $invItem)
                                                @php
                                                    $isMadeToOrder = ($invItem->stock_type ?? 'stocked') === 'made_to_order';
                                                    $invAvailable = $invItem->current_stock > 0 || $isMadeToOrder;
                                                @endphp
                                                <tr class="inv-item-card {{ $invAvailable ? '' : 'inv-item-card--out' }}" data-row
                                                    data-inv-cat="{{ $cat->id }}"
                                                    data-inv-id="{{ $invItem->id }}"
                                                    data-name="{{ $invItem->name }}"
                                                    data-search="{{ \Illuminate\Support\Str::lower($invItem->name . ' ' . $cat->name) }}"
                                                    data-price="{{ $invItem->selling_price }}"
                                                    data-flexible-price="{{ $invItem->is_flexible_price ? 1 : 0 }}"
                                                    data-stock-type="{{ $isMadeToOrder ? 'made_to_order' : 'stocked' }}"
                                                    data-stock="{{ $invItem->current_stock }}"
                                                    data-unit="{{ $invItem->unit }}"
                                                    aria-disabled="{{ $invAvailable ? 'false' : 'true' }}"
                                                    style="display:none">
                                                    <td class="fcp-check-cell"><input type="checkbox" class="fcp-row-check" aria-label="{{ __('Add') }} {{ $invItem->name }}" {{ $invAvailable ? '' : 'disabled' }}></td>
                                                    <td>
                                                        <span class="fcp-row-name" title="{{ $invItem->name }}">{{ $invItem->name }}</span>
                                                        <span class="fcp-sub">
                                                            @if ($isMadeToOrder)
                                                                {{ __('Made to order') }}
                                                            @elseif ($invItem->current_stock > 0)
                                                                {{ __(':count left', ['count' => $invItem->current_stock]) }}
                                                            @else
                                                                {{ __('Out of stock') }}
                                                            @endif
                                                            @if ($invItem->unit) · {{ $invItem->unit }} @endif
                                                        </span>
                                                    </td>
                                                    <td class="fcp-nowrap">—</td>
                                                    <td>
                                                        @if ($isMadeToOrder)
                                                            <span class="ds-tag ds-tag--warning">{{ __('Made to order') }}</span>
                                                        @elseif ($invItem->current_stock > 0)
                                                            <span class="ds-tag">{{ __('For sale') }}</span>
                                                        @else
                                                            <span class="ds-tag ds-tag--danger">{{ __('Out of stock') }}</span>
                                                        @endif
                                                        @if ($invItem->is_flexible_price)
                                                            <span class="ds-tag ds-tag--warning">{{ __('Flexible price') }}</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-end"><span class="fcp-num fcp-fee-amount">{{ number_format($invItem->selling_price, 2) }}</span></td>
                                                </tr>
                                            @endforeach
                                        @endforeach

                                        <tr id="noRowsMsg" style="display:none">
                                            <td colspan="5" class="fcp-no-rows">{{ __('No fees or items match this search.') }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <p class="fcp-fees-note mb-0">{{ __("Amounts are after waivers and transport charges. Out-of-stock items can't be added.") }}</p>
                        </div>
                    </div>{{-- /col LEFT --}}

                    {{-- RIGHT: Cart --}}
                    <div class="col-12 col-lg-4 col-xl-4 mobile-checkout-sheet">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white border-bottom py-3 px-4"
                                style="border-color:#f1f5f9!important">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fs-5"><i class="fas fa-receipt" aria-hidden="true"></i></span>
                                    <span class="panel-eyebrow">{{ __('Payment') }}</span>
                                    <span id="cartBadge" class="ms-auto fcp-cart-count">{{ __('Nothing added') }}</span>
                                </div>
                                <div class="mobile-only mobile-cart-toggle-wrap mt-3"
                                    style="padding: 0 12px !important;">
                                    <span class="mobile-cart-handle" aria-hidden="true"></span>
                                    <button type="button" class="mobile-cart-toggle" id="mobileCartToggle"
                                        aria-label="Expand payment summary" aria-expanded="false">
                                        <div class="mobile-cart-summary">
                                            <div class="mobile-cart-copy">
                                                <span id="mobileCartEyebrow" class="mobile-cart-eyebrow"
                                                    data-collapsed-label="CART" data-expanded-label="SELECTED ITEMS">CART</span>
                                                <strong id="mobileCartTotal">৳ 0.00</strong>
                                                <small class="d-block text-truncate" id="mobileCartCount">{{ __('No items added yet') }}</small>
                                            </div>
                                            <span id="mobileCartBadge" class="mobile-cart-badge">{{ trans_choice(':count item|:count items', 0, ['count' => 0]) }}</span>
                                            <span class="mobile-cart-chevron" aria-hidden="true"><i class="fas fa-chevron-up"></i></span>
                                        </div>
                                    </button>
                                </div>
                            </div>
                            <form id="feeForm" data-total-due="{{ number_format($totalDueAmount, 2, '.', '') }}">
                                @csrf
                                <div class="card-body p-3">
                                    <div class="scroll-area" style="max-height:360px">
                                        <div id="cartEmpty" class="mobile-empty-cart text-center py-5 text-muted">
                                            <div style="font-size:40px;opacity:.18"><i class="fas fa-shopping-cart" aria-hidden="true"></i></div>
                                            <p class="mt-3 mb-0 fw-medium">
                                                {{ __('Tick fees or items on the left to add them.') }}
                                            </p>
                                        </div>
                                        <div id="cartItems" class="d-flex flex-column gap-2"></div>
                                    </div>
                                </div>
                                <div class="card-footer bg-white border-top p-4" style="border-color:#f1f5f9!important">
                                    <div class="mobile-subtotal-row d-flex justify-content-between align-items-baseline mb-2">
                                        <span class="fcp-sum-label">{{ __('Subtotal') }}</span>
                                        <span class="fw-semibold fcp-num" id="subtotalAmount"
                                            style="font-size:14px;color:var(--c-text-muted, #475569)">0.00</span>
                                    </div>
                                    <div class="discount-row mobile-discount-card mb-2" id="discountSection">
                                        <div class="mobile-discount-head d-flex align-items-center gap-2 mb-2">
                                            <label for="discountInput" class="fcp-sum-label mb-0">{{ __('Discount') }}</label>
                                            <div class="mobile-discount-controls ms-auto d-flex align-items-center gap-1"
                                                role="group" aria-label="{{ __('Discount') }}">
                                                <input type="number" id="discountInput" name="discount" min="0"
                                                    step="0.01" placeholder="0.00" value="0" autocomplete="off"
                                                    inputmode="decimal" aria-label="{{ __('Discount amount') }}">
                                                <button type="button" class="discount-type-btn active"
                                                    id="btnFlat" aria-pressed="true" aria-label="{{ __('Flat amount in BDT') }}">৳</button>
                                                <button type="button" class="discount-type-btn"
                                                    id="btnPercent" aria-pressed="false" aria-label="{{ __('Percentage') }}">%</button>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <span class="text-muted" style="font-size:12px">{{ __('Discount applied') }}</span>
                                            <span class="discount-amount-line fcp-num" id="discountLine">− ৳ 0.00</span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="discount_type" id="discountTypeHidden" value="flat">
                                    <input type="hidden" name="discount_amount" id="discountAmountHidden"
                                        value="0">
                                    <hr class="my-2" style="border-color:#f1f5f9">
                                    <div class="mobile-total-due-row d-flex justify-content-between align-items-baseline mb-3">
                                        <span class="fcp-sum-label fcp-sum-label--strong">{{ __('Total to collect') }}</span>
                                        <div>
                                            <span class="text-muted me-1" style="font-size:14px">৳</span>
                                            <span class="fw-bold fcp-num" id="totalAmount"
                                                style="font-size:28px">0.00</span>
                                        </div>
                                    </div>

                                    <div class="fcp-remaining">
                                        <span>{{ __('Remaining due after this payment') }}</span>
                                        <span class="fcp-num" id="remainingDue">৳ {{ number_format($totalDueAmount, 2) }}</span>
                                    </div>

                                    {{-- The server reads the total from the cart; this mirror is kept for the request. --}}
                                    <input type="hidden" id="paymentAmount" name="payment_amount" value="0.00">

                                    <div class="payment-meta-row">
                                        <div class="mb-3">
                                            <label for="paymentDate" class="ds-field__label">{{ __('Payment date') }}</label>
                                            <input type="date" id="paymentDate" name="payment_date"
                                                value="{{ old('payment_date', now()->toDateString()) }}"
                                                class="form-control" required
                                                style="font-size:13px;border-radius:8px;border:1px solid #e2e8f0">
                                        </div>
                                        <div class="mb-3">
                                            <label for="paymentMethod" class="ds-field__label">{{ __('Method') }}</label>
                                            <select id="paymentMethod" name="payment_method" class="form-control"
                                                style="font-size:13px;border-radius:8px;border:1px solid #e2e8f0">
                                                <option value="Cash">{{ __('Cash') }}</option>
                                                <option value="Bank Transfer">{{ __('Bank Transfer') }}</option>
                                                <option value="Cheque">{{ __('Cheque') }}</option>
                                                <option value="Mobile Banking">{{ __('Mobile Banking') }}</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="descriptionInput" class="ds-field__label">{{ __('Note') }}</label>
                                        <input type="text" name="description" id="descriptionInput" class="form-control"
                                            placeholder="{{ __('Optional') }}" value="{{ old('description') }}"
                                            style="font-size:13px;border-radius:8px;border:1px solid #e2e8f0">
                                    </div>

                                    <button type="button" class="collect-btn btn w-100 fw-bold rounded-3 py-3"
                                        id="collectBtn" disabled
                                        style="font-size:14px">
                                        <i class="fas fa-check mr-1" aria-hidden="true"></i> {{ __('Collect payment') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
                <div class="mobile-cart-backdrop" id="mobileCartBackdrop"></div>
            </div>

            {{-- ══════════════════════════════════════
                 TAB 2 — ASSIGNED FEES
            ══════════════════════════════════════ --}}
            <div class="tab-pane fade" id="tabAssignedFees">
                @php
                    $assignedFeeGroups = collect($assignedFeeGroups ?? []);
                @endphp
                <div class="card border-0 shadow-sm rounded-4 assigned-fees-card">
                    @php
                        $feeRows = $assignedFeeGroups->flatMap(fn ($group) => $group['fees']);
                        $inactiveTotal = $feeRows
                            ->filter(fn ($fee) => $fee->status !== 'paid' && ! $fee->is_active)
                            ->sum(fn ($fee) => (float) ($fee->due_amount ?? max(0, (float) ($fee->amount ?? 0) - (float) ($fee->paid_amount ?? 0))));
                        $feeSessionName = $selectedSessionName;
                        $waivedTotal = (float) $assignedFeeGroups->sum('total_waived');
                    @endphp
                    <div class="fcp-panel-head">
                        <h2 class="fcp-panel-title">{{ $feeSessionName ? __('Assigned fees for :session', ['session' => $feeSessionName]) : __('Assigned fees') }}</h2>
                        <span class="fcp-chip">{{ __('Gross') }} <strong>৳ {{ number_format($assignedFeeGroups->sum('total_amount'), 2) }}</strong></span>
                        <span class="fcp-chip">{{ __('Waived') }} <strong>{{ $waivedTotal > 0 ? '−' : '' }}৳ {{ number_format($waivedTotal, 2) }}</strong></span>
                        <span class="fcp-chip">{{ __('Paid') }} <strong>৳ {{ number_format($assignedFeeGroups->sum('total_paid'), 2) }}</strong></span>
                        <span class="fcp-chip fcp-chip--danger">{{ __('Due (active)') }} <strong>৳ {{ number_format($assignedFeeGroups->sum('total_due'), 2) }}</strong></span>
                        <span class="fcp-chip">{{ __('Inactive') }} <strong>৳ {{ number_format($inactiveTotal, 2) }}</strong></span>
                    </div>
                    <div class="card-body p-0">
                        @if (($assignedFees ?? collect())->isEmpty())
                            <div class="fcp-fees-toolbar">
                                @unless ($viewingPreviousSession)
                                <button type="button" class="ds-btn ds-btn--secondary" data-toggle="modal" data-target="#addIndividualFeeModal">
                                    <i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add individual fee') }}
                                </button>
                                @endunless
                            </div>
                            <div class="assigned-fees-empty">
                                <div class="mb-2" style="font-size:40px;opacity:.22"><i class="fas fa-receipt" aria-hidden="true"></i></div>
                                <div class="fw-semibold text-dark">{{ __('No assigned fees found for this student.') }}</div>
                                <div class="small text-muted mt-1">{{ __('Assign fee sets to see them grouped by category here.') }}</div>
                            </div>
                        @else
                            <form id="feeActivationForm" action="{{ route('fees.bulk-toggle-status') }}" method="POST">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $student->id }}">
                                <input type="hidden" name="session_id" value="{{ $selectedSessionId }}">

                                <div class="assigned-fees-tabs-wrap px-3">
                                    <ul class="nav nav-pills assigned-fees-tabs" id="assignedFeeCategoryTabs" role="tablist">
                                        @foreach ($assignedFeeGroups as $group)
                                            <li class="nav-item" role="presentation">
                                                <a
                                                    href="#assignedFeeCategoryPane-{{ $group['key'] }}"
                                                    class="nav-link {{ $loop->first ? 'active' : '' }}"
                                                    data-category-target="#assignedFeeCategoryPane-{{ $group['key'] }}"
                                                    role="tab"
                                                    aria-controls="assignedFeeCategoryPane-{{ $group['key'] }}"
                                                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                                >
                                                    <span title="{{ $group['label'] }}">{{ $group['label'] }}</span>
                                                    <span class="badge rounded-pill">{{ $group['count'] }}</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="fcp-fees-toolbar">
                                    @unless ($viewingPreviousSession)
                                    <button type="button" class="ds-btn ds-btn--secondary assigned-fees-add" data-toggle="modal" data-target="#addIndividualFeeModal">
                                        <i class="fas fa-plus" aria-hidden="true"></i>{{ __('Add individual fee') }}
                                    </button>
                                    @endunless
                                    <button type="button" class="ds-btn ds-btn--secondary js-set-all-fees" data-state="1">{{ __('Activate all') }}</button>
                                    <button type="button" class="ds-btn ds-btn--secondary js-set-all-fees" data-state="0">{{ __('Deactivate all') }}</button>
                                    <div class="fcp-fees-save-group">
                                        <span class="fcp-fees-dirty assigned-fees-dirty-text" aria-live="polite">{{ __('No unsaved changes') }}</span>
                                        <button type="button" class="ds-btn ds-btn--secondary js-discard-fees" hidden>{{ __('Discard') }}</button>
                                        <button type="submit" class="ds-btn ds-btn--primary assigned-fees-save" form="feeActivationForm" disabled>{{ __('Save changes') }}<span class="assigned-fees-save-count"></span></button>
                                    </div>
                                </div>

                                <div class="px-0">
                                    @foreach ($assignedFeeGroups as $group)
                                        <div
                                            id="assignedFeeCategoryPane-{{ $group['key'] }}"
                                            class="assigned-fees-pane {{ $loop->first ? 'active' : '' }}"
                                            role="tabpanel"
                                        >
                                            <div class="assigned-fees-table-shell">
                                                <div class="assigned-fees-table-responsive">
                                                    <table class="table assigned-fees-table align-middle" data-no-stack>
                                                        <thead>
                                                            <tr>
                                                                <th>{{ __('Fee') }}</th>
                                                                <th>{{ __('Due date') }}</th>
                                                                <th>{{ __('Status') }}</th>
                                                                <th class="text-end">{{ __('Amount (৳)') }}</th>
                                                                <th class="text-end">{{ __('Paid (৳)') }}</th>
                                                                <th class="text-end">{{ __('Due (৳)') }}</th>
                                                                <th class="text-end">{{ __('Actions') }}</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($group['fees'] as $fee)
                                                                @php
                                                                    $feeCategoryNames = $fee->feeSet?->items
                                                                        ?->map(fn ($item) => $item->category?->name_en ?? $item->category?->name ?? null)
                                                                        ->filter()
                                                                        ->unique()
                                                                        ->values() ?? collect();
                                                                    $feeWaiver = $fee->getWaiver();
                                                                    $feeWaived = (float) $fee->waiver_amount;
                                                                    $hasFreeStudentship = (float) ($feeWaiver->free_studentship ?? 0) > 0;
                                                                    $hasScholarship = ((float) ($feeWaiver->scholarship ?? 0) + (float) $fee->scholarship_discount) > 0;
                                                                    $waiverLabel = $hasFreeStudentship && $hasScholarship
                                                                        ? __('Waivers')
                                                                        : ($hasFreeStudentship ? __('Free studentship') : __('Scholarship'));
                                                                    $feeLocked = $fee->status === 'paid';
                                                                    $feeNotCharged = ! $feeLocked && ! $fee->is_active;
                                                                    $feeDue = (float) ($fee->due_amount ?? max(0, (float) ($fee->amount ?? 0) - (float) ($fee->paid_amount ?? 0)));
                                                                    $feeName = $fee->feeSet->name ?? __('Fee');
                                                                @endphp
                                                                <tr class="{{ $feeNotCharged ? 'assigned-fees-row--inactive' : '' }}">
                                                                    <td class="af-name">
                                                                        <div class="fw-semibold">{{ $fee->feeSet->name ?? '—' }}</div>
                                                                        <span class="fcp-sub">{{ $feeCategoryNames->isNotEmpty() ? $feeCategoryNames->implode(' · ') : __('Uncategorized') }}</span>
                                                                        @if (filled($fee->remarks))
                                                                            <span class="fcp-sub assigned-fees-remarks">{{ $fee->remarks }}</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="af-date" data-label="{{ __('Due date') }}">{{ optional($fee->due_date)->format('d M Y') ?? '—' }}</td>
                                                                    <td class="af-status">
                                                                        @if ($feeLocked)
                                                                            <span class="ds-tag"><i class="fas fa-lock" aria-hidden="true"></i>{{ __('Locked') }}</span>
                                                                        @else
                                                                            <div class="custom-control custom-switch">
                                                                                <input
                                                                                    type="checkbox"
                                                                                    class="custom-control-input js-fee-active-toggle"
                                                                                    id="assignedFeeSwitch{{ $fee->id }}"
                                                                                    name="active_fee_ids[]"
                                                                                    value="{{ $fee->id }}"
                                                                                    aria-label="{{ __(':name active', ['name' => $feeName]) }}"
                                                                                    {{ $fee->is_active ? 'checked' : '' }}
                                                                                >
                                                                                <label class="custom-control-label" for="assignedFeeSwitch{{ $fee->id }}"><span class="assigned-fee-active-text {{ $fee->is_active ? '' : 'is-inactive' }}">{{ $fee->is_active ? __('Active') : __('Inactive') }}</span></label>
                                                                            </div>
                                                                        @endif
                                                                    </td>
                                                                    <td class="af-amount text-end" data-label="{{ __('Amount') }}">
                                                                        <span class="fcp-num">{{ number_format($fee->amount ?? 0, 2) }}</span>
                                                                        @if ($feeWaived > 0)
                                                                            <span class="assigned-fees-waiver">−{{ number_format($feeWaived, 2) }} {{ $waiverLabel }}</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="af-paid text-end fcp-num {{ (float) ($fee->paid_amount ?? 0) > 0 ? 'assigned-fees-paid-amount' : 'text-muted' }}" data-label="{{ __('Paid') }}">{{ number_format($fee->paid_amount ?? 0, 2) }}</td>
                                                                    <td class="af-due text-end {{ $feeDue > 0 && ! $feeNotCharged ? 'assigned-fees-due-amount' : 'text-muted' }}" data-label="{{ __('Due') }}">
                                                                        <span class="fcp-num">{{ number_format($feeDue, 2) }}</span>
                                                                        @if ($feeNotCharged)
                                                                            <span class="assigned-fees-sub">{{ __('Not charged') }}</span>
                                                                        @endif
                                                                    </td>
                                                                    <td class="af-action">
                                                                        <div class="d-flex flex-wrap align-items-center justify-content-end gap-1">
                                                                            @if (in_array($fee->status, ['pending', 'partial'], true))
                                                                                <button
                                                                                    type="button"
                                                                                    class="ds-btn ds-btn--secondary ds-btn--sm js-edit-assigned-fee"
                                                                                    data-toggle="modal"
                                                                                    data-target="#editAssignedFeeModal"
                                                                                    data-action="{{ route('fees.update', $fee->id) }}"
                                                                                    data-fee-name="{{ $feeName }}"
                                                                                    data-amount="{{ number_format((float) ($fee->amount ?? 0), 2, '.', '') }}"
                                                                                >
                                                                                    <span class="assigned-fee-edit-label">{{ __('Edit amount') }}</span>
                                                                                </button>
                                                                            @else
                                                                                <span class="text-muted mr-1 assigned-fee-locked-note" aria-hidden="true">—</span>
                                                                            @endif
                                                                            @if ($fee->amountHistories->isNotEmpty())
                                                                                <x-row-actions :label="__('More actions for :name', ['name' => $feeName])">
                                                                                    <x-row-actions.item icon="fa-history" data-toggle="modal" data-target="#feeAmountHistoryModal{{ $fee->id }}">{{ __('Amount history') }}</x-row-actions.item>
                                                                                </x-row-actions>
                                                                            @endif
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </form>
                        @endif
                    </div>
                    <p class="fcp-fees-note mb-0">{{ __("Paid fees are locked. An inactive fee isn't charged and doesn't count towards Due. Changes apply when you save.") }}</p>
                </div>
                {{-- Phones: Save sits at the bottom of the screen once a switch changes. --}}
                <div class="fcp-unsaved-bar" id="feeActivationUnsavedBar" hidden>
                    <span class="fcp-unsaved-bar__text" aria-live="polite"></span>
                    <button type="button" class="ds-btn ds-btn--secondary js-discard-fees">{{ __('Discard') }}</button>
                    <button type="submit" class="ds-btn ds-btn--primary" form="feeActivationForm">{{ __('Save changes') }}</button>
                </div>
            </div>

            @if ($student)
            <div class="modal fade" id="addIndividualFeeModal" tabindex="-1" role="dialog" aria-labelledby="addIndividualFeeModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content ds-card">
                        <form method="POST" action="{{ route('fees.individual.store', $student) }}">
                            @csrf
                            <div class="ds-card__header">
                                <h2 class="ds-card__title" id="addIndividualFeeModalLabel">{{ __('Add individual fee') }}</h2>
                                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </div>
                            <div class="modal-body ds-section">
                                <div class="ds-field">
                                    <label class="ds-field__label" for="individualFeeCategory">{{ __('Fee category') }}</label>
                                    <select class="ds-input" id="individualFeeCategory" name="fee_category_id" required>
                                        <option value="">{{ __('Select category') }}</option>
                                        @foreach (($feeCategories ?? collect()) as $category)
                                            <option value="{{ $category->id }}" {{ old('fee_category_id') == $category->id ? 'selected' : '' }}>
                                                {{ $category->name_en ?? $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="ds-field">
                                    <label class="ds-field__label" for="individualFeeName">{{ __('Fee name') }}</label>
                                    <input type="text" class="ds-input" id="individualFeeName" name="name" value="{{ old('name') }}" required maxlength="255">
                                </div>
                                @php
                                    // Every session, newest first, with the student's current session picked.
                                    $individualFeeSessions = collect($sessions ?? [])->sortByDesc('id');
                                    $individualFeeSessionId = old('academic_session_id', $currentSessionId);
                                    $individualFeeSessionError = isset($errors) ? $errors->first('academic_session_id') : null;
                                @endphp
                                <div class="ds-field">
                                    <label class="ds-field__label" for="individualFeeSession">{{ __('Session') }}</label>
                                    <select class="ds-input {{ $individualFeeSessionError ? 'is-invalid' : '' }}" id="individualFeeSession" name="academic_session_id" required>
                                        @foreach ($individualFeeSessions as $feeSession)
                                            <option value="{{ $feeSession->id }}" {{ (int) $individualFeeSessionId === (int) $feeSession->id ? 'selected' : '' }}>
                                                {{ $feeSession->name_en }}{{ (int) $feeSession->id === (int) $currentSessionId ? ' ' . __('(current)') : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($individualFeeSessionError)
                                        <div class="invalid-feedback d-block">{{ $individualFeeSessionError }}</div>
                                    @endif
                                </div>
                                <div class="ds-field">
                                    <label class="ds-field__label" for="individualFeeMonth">{{ __('Month') }}</label>
                                    <select class="ds-input" id="individualFeeMonth" name="month" required>
                                        <option value="">{{ __('Select month') }}</option>
                                        @foreach (range(1, 12) as $month)
                                            <option value="{{ $month }}" {{ old('month') == $month ? 'selected' : '' }}>{{ __(date('F', mktime(0, 0, 0, $month, 1))) }}</option>
                                        @endforeach
                                    </select>
                                    <small class="ds-field__hint">{{ __('Charged once, due at the end of this month in the session\'s year.') }}</small>
                                </div>
                                <div class="ds-field">
                                    <label class="ds-field__label" for="individualFeeAmount">{{ __('Amount (৳)') }}</label>
                                    <input type="number" class="ds-input" id="individualFeeAmount" name="amount" value="{{ old('amount') }}" min="0" step="0.01" required>
                                </div>
                                <div class="ds-field">
                                    <label class="ds-field__label" for="individualFeeDescription">{{ __('Description') }}</label>
                                    <textarea class="ds-input" id="individualFeeDescription" name="description" rows="3" maxlength="1000">{{ old('description') }}</textarea>
                                </div>
                            </div>
                            <div class="ds-card__footer ds-modal-footer">
                                <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                                <button type="submit" class="ds-btn ds-btn--primary">{{ __('Add fee') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endif

            <div class="modal fade" id="editAssignedFeeModal" tabindex="-1" role="dialog" aria-labelledby="editAssignedFeeModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content ds-card">
                        <form method="POST" id="editAssignedFeeForm">
                            @csrf
                            <input type="hidden" name="return_to_collect" value="1">
                            <div class="ds-card__header">
                                <h2 class="ds-card__title" id="editAssignedFeeModalLabel">{{ __('Edit amount') }}</h2>
                                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </div>
                            <div class="modal-body ds-section">
                                <div class="ds-field">
                                    <label class="ds-field__label" for="editAssignedFeeAmount">{{ __('Amount (৳)') }}</label>
                                    <input type="number" class="ds-input" id="editAssignedFeeAmount" name="amount" min="0" step="0.01" required>
                                </div>
                            </div>
                            <div class="ds-card__footer ds-modal-footer">
                                <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                                <button type="submit" class="ds-btn ds-btn--primary">{{ __('Save amount') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @foreach ($assignedFees as $fee)
                <div class="modal fade" id="feeAmountHistoryModal{{ $fee->id }}" tabindex="-1" role="dialog" aria-labelledby="feeAmountHistoryModalLabel{{ $fee->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
                        <div class="modal-content ds-card">
                            <div class="ds-card__header">
                                <h2 class="ds-card__title" id="feeAmountHistoryModalLabel{{ $fee->id }}">
                                    {{ __('Amount history: :name', ['name' => $fee->feeSet->name ?? __('Fee')]) }}
                                </h2>
                                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </div>
                            <div class="modal-body ds-section">
                                @if ($fee->amountHistories->isEmpty())
                                    <div class="text-center ds-muted py-4">{{ __('No amount changes recorded for this fee.') }}</div>
                                @else
                                    <div class="ds-table-wrap">
                                        <table class="ds-table ds-table--compact">
                                            <thead>
                                                <tr>
                                                    <th>{{ __('Previous amount') }}</th>
                                                    <th>{{ __('New amount') }}</th>
                                                    <th>{{ __('Edited by') }}</th>
                                                    <th>{{ __('Date') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($fee->amountHistories as $history)
                                                    <tr>
                                                        <td>৳{{ number_format((float) $history->old_amount, 2) }}</td>
                                                        <td>৳{{ number_format((float) $history->new_amount, 2) }}</td>
                                                        <td>{{ $history->editor->name ?? __('Unknown user') }}</td>
                                                        <td>{{ optional($history->created_at)->format('d M Y, h:i A') }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach


            {{-- ══════════════════════════════════════
                 TAB 2 — PAYMENT HISTORY
            ══════════════════════════════════════ --}}
            <div class="tab-pane fade" id="tabHistory">
                <div class="card border-0 shadow-sm rounded-4">
                    @php
                        $paymentSessionIds = $paymentSessionIds ?? collect();
                        $historySessions = $historySessions ?? collect();
                        $inSession = fn ($sessionId) => $payments->filter(fn ($payment) => (int) ($paymentSessionIds[$payment->id] ?? 0) === (int) $sessionId);
                        $shownPayments = $inSession($selectedSessionId);
                        $historySessionName = $selectedSessionName;
                        $collectedTotal = $shownPayments->sum(fn ($payment) => (float) $payment->calculated_amount);
                    @endphp
                    <div class="fcp-panel-head">
                        <h2 class="fcp-panel-title">{{ __('Payments') }}</h2>
                        <span class="fcp-chip">{{ __('Payments') }} <strong id="historyCount">{{ $shownPayments->count() }}</strong></span>
                        <span class="fcp-chip"><span id="historyCollectedLabel">{{ $historySessionName ? __('Collected in :session', ['session' => $historySessionName]) : __('Collected') }}</span> <strong id="historyCollected">৳ {{ number_format($collectedTotal, 2) }}</strong></span>
                        <span class="ml-auto ms-auto fcp-history-order">{{ __('Newest first') }}</span>
                    </div>
                    @if ($historySessions->count() > 1)
                        <div class="fcp-history-sessions" role="tablist" aria-label="{{ __('Payments by session') }}">
                            @foreach ($historySessions as $historySession)
                                @php $isShown = (int) $historySession->id === (int) $selectedSessionId; @endphp
                                <button type="button" role="tab" class="fcp-history-session {{ $isShown ? 'active' : '' }}"
                                    aria-selected="{{ $isShown ? 'true' : 'false' }}"
                                    data-history-session="{{ $historySession->id }}"
                                    data-label="{{ __('Collected in :session', ['session' => $historySession->name_en]) }}"
                                    data-count="{{ $inSession($historySession->id)->count() }}"
                                    data-total="৳ {{ number_format($inSession($historySession->id)->sum(fn ($payment) => (float) $payment->calculated_amount), 2) }}">
                                    {{ $historySession->name_en }} <span class="ds-tab__count">{{ $inSession($historySession->id)->count() }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="card-body p-0">
                        <div class="payment-history-table-responsive payment-history-table-wrap">
                            <table class="table table-hover align-middle mb-0 payment-history-table" data-no-stack>
                                <thead class="payment-history-head">
                                    <tr>
                                        <th class="px-3 py-3">{{ __('Receipt') }}</th>
                                        <th class="px-3 py-3">{{ __('Items') }}</th>
                                        <th class="px-3 py-3">{{ __('Method') }}</th>
                                        <th class="px-3 py-3 text-end">{{ __('Amount (৳)') }}</th>
                                        <th class="px-3 py-3 text-end">{{ __('Paid (৳)') }}</th>
                                        <th class="px-3 py-3 text-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($payments as $payment)
                                        @php
                                            // Discount is stored in BDT even when it was entered as a percentage.
                                            $paymentDeductions = array_filter([
                                                'scholarship' => (float) $payment->scholarship_received_amount,
                                                'free_studentship' => (float) $payment->free_studentship_received_amount,
                                                'discount' => (float) $payment->discount_amount,
                                            ], fn ($amount) => $amount > 0);
                                            $saleItems = $payment->inventorySale?->items ?? collect();
                                            // With several sessions, only the selected one's rows start visible.
                                            $rowSessionId = (int) ($paymentSessionIds[$payment->id] ?? 0);
                                            $rowSessionAttributes = $historySessions->count() > 1
                                                ? ' data-payment-session="' . $rowSessionId . '"' . ($rowSessionId !== (int) $selectedSessionId ? ' class="d-none"' : '')
                                                : '';
                                            $paymentItemNames = $payment->items
                                                // A plain collection: an empty Eloquent one cannot merge in the names below.
                                                ->toBase()
                                                ->map(fn ($item) => $item->fee->feeSet->name ?? __('Fee'))
                                                ->merge($saleItems->map(fn ($saleItem) => $saleItem->inventoryItem->name ?? __('Inventory')))
                                                ->unique()
                                                ->values();
                                            $paymentItemCount = trans_choice(':count fee|:count fees', $payment->items->count(), ['count' => $payment->items->count()])
                                                . ($saleItems->isNotEmpty() ? ' · ' . trans_choice(':count item|:count items', $saleItems->count(), ['count' => $saleItems->count()]) : '');
                                        @endphp
                                        <tr{!! $rowSessionAttributes !!}>
                                            <td class="px-3 py-3 payment-history-receipt">
                                                <code class="payment-history-receipt-no">{{ $payment->receipt_no }}</code>
                                                <span class="fcp-sub payment-history-date">{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }} · {{ $payment->collector->name ?? __('Unknown user') }}</span>
                                            </td>
                                            <td class="px-3 py-3 payment-history-items">
                                                <span class="payment-history-items-text">{{ $paymentItemNames->implode(', ') ?: '—' }}</span>
                                                <span class="fcp-sub">{{ $paymentItemCount }}</span>
                                            </td>
                                            <td class="px-3 py-3 payment-history-method">
                                                <span class="ds-tag">{{ $payment->payment_method ?: '—' }}</span>
                                            </td>
                                            <td class="px-3 py-3 text-end payment-history-gross" data-label="{{ __('Amount') }}">
                                                <span class="payment-history-amount payment-history-amount--muted">{{ number_format($payment->calculated_gross_amount ?: $payment->gross_amount ?: $payment->calculated_amount, 2) }}</span>
                                                <span class="payment-history-unit">৳</span>
                                                @foreach ($paymentDeductions as $deductionKey => $deductionAmount)
                                                    <div class="payment-history-deduction">
                                                        <span class="payment-history-deduction-label">{{ ['scholarship' => __('Scholarship'), 'free_studentship' => __('Free studentship'), 'discount' => __('Discount')][$deductionKey] }}</span>
                                                        <span class="payment-history-deduction-amount {{ $deductionKey === 'discount' ? 'is-discount' : '' }}">−{{ number_format($deductionAmount, 2) }}</span>
                                                    </div>
                                                @endforeach
                                            </td>
                                            <td class="px-3 py-3 text-end payment-history-paid" data-label="{{ __('Paid') }}">
                                                <span class="payment-history-amount payment-history-amount--paid">{{ number_format($payment->calculated_amount, 2) }}</span>
                                                <span class="payment-history-unit">৳</span>
                                            </td>
                                            <td class="px-3 py-3 text-end payment-history-actions">
                                                <div class="payment-history-action-group">
                                                    <a href="{{ route('payments.receipt', $payment->id) }}" target="_blank" rel="noopener"
                                                        class="ds-btn ds-btn--secondary ds-btn--sm payment-history-receipt-btn"
                                                        aria-label="{{ __('Print receipt :receipt', ['receipt' => $payment->receipt_no]) }}">
                                                        <i class="fas fa-print" aria-hidden="true"></i>{{ __('Receipt') }}
                                                    </a>
                                                    {{-- Delete lives in the menu; the form keeps the confirm dialog below. --}}
                                                    <form action="{{ route('payments.destroy', $payment->id) }}"
                                                        method="POST"
                                                        id="paymentDeleteForm{{ $payment->id }}"
                                                        class="d-none js-payment-delete-form"
                                                        data-receipt-no="{{ $payment->receipt_no }}"
                                                        data-student-name="{{ $student->full_name_en ?? '' }}">
                                                        @csrf
                                                        @method('DELETE')
                                                    </form>
                                                    <x-row-actions :label="__('More actions for :name', ['name' => $payment->receipt_no])">
                                                        <x-row-actions.item form="paymentDeleteForm{{ $payment->id }}" icon="fa-trash" danger>{{ __('Delete payment') }}</x-row-actions.item>
                                                    </x-row-actions>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-5 payment-history-empty">
                                                <div style="font-size:36px;opacity:.2"><i class="fas fa-receipt" aria-hidden="true"></i></div>
                                                <p class="mt-2 mb-0" style="font-size:14px">{{ __('No payments recorded yet.') }}</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                    @if ($payments->isNotEmpty())
                                        <tr id="historySessionEmpty" class="{{ $historySessions->count() > 1 && $shownPayments->isEmpty() ? '' : 'd-none' }}">
                                            <td colspan="6" class="text-center text-muted py-4 payment-history-empty">{{ __('No payments in this session.') }}</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <p class="fcp-fees-note mb-0">{{ __('Deleting a payment also removes its accounting and inventory records.') }}</p>
                </div>
            </div>

        </div>
        @endif
    </div>
@endsection


@section('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const COLLECT_LABEL = '<i class="fas fa-check mr-1" aria-hidden="true"></i>' + @js(__('Collect payment'));
        // Strings the script writes into the page, in the user's language.
        @php
            $fcpStrings = [
                'switch' => __('Switch'),
                'searching_students' => __('Searching students…'),
                'students_failed' => __('Unable to load students. Please try again.'),
                'invalid_cid' => __('Invalid Student ID'),
                'enter_cid' => __('Please enter a valid Student ID.'),
                'searching' => __('Searching…'),
                'looking_up' => __('Looking up the student by ID'),
                'not_found' => __('Student not found'),
                'not_found_text' => __('No student found with ID :cid. Please check and try again.'),
                'found' => __('Student found'),
                'switching' => __('Switching to :name…'),
                'error' => __('Error'),
                'something_wrong' => __('Something went wrong. Please try again.'),
                'fee_item' => __('Fee item'),
                'inventory_item' => __('Inventory item'),
                'inventory_due' => __('Inventory due'),
                'inventory' => __('Inventory'),
                'made_to_order' => __('Made to order'),
                'left' => __(':count left'),
                'out_of_stock' => __('Out of stock'),
                'selected_count' => __(':count selected'),
                'no_match' => __('No items matched your search.'),
                'added' => __('Added'),
                'selected' => __('Selected'),
                'add' => __('Add'),
                'select_items' => __('Select items'),
                'expand_summary' => __('Expand payment summary'),
                'collapse_summary' => __('Collapse payment summary'),
                'pending_fees' => __('Pending fees'),
                'inventory_items' => __('Inventory items'),
                'paid' => __('Paid'),
                'unit' => __('Unit'),
                'remove' => __('Remove'),
                'paid_for' => __('Paid amount for :name'),
                'unit_price_for' => __('Unit price for :name'),
                'qty_for' => __('Quantity of :name'),
                'decrease_qty' => __('Decrease quantity'),
                'increase_qty' => __('Increase quantity'),
                'fee_discount' => __('Fee discount'),
                'item_one' => trans_choice(':count item|:count items', 1, ['count' => ':count']),
                'item_many' => trans_choice(':count item|:count items', 2, ['count' => ':count']),
                'items_added_one' => trans_choice(':count item added|:count items added', 1, ['count' => ':count']),
                'items_added_many' => trans_choice(':count item added|:count items added', 2, ['count' => ':count']),
                'no_items' => __('No items added yet'),
                'tap_category' => __('Tap a category to add fees, inventory items, or dues.'),
                'ready_to_collect' => __(':items selected · :total ready to collect'),
                'payment_failed' => __('Payment not collected'),
                'back_to_cart' => __('Back to cart'),
                'payment_collected' => __('Payment collected'),
                'receipt' => __('Receipt'),
                'no_unsaved' => __('No unsaved changes'),
            'nothing_added' => __('Nothing added'),
            'collect_amount' => __('Collect :amount'),
            'unsaved_one' => trans_choice(':count unsaved change|:count unsaved changes', 1, ['count' => ':count']),
                'unsaved_many' => trans_choice(':count unsaved change|:count unsaved changes', 2, ['count' => ':count']),
                'active' => __('Active'),
                'inactive' => __('Inactive'),
                'edit_amount_for' => __('Edit amount: :name'),
                'this_payment' => __('this payment'),
                'delete_title' => __('Delete payment :receipt?'),
                'delete_text' => __('This permanently deletes the payment and its accounting and inventory records. It can\'t be undone.'),
                'delete_confirm' => __('Delete payment'),
                'delete_cancel' => __('Keep payment'),
                'use_filters' => __('Use the filters above to search for a student.'),
            ];
        @endphp
        const T = @json($fcpStrings);
        const collectLabel = (total, count) => '<i class="fas fa-check mr-1" aria-hidden="true"></i>' +
            (count > 0 ? T.collect_amount.replace(':amount', '৳ ' + money(total)) : @js(__('Collect payment')));
        const brandColor = (getComputedStyle(document.documentElement).getPropertyValue('--c-primary') || '').trim() || '#0b6b3a';
        // Displayed money gets thousands separators; hidden inputs keep toFixed(2) for the server.
        const money = (n) => (Number(n) || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const itemCountText = (n) => (n === 1 ? T.item_one : T.item_many).replace(':count', n);
        // Line amounts live in data-amount, so formatting the visible text never changes a total.
        const setAmount = ($el, n) => $el.attr('data-amount', (Number(n) || 0).toFixed(2)).text(money(n));
        const getAmount = ($el) => parseFloat($el.attr('data-amount')) || 0;
        $(function() {
            let grossSubtotal = 0;
            let cartIds = new Set();       // fee IDs
            let cartInvIds = new Set();    // inventory item IDs (for dedup)
            let cartDueIds = new Set();    // inventory sale item IDs (for dues)
            let discountType = 'flat';
            let cartData = [];
            let invItemIndex = 0;          // running index for items[] hidden inputs
            let dueItemIndex = 0;          // running index for inventory_dues[] hidden inputs

            const $feeCards = $('.fee-card');
            const $catItems = $('.cat-item');
            const $cartItemsEl = $('#cartItems');
            const $cartEmpty = $('#cartEmpty');
            const $emptySelect = $('#emptySelect');
            const $feesContainer = $('#feesContainer');
            const $subtotalEl = $('#subtotalAmount');
            const $totalEl = $('#totalAmount');
            const $badgeEl = $('#cartBadge');
            const $collectBtns = $('.collect-btn');
            const $discountInput = $('#discountInput');
            const $discountLine = $('#discountLine');
            const $inventoryDueCards = $('.inv-due-card');
            const $studentSearchForm = $('#studentSearchForm');
            const $studentSearchResults = $('#studentSearchResults');
            const $studentSearchClass = $('#studentSearchClass');
            const $studentSearchSection = $('#studentSearchSection');
            const $studentCidInputs = $('#studentCidSwitch, #studentCidSwitchMobile');
            const $studentCidBtns = $('#studentCidSwitchBtn, #studentCidSwitchBtnMobile');
            const $mobileCheckoutSheet = $('.mobile-checkout-sheet');
            const $mobileCartToggle = $('#mobileCartToggle');
            const $mobileCartBackdrop = $('#mobileCartBackdrop');
            const $mobileCartTotal = $('#mobileCartTotal');
            const $mobileCartCount = $('#mobileCartCount');
            const $mobileCartEyebrow = $('#mobileCartEyebrow');
            const $mobileCartBadge = $('#mobileCartBadge');
            const $mobileSummaryText = $('#mobileSummaryText');
            const $mobileSelectionModal = $('#mobileSelectionModal');
            const $mobileSelectionTitle = $('#mobileSelectionTitle');
            const $mobileSelectionCategory = $('#mobileSelectionCategory');
            const $mobileSelectionSearch = $('#mobileSelectionSearch');
            const $mobileSelectionList = $('#mobileSelectionList');
            const $mobileSelectionMeta = $('#mobileSelectionMeta');
            const $mobileSelectionAddBtn = $('#mobileSelectionAddBtn');
            const isMobileViewport = () => window.matchMedia('(max-width: 1023.98px)').matches;

            const currentCid = @json($student?->student_cid ?? '');
            const paymentRequestId = @json($paymentRequest?->id);
            const lockedPaymentRequestItems = @json($lockedPaymentRequestItems);
            let loadingPaymentRequest = false;
            const $studentCidInput = $studentCidInputs;
            const $studentCidBtn = $studentCidBtns;

            function loadStudentSearchResults(query = null) {
                if (!$studentSearchResults.length) return;

                $studentSearchResults.html(`
                    <div class="text-center text-muted py-4">
                        <div class="spinner-border spinner-border-sm text-primary mb-2" role="status" aria-hidden="true"></div>
                        <p class="mb-0">${escapeHtml(T.searching_students)}</p>
                    </div>
                `);

                $.get('{{ route('fees.search-student') }}', query || ($studentSearchForm.length ? $studentSearchForm.serialize() : {}))
                    .done(function (html) {
                        $studentSearchResults.html(html);
                    })
                    .fail(function () {
                        $studentSearchResults.html(`
                            <div class="text-center text-danger py-4">
                                <i class="fas fa-exclamation-triangle fa-2x mb-2" aria-hidden="true"></i>
                                <p class="mb-0">${escapeHtml(T.students_failed)}</p>
                            </div>
                        `);
                    });
            }

            function selectSearchStudent(url) {
                if (!url) return;
                window.location.href = url;
            }

            function resetStudentSearchSection() {
                if (!$studentSearchSection.length) return;

                $studentSearchSection.html('<option value="">{{ __('All') }}</option>');
                $studentSearchSection.prop('disabled', true);
            }

            function loadStudentSearchSections(classId) {
                if (!$studentSearchSection.length) return;

                if (!classId) {
                    resetStudentSearchSection();
                    return;
                }

                $studentSearchSection.prop('disabled', true).html('<option value="">Loading...</option>');

                fetch(`{{ route('load_section_groups') }}?school_class_id=${encodeURIComponent(classId)}`)
                    .then((response) => {
                        if (!response.ok) throw new Error('Failed to load sections');
                        return response.json();
                    })
                    .then((data) => {
                        const sections = Array.isArray(data?.sections) ? data.sections : [];
                        let html = '<option value="">{{ __('All') }}</option>';

                        sections.forEach((section) => {
                            html += `<option value="${section.id}">${section.name_en}</option>`;
                        });

                        $studentSearchSection.html(html).prop('disabled', false);
                    })
                    .catch(() => {
                        resetStudentSearchSection();
                    });
            }

            function showSwitchError(title, message, icon) {
                Swal.fire({
                    icon: icon || 'error',
                    title: title,
                    text: message,
                    confirmButtonColor: brandColor,
                });
            }

            function attemptStudentSwitch() {
                const cid = ($studentCidInputs.filter(':visible').val() || $studentCidInputs.first().val() || '').trim();

                if (cid === '' || cid.length < 1) {
                    showSwitchError(T.invalid_cid, T.enter_cid, 'warning');
                    return;
                }

                if (cid === String(currentCid)) {
                    return;
                }

                $studentCidBtns.prop('disabled', true).text('…');

                Swal.fire({
                    title: T.searching,
                    text: T.looking_up,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => Swal.showLoading(),
                });

                $.ajax({
                    url: '{{ route('fees.switch_student') }}',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        _token: $('input[name="_token"]').first().val(),
                        student_cid: cid,
                    },
                    success: function(res) {
                        if (!res?.success || !res?.redirect_url) {
                            Swal.close();
                            showSwitchError(T.not_found, T.not_found_text.replace(':cid', cid), 'error');
                            return;
                        }

                        Swal.fire({
                            icon: 'success',
                            title: T.found,
                            text: T.switching.replace(':name', res.student_name || ''),
                            timer: 900,
                            showConfirmButton: false,
                        }).then(() => {
                            window.location.href = res.redirect_url;
                        });
                    },
                    error: function(xhr) {
                        Swal.close();

                        const msg = xhr.responseJSON?.message;

                        if (xhr.status === 422) {
                            showSwitchError(T.invalid_cid, msg || T.enter_cid, 'warning');
                            return;
                        }

                        if (xhr.status === 404) {
                            showSwitchError(T.not_found, msg || T.not_found_text.replace(':cid', cid), 'error');
                            return;
                        }

                        showSwitchError(T.error, msg || T.something_wrong, 'error');
                    },
                    complete: function() {
                        $studentCidBtns.prop('disabled', false).text(T.switch);
                    }
                });
            }

            $studentCidBtns.on('click', attemptStudentSwitch);
            $studentCidInputs.on('input', function() {
                const value = $(this).val();
                $studentCidInputs.not(this).val(value);
            });
            $studentCidInputs.on('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    attemptStudentSwitch();
                }
            });
            $studentCidInputs.on('blur', function() {
                attemptStudentSwitch();
            });

            const mobileSelectionState = {
                kind: null,
                key: null,
                title: '',
                items: [],
            };
            const mobileSelectionSelected = new Set();

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function mobileSelectionSourceSelector(item) {
                if (item.kind === 'fee') {
                    return `.fee-card[data-id="${item.id}"]`;
                }

                if (item.kind === 'inventory') {
                    return `.inv-item-card[data-inv-id="${item.id}"]`;
                }

                return `.inv-due-card[data-due-id="${item.id}"]`;
            }

            function buildMobileSelectionItems(kind, key) {
                if (kind === 'fee') {
                    return $feeCards.filter(function() {
                        return String($(this).data('cat')) === String(key);
                    }).map(function() {
                        const $card = $(this);
                        const id = String($card.data('id'));
                        return {
                            kind: 'fee',
                            id,
                            key: `fee_${id}`,
                            label: String($card.data('name') || T.fee_item),
                            subtitle: String($card.data('due-label') || '').trim() || T.fee_item,
                            amount: parseFloat($card.data('amount')) || 0,
                            added: $card.hasClass('in-cart'),
                            disabled: false,
                        };
                    }).get();
                }

                if (kind === 'inventory') {
                    return $('.inv-item-card').filter(function() {
                        return String($(this).data('inv-cat')) === String(key);
                    }).map(function() {
                        const $card = $(this);
                        const id = String($card.data('inv-id'));
                        const stock = parseInt($card.data('stock')) || 0;
                        return {
                            kind: 'inventory',
                            id,
                            key: `inv_${id}`,
                            label: String($card.data('name') || T.inventory_item),
                            subtitle: String($card.data('stock-type')) === 'made_to_order'
                                ? T.made_to_order
                                : (stock > 0 ? T.left.replace(':count', stock) : T.out_of_stock),
                            amount: parseFloat($card.data('price')) || 0,
                            added: $card.hasClass('in-cart'),
                            disabled: String($card.data('stock-type')) !== 'made_to_order' && stock <= 0,
                        };
                    }).get();
                }

                return $inventoryDueCards.map(function() {
                    const $card = $(this);
                    const id = String($card.data('due-id'));
                    return {
                        kind: 'due',
                        id,
                        key: `due_${id}`,
                        label: String($card.data('due-name') || T.inventory_due),
                        subtitle: String($card.data('due-category') || T.inventory),
                        amount: parseFloat($card.data('due-amount')) || 0,
                        added: $card.hasClass('in-cart'),
                        disabled: false,
                    };
                }).get();
            }

            function updateMobileSelectionMeta() {
                if (!$mobileSelectionMeta.length) return;

                const selectedItems = mobileSelectionState.items.filter((item) => mobileSelectionSelected.has(item.key) && !item.added && !item.disabled);
                const selectedSubtotal = selectedItems.reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0);
                $mobileSelectionMeta.find('.selection-count').text(T.selected_count.replace(':count', selectedItems.length));
                $mobileSelectionMeta.find('.selection-total').text(`৳ ${money(selectedSubtotal)}`);
                $mobileSelectionAddBtn.prop('disabled', selectedItems.length === 0);
            }

            function renderMobileSelectionList(filterText = '') {
                if (!$mobileSelectionList.length) return;

                const needle = String(filterText || '').trim().toLowerCase();
                const visibleItems = mobileSelectionState.items.filter((item) => {
                    if (!needle) return true;
                    return [item.label, item.subtitle, item.amount.toFixed(2)]
                        .join(' ')
                        .toLowerCase()
                        .includes(needle);
                });

                if (!visibleItems.length) {
                    $mobileSelectionList.html(`
                        <div class="text-center text-muted py-5">
                            <div style="font-size:36px;opacity:.18"><i class="fas fa-search" aria-hidden="true"></i></div>
                            <p class="mt-2 mb-0">${escapeHtml(T.no_match)}</p>
                        </div>
                    `);
                    updateMobileSelectionMeta();
                    return;
                }

                const html = visibleItems.map((item) => {
                    const isSelected = mobileSelectionSelected.has(item.key) && !item.added && !item.disabled;
                    const sourceSelector = mobileSelectionSourceSelector(item);
                    const statusLabel = item.added ? T.added : (item.disabled ? T.out_of_stock : (isSelected ? T.selected : T.add));
                    const subtitle = String(item.subtitle || '')
                        .replace(/\s+\d{2}:\d{2}(?::\d{2})?$/, '')
                        .trim();
                    const rightMeta = '';

                    return `
                        <button type="button"
                            class="mobile-selection-row ${isSelected ? 'is-selected' : ''} ${item.added ? 'is-added' : ''}"
                            data-selection-key="${escapeHtml(item.key)}"
                            data-source-selector="${escapeHtml(sourceSelector)}"
                            data-selection-amount="${escapeHtml(item.amount.toFixed(2))}"
                            ${item.added || item.disabled ? 'disabled' : ''}
                            aria-pressed="${isSelected ? 'true' : 'false'}">
                            <div class="flex-grow-1 min-w-0">
                                <div class="mobile-selection-title text-truncate">${escapeHtml(item.label)}</div>
                                <div class="mobile-selection-subtitle text-truncate"><strong>৳ ${money(item.amount)}</strong>${subtitle ? ` · ${escapeHtml(subtitle)}` : ''}</div>
                            </div>
                            <span class="mobile-selection-mark ${isSelected ? 'is-selected' : ''}" aria-label="${escapeHtml(statusLabel)}"></span>
                        </button>
                    `;
                }).join('');

                $mobileSelectionList.html(html);
                updateMobileSelectionMeta();
            }

            function openMobileSelection(kind, key, title) {
                mobileSelectionState.kind = kind;
                mobileSelectionState.key = key;
                mobileSelectionState.title = title;
                mobileSelectionState.items = buildMobileSelectionItems(kind, key);
                mobileSelectionSelected.clear();

                if ($mobileSelectionTitle.length) {
                    $mobileSelectionTitle.text(T.select_items);
                }
                if ($mobileSelectionCategory.length) {
                    $mobileSelectionCategory.text(title);
                }

                if ($mobileSelectionSearch.length) {
                    $mobileSelectionSearch.val('');
                }

                renderMobileSelectionList('');

                if ($mobileSelectionModal.length) {
                    if (isMobileViewport()) {
                        toggleMobileCart(false);
                    }

                    $mobileSelectionModal.modal('show');
                }
            }

            function closeMobileSelection() {
                mobileSelectionSelected.clear();
                mobileSelectionState.kind = null;
                mobileSelectionState.key = null;
                mobileSelectionState.title = '';
                mobileSelectionState.items = [];
                if ($mobileSelectionSearch.length) {
                    $mobileSelectionSearch.val('');
                }
                if ($mobileSelectionList.length) {
                    $mobileSelectionList.empty();
                }
            }

            function toggleMobileCart(forceOpen = null) {
                if (!$mobileCheckoutSheet.length || !isMobileViewport()) return;

                const open = forceOpen === null ? !$mobileCheckoutSheet.hasClass('is-open') : !!forceOpen;
                $mobileCheckoutSheet.toggleClass('is-open', open);
                $mobileCartBackdrop.toggleClass('is-visible', open);
                $('body').toggleClass('mobile-cart-open', open);
                $mobileCartToggle.attr('aria-expanded', open ? 'true' : 'false');
                $mobileCartToggle.attr('aria-label', open ? T.collapse_summary : T.expand_summary);
                if ($mobileCartEyebrow.length) {
                    $mobileCartEyebrow.text(open
                        ? $mobileCartEyebrow.data('expanded-label')
                        : $mobileCartEyebrow.data('collapsed-label'));
                }
            }

            function syncMobileCartState(countText, totalText, summaryText, totalCount) {
                if ($mobileCartCount.length) {
                    $mobileCartCount.text(countText);
                }
                if ($mobileCartTotal.length) {
                    $mobileCartTotal.text(totalText);
                }
                if ($mobileCartBadge.length) {
                    $mobileCartBadge.text(itemCountText(totalCount));
                    $mobileCartBadge.toggle(totalCount > 0);
                }
                if ($mobileSummaryText.length) {
                    $mobileSummaryText.text(summaryText);
                }
            }

            function syncMobileStickyOffsets() {
                if (!isMobileViewport()) {
                    document.documentElement.style.removeProperty('--mobile-tabs-top');
                    return;
                }

                const $topbar = $('.mobile-topbar:visible').first();
                const topbarHeight = Math.ceil(($topbar.outerHeight(true) || 0));
                document.documentElement.style.setProperty('--mobile-tabs-top', `${topbarHeight}px`);
            }

            $(document).on('click', '.mobile-select-chip', function() {
                const kind = $(this).data('selection-kind');
                const key = $(this).data('selection-key');
                const title = $(this).data('selection-title') || T.select_items;

                $('.mobile-select-chip').removeClass('is-active');
                $(this).addClass('is-active');
                openMobileSelection(kind, key, title);
            });

            $mobileSelectionList.on('click', '.mobile-selection-row', function() {
                if ($(this).prop('disabled')) return;

                const key = String($(this).data('selection-key') || '');
                if (!key) return;

                if (mobileSelectionSelected.has(key)) {
                    mobileSelectionSelected.delete(key);
                } else {
                    mobileSelectionSelected.add(key);
                }

                renderMobileSelectionList($mobileSelectionSearch.val() || '');
            });

            $mobileSelectionSearch.on('input', function() {
                renderMobileSelectionList($(this).val() || '');
            });

            $mobileSelectionAddBtn.on('click', function() {
                const selectedItems = mobileSelectionState.items.filter((item) => mobileSelectionSelected.has(item.key) && !item.added && !item.disabled);

                if (!selectedItems.length) {
                    return;
                }

                selectedItems.forEach((item) => {
                    const $source = $(mobileSelectionSourceSelector(item));
                    if ($source.length) {
                        $source.trigger('click');
                    }
                });

                $mobileSelectionModal.modal('hide');
            });

            $mobileSelectionModal.on('hidden.bs.modal', function() {
                $('.mobile-select-chip').removeClass('is-active');
                closeMobileSelection();
            });

            $mobileCartToggle.on('click', function() {
                toggleMobileCart();
            });

            $mobileCartBackdrop.on('click', function() {
                toggleMobileCart(false);
            });

            $(window).on('resize', function() {
                if (!isMobileViewport()) {
                    toggleMobileCart(false);
                    $mobileCartBackdrop.removeClass('is-visible');
                }
                syncMobileStickyOffsets();
            });

            /* ── Category tabs, search and row selection (desktop table) ── */
            let activeFilter = { type: 'due', sel: null };

            const DUE_ROWS = '#itemRows tr.fee-card, #itemRows tr.inv-due-card';

            function allDueSelected() {
                const $due = $(DUE_ROWS);
                return $due.length > 0 && $due.not('.in-cart').length === 0;
            }

            function syncRowChecks() {
                const $dueBtn = $('#selectDueBtn');
                $dueBtn.text($dueBtn.data(allDueSelected() ? 'deselect-label' : 'select-label'));
                $('#itemRows tr[data-row]').each(function() {
                    const $r = $(this);
                    const inCart = $r.hasClass('in-cart');
                    const name = $r.attr('data-name') || $r.attr('data-due-name') || '';
                    $r.find('.fcp-row-check').prop('checked', inCart)
                        .attr('aria-label', (inCart ? T.remove : T.add) + ' ' + name);
                });
                const $shown = $('#itemRows tr[data-row]:visible').not('[aria-disabled="true"]');
                $('#selectAllRows')
                    .prop('disabled', $shown.length === 0)
                    .prop('checked', $shown.length > 0 && $shown.not('.in-cart').length === 0);
            }

            function renderRows() {
                const q = String($('#itemSearch').val() || '').trim().toLowerCase();
                let visible = 0;
                $('#itemRows tr[data-row]').each(function() {
                    const $r = $(this);
                    let inTab;
                    if (activeFilter.type === 'due') {
                        inTab = $r.is('.fee-card, .inv-due-card');
                    } else if (activeFilter.type === 'fee') {
                        inTab = $r.is('.fee-card') && String($r.data('cat')) === String(activeFilter.sel);
                    } else {
                        inTab = $r.is('.inv-item-card') && String($r.data('inv-cat')) === String(activeFilter.sel);
                    }
                    const match = inTab && (!q || String($r.attr('data-search') || '').indexOf(q) > -1);
                    $r.toggle(match);
                    if (match) visible++;
                });
                $('#noRowsMsg').toggle(visible === 0);
                syncRowChecks();
            }

            function activateTab($tab, filter) {
                $catItems.removeClass('active');
                $('.inv-cat-item').removeClass('active');
                $tab.addClass('active').attr('aria-selected', 'true');
                activeFilter = filter;
                renderRows();
            }

            $catItems.on('click', function() {
                const sel = $(this).data('cat');
                activateTab($(this), sel === '__due' ? { type: 'due', sel: null } : { type: 'fee', sel });
            });

            $(document).on('click', '.inv-cat-item', function() {
                activateTab($(this), { type: 'inv', sel: $(this).data('inv-cat') });
            });

            $('.fcp-cats-col').on('keydown', '.cat-item, .inv-cat-item', function(event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    $(this).trigger('click');
                }
            });

            $('#itemSearch').on('input', renderRows);

            // Reloading for the chosen session also empties the cart, so sessions are paid separately.
            $('#sessionSwitch').on('change', function() {
                window.location.href = $(this).data('url') + '&session_id=' + encodeURIComponent(this.value);
            });

            $('.fcp-history-session').on('click', function() {
                const $tab = $(this);
                const sessionId = String($tab.data('history-session'));
                $('.fcp-history-session').removeClass('active').attr('aria-selected', 'false');
                $tab.addClass('active').attr('aria-selected', 'true');
                $('tr[data-payment-session]').each(function() {
                    $(this).toggleClass('d-none', String($(this).data('payment-session')) !== sessionId);
                });
                $('#historySessionEmpty').toggleClass('d-none', Number($tab.data('count')) > 0);
                $('#historyCount').text($tab.data('count'));
                $('#historyCollectedLabel').text($tab.data('label'));
                $('#historyCollected').text($tab.data('total'));
            });

            // Take a row out of the cart through the cart's own remove button, so every total follows.
            function removeRowFromCart($r) {
                let $btn;
                if ($r.is('.fee-card')) {
                    $btn = $cartItemsEl.find('.remove-btn[data-type="fee"]').filter(function() { return String($(this).data('id')) === String($r.data('id')); });
                } else if ($r.is('.inv-due-card')) {
                    $btn = $cartItemsEl.find('.remove-btn[data-type="due"]').filter(function() { return String($(this).data('due-id')) === String($r.data('due-id')); });
                } else {
                    $btn = $cartItemsEl.find('.remove-btn[data-type="item"]').filter(function() { return String($(this).data('inv-id')) === String($r.data('inv-id')); });
                }
                $btn.first().trigger('click');
            }

            function toggleRow($r) {
                if ($r.is('[aria-disabled="true"]')) return;
                if ($r.hasClass('in-cart')) {
                    removeRowFromCart($r);
                } else {
                    $r.trigger('click');
                }
            }

            // A real click anywhere on a row toggles it. Script-made clicks (the phone list, a payment
            // request) have isTrusted = false, so they still reach the original add handlers untouched.
            const itemRowsEl = document.getElementById('itemRows');
            if (itemRowsEl) {
                itemRowsEl.addEventListener('click', function(event) {
                    if (!event.isTrusted) return;
                    const tr = event.target.closest('tr[data-row]');
                    if (!tr) return;
                    event.stopPropagation();
                    if (!paymentRequestId) toggleRow($(tr));
                    // After the browser has flipped the checkbox, put it back in step with the cart.
                    setTimeout(syncRowChecks, 0);
                }, true);
            }

            $('#selectDueBtn').on('click', function() {
                if (paymentRequestId) return;
                if (allDueSelected()) {
                    // Deselect clears every selected row, inventory items on other tabs included.
                    $('#itemRows tr.in-cart').each(function() { removeRowFromCart($(this)); });
                } else {
                    $(DUE_ROWS).not('.in-cart').each(function() { $(this).trigger('click'); });
                }
            });

            $('#selectAllRows').on('click', function() {
                setTimeout(syncRowChecks, 0);
                if (paymentRequestId) return;
                const select = $('#itemRows tr[data-row]:visible').not('[aria-disabled="true"]').not('.in-cart').length > 0;
                $('#itemRows tr[data-row]:visible').not('[aria-disabled="true"]').each(function() {
                    const $r = $(this);
                    if (select && !$r.hasClass('in-cart')) $r.trigger('click');
                    if (!select && $r.hasClass('in-cart')) removeRowFromCart($r);
                });
                syncRowChecks();
            });

            /* ── Inventory due item click ── */
            $(document).on('click', '.inv-due-card', function() {
                const dueId = $(this).data('due-id');
                if (cartDueIds.has(dueId)) return;

                const dueName = $(this).data('due-name');
                const dueCategory = $(this).data('due-category') || T.inventory;
                const dueAmount = parseFloat($(this).data('due-amount')) || 0;

                cartDueIds.add(dueId);
                cartData.push({ cartKey: 'due_' + dueId, dueId, dueName, dueCategory, dueAmount, type: 'due' });
                $(this).addClass('in-cart');
                $cartEmpty.hide();

                const idx = dueItemIndex++;
                const html = `
                    <div class="cart-row rounded-3 px-3 py-2"
                         id="cart-due_${dueId}"
                         data-unit-price="${dueAmount}"
                         data-subtotal="${dueAmount}"
                         style="background:#fff7ed;border:1.5px solid #fed7aa">
                        <input type="hidden" name="inventory_dues[${idx}][inventory_sale_item_id]" value="${dueId}">
                        <input type="hidden" name="inventory_dues[${idx}][paid_amount]" value="${dueAmount.toFixed(2)}" class="due-paid-hidden">
                        <div class="cart-row-main" style="line-height:1.35">
                            <span class="cart-line-title">${escapeHtml(dueName)}</span>
                            <span class="cart-line-subtitle">${escapeHtml(dueCategory)}</span>
                        </div>
                        <div class="cart-row-controls">
                            <div class="cart-control-group cart-control-group--paid">
                                <span class="cart-control-label">${escapeHtml(T.paid)}</span>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text" style="background:#fff;border-color:#fed7aa">৳</span>
                                    <input type="number"
                                           class="form-control form-control-sm due-paid-input"
                                           value="${dueAmount.toFixed(2)}"
                                           min="0" step="0.01"
                                           max="${dueAmount}"
                                           aria-label="${escapeHtml(T.paid_for.replace(':name', dueName))}"
                                           style="border-color:#fed7aa">
                                </div>
                            </div>
                            <span class="fw-bold fcp-num due-line-amount cart-line-total" data-amount="${dueAmount.toFixed(2)}">${money(dueAmount)}</span>
                        </div>
                        <button type="button"
                                class="remove-btn cart-row-remove btn btn-light btn-sm border rounded-2 px-2 py-1"
                                data-id="due_${dueId}" data-due-id="${dueId}" data-amount="${dueAmount}" data-type="due"
                                style="font-size:13px;line-height:1" aria-label="${escapeHtml(T.remove + ' ' + dueName)}" title="${escapeHtml(T.remove)}"><i class="fas fa-times" aria-hidden="true"></i></button>
                    </div>`;
                $cartItemsEl.append(html);
                updateUI();
            });

            /* ── Discount type toggle ── */
            $('#btnFlat').on('click', function() {
                discountType = 'flat';
                $(this).addClass('active');
                $('#btnPercent').removeClass('active');
                $(this).attr('aria-pressed', 'true');
                $('#btnPercent').attr('aria-pressed', 'false');
                $('#discountTypeHidden').val('flat');
                $discountInput.attr('placeholder', '0.00');
                updateUI();
            });

            $('#btnPercent').on('click', function() {
                discountType = 'percent';
                $(this).addClass('active');
                $('#btnFlat').removeClass('active');
                $(this).attr('aria-pressed', 'true');
                $('#btnFlat').attr('aria-pressed', 'false');
                $('#discountTypeHidden').val('percent');
                $discountInput.attr('placeholder', '0');
                updateUI();
            });

            $discountInput.on('input', updateUI);

            /* ── Add fee on card click ── */
            $feeCards.on('click', function() {
                if (paymentRequestId && !loadingPaymentRequest) return;
                let id = $(this).data('id');
                let amount = parseFloat($(this).data('amount'));
                let gross = parseFloat($(this).data('gross') || $(this).data('amount'));
                let discount = parseFloat($(this).data('discount') || 0);
                let discountLabel = $(this).data('discount-label') || T.fee_discount;
                let name = $(this).data('name');
                let items = $(this).data('items') || [];
                if (cartIds.has(id)) return;
                cartIds.add(id);
                cartData.push({ id, cartKey: id, name, gross, discount, items });
                $(this).addClass('in-cart');
                const $feeBadge = $(this).find('.fee-card-badge');
                $feeBadge.text($feeBadge.data('added-label') || $feeBadge.text());
                $cartEmpty.hide();

                let discountHtml = discount > 0 ?
                    `<span class="fcp-num cart-line-discount">${escapeHtml(discountLabel)}: −${money(discount)}</span>` :
                    '';
                let grossHtml = discount > 0 ?
                    `<span class="fcp-num text-muted cart-line-gross">${money(gross)}</span>` :
                    '';

                let itemsBreakdown = '';
                if (items.length > 0) {
                    itemsBreakdown = '<div class="cart-line-breakdown">';
                    items.forEach(function(item) {
                        itemsBreakdown += '<div><span>' +
                            escapeHtml(item.category) + ' · ' + money(parseFloat(item.amount)) +
                            '</span></div>';
                    });
                    itemsBreakdown += '</div>';
                }

                let html = `
                     <div class="cart-row cart-row--fee rounded-3 px-3 py-2"
                          id="cart-${id}"
                          style="background:#f8fafc;border:1.5px solid #e2e8f0">
                         <input type="hidden" name="fees[${id}][fee_id]" value="${id}">
                         <input type="hidden" name="fees[${id}][amount]" class="fee-paid-hidden" value="${amount.toFixed(2)}">
                         <div class="cart-row-main">
                             <span class="cart-line-title">${escapeHtml(name)}</span>
                             ${discountHtml}
                             ${itemsBreakdown}
                         </div>
                         <div class="cart-row-controls">
                             <div class="cart-control-group cart-control-group--paid">
                                 <span class="cart-control-label">${escapeHtml(T.paid)}</span>
                                 <div class="input-group input-group-sm">
                                     <span class="input-group-text" style="background:#fff;border-color:#e2e8f0">৳</span>
                                     <input type="number"
                                            class="form-control form-control-sm fee-paid-input"
                                            value="${amount.toFixed(2)}"
                                            min="0" step="0.01"
                                            aria-label="${escapeHtml(T.paid_for.replace(':name', name))}"
                                            style="border-color:#e2e8f0">
                                 </div>
                             </div>
                             ${grossHtml}
                             <span class="fw-bold fcp-num gross-line-amount cart-line-total" data-amount="${amount.toFixed(2)}">${money(amount)}</span>
                         </div>
                         <button type="button"
                                 class="remove-btn cart-row-remove btn btn-light btn-sm border rounded-2 px-2 py-1"
                                 data-id="${id}" data-amount="${amount}" data-type="fee"
                                 style="font-size:13px;line-height:1" aria-label="${escapeHtml(T.remove + ' ' + name)}" title="${escapeHtml(T.remove)}"><i class="fas fa-times" aria-hidden="true"></i></button>
                     </div>`;
                $cartItemsEl.append(html);
                updateUI();
            });

            /* ── Add inventory item on card click ── */
            $(document).on('click', '.inv-item-card', function(e) {
                if (paymentRequestId && !loadingPaymentRequest) return;
                if ($(e.target).is('input')) return;
                let invId = $(this).data('inv-id');
                let stock = parseInt($(this).data('stock')) || 0;
                let isMadeToOrder = String($(this).data('stock-type')) === 'made_to_order';
                if (!isMadeToOrder && stock <= 0) return;
                if (cartInvIds.has(invId)) return;
                let name      = $(this).data('name');
                let unitPrice = parseFloat($(this).data('price'));
                let isFlexible = parseInt($(this).data('flexible-price')) === 1;
                let unit      = $(this).data('unit') || '';
                let qty       = 1;
                let itemSubtotal = unitPrice * qty;
                let cartKey   = 'inv_' + invId;

                cartInvIds.add(invId);
                cartData.push({ cartKey, invId, name, qty, unitPrice, itemSubtotal, isFlexible, isMadeToOrder, type: 'item' });
                $(this).addClass('in-cart');
                $cartEmpty.hide();

                let idx = invItemIndex++;
                let html = `
                    <div class="cart-row cart-row--inventory rounded-3 px-3 py-2"
                         id="cart-${cartKey}"
                         data-unit-price="${unitPrice}"
                         data-flexible-price="${isFlexible ? 1 : 0}"
                         data-stock-type="${isMadeToOrder ? 'made_to_order' : 'stocked'}"
                         data-subtotal="${itemSubtotal}"
                         style="background:#f0fdf4;border:1.5px solid #bbf7d0">
                        <input type="hidden" name="items[${idx}][inventory_item_id]" value="${invId}">
                        <input type="hidden" name="items[${idx}][quantity]" value="${qty}" class="inv-qty-hidden">
                        <input type="hidden" name="items[${idx}][unit_price]" value="${unitPrice.toFixed(2)}" class="inv-unit-price-hidden">
                        <input type="hidden" name="items[${idx}][paid_amount]" value="${itemSubtotal.toFixed(2)}" class="inv-paid-hidden">
                        <div class="cart-row-main" style="line-height:1.35">
                            <span class="cart-line-title">${escapeHtml(name)}</span>
                            ${unit ? '<span class="cart-line-subtitle">' + escapeHtml(unit) + '</span>' : ''}
                        </div>
                        <div class="cart-row-controls">
                            <div class="cart-control-group cart-control-group--unit">
                                <span class="cart-control-label">${escapeHtml(T.unit)}</span>
                                ${
                                    isFlexible
                                        ? `<div class="input-group input-group-sm">
                                               <input type="number" class="cart-inv-unit-price form-control form-control-sm"
                                                   value="${unitPrice.toFixed(2)}" min="0" step="0.01"
                                                   aria-label="${escapeHtml(T.unit_price_for.replace(':name', name))}"
                                                   style="border-color:#fde68a">
                                           </div>`
                                        : `<span class="mono fw-semibold" style="font-size:12px;color:#065f46">${money(unitPrice)}</span>`
                                }
                            </div>
                            <div class="cart-control-group cart-control-group--qty">
                                <div class="cart-qty-stepper">
                                    <button type="button" class="cart-qty-stepper-btn cart-qty-decrease" aria-label="${escapeHtml(T.decrease_qty)}" ${qty <= 1 ? 'disabled' : ''}>−</button>
                                    <input type="number" inputmode="numeric" step="1" class="cart-inv-qty form-control form-control-sm cart-qty-stepper-input"
                                        aria-label="${escapeHtml(T.qty_for.replace(':name', name))}"
                                        value="${qty}" min="1"
                                        ${isMadeToOrder ? '' : `max="${stock}"`}
                                        data-max-stock="${isMadeToOrder ? '' : stock}"
                                        data-unlimited-stock="${isMadeToOrder ? 1 : 0}">
                                    <button type="button" class="cart-qty-stepper-btn cart-qty-increase" aria-label="${escapeHtml(T.increase_qty)}" ${!isMadeToOrder && qty >= stock ? 'disabled' : ''}>+</button>
                                </div>
                            </div>
                            <div class="cart-control-group cart-control-group--paid">
                                <span class="cart-control-label">${escapeHtml(T.paid)}</span>
                                <div class="input-group input-group-sm">
                                    <input type="number" class="cart-inv-paid form-control form-control-sm"
                                        value="${itemSubtotal.toFixed(2)}" min="0" step="0.01"
                                        max="${itemSubtotal}"
                                        aria-label="${escapeHtml(T.paid_for.replace(':name', name))}"
                                        style="border-color:#bbf7d0">
                                </div>
                            </div>
                            <span class="fw-bold fcp-num inv-subtotal-display cart-line-total" data-amount="${itemSubtotal.toFixed(2)}">${money(itemSubtotal)}</span>
                        </div>
                        <button type="button"
                                class="remove-btn cart-row-remove btn btn-light btn-sm border rounded-2 px-2 py-1"
                                data-id="${cartKey}" data-inv-id="${invId}" data-amount="${itemSubtotal}" data-type="item"
                                style="font-size:13px;line-height:1" aria-label="${escapeHtml(T.remove + ' ' + name)}" title="${escapeHtml(T.remove)}"><i class="fas fa-times" aria-hidden="true"></i></button>
                    </div>`;
                $cartItemsEl.append(html);
                updateUI();
            });

            /* ── Remove from cart ── */
            $cartItemsEl.on('click', '.remove-btn', function() {
                if (paymentRequestId) return;
                let id = $(this).data('id');
                let amount = parseFloat($(this).data('amount'));
                let type = $(this).data('type') || 'fee';
                if (type === 'item') {
                    let invId = $(this).data('inv-id');
                    cartInvIds.delete(invId);
                    $(`.inv-item-card[data-inv-id="${invId}"]`).removeClass('in-cart');
                } else if (type === 'due') {
                    let dueId = $(this).data('due-id');
                    cartDueIds.delete(dueId);
                    $(`.inv-due-card[data-due-id="${dueId}"]`).removeClass('in-cart');
                } else {
                    cartIds.delete(id);
                    const $feeCard = $(`.fee-card[data-id="${id}"]`).removeClass('in-cart');
                    const $feeBadge = $feeCard.find('.fee-card-badge');
                    $feeBadge.text($feeBadge.data('add-label') || $feeBadge.text());
                }
                $('#cart-' + id).remove();
                if (cartIds.size === 0 && cartInvIds.size === 0 && cartDueIds.size === 0) $cartEmpty.show();
                updateUI();
            });

            /* ── Inventory item quantity change in cart ── */
            function syncInventoryRowQuantity($row, newQty) {
                let $qtyInput = $row.find('.cart-inv-qty');
                let unlimited = parseInt($qtyInput.data('unlimited-stock')) === 1;
                let maxStock = unlimited ? Number.MAX_SAFE_INTEGER : (parseInt($qtyInput.data('max-stock')) || parseInt($qtyInput.attr('max')) || 1);
                newQty = Math.max(1, Math.min(maxStock, parseInt(newQty) || 1));

                let unitPrice = parseFloat($row.find('input[name^="items"][name$="[unit_price]"]').val()) || parseFloat($row.data('unit-price'));
                let oldSubtotal = parseFloat($row.data('subtotal'));
                let oldPaid = parseFloat($row.find('input[name^="items"][name$="[paid_amount]"]').val()) || 0;
                let newSubtotal = unitPrice * newQty;

                $qtyInput.val(newQty);
                $row.find('.cart-qty-decrease').prop('disabled', newQty <= 1);
                $row.find('.cart-qty-increase').prop('disabled', !unlimited && newQty >= maxStock);
                $row.data('subtotal', newSubtotal);
                setAmount($row.find('.inv-subtotal-display'), newSubtotal);
                $row.find('input[name^="items"][name$="[quantity]"]').val(newQty);
                $row.find('input[name^="items"][name$="[unit_price]"]').val(unitPrice.toFixed(2));
                $row.find('input[name^="items"][name$="[paid_amount]"]').attr('max', newSubtotal);

                let currentPaid = newSubtotal;
                if (oldSubtotal > 0) {
                    currentPaid = roundTo2((oldPaid / oldSubtotal) * newSubtotal);
                }
                currentPaid = Math.max(0, Math.min(currentPaid, newSubtotal));

                $row.find('.cart-inv-paid').val(currentPaid.toFixed(2));
                $row.find('input[name^="items"][name$="[paid_amount]"]').val(currentPaid.toFixed(2));
                updateUI();
            }

            function syncInventoryRowUnitPrice($row, newUnitPrice) {
                let $unitPriceInput = $row.find('.cart-inv-unit-price');
                let unlimited = parseInt($row.find('.cart-inv-qty').data('unlimited-stock')) === 1;
                let maxStock = unlimited ? Number.MAX_SAFE_INTEGER : (parseInt($row.find('.cart-inv-qty').data('max-stock')) || 1);
                newUnitPrice = Math.max(0, parseFloat(newUnitPrice) || 0);

                let oldSubtotal = parseFloat($row.data('subtotal'));
                let oldPaid = parseFloat($row.find('input[name^="items"][name$="[paid_amount]"]').val()) || 0;
                let qty = parseInt($row.find('.cart-inv-qty').val()) || 1;
                qty = Math.max(1, Math.min(maxStock, qty));
                let newSubtotal = newUnitPrice * qty;

                $unitPriceInput.val(newUnitPrice.toFixed(2));
                $row.data('unit-price', newUnitPrice);
                $row.data('subtotal', newSubtotal);
                setAmount($row.find('.inv-subtotal-display'), newSubtotal);
                $row.find('input[name^="items"][name$="[unit_price]"]').val(newUnitPrice.toFixed(2));
                $row.find('input[name^="items"][name$="[paid_amount]"]').attr('max', newSubtotal);

                let currentPaid = newSubtotal;
                if (oldSubtotal > 0) {
                    currentPaid = roundTo2((oldPaid / oldSubtotal) * newSubtotal);
                }
                currentPaid = Math.max(0, Math.min(currentPaid, newSubtotal));

                $row.find('.cart-inv-paid').val(currentPaid.toFixed(2));
                $row.find('input[name^="items"][name$="[paid_amount]"]').val(currentPaid.toFixed(2));
                updateUI();
            }

            $cartItemsEl.on('click', '.cart-qty-decrease', function() {
                let $row = $(this).closest('.cart-row');
                let currentQty = parseInt($row.find('.cart-inv-qty').val()) || 1;
                syncInventoryRowQuantity($row, currentQty - 1);
            });

            $cartItemsEl.on('click', '.cart-qty-increase', function() {
                let $row = $(this).closest('.cart-row');
                let currentQty = parseInt($row.find('.cart-inv-qty').val()) || 1;
                syncInventoryRowQuantity($row, currentQty + 1);
            });

            $cartItemsEl.on('input', '.cart-inv-qty', function() {
                let $row = $(this).closest('.cart-row');
                syncInventoryRowQuantity($row, $(this).val());
            });

            $cartItemsEl.on('input', '.cart-inv-unit-price', function() {
                let $row = $(this).closest('.cart-row');
                syncInventoryRowUnitPrice($row, $(this).val());
            });

            $cartItemsEl.on('input', '.fee-paid-input', function() {
                let $row = $(this).closest('.cart-row');
                const payable = $row.data('payable');
                let maxDue = payable !== undefined ? payable : getAmount($row.find('.gross-line-amount'));
                let paid = Math.max(0, parseFloat($(this).val()) || 0);
                if (paid > maxDue) {
                    paid = maxDue;
                    $(this).val(paid.toFixed(2));
                }
                // A line paid in full keeps following the discount; a part-payment stays as typed.
                $row.data('paidFull', paid >= maxDue);
                $row.find('input.fee-paid-hidden').val(paid.toFixed(2));
                updateUI();
            });

            $cartItemsEl.on('input', '.cart-inv-paid', function() {
                let $row = $(this).closest('.cart-row');
                let maxDue = getAmount($row.find('.inv-subtotal-display'));
                let paid = Math.max(0, parseFloat($(this).val()) || 0);
                if (paid > maxDue) {
                    paid = maxDue;
                    $(this).val(paid.toFixed(2));
                }
                $row.find('input[name^="items"][name$="[paid_amount]"]').val(paid.toFixed(2));
                updateUI();
            });

            $cartItemsEl.on('input', '.due-paid-input', function() {
                let $row = $(this).closest('.cart-row');
                let maxDue = getAmount($row.find('.due-line-amount'));
                let paid = Math.max(0, parseFloat($(this).val()) || 0);
                if (paid > maxDue) {
                    paid = maxDue;
                    $(this).val(paid.toFixed(2));
                }
                $row.find('input[name^="inventory_dues"][name$="[paid_amount]"]').val(paid.toFixed(2));
                updateUI();
            });

            /* ── Compute discount ── */
            // The cart discount applies to fees only (FeeCollectionController::pay spreads it over the
            // fee lines), so its base is the fee total, not the whole cart.
            function computeDiscount(feeTotal) {
                let raw = Math.max(0, parseFloat($discountInput.val()) || 0);
                if (discountType === 'flat') return roundTo2(Math.min(raw, feeTotal));
                if (discountType === 'percent') return roundTo2((feeTotal * Math.min(raw, 100)) / 100);
                return 0;
            }

            function roundTo2(value) {
                return Math.round((parseFloat(value) || 0) * 100) / 100;
            }

            /* ── Update all UI ── */
            function updateUI() {
                let grossTotal = 0;
                let paidTotal = 0;
                let feeTotal = 0;
                const feeRows = [];
                // Display only: what is still owed once this payment is recorded.
                let clearedDue = 0;
                let newInventoryOwed = 0;

                $cartItemsEl.find('.cart-row').each(function() {
                    const $row = $(this);
                    if ($row.find('input.fee-paid-hidden').length) {
                        const gross = getAmount($row.find('.gross-line-amount'));
                        grossTotal += gross;
                        feeTotal += gross;
                        feeRows.push({ $row, gross });
                    }

                    if ($row.find('input[name^="items"][name$="[inventory_item_id]"]').length) {
                        const gross = parseFloat($row.data('subtotal')) || 0;
                        const paid = parseFloat($row.find('input[name^="items"][name$="[paid_amount]"]').val()) || 0;
                        grossTotal += gross;
                        paidTotal += paid;
                        newInventoryOwed += Math.max(gross - paid, 0);
                    }

                    if ($row.find('input[name^="inventory_dues["]').length) {
                        const gross = parseFloat($row.data('subtotal')) || 0;
                        const paid = parseFloat($row.find('input[name^="inventory_dues["][name$="[paid_amount]"]').val()) || 0;
                        grossTotal += gross;
                        paidTotal += paid;
                        clearedDue += Math.min(paid, gross);
                    }
                });

                grossSubtotal = grossTotal;
                const discountAmt = computeDiscount(feeTotal);

                // Same split as the server: each fee takes a share of the discount in proportion to
                // its amount, and can't be paid beyond what is left after that share.
                feeRows.forEach(function({ $row, gross }) {
                    const share = feeTotal > 0 ? roundTo2(discountAmt * (gross / feeTotal)) : 0;
                    const payable = roundTo2(Math.max(0, gross - share));
                    const $hidden = $row.find('input.fee-paid-hidden');
                    const $input = $row.find('.fee-paid-input');
                    let paid = parseFloat($hidden.val()) || 0;
                    if ($row.data('paidFull') !== false || paid > payable) paid = payable;
                    $row.data('payable', payable);
                    $hidden.val(paid.toFixed(2));
                    if ((parseFloat($input.val()) || 0) !== paid) $input.val(paid.toFixed(2));
                    paidTotal += paid;
                    // The discount share settles that part of the fee, the payment settles the rest.
                    clearedDue += (gross - payable) + paid;
                });
                const totalDueNow = parseFloat($('#feeForm').attr('data-total-due')) || 0;
                $('#remainingDue').text('৳ ' + money(Math.max(totalDueNow - clearedDue + newInventoryOwed, 0)));
                $subtotalEl.text(money(grossTotal));
                setAmount($totalEl, paidTotal);
                $discountLine.text(`− ৳ ${money(discountAmt)}`);
                $('#discountSection').toggleClass('has-discount', discountAmt > 0);
                $('#discountAmountHidden').val(discountAmt.toFixed(2));
                let totalCount = cartIds.size + cartInvIds.size;
                totalCount += cartDueIds.size;
                $badgeEl.text(totalCount === 0 ? T.nothing_added : itemCountText(totalCount));
                $collectBtns.prop('disabled', totalCount === 0);
                $collectBtns.not('.is-busy').html(collectLabel(paidTotal, totalCount));
                syncRowChecks();
                $('#paymentAmount').val(paidTotal.toFixed(2));

                const cartCountText = totalCount === 0
                    ? T.no_items
                    : (totalCount === 1 ? T.items_added_one : T.items_added_many).replace(':count', totalCount);
                const cartTotalText = `৳ ${money(paidTotal)}`;
                const summaryText = totalCount === 0
                    ? T.tap_category
                    : T.ready_to_collect.replace(':items', itemCountText(totalCount)).replace(':total', cartTotalText);

                syncMobileCartState(cartCountText, cartTotalText, summaryText, totalCount);

                if (isMobileViewport() && totalCount === 0) {
                    toggleMobileCart(false);
                }
            }



            /* ── AJAX Collect ── */
            $('.collect-btn').on('click', function() {

                if (cartIds.size === 0 && cartInvIds.size === 0 && cartDueIds.size === 0) return;

                const $btn = $(this);
                $btn.addClass('is-busy').prop('disabled', true).html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>{{ __('Collecting…') }}');

                let feesPayload = [];
                let itemsPayload = [];
                let inventoryDuesPayload = [];
                $('#cartItems input[name^="fees["], #cartItems input[name^="items["]').each(function() {
                    let name = $(this).attr('name');
                    let match = name.match(/(fees|items)\[(\d+)\]\[(.+)\]/);
                    if (!match) return;
                    let collection = match[1], idx = match[2], field = match[3];
                    if (collection === 'fees') {
                        if (!feesPayload[idx]) feesPayload[idx] = {};
                        feesPayload[idx][field] = $(this).val();
                    } else {
                        if (!itemsPayload[idx]) itemsPayload[idx] = {};
                        itemsPayload[idx][field] = $(this).val();
                    }
                });
                $('#cartItems input[name^="inventory_dues["]').each(function() {
                    let name = $(this).attr('name');
                    let match = name.match(/inventory_dues\[(\d+)\]\[(.+)\]/);
                    if (!match) return;
                    let idx = match[1], field = match[2];
                    if (!inventoryDuesPayload[idx]) inventoryDuesPayload[idx] = {};
                    inventoryDuesPayload[idx][field] = $(this).val();
                });
                feesPayload = feesPayload.filter(Boolean);
                itemsPayload = itemsPayload.filter(Boolean);
                inventoryDuesPayload = inventoryDuesPayload.filter(Boolean);

                // Build payload
                const payload = {
                    _token: $('input[name="_token"]').first().val(),
                    fees: feesPayload,
                    items: itemsPayload,
                    inventory_dues: inventoryDuesPayload,
                    payment_request_id: paymentRequestId,
                    student_id: @json($student?->id),
                    payment_amount: $('#paymentAmount').val() ?? $totalEl.attr('data-amount'),
                    // The shared datepicker keeps the submitted ISO date in the hidden field.
                    payment_date: $('#feeForm input[name="payment_date"]').first().val(),
                    payment_method: $('#paymentMethod').val() || 'Cash',
                    discount: $('#discountInput').val() || 0,
                    discount_type: $('#discountTypeHidden').val(),
                    discount_amount: $('#discountAmountHidden').val(),
                    description: $('#descriptionInput').val() || '',
                };

                $.ajax({
                    url: '{{ route('fees.pay') }}',
                    method: 'POST',
                    data: payload,
                    dataType: 'json',

                    success: function(res) {

                        // ── Confirm, then the page reloads below ──
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: T.payment_collected,
                                text: res.receipt_no ? T.receipt + ' ' + res.receipt_no : '',
                                timer: 1200,
                                showConfirmButton: false,
                            });
                        }

                        // ── Reset cart ──
                        cartIds.clear();
                        cartInvIds.clear();
                        invItemIndex = 0;
                        grossSubtotal = 0;
                        cartData = [];
                        $('#cartItems').empty();
                        $('#cartEmpty').show();
                        $('#discountInput').val(0);
                        $('#descriptionInput').val('');
                        $btn.removeClass('is-busy').prop('disabled', true).html(COLLECT_LABEL);
                        updateUI();
                        toggleMobileCart(false);

                        // ── Open receipt in new tab & auto-print ──
                        const receiptUrl = '{{ url('payments') }}/' + res.payment_id +
                            '/receipt';
                        const win = window.open(receiptUrl, '_blank');

                        // Fire print once the new tab has loaded
                        if (win) {
                            win.addEventListener('load', function() {
                                setTimeout(function() {
                                    win.focus();
                                    win.print();
                                }, 600); // small delay for fonts/styles to settle
                            });
                        }

                        // Refresh the collection page so the updated payment history
                        // and fee status are visible immediately after payment.
                        setTimeout(function() {
                            window.location.reload();
                        }, 1200);
                    },

                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message ?? T.something_wrong;

                        // The cart is kept so the cashier can correct it and retry.
                        $btn.removeClass('is-busy').prop('disabled', false);
                        updateUI();

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: T.payment_failed,
                                text: msg,
                                confirmButtonText: T.back_to_cart,
                                confirmButtonColor: brandColor,
                            });
                        } else {
                            window.alert(T.payment_failed + '\n' + msg);
                        }
                    }
                });
            });

            // Save stays disabled until a switch differs from how the page loaded.
            const $feeToggles = $('#feeActivationForm .js-fee-active-toggle');
            $feeToggles.each(function() { $(this).data('initial', this.checked); });

            function syncFeeToggleLabel(toggle) {
                $(toggle).closest('td, .custom-control').find('.assigned-fee-active-text')
                    .text(toggle.checked ? T.active : T.inactive)
                    .toggleClass('is-inactive', !toggle.checked);
            }

            function syncFeeActivationSave() {
                const changed = $feeToggles.filter(function() { return this.checked !== $(this).data('initial'); }).length;
                $('.assigned-fees-save').prop('disabled', changed === 0);
                $('.assigned-fees-save-count').text(changed ? ` (${changed})` : '');

                const $bar = $('#feeActivationUnsavedBar');
                $bar.prop('hidden', changed === 0);
                const dirtyText = changed ? (changed === 1 ? T.unsaved_one : T.unsaved_many).replace(':count', changed) : T.no_unsaved;
                $bar.find('.fcp-unsaved-bar__text').text(dirtyText);
                $('.assigned-fees-dirty-text').text(dirtyText);
                $('.js-discard-fees').prop('hidden', changed === 0);
            }

            $(document).on('click', '.js-discard-fees', function() {
                $feeToggles.each(function() {
                    this.checked = !!$(this).data('initial');
                    syncFeeToggleLabel(this);
                });
                syncFeeActivationSave();
            });

            $feeToggles.on('change', function() {
                syncFeeToggleLabel(this);
                syncFeeActivationSave();
            });

            $(document).on('click', '.js-set-all-fees', function() {
                const shouldActivate = String($(this).data('state')) === '1';
                $feeToggles.not(':disabled').prop('checked', shouldActivate).each(function() { syncFeeToggleLabel(this); });
                syncFeeActivationSave();
            });

            $(document).on('click', '.js-edit-assigned-fee', function() {
                const $button = $(this);
                $('#editAssignedFeeForm').attr('action', $button.data('action'));
                $('#editAssignedFeeModalLabel').text(T.edit_amount_for.replace(':name', $button.data('fee-name')));
                $('#editAssignedFeeAmount').val($button.data('amount')).trigger('focus');
            });

            $(document).on('submit', '.js-payment-delete-form', function(event) {
                event.preventDefault();

                const form = this;
                const receiptNo = $(form).data('receipt-no') || T.this_payment;

                if (typeof Swal === 'undefined') {
                    form.submit();
                    return;
                }

                Swal.fire({
                    icon: 'warning',
                    title: T.delete_title.replace(':receipt', receiptNo),
                    text: T.delete_text,
                    showCancelButton: true,
                    focusCancel: true,
                    reverseButtons: true,
                    confirmButtonText: T.delete_confirm,
                    cancelButtonText: T.delete_cancel,
                    buttonsStyling: false,
                    customClass: {
                        confirmButton: 'ds-btn ds-btn--danger',
                        cancelButton: 'ds-btn ds-btn--secondary',
                        actions: 'gap-2',
                    },
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });

            // Tab switching without Bootstrap
            const tabStorageKey = 'fcp-tab-' + @json($student?->id);
            $('#mainTabs a').on('click', function(e) {
                e.preventDefault();
                $('#mainTabs a').removeClass('active');
                $('div.tab-pane').removeClass('active show');
                $(this).addClass('active');
                const href = $(this).attr('href');
                $(href).addClass('active show');

                // Keep the tab across reloads (e.g. after saving or collecting).
                try {
                    history.replaceState(null, '', href);
                    sessionStorage.setItem(tabStorageKey, href);
                } catch (err) { /* storage unavailable: tab simply isn't remembered */ }
            });

            $('#assignedFeeCategoryTabs').on('click', '.nav-link', function(e) {
                e.preventDefault();

                const target = $(this).data('category-target');
                if (!target) {
                    return;
                }

                const $tabWrap = $(this).closest('#tabAssignedFees');
                const $tabs = $tabWrap.find('#assignedFeeCategoryTabs .nav-link');
                const $panes = $tabWrap.find('.assigned-fees-pane');

                $tabs.removeClass('active').attr('aria-selected', 'false');
                $(this).addClass('active').attr('aria-selected', 'true');

                $panes.removeClass('active');
                $tabWrap.find(target).addClass('active');
            });

            if ($studentSearchForm.length) {
                $studentSearchForm.on('submit', function(e) {
                    e.preventDefault();
                    loadStudentSearchResults();
                });
            }

            $studentSearchResults.on('click', '.student-search-row', function () {
                selectSearchStudent($(this).data('url'));
            });

            $studentSearchResults.on('keydown', '.student-search-row', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    selectSearchStudent($(this).data('url'));
                }
            });

            if ($studentSearchClass.length) {
                $studentSearchClass.on('change', function () {
                    loadStudentSearchSections(this.value);
                });
            }

            $('#studentSearchModal').on('shown.bs.modal', function() {
                if ($studentSearchForm.length) {
                    $studentSearchForm[0].reset();
                }
                resetStudentSearchSection();
                $studentSearchResults.html(`
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-search fa-2x mb-2"></i>
                        <p class="mb-0">${escapeHtml(T.use_filters)}</p>
                    </div>
                `);
                $(this).find('input[name="student_id"]').trigger('focus');
            });

            // Lock the page behind the individual-fee dialog, including mobile touch scrolling.
            $('#addIndividualFeeModal').on('show.bs.modal', function() {
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
                $('body').data('individual-fee-scroll-top', scrollTop)
                    .css('top', -scrollTop + 'px')
                    .addClass('individual-fee-modal-open');
                $('html').addClass('individual-fee-modal-open');
            }).on('hidden.bs.modal', function() {
                const scrollTop = $('body').data('individual-fee-scroll-top') || 0;
                $('body').removeClass('individual-fee-modal-open').css('top', '');
                $('html').removeClass('individual-fee-modal-open');
                window.scrollTo(0, scrollTop);
            });

            // Activate tab based on URL hash (e.g., /fees/collect_payment/1#tabHistory)
            $(function() {
                let h = window.location.hash;
                if (!h) {
                    try { h = sessionStorage.getItem(tabStorageKey) || ''; } catch (err) { h = ''; }
                }
                if (!h) return;
                setTimeout(function() {
                    const $link = $('#mainTabs a[href="' + h + '"]');
                    if ($link.length) $link.trigger('click');
                }, 100);
            });

            if (paymentRequestId && lockedPaymentRequestItems.length) {
                loadingPaymentRequest = true;
                lockedPaymentRequestItems.forEach(function (item) {
                    if (item.item_type === 'fee') {
                        const $card = $('.fee-card[data-id="' + item.fee_id + '"]');
                        if ($card.length) {
                            $card.trigger('click');
                            const $row = $('#cart-' + item.fee_id);
                            $row.data('paidFull', false);
                            $row.find('.fee-paid-input').val(Number(item.requested_amount).toFixed(2)).prop('disabled', true);
                            $row.find('.fee-paid-hidden').val(Number(item.requested_amount).toFixed(2));
                        }
                    }

                    if (item.item_type === 'inventory') {
                        const $card = $('.inv-item-card[data-inv-id="' + item.inventory_item_id + '"]');
                        if ($card.length) {
                            $card.trigger('click');
                            const $row = $('#cart-inv_' + item.inventory_item_id);
                            $row.find('.cart-inv-qty').val(item.quantity).prop('disabled', true);
                            $row.find('.inv-qty-hidden').val(item.quantity);
                            $row.find('.cart-inv-unit-price').val(Number(item.unit_price).toFixed(2)).prop('disabled', true);
                            $row.find('.inv-unit-price-hidden').val(Number(item.unit_price).toFixed(2));
                            $row.find('.cart-inv-paid').val(Number(item.requested_amount).toFixed(2)).prop('disabled', true);
                            $row.find('.inv-paid-hidden').val(Number(item.requested_amount).toFixed(2));
                            $row.data('subtotal', Number(item.requested_amount));
                            setAmount($row.find('.inv-subtotal-display'), Number(item.requested_amount));
                        }
                    }
                });
                loadingPaymentRequest = false;
                $('#cartItems .remove-btn, #discountInput, #btnFlat, #btnPercent').prop('disabled', true);
                $('#discountAmountHidden').val('0');
                $('.fee-collect-page').addClass('payment-request-locked');
            }

            // On desktop, open the first category so the middle panel isn't empty on arrival.
            if (!isMobileViewport() && !$('.cat-item.active, .inv-cat-item.active').length) {
                const $firstCategory = $catItems.first().length ? $catItems.first() : $('.inv-cat-item').first();
                $firstCategory.trigger('click');
            }

            updateUI();
            syncMobileStickyOffsets();
        });
    </script>
@endsection
