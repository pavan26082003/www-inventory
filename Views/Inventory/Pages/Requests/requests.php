<div class="inv-request-page" id="invRequestPage" data-api-base="<?= rtrim(site_url('api/v1/inventory/requests'), '/'); ?>">
    <style>
        .inv-request-page,
        .inv-request-page * {
            box-sizing: border-box;
        }

        .inv-request-page {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: hidden;
            color: var(--inv-text);
            font-family: var(--inv-font);
        }

        .inv-request-page .is-hidden {
            display: none;
        }

        .irq-page-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
        }

        .irq-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            min-height: 24px;
            padding: 3px 8px;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-sm, 6px);
            background: var(--inv-surface);
            color: var(--inv-muted);
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .irq-page-title {
            margin: 0;
            font-size: 20px;
            line-height: 1.18;
            font-weight: 600;
            color: var(--inv-text);
            letter-spacing: -0.015em;
        }

        .irq-page-subtitle {
            margin: 5px 0 0;
            max-width: 760px;
            font-size: 13px;
            line-height: 1.5;
            font-weight: 400;
            color: var(--inv-muted);
        }

        .irq-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
        }

        .irq-btn {
            min-height: 36px;
            border: 1px solid var(--inv-control-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-text-soft);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 8px 11px;
            font-size: 13px;
            line-height: 1;
            font-weight: 500;
            white-space: nowrap;
            cursor: pointer;
            transition: background var(--inv-transition, .18s ease), border-color var(--inv-transition, .18s ease), color var(--inv-transition, .18s ease);
        }

        .irq-btn:hover {
            background: var(--inv-primary-soft);
            border-color: var(--inv-border-strong);
            color: var(--inv-text);
        }

        .irq-btn svg {
            width: 16px;
            height: 16px;
        }

        .irq-btn-primary {
            background: var(--inv-primary);
            border-color: var(--inv-primary);
            color: var(--inv-surface);
        }

        .irq-btn-primary:hover {
            background: var(--inv-primary-hover);
            border-color: var(--inv-primary-hover);
            color: var(--inv-surface);
        }

        .irq-btn-danger {
            color: var(--inv-red);
            background: var(--inv-red-soft);
            border-color: var(--inv-red-soft);
        }

        .irq-kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }

        .irq-kpi {
            min-width: 0;
            background: var(--inv-surface);
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            box-shadow: var(--inv-shadow-sm);
            padding: 14px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .irq-kpi-icon {
            width: 38px;
            height: 38px;
            border-radius: var(--inv-radius-sm);
            display: grid;
            place-items: center;
            flex: 0 0 auto;
        }

        .irq-kpi-icon svg {
            width: 18px;
            height: 18px;
        }

        .irq-kpi span {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: var(--inv-muted);
            margin-bottom: 5px;
        }

        .irq-kpi strong {
            display: block;
            font-size: 22px;
            line-height: 1;
            font-weight: 600;
            color: var(--inv-text);
            letter-spacing: -0.02em;
        }

        .irq-accent-blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .irq-accent-emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .irq-accent-amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .irq-accent-red { background: var(--inv-red-soft); color: var(--inv-red); }
        .irq-accent-orange { background: var(--inv-orange-soft, var(--inv-amber-soft)); color: var(--inv-orange, var(--inv-amber)); }
        .irq-accent-violet { background: var(--inv-violet-soft); color: var(--inv-violet); }

        .irq-tabs {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            display: flex;
            gap: 4px;
            padding: 4px;
            margin-bottom: 12px;
            overflow-x: auto;
            scrollbar-width: none;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface-soft);
        }

        .irq-tabs::-webkit-scrollbar { display: none; }

        .irq-tab {
            border: 0;
            background: transparent;
            color: var(--inv-muted);
            border-radius: var(--inv-radius-sm);
            min-height: 34px;
            padding: 7px 11px;
            font-size: 12.5px;
            font-weight: 500;
            white-space: nowrap;
            cursor: pointer;
        }

        .irq-tab.is-active {
            background: var(--inv-surface);
            color: var(--inv-text);
            box-shadow: var(--inv-shadow-sm);
        }

        .irq-toolbar {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            background: var(--inv-surface);
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            box-shadow: var(--inv-shadow-sm);
            padding: 10px;
            margin-bottom: 12px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) repeat(4, minmax(0, 160px)) auto;
            gap: 8px;
            align-items: center;
        }

        .irq-search,
        .irq-select {
            min-width: 0;
            height: 36px;
            border: 1px solid var(--inv-control-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-text);
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0 10px;
        }

        .irq-search svg {
            width: 16px;
            height: 16px;
            color: var(--inv-muted);
            flex: 0 0 auto;
        }

        .irq-search input,
        .irq-select select {
            width: 100%;
            min-width: 0;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--inv-text);
            font-size: 13px;
            font-weight: 400;
        }

        .irq-select select {
            cursor: pointer;
        }

        .irq-panel {
            min-width: 0;
            background: var(--inv-surface);
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            box-shadow: var(--inv-shadow-sm);
            overflow: hidden;
        }

        .irq-panel-head {
            padding: 13px 14px;
            border-bottom: 1px solid var(--inv-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: var(--inv-surface);
        }

        .irq-panel-title {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
            color: var(--inv-text);
        }

        .irq-panel-note {
            color: var(--inv-muted);
            font-size: 12px;
            font-weight: 400;
        }

        .irq-list {
            display: grid;
            gap: 0;
        }

        .irq-pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            border-top: 1px solid var(--inv-border);
            color: var(--inv-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .irq-pager-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .irq-pager-actions .irq-btn {
            min-height: 34px;
        }

        .irq-card {
            width: 100%;
            max-width: 100%;
            border-bottom: 1px solid var(--inv-border);
            background: var(--inv-surface);
            padding: 14px;
            overflow: hidden;
        }

        .irq-card:last-child {
            border-bottom: 0;
        }

        .irq-card:hover {
            background: var(--inv-surface-soft);
        }

        .irq-card-top {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, .65fr) auto;
            gap: 12px;
            align-items: start;
            min-width: 0;
        }

        .irq-main-title {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
            color: var(--inv-text);
            line-height: 1.25;
            overflow-wrap: anywhere;
        }

        .irq-main-meta {
            margin-top: 7px;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            color: var(--inv-muted);
            font-size: 12px;
            font-weight: 400;
        }

        .irq-code {
            font-weight: 500;
            color: var(--inv-text-soft);
        }

        .irq-status-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px;
            min-width: 0;
        }

        .irq-status-box {
            min-width: 0;
            padding: 7px 8px;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
        }

        .irq-status-box span {
            display: block;
            font-size: 10.5px;
            font-weight: 500;
            color: var(--inv-muted);
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .irq-chip {
            max-width: 100%;
            min-height: 22px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 7px;
            border-radius: var(--inv-radius-xs);
            font-size: 11.5px;
            line-height: 1.1;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: middle;
        }

        .irq-chip svg {
            width: 12px;
            height: 12px;
            flex: 0 0 auto;
        }

        .irq-chip-blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .irq-chip-emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .irq-chip-amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .irq-chip-red { background: var(--inv-red-soft); color: var(--inv-red); }
        .irq-chip-slate { background: var(--inv-slate-soft); color: var(--inv-slate); }
        .irq-chip-orange { background: var(--inv-orange-soft, var(--inv-amber-soft)); color: var(--inv-orange, var(--inv-amber)); }
        .irq-chip-violet { background: var(--inv-violet-soft); color: var(--inv-violet); }

        .irq-mini-facts {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
            min-width: 0;
        }

        .irq-fact {
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            padding: 7px 8px;
            min-width: 0;
        }

        .irq-fact span {
            display: block;
            color: var(--inv-muted);
            font-size: 10.5px;
            font-weight: 500;
            margin-bottom: 4px;
            white-space: nowrap;
        }

        .irq-fact strong {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--inv-text);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .irq-card-actions {
            display: flex;
            justify-content: flex-end;
            gap: 7px;
            flex-wrap: wrap;
        }

        .irq-icon-btn {
            width: 34px;
            height: 34px;
            border: 1px solid var(--inv-control-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-muted);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .irq-icon-btn:hover {
            background: var(--inv-primary-soft);
            color: var(--inv-text);
            border-color: var(--inv-border-strong);
        }

        .irq-icon-btn svg {
            width: 16px;
            height: 16px;
        }

        .irq-items {
            margin-top: 12px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: auto;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface);
        }

        .irq-items-table {
            width: 100%;
            min-width: 740px;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .irq-items-table .col-item {
            width: 36%;
        }

        .irq-items-table th,
        .irq-items-table td {
            padding: 9px 10px;
            text-align: left;
            border-bottom: 1px solid var(--inv-border);
            font-size: 12.5px;
            vertical-align: middle;
        }

        .irq-items-table th {
            background: var(--inv-surface-soft);
            color: var(--inv-muted);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .035em;
        }

        .irq-items-table tr:last-child td {
            border-bottom: 0;
        }

        .irq-items-table td {
            color: var(--inv-text-soft);
            font-weight: 400;
        }

        .irq-qty {
            font-variant-numeric: tabular-nums;
            font-weight: 500;
            color: var(--inv-text);
        }

        .irq-empty {
            display: none;
            text-align: center;
            padding: 42px 16px;
            color: var(--inv-muted);
        }

        .irq-empty.is-visible {
            display: block;
        }

        .irq-empty svg {
            width: 42px;
            height: 42px;
            margin-bottom: 10px;
            opacity: .7;
        }

        .irq-empty strong {
            display: block;
            color: var(--inv-text-soft);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .irq-empty p {
            margin: 0;
            font-size: 13px;
        }

        .irq-prn-banner {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 0 0 12px;
            padding: 11px 12px;
            border: 1px solid var(--inv-amber-soft);
            border-radius: var(--inv-radius-md);
            background: var(--inv-amber-soft);
            color: var(--inv-text);
        }

        .irq-prn-banner svg {
            width: 16px;
            height: 16px;
            flex: 0 0 auto;
            margin-top: 2px;
            color: var(--inv-amber);
        }

        .irq-prn-banner strong {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .irq-prn-banner span {
            display: block;
            font-size: 12px;
            color: var(--inv-muted);
            line-height: 1.45;
        }

        .irq-prn-banner.is-po {
            border-color: var(--inv-emerald-soft);
            background: var(--inv-emerald-soft);
        }

        .irq-prn-banner.is-po svg {
            color: var(--inv-emerald);
        }

        .irq-prn-banner.is-invoice {
            border-color: var(--inv-blue-soft);
            background: var(--inv-blue-soft);
        }

        .irq-prn-banner.is-invoice svg {
            color: var(--inv-blue);
        }

        .irq-banner-note {
            margin: 10px 0 0;
        }

        .irq-section-spaced {
            margin-top: 8px;
        }

        .irq-drawer-section.is-hidden {
            display: none;
        }

        .irq-drawer-overlay,
        .irq-modal-overlay {
            position: fixed;
            inset: 0;
            background: color-mix(in srgb, var(--inv-text) 38%, transparent);
            z-index: 2000;
            opacity: 0;
            pointer-events: none;
            transition: opacity .18s ease;
        }

        .irq-drawer-overlay.is-open,
        .irq-modal-overlay.is-open {
            opacity: 1;
            pointer-events: auto;
        }

        .irq-drawer {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: min(520px, 100%);
            max-width: 100%;
            background: var(--inv-surface);
            border-left: 1px solid var(--inv-border);
            box-shadow: var(--inv-shadow-lg, var(--inv-shadow-md));
            transform: translateX(100%);
            transition: transform .22s ease;
            z-index: 2001;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .irq-drawer.is-open {
            transform: translateX(0);
        }

        .irq-drawer-head,
        .irq-drawer-foot {
            flex: 0 0 auto;
            padding: 14px 16px;
            border-bottom: 1px solid var(--inv-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .irq-drawer-foot {
            border-top: 1px solid var(--inv-border);
            border-bottom: 0;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        .irq-drawer-title {
            min-width: 0;
        }

        .irq-drawer-title h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            color: var(--inv-text);
        }

        .irq-drawer-title p {
            margin: 4px 0 0;
            font-size: 12px;
            color: var(--inv-muted);
        }

        .irq-drawer-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 14px 16px;
        }

        .irq-drawer-section {
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface);
            margin-bottom: 12px;
            overflow: hidden;
        }

        .irq-drawer-section h4 {
            margin: 0;
            padding: 11px 12px;
            border-bottom: 1px solid var(--inv-border);
            background: var(--inv-surface-soft);
            font-size: 13px;
            font-weight: 600;
            color: var(--inv-text);
        }

        .irq-drawer-section .irq-section-body {
            padding: 12px;
        }

        .irq-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .irq-detail-box {
            min-width: 0;
            padding: 8px;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface-soft);
        }

        .irq-detail-box span {
            display: block;
            color: var(--inv-muted);
            font-size: 11px;
            font-weight: 500;
            margin-bottom: 4px;
        }

        .irq-detail-box strong {
            display: block;
            color: var(--inv-text);
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .irq-stepper {
            display: grid;
            gap: 8px;
        }

        .irq-step {
            display: grid;
            grid-template-columns: 24px 1fr auto;
            gap: 8px;
            align-items: center;
        }

        .irq-step-dot {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: var(--inv-slate-soft);
            color: var(--inv-slate);
        }

        .irq-step.is-done .irq-step-dot {
            background: var(--inv-emerald-soft);
            color: var(--inv-emerald);
        }

        .irq-step.is-active .irq-step-dot {
            background: var(--inv-blue-soft);
            color: var(--inv-blue);
        }

        .irq-step span {
            min-width: 0;
            color: var(--inv-text-soft);
            font-size: 12.5px;
            font-weight: 500;
        }

        .irq-timeline {
            display: grid;
            gap: 10px;
        }

        .irq-event {
            display: grid;
            grid-template-columns: 10px 1fr;
            gap: 9px;
            align-items: start;
        }

        .irq-event-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--inv-blue);
            margin-top: 5px;
        }

        .irq-event strong {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--inv-text);
        }

        .irq-event span {
            display: block;
            margin-top: 2px;
            font-size: 11.5px;
            color: var(--inv-muted);
        }

        .irq-modal-overlay {
            z-index: 2100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px;
        }

        .irq-modal {
            width: min(860px, 100%);
            max-height: min(760px, 92vh);
            background: var(--inv-surface);
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            box-shadow: var(--inv-shadow-lg, var(--inv-shadow-md));
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transform: translateY(10px) scale(.985);
            transition: transform .18s ease;
        }

        .irq-modal-overlay.is-open .irq-modal {
            transform: translateY(0) scale(1);
        }

        .irq-modal-head,
        .irq-modal-foot {
            flex: 0 0 auto;
            padding: 13px 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--inv-border);
        }

        .irq-modal-foot {
            border-top: 1px solid var(--inv-border);
            border-bottom: 0;
            justify-content: flex-end;
            background: var(--inv-surface);
        }

        .irq-modal-head h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            color: var(--inv-text);
        }

        .irq-modal-head p {
            margin: 4px 0 0;
            color: var(--inv-muted);
            font-size: 12.5px;
        }

        .irq-modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 14px 15px;
            scrollbar-width: thin;
        }

        .irq-form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .irq-field {
            min-width: 0;
        }

        .irq-field.is-wide {
            grid-column: span 2;
        }

        .irq-field.is-full {
            grid-column: 1 / -1;
        }

        .irq-label {
            display: block;
            color: var(--inv-text-soft);
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 5px;
        }

        .irq-input,
        .irq-textarea,
        .irq-field select {
            width: 100%;
            min-width: 0;
            border: 1px solid var(--inv-control-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-text);
            min-height: 36px;
            padding: 8px 10px;
            outline: 0;
            font-size: 13px;
            font-weight: 400;
        }

        .irq-textarea {
            min-height: 74px;
            resize: vertical;
        }

        .irq-route-note {
            min-height: 40px;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-primary-soft);
            color: var(--inv-text-soft);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 11px;
            font-size: 12px;
            font-weight: 500;
        }

        .irq-route-note strong {
            color: var(--inv-text);
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .irq-route-note span {
            color: var(--inv-muted);
            line-height: 1.35;
        }

        .irq-return-fields {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            padding: 12px;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface-soft);
        }

        .irq-return-fields.is-hidden {
            display: none;
        }

        .irq-form-section-title {
            margin: 14px 0 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .irq-form-section-title h4 {
            margin: 0;
            font-size: 13px;
            font-weight: 600;
            color: var(--inv-text);
        }

        .irq-item-editor {
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-md);
            overflow: hidden;
            background: var(--inv-surface);
        }

        .irq-item-editor-head,
        .irq-item-line {
            display: grid;
            grid-template-columns: minmax(210px, 1.2fr) 96px 112px minmax(150px, .75fr) 40px;
            gap: 8px;
            align-items: center;
            padding: 8px;
        }

        .irq-item-editor-head {
            background: var(--inv-surface-soft);
            color: var(--inv-muted);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .035em;
            border-bottom: 1px solid var(--inv-border);
        }

        .irq-item-line {
            border-bottom: 1px solid var(--inv-border);
        }

        .irq-item-line:last-child {
            border-bottom: 0;
        }

        .irq-line-input,
        .irq-line-select {
            width: 100%;
            min-width: 0;
            height: 34px;
            border: 1px solid var(--inv-control-border);
            border-radius: var(--inv-radius-sm);
            background: var(--inv-surface);
            color: var(--inv-text);
            padding: 6px 8px;
            font-size: 12.5px;
            outline: 0;
        }

        .irq-toast-wrap {
            position: fixed;
            right: 18px;
            bottom: 18px;
            z-index: 2400;
            display: grid;
            gap: 8px;
            pointer-events: none;
        }

        .irq-toast {
            pointer-events: auto;
            max-width: 360px;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 11px;
            border-radius: var(--inv-radius-sm);
            border: 1px solid var(--inv-border);
            background: var(--inv-surface);
            color: var(--inv-text-soft);
            box-shadow: var(--inv-shadow-md);
            font-size: 13px;
            font-weight: 500;
            animation: irqToastIn .18s ease;
        }

        @keyframes irqToastIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 1280px) {
            .irq-toolbar {
                grid-template-columns: minmax(0, 1fr) repeat(2, minmax(0, 1fr)) auto;
            }

            .irq-card-top {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            }

            .irq-card-actions {
                grid-column: 1 / -1;
                justify-content: flex-start;
            }
        }

        @media (max-width: 980px) {
            .irq-page-head {
                flex-direction: column;
            }

            .irq-actions {
                justify-content: flex-start;
                width: 100%;
            }

            .irq-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .irq-toolbar {
                grid-template-columns: 1fr 1fr;
            }

            .irq-search {
                grid-column: 1 / -1;
            }

            .irq-card-top {
                grid-template-columns: 1fr;
            }

            .irq-status-grid,
            .irq-mini-facts {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }



        .irq-btn.is-loading,
        .irq-icon-btn.is-loading {
            opacity: .72;
            pointer-events: none;
        }

        .irq-btn:disabled,
        .irq-icon-btn:disabled {
            opacity: .6;
            cursor: not-allowed;
        }

        .irq-muted-row {
            color: var(--inv-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .irq-mini-loading {
            padding: 18px;
            border: 1px dashed var(--inv-border);
            border-radius: var(--inv-radius-md);
            background: var(--inv-surface-soft);
            color: var(--inv-muted);
            font-size: 13px;
            font-weight: 500;
            text-align: center;
        }

        @media (max-width: 640px) {
            .irq-page-title {
                font-size: 18px;
            }

            .irq-kpi-grid,
            .irq-toolbar,
            .irq-form-grid,
            .irq-detail-grid,
            .irq-status-grid,
            .irq-mini-facts {
                grid-template-columns: 1fr;
            }

            .irq-search,
            .irq-select {
                flex: none;
                max-width: 100%;
            }

            .irq-field.is-wide,
            .irq-field.is-full {
                grid-column: auto;
            }

            .irq-return-fields {
                grid-template-columns: 1fr;
            }

            .irq-route-note {
                align-items: flex-start;
                flex-direction: column;
            }

            .irq-panel-head {
                flex-direction: column;
                align-items: flex-start;
            }

            .irq-item-editor-head {
                display: none;
            }

            .irq-item-line {
                grid-template-columns: 1fr;
                gap: 7px;
                padding: 10px;
            }

            .irq-modal-overlay {
                padding: 10px;
            }

            .irq-modal {
                max-height: 94vh;
            }

            .irq-drawer {
                width: 100%;
            }
        }

        .irq-journey {
            display: grid;
            gap: 8px;
        }

        .irq-journey-step {
            display: grid;
            grid-template-columns: 18px 1fr auto;
            gap: 10px;
            align-items: start;
            padding: 10px 12px;
            border: 1px solid var(--inv-border);
            border-radius: var(--inv-radius-sm, 6px);
            background: var(--inv-surface);
        }

        .irq-journey-step.is-active {
            border-color: var(--inv-primary);
            background: var(--inv-primary-soft);
        }

        .irq-journey-step.is-done {
            border-color: var(--inv-emerald-soft);
        }

        .irq-journey-dot {
            width: 12px;
            height: 12px;
            border-radius: 999px;
            margin-top: 4px;
            background: var(--inv-border-strong);
        }

        .irq-journey-step.is-active .irq-journey-dot {
            background: var(--inv-primary);
        }

        .irq-journey-step.is-done .irq-journey-dot {
            background: var(--inv-emerald);
        }

        .irq-journey-step strong {
            display: block;
            font-size: 12px;
        }

        .irq-journey-step span {
            display: block;
            color: var(--inv-muted);
            font-size: 11px;
            margin-top: 2px;
        }

        .irq-link-btn {
            border: 0;
            background: transparent;
            color: var(--inv-primary);
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
            text-decoration: underline;
        }

        .irq-prn-banner a.irq-inline-link {
            color: inherit;
            text-decoration: underline;
            font-weight: 600;
        }
    </style>

    <div class="irq-page-head">
        <div>
            <span class="irq-eyebrow"><i data-lucide="git-pull-request-arrow"></i> Inventory handoff center</span>
            <h2 class="irq-page-title">Stock Requests</h2>
            <p class="irq-page-subtitle">Review demand from departments and modules, check stock availability, reserve items, issue stock, or send shortages to Procurement.</p>
        </div>
        <div class="irq-actions">
            <button type="button" class="irq-btn" id="irqExportRequests"><i data-lucide="download"></i> Export</button>
            <button type="button" class="irq-btn" id="irqRefreshRequests"><i data-lucide="refresh-cw"></i> Refresh</button>
            <button type="button" class="irq-btn irq-btn-primary" data-irq-open-modal><i data-lucide="plus"></i> Create Request</button>
        </div>
    </div>

    <div class="irq-kpi-grid">
        <div class="irq-kpi"><div class="irq-kpi-icon irq-accent-blue"><i data-lucide="clipboard-list"></i></div><div><span>Open requests</span><strong id="irqKpiOpen">0</strong></div></div>
        <div class="irq-kpi"><div class="irq-kpi-icon irq-accent-amber"><i data-lucide="timer"></i></div><div><span>Awaiting stock check</span><strong id="irqKpiPending">0</strong></div></div>
        <div class="irq-kpi"><div class="irq-kpi-icon irq-accent-red"><i data-lucide="triangle-alert"></i></div><div><span>Shortage requests</span><strong id="irqKpiShortage">0</strong></div></div>
        <div class="irq-kpi"><div class="irq-kpi-icon irq-accent-emerald"><i data-lucide="badge-check"></i></div><div><span>Completed / closed</span><strong id="irqKpiCompleted">0</strong></div></div>
    </div>

    <div class="irq-tabs" role="tablist" aria-label="Request stages">
        <button type="button" class="irq-tab is-active" data-stage="all">All</button>
        <button type="button" class="irq-tab" data-stage="submitted">Submitted</button>
        <button type="button" class="irq-tab" data-stage="under_review">Under Review</button>
        <button type="button" class="irq-tab" data-stage="approved">Approved</button>
        <button type="button" class="irq-tab" data-stage="in_progress">In Progress</button>
        <button type="button" class="irq-tab" data-stage="shortage">Shortage</button>
        <button type="button" class="irq-tab" data-stage="sent_to_procurement">Sent to Procurement</button>
        <button type="button" class="irq-tab" data-stage="completed">Completed</button>
    </div>

    <div class="irq-toolbar" aria-label="Request filters">
        <label class="irq-search"><i data-lucide="search"></i><input type="search" id="irqSearch" placeholder="Search request no, title, source, item..."></label>
        <label class="irq-select"><select id="irqSourceFilter"><option value="all">All sources</option></select></label>
        <label class="irq-select"><select id="irqWarehouseFilter"><option value="all">All warehouses</option></select></label>
        <label class="irq-select"><select id="irqStockFilter"><option value="all">All stock status</option><option value="available">Available</option><option value="partially_available">Partially available</option><option value="shortage">Shortage</option><option value="reserved">Reserved</option></select></label>
        <label class="irq-select"><select id="irqPriorityFilter"><option value="all">All priority</option><option value="urgent">Urgent</option><option value="normal">Normal</option><option value="low">Low</option></select></label>
        <button type="button" class="irq-btn" id="irqClearFilters"><i data-lucide="rotate-ccw"></i> Clear</button>
    </div>

    <section class="irq-panel" aria-label="Stock request list">
        <div class="irq-panel-head">
            <div>
                <h3 class="irq-panel-title">Request queue</h3>
                <span class="irq-panel-note" id="irqResultNote">Loading requests from backend</span>
            </div>
            <span class="irq-chip irq-chip-slate"><i data-lucide="shield-check"></i> Permission gated actions</span>
        </div>

        <div class="irq-list" id="irqList">
            <div class="irq-mini-loading"><i data-lucide="loader-2"></i> Loading request queue...</div>
        </div>

        <div class="irq-pagination" id="irqPagination" hidden>
            <span id="irqPageNote">Showing 0 requests</span>
            <div class="irq-pager-actions">
                <button type="button" class="irq-btn" id="irqPagePrev">Previous</button>
                <button type="button" class="irq-btn" id="irqPageNext">Next</button>
            </div>
        </div>

        <div class="irq-empty" id="irqEmpty"><i data-lucide="inbox"></i><strong>No matching requests</strong><p>Change the filters or clear the search to see the request queue again.</p></div>
    </section>

    <div class="irq-drawer-overlay" id="irqDrawerOverlay"></div>
    <aside class="irq-drawer" id="irqDrawer" aria-hidden="true">
        <div class="irq-drawer-head">
            <div class="irq-drawer-title"><h3 id="irqDrawerTitle">Request details</h3><p id="irqDrawerSubtitle">Stock handoff summary</p></div>
            <button type="button" class="irq-icon-btn" data-close-drawer aria-label="Close details"><i data-lucide="x"></i></button>
        </div>
        <div class="irq-drawer-body">
            <section class="irq-drawer-section">
                <h4>Request snapshot</h4>
                <div class="irq-section-body irq-detail-grid">
                    <div class="irq-detail-box"><span>Request status</span><strong id="irqDetailRequest">Under review</strong></div>
                    <div class="irq-detail-box"><span>Stock status</span><strong id="irqDetailStock">Partially available</strong></div>
                    <div class="irq-detail-box"><span>Fulfillment</span><strong id="irqDetailFulfillment">Procurement required</strong></div>
                    <div class="irq-detail-box is-hidden" id="irqDetailProcurementWrap"><span>Procurement</span><strong id="irqDetailProcurement">—</strong></div>
                    <div class="irq-detail-box"><span>Priority</span><strong id="irqDetailPriority">Urgent</strong></div>
                </div>
            </section>
            <section class="irq-drawer-section is-hidden" id="irqProcurementReturnSection">
                <h4>Procurement return update</h4>
                <div class="irq-section-body" id="irqProcurementReturnBanner"></div>
            </section>
            <section class="irq-drawer-section is-hidden" id="irqProcurementJourneySection">
                <h4>Procurement journey</h4>
                <div class="irq-section-body irq-journey" id="irqProcurementJourney"></div>
                <div class="irq-section-body irq-section-spaced" id="irqProcurementNavLinks"></div>
            </section>
            <section class="irq-drawer-section">
                <h4>Workflow stage</h4>
                <div class="irq-section-body irq-stepper" id="irqDrawerStepper"></div>
            </section>
            <section class="irq-drawer-section">
                <h4>Event timeline</h4>
                <div class="irq-section-body irq-timeline" id="irqDrawerTimeline"></div>
            </section>
        </div>
        <div class="irq-drawer-foot" id="irqDrawerFoot"></div>
    </aside>

    <div class="irq-modal-overlay" id="irqModalOverlay" aria-hidden="true">
        <form class="irq-modal" id="irqCreateForm">
            <div class="irq-modal-head">
                <div><h3 id="irqModalTitle">Create request</h3><p id="irqModalSubtitle">Create a stock, material, or procurement request through the common ERP request center.</p></div>
                <button type="button" class="irq-icon-btn" data-close-modal aria-label="Close request form"><i data-lucide="x"></i></button>
            </div>
            <div class="irq-modal-body">
                <div class="irq-form-grid">
                    <div class="irq-field is-wide"><label class="irq-label">Request title</label><input class="irq-input" name="request_title" value="Production material request" required></div>
                    <div class="irq-field"><label class="irq-label">Request type</label><select name="request_type" id="irqRequestTypeSelect"><option value="stock_request">Stock Request</option><option value="material_request">Material Request</option><option value="purchase_request">Purchase Request</option><option value="purchase_return_request">Purchase Return Request</option></select></div>
                    <div class="irq-field"><label class="irq-label">Priority</label><select name="priority" id="irqPrioritySelect"><option value="normal">Normal</option><option value="urgent">Urgent</option><option value="high">High</option><option value="low">Low</option></select></div>
                    <div class="irq-field"><label class="irq-label">Requested for / Department</label><select name="department_id" id="irqDepartmentSelect"><option value="">Select department</option></select></div>
                    <div class="irq-field"><label class="irq-label">Needed by</label><input class="irq-input" type="date" name="required_date" value="<?= date('Y-m-d', strtotime('+7 days')); ?>"></div>
                    <div class="irq-field"><label class="irq-label">Reason</label><select name="request_reason" id="irqReasonSelect"><option value="production_requirement">Production requirement</option><option value="stock_shortage">Stock shortage</option><option value="reorder_level">Reorder level reached</option><option value="manual_purchase_request">Manual purchase request</option><option value="emergency_requirement">Emergency requirement</option></select></div>
                    <div class="irq-field is-full"><div class="irq-route-note" id="irqRouteNote"><strong>Inventory → Inventory</strong><span>Stock and material requests stay in Inventory for check, reserve, and issue workflow.</span></div></div>
                    <div class="irq-field is-full"><label class="irq-label">Purpose</label><textarea class="irq-textarea" name="request_description">Raw material required for scheduled production batch. Procurement should source the requested items.</textarea></div>
                    <div class="irq-return-fields is-hidden" id="irqReturnFields" data-return-fields>
                        <div class="irq-field"><label class="irq-label">Vendor</label><input class="irq-input" name="vendor_name" placeholder="Vendor name or supplier"></div>
                        <div class="irq-field"><label class="irq-label">Original PO No</label><input class="irq-input" name="original_po_no" placeholder="PO number"></div>
                        <div class="irq-field"><label class="irq-label">GRN No</label><input class="irq-input" name="original_grn_no" placeholder="GRN / receiving ref"></div>
                        <div class="irq-field"><label class="irq-label">Return reason</label><select name="return_reason"><option value="damaged_goods">Damaged goods</option><option value="wrong_item">Wrong item supplied</option><option value="quality_rejected">Quality rejected</option><option value="excess_quantity">Excess quantity</option><option value="warranty_replacement">Warranty replacement</option></select></div>
                        <div class="irq-field"><label class="irq-label">Expected resolution</label><select name="expected_resolution"><option value="replacement">Replacement</option><option value="refund">Refund</option><option value="credit_note">Credit note</option><option value="repair">Repair</option></select></div>
                        <div class="irq-field"><label class="irq-label">Pickup note</label><input class="irq-input" name="pickup_note" placeholder="Pickup / return handling note"></div>
                    </div>
                </div>

                <div class="irq-form-section-title">
                    <h4>Request items</h4>
                    <button type="button" class="irq-btn" id="irqAddItem"><i data-lucide="plus"></i> Add item</button>
                </div>
                <div class="irq-item-editor">
                    <div class="irq-item-editor-head"><span>Item</span><span>Qty</span><span>Est. price</span><span>Warehouse</span><span></span></div>
                    <div id="irqItemLines">
                        <div class="irq-item-line">
                            <select class="irq-line-select irq-line-item" required><option value="">Select item</option></select>
                            <input class="irq-line-input irq-line-qty" type="number" value="1" min="0.001" step="0.001" required>
                            <input class="irq-line-input irq-line-price" type="number" value="0" min="0" step="0.01" placeholder="0.00">
                            <select class="irq-line-select irq-line-warehouse"><option value="">Preferred warehouse</option></select>
                            <button type="button" class="irq-icon-btn" data-remove-line aria-label="Remove item"><i data-lucide="trash-2"></i></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="irq-modal-foot">
                <button type="button" class="irq-btn" data-close-modal>Cancel</button>
                <button type="submit" class="irq-btn irq-btn-primary"><i data-lucide="send"></i> Submit Request</button>
            </div>
        </form>
    </div>

    <div class="irq-toast-wrap" id="irqToastWrap"></div>

    <script>
        (function () {
            var root = document.getElementById('invRequestPage');
            if (!root || root.dataset.bound === '1') return;
            root.dataset.bound = '1';

            var apiBase = root.getAttribute('data-api-base') || (window.location.origin + '/index.php/api/v1/inventory/requests');
            var state = {
                stage: 'all',
                requests: [],
                dropdowns: {},
                activeRequestId: null,
                details: null,
                page: 1,
                perPage: 10,
                pagination: { page: 1, per_page: 10, total: 0, total_pages: 1 }
            };

            var list = root.querySelector('#irqList');
            var search = root.querySelector('#irqSearch');
            var sourceFilter = root.querySelector('#irqSourceFilter');
            var warehouseFilter = root.querySelector('#irqWarehouseFilter');
            var stockFilter = root.querySelector('#irqStockFilter');
            var priorityFilter = root.querySelector('#irqPriorityFilter');
            var resultNote = root.querySelector('#irqResultNote');
            var empty = root.querySelector('#irqEmpty');
            var paginationBar = root.querySelector('#irqPagination');
            var pageNote = root.querySelector('#irqPageNote');
            var pagePrev = root.querySelector('#irqPagePrev');
            var pageNext = root.querySelector('#irqPageNext');
            var drawerOverlay = root.querySelector('#irqDrawerOverlay');
            var drawer = root.querySelector('#irqDrawer');
            var drawerTitle = root.querySelector('#irqDrawerTitle');
            var drawerSubtitle = root.querySelector('#irqDrawerSubtitle');
            var detailRequest = root.querySelector('#irqDetailRequest');
            var detailStock = root.querySelector('#irqDetailStock');
            var detailFulfillment = root.querySelector('#irqDetailFulfillment');
            var detailProcurementWrap = root.querySelector('#irqDetailProcurementWrap');
            var detailProcurement = root.querySelector('#irqDetailProcurement');
            var detailPriority = root.querySelector('#irqDetailPriority');
            var modalOverlay = root.querySelector('#irqModalOverlay');
            var lineWrap = root.querySelector('#irqItemLines');

            function refreshIcons() {
                if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
            }

            function esc(value) {
                return String(value === null || value === undefined ? '' : value)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
            }

            function label(value) {
                value = String(value || '').replace(/_/g, ' ');
                return value ? value.replace(/\b\w/g, function (c) { return c.toUpperCase(); }) : '—';
            }

            function number(value, decimals) {
                var n = Number(value || 0);
                if (!isFinite(n)) n = 0;
                return n.toLocaleString(undefined, { maximumFractionDigits: decimals || 2 });
            }

            function withContext(url) {
                var query = window.location.search ? window.location.search.substring(1) : '';
                if (!query) return url;
                return url + (url.indexOf('?') === -1 ? '?' : '&') + query;
            }

            function apiUrl(path, params) {
                var url = apiBase.replace(/\/$/, '') + path;
                var qs = new URLSearchParams();
                if (params) {
                    Object.keys(params).forEach(function (key) {
                        if (params[key] !== null && params[key] !== undefined && params[key] !== '' && params[key] !== 'all') qs.set(key, params[key]);
                    });
                }
                var context = window.location.search ? window.location.search.substring(1) : '';
                var merged = new URLSearchParams(context);
                qs.forEach(function (value, key) { merged.set(key, value); });
                var finalQuery = merged.toString();
                return url + (finalQuery ? '?' + finalQuery : '');
            }

            function requestJson(path, options) {
                options = options || {};
                var fetchOptions = {
                    method: options.method || 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                };
                if (options.body) {
                    fetchOptions.headers['Content-Type'] = 'application/json';
                    fetchOptions.body = JSON.stringify(options.body);
                }
                return fetch(apiUrl(path, options.params), fetchOptions)
                    .then(function (res) { return res.json().catch(function () { return {}; }).then(function (json) { if (!res.ok || json.success === false) throw new Error(json.message || ('Request failed: ' + res.status)); return json; }); });
            }

            function chipClass(status) {
                status = String(status || '').toLowerCase();
                if (['approved','available','completed','closed','issued'].indexOf(status) !== -1) return 'irq-chip-emerald';
                if (['urgent','shortage','rejected','cancelled','not_available'].indexOf(status) !== -1) return 'irq-chip-red';
                if (['pending','submitted','under_review','partially_available','partial_available','partially_reserved','partially_issued','partially_fulfilled'].indexOf(status) !== -1) return 'irq-chip-amber';
                if (['in_progress','normal','not_started'].indexOf(status) !== -1) return 'irq-chip-blue';
                if (['sent_to_procurement','reserved'].indexOf(status) !== -1) return 'irq-chip-orange';
                return 'irq-chip-slate';
            }

            function priorityClass(priority) {
                priority = String(priority || '').toLowerCase();
                if (priority === 'urgent') return 'irq-chip-red';
                if (priority === 'high') return 'irq-chip-amber';
                if (priority === 'low') return 'irq-chip-slate';
                return 'irq-chip-blue';
            }

            function stockStatus(req) {
                if (req.stock_status) return req.stock_status;
                var items = req.items || [];
                var hasShort = false, hasRes = false, hasIssue = false, hasAvail = false, hasPartial = false;
                items.forEach(function (it) {
                    var st = String(it.item_status || '').toLowerCase();
                    var av = Number(it.available_qty || 0), rs = Number(it.reserved_qty || 0), is = Number(it.issued_qty || 0), sh = Number(it.shortage_qty || 0);
                    if (sh > 0 || st === 'shortage') hasShort = true;
                    if (rs > 0 || st.indexOf('reserved') !== -1) hasRes = true;
                    if (is > 0 || st.indexOf('issued') !== -1) hasIssue = true;
                    if (av > 0 || st === 'available') hasAvail = true;
                    if (st.indexOf('partial') !== -1) hasPartial = true;
                });
                if (hasIssue) return hasShort ? 'partially_issued' : 'issued';
                if (hasRes) return hasShort ? 'partially_reserved' : 'reserved';
                if (hasShort && (hasAvail || hasPartial)) return 'partially_available';
                if (hasShort) return 'shortage';
                if (hasAvail) return 'available';
                return 'not_checked';
            }

            function renderKpis(summary) {
                summary = summary || {};
                var open = (Number(summary.pending_requests || 0) + Number(summary.active_requests || 0) + Number(summary.draft_requests || 0));
                var pending = Number(summary.pending_requests || 0);
                var shortage = Number(summary.shortage_requests || 0);
                var completed = Number(summary.closed_requests || 0);
                var map = { irqKpiOpen: open, irqKpiPending: pending, irqKpiShortage: shortage, irqKpiCompleted: completed };
                Object.keys(map).forEach(function (id) { var el = root.querySelector('#' + id); if (el) el.textContent = number(map[id], 0); });
            }

            function option(value, text, selected) {
                return '<option value="' + esc(value) + '"' + (selected ? ' selected' : '') + '>' + esc(text) + '</option>';
            }

            function populateDropdowns(dropdowns) {
                dropdowns = dropdowns || {};
                state.dropdowns = dropdowns;

                var modules = dropdowns.modules || [];
                if (sourceFilter) sourceFilter.innerHTML = option('all', 'All sources') + modules.map(function (m) { return option(m.module_key, m.module_name || m.module_key); }).join('');
                var warehouses = dropdowns.warehouses || [];
                if (warehouseFilter) warehouseFilter.innerHTML = option('all', 'All warehouses') + warehouses.map(function (w) { return option(w.warehouse_name, w.warehouse_name || w.warehouse_code); }).join('');
                root.querySelectorAll('.irq-line-warehouse').forEach(function (sel) { fillWarehouseSelect(sel); });

                var dept = root.querySelector('#irqDepartmentSelect');
                if (dept) dept.innerHTML = option('', 'Select department') + (dropdowns.departments || []).map(function (d) { return option(d.id, d.department_name || d.department_code); }).join('');

                root.querySelectorAll('.irq-line-item').forEach(function (sel) { fillItemSelect(sel); bindItemChange(sel); });
            }

            function fillItemSelect(sel) {
                if (!sel) return;
                var previous = sel.value;
                var items = state.dropdowns.items || [];
                sel.innerHTML = option('', 'Select item') + items.map(function (it) {
                    var text = (it.item_code || it.sku || ('#' + it.id)) + ' · ' + (it.item_name || 'Item');
                    return option(it.id, text, String(previous) === String(it.id));
                }).join('');
            }

            function fillWarehouseSelect(sel) {
                if (!sel) return;
                var previous = sel.value;
                var warehouses = state.dropdowns.warehouses || [];
                sel.innerHTML = option('', 'Preferred warehouse') + warehouses.map(function (w) {
                    return option(w.id, w.warehouse_name || w.warehouse_code, String(previous) === String(w.id));
                }).join('');
            }

            function requestSearchText(req) {
                var parts = [req.request_no, req.request_title, req.source_module, req.target_module, req.department_name, req.priority, req.request_status, req.fulfillment_status];
                (req.items || []).forEach(function (it) { parts.push(it.item_code, it.item_name, it.item_status); });
                return parts.join(' ').toLowerCase();
            }

            function procurementReturnSummary(req) {
                var parts = [];
                if (req.procurement_prn_no) parts.push('PRN ' + req.procurement_prn_no);
                if (req.procurement_return_vendor_status) parts.push('Vendor ' + label(req.procurement_return_vendor_status));
                if (req.procurement_replacement_required) parts.push('Replacement expected');
                if (req.procurement_return_refund_required) parts.push('Credit/refund expected');
                return parts.length ? parts.join(' · ') : 'Procurement sent vendor response. Review and take warehouse action.';
            }

            function procurementReturnBannerHtml(req) {
                if (!req.procurement_prn_no && !req.procurement_replacement_required && !req.procurement_return_refund_required) {
                    return '';
                }
                if (req.procurement_bridge_status !== 'sent_back_to_inventory' && !req.procurement_inventory_action_required) {
                    return '';
                }
                return '<div class="irq-prn-banner"><i data-lucide="undo-2"></i><div><strong>Procurement returned vendor response</strong><span>' + esc(procurementReturnSummary(req)) + '</span></div></div>';
            }

            function procurementPoSummary(req) {
                var parts = [];
                if (req.procurement_po_no) parts.push('PO ' + req.procurement_po_no);
                if (req.procurement_inbound_delivery_no) parts.push('Inbound ' + req.procurement_inbound_delivery_no);
                else if (req.procurement_inbound_delivery_id) parts.push('Inbound #' + req.procurement_inbound_delivery_id);
                return parts.length ? parts.join(' · ') : 'Vendor accepted purchase order. Receive goods in Inbound Deliveries.';
            }

            function openInventoryPage(page, query) {
                query = query || '';
                var nav = document.querySelector('[data-page="' + page + '"]');
                if (nav) {
                    if (query) {
                        try { sessionStorage.setItem('inventory_page_query', query); } catch (e) {}
                    }
                    nav.click();
                    return;
                }
                var params = new URLSearchParams(window.location.search || '');
                params.set('page', page);
                if (query) {
                    query.replace(/^\?/, '').split('&').forEach(function (part) {
                        var kv = part.split('=');
                        if (kv[0]) params.set(kv[0], kv[1] || '');
                    });
                }
                window.location.href = window.location.pathname + '?' + params.toString();
            }

            function procurementPoBannerHtml(req) {
                if (!req.procurement_po_no) return '';
                if (req.procurement_prn_no) return '';
                var summary = procurementPoSummary(req);
                var inboundLink = req.procurement_inbound_delivery_id
                    ? ' <button type="button" class="irq-link-btn" data-open-page="inbound-deliveries" data-page-query="inbound_id=' + esc(String(req.procurement_inbound_delivery_id)) + '">Open inbound</button>'
                    : '';
                return '<div class="irq-prn-banner is-po"><i data-lucide="package-check"></i><div><strong>PO accepted — receiving expected</strong><span>' + esc(summary) + inboundLink + '</span></div></div>';
            }

            function procurementInvoiceBannerHtml(req) {
                if (!req.procurement_vendor_invoice_no) return '';
                var text = 'Invoice ' + req.procurement_vendor_invoice_no;
                if (req.procurement_vendor_invoice_amount) text += ' · ₹' + Number(req.procurement_vendor_invoice_amount || 0).toLocaleString('en-IN');
                var payLabel = req.procurement_vendor_invoice_payment_label || '';
                if (!payLabel && req.procurement_vendor_invoice_payment_status) {
                    payLabel = label(req.procurement_vendor_invoice_payment_status);
                }
                if (!payLabel) payLabel = 'Sent to Finance for payment';
                var tone = (req.procurement_vendor_invoice_payment_status === 'paid') ? 'is-paid' : ((req.procurement_vendor_invoice_payment_status === 'rejected' || req.procurement_vendor_invoice_payment_status === 'payment_failed') ? 'is-danger' : '');
                return '<div class="irq-prn-banner is-invoice ' + tone + '"><i data-lucide="receipt"></i><div><strong>Vendor invoice — Finance</strong><span>' + esc(text + ' · ' + payLabel) + '</span></div></div>';
            }

            function renderProcurementJourney(req, journey) {
                var section = root.querySelector('#irqProcurementJourneySection');
                var host = root.querySelector('#irqProcurementJourney');
                var navHost = root.querySelector('#irqProcurementNavLinks');
                journey = journey || req.procurement_journey || [];
                var show = journey.length > 0 || req.procurement_po_no || req.procurement_vendor_invoice_no;
                if (section) section.classList.toggle('is-hidden', !show);
                if (!host) return;
                if (!journey.length) {
                    host.innerHTML = '<div class="irq-muted-row">Procurement journey will appear after the request is sent to Procurement.</div>';
                } else {
                    host.innerHTML = journey.map(function (step) {
                        var cls = step.status === 'active' ? 'is-active' : (step.status === 'done' ? 'is-done' : '');
                        return '<div class="irq-journey-step ' + cls + '"><span class="irq-journey-dot"></span><div><strong>' + esc(step.label || step.key) + '</strong><span>' + esc(step.detail || '') + '</span></div><span class="irq-chip ' + (step.status === 'done' ? 'irq-chip-emerald' : (step.status === 'active' ? 'irq-chip-blue' : 'irq-chip-slate')) + '">' + esc(label(step.status || 'pending')) + '</span></div>';
                    }).join('');
                }
                if (navHost) {
                    var nav = req.procurement_navigation || {};
                    var links = [];
                    if (nav.inbound_delivery_id) links.push('<button type="button" class="irq-btn" data-open-page="inbound-deliveries" data-page-query="inbound_id=' + esc(String(nav.inbound_delivery_id)) + '"><i data-lucide="truck"></i> Inbound ' + esc(nav.inbound_delivery_no || nav.inbound_delivery_id) + '</button>');
                    if (nav.po_no) links.push('<span class="irq-chip irq-chip-cyan">PO ' + esc(nav.po_no) + '</span>');
                    if (nav.invoice_no) links.push('<span class="irq-chip irq-chip-violet">Invoice ' + esc(nav.invoice_no) + '</span>');
                    navHost.innerHTML = links.length ? '<div class="irq-card-actions">' + links.join('') + '</div>' : '';
                }
            }

            function renderRequestCard(req) {
                var stock = stockStatus(req);
                var items = req.items || [];
                var itemRows = items.length ? items.slice(0, 4).map(function (it) {
                    var unit = it.unit_name || '';
                    return '<tr>' +
                        '<td>' + esc((it.item_code ? it.item_code + ' · ' : '') + (it.item_name || 'Item')) + '</td>' +
                        '<td class="irq-qty">' + number(it.requested_qty, 3) + ' ' + esc(unit) + '</td>' +
                        '<td class="irq-qty">' + number(it.available_qty, 3) + ' ' + esc(unit) + '</td>' +
                        '<td class="irq-qty">' + number(it.reserved_qty, 3) + ' ' + esc(unit) + '</td>' +
                        '<td class="irq-qty">' + number(it.shortage_qty, 3) + ' ' + esc(unit) + '</td>' +
                        '<td><span class="irq-chip ' + chipClass(it.item_status) + '">' + esc(label(it.item_status || 'pending')) + '</span></td>' +
                    '</tr>';
                }).join('') : '<tr><td colspan="6" class="irq-muted-row">No item lines found for this request.</td></tr>';

                var needed = req.required_date ? req.required_date : 'Not set';
                var stage = req.request_status || 'submitted';
                return '<article class="irq-card" data-request-card data-db-id="' + esc(req.id) + '" data-id="' + esc(req.request_no || req.id) + '" data-stage="' + esc(stage) + '" data-source="' + esc(req.source_module || '') + '" data-warehouse="' + esc((state.dropdowns.warehouses && state.dropdowns.warehouses[0] && state.dropdowns.warehouses[0].warehouse_name) || '') + '" data-stock="' + esc(stock) + '" data-priority="' + esc(req.priority || 'normal') + '" data-search="' + esc(requestSearchText(req)) + '">' +
                    '<div class="irq-card-top">' +
                        '<div>' +
                            '<h3 class="irq-main-title"><span class="irq-code">' + esc(req.request_no || ('REQ-' + req.id)) + '</span> · ' + esc(req.request_title || 'Inventory request') + '</h3>' +
                            '<div class="irq-main-meta"><span>' + esc(label(req.request_type || 'request')) + '</span><span>•</span><span>' + esc(label(req.source_module || 'inventory')) + ' → ' + esc(label(req.target_module || 'inventory')) + '</span><span>•</span><span>Dept: ' + esc(req.department_name || '—') + '</span><span>•</span><span>Needed by ' + esc(needed) + '</span><span class="irq-chip ' + priorityClass(req.priority) + '">' + esc(label(req.priority || 'normal')) + '</span></div>' +
                        '</div>' +
                        '<div class="irq-status-grid">' +
                            '<div class="irq-status-box"><span>Request</span><b class="irq-chip ' + chipClass(req.request_status) + '">' + esc(label(req.request_status || 'submitted')) + '</b></div>' +
                            '<div class="irq-status-box"><span>Stock</span><b class="irq-chip ' + chipClass(stock) + '">' + esc(req.stock_status_label || label(stock)) + '</b></div>' +
                            '<div class="irq-status-box"><span>Fulfillment</span><b class="irq-chip ' + chipClass(req.fulfillment_status) + '">' + esc(label(req.fulfillment_status || 'not_started')) + '</b></div>' +
                            (req.target_module === 'procurement' && req.procurement_bridge_label ? '<div class="irq-status-box"><span>Procurement</span><b class="irq-chip irq-chip-cyan">' + esc(req.procurement_bridge_label) + '</b></div>' : '') +
                        '</div>' +
                        '<div class="irq-mini-facts">' +
                            '<div class="irq-fact"><span>Target</span><strong>' + esc(label(req.target_module || 'inventory')) + '</strong></div>' +
                            '<div class="irq-fact"><span>Items</span><strong>' + esc(req.item_count || items.length || 0) + ' lines</strong></div>' +
                        '</div>' +
                        '<div class="irq-card-actions">' +
                            '<button type="button" class="irq-btn" data-card-action="check" data-request-id="' + esc(req.id) + '"><i data-lucide="scan-line"></i> Check</button>' +
                            '<button type="button" class="irq-icon-btn" data-open-drawer="' + esc(req.id) + '" aria-label="Open request"><i data-lucide="panel-right-open"></i></button>' +
                        '</div>' +
                    '</div>' +
                    procurementReturnBannerHtml(req) +
                    procurementPoBannerHtml(req) +
                    procurementInvoiceBannerHtml(req) +
                    '<div class="irq-items"><table class="irq-items-table"><thead><tr><th class="col-item">Item</th><th>Requested</th><th>Available</th><th>Reserved</th><th>Shortage</th><th>Status</th></tr></thead><tbody>' + itemRows + '</tbody></table></div>' +
                '</article>';
            }

            function applyRequestPayload(payload) {
                if (Array.isArray(payload)) {
                    state.requests = payload;
                    state.pagination = {
                        page: 1,
                        per_page: payload.length || state.perPage,
                        total: payload.length,
                        total_pages: 1
                    };
                    return;
                }

                payload = payload || {};
                state.requests = payload.rows || [];
                state.pagination = payload.pagination || {
                    page: state.page,
                    per_page: state.perPage,
                    total: state.requests.length,
                    total_pages: 1
                };
                state.page = Number(state.pagination.page || 1);
                state.perPage = Number(state.pagination.per_page || state.perPage);
            }

            function currentFiltered() {
                var warehouse = warehouseFilter && warehouseFilter.value !== 'all' ? warehouseFilter.value : '';
                var stock = stockFilter && stockFilter.value !== 'all' ? stockFilter.value : '';
                return state.requests.filter(function (req) {
                    var stockValue = stockStatus(req);
                    if (stock && String(stockValue || '') !== stock) return false;
                    if (warehouse) {
                        var hay = requestSearchText(req);
                        if (hay.indexOf(String(warehouse).toLowerCase()) === -1) return false;
                    }
                    return true;
                });
            }

            function updatePaginationUi(rows) {
                var pagination = state.pagination || {};
                var total = Number(pagination.total || 0);
                var page = Number(pagination.page || state.page || 1);
                var perPage = Number(pagination.per_page || state.perPage || 10);
                var totalPages = Number(pagination.total_pages || 1);
                var start = total > 0 ? ((page - 1) * perPage) + 1 : 0;
                var end = total > 0 ? Math.min(page * perPage, total) : 0;
                var stock = stockFilter && stockFilter.value !== 'all';
                var warehouse = warehouseFilter && warehouseFilter.value !== 'all';

                if (pageNote) {
                    pageNote.textContent = total > 0
                        ? ('Showing ' + start + '-' + end + ' of ' + total + ' requests · Page ' + page + ' of ' + totalPages)
                        : 'No requests on this page';
                }
                if (resultNote) {
                    resultNote.textContent = rows.length
                        ? ('Showing ' + rows.length + ' on this page' + ((stock || warehouse) ? ' (stock/warehouse filter applied)' : ''))
                        : 'No matching requests';
                }
                if (paginationBar) paginationBar.hidden = total <= 0;
                if (pagePrev) pagePrev.disabled = page <= 1;
                if (pageNext) pageNext.disabled = page >= totalPages;
            }

            function renderRequests() {
                var rows = currentFiltered();
                if (list) list.innerHTML = rows.length ? rows.map(renderRequestCard).join('') : '';
                if (empty) empty.classList.toggle('is-visible', !rows.length);
                updatePaginationUi(rows);
                bindDynamicButtons();
                refreshIcons();
            }

            function setLoading(message) {
                if (list) list.innerHTML = '<div class="irq-mini-loading"><i data-lucide="loader-2"></i> ' + esc(message || 'Loading...') + '</div>';
                if (empty) empty.classList.remove('is-visible');
                refreshIcons();
            }

            function loadBootstrap() {
                setLoading('Loading request queue from backend...');
                return requestJson('/bootstrap').then(function (json) {
                    var data = json.data || {};
                    renderKpis(data.summary || {});
                    populateDropdowns(data.dropdowns || {});
                    applyRequestPayload(data.requests || {});
                    renderRequests();
                    showToast(json.message || 'Request Center loaded', 'success');
                    applyInboundPrnPrefill();
                }).catch(function (err) {
                    if (resultNote) resultNote.textContent = 'Backend load failed';
                    setLoading(err.message || 'Unable to load requests.');
                    showToast(err.message || 'Unable to load requests', 'error');
                });
            }

            function loadList() {
                setLoading('Refreshing requests...');
                return requestJson('/list', {
                    params: {
                        search: search ? search.value : '',
                        request_status: state.stage !== 'all' ? state.stage : '',
                        source_module: sourceFilter && sourceFilter.value !== 'all' ? sourceFilter.value : '',
                        priority: priorityFilter && priorityFilter.value !== 'all' ? priorityFilter.value : '',
                        page: state.page,
                        per_page: state.perPage
                    }
                }).then(function (json) {
                    applyRequestPayload(json.data || {});
                    renderRequests();
                }).catch(function (err) {
                    showToast(err.message || 'Unable to refresh requests', 'error');
                    renderRequests();
                });
            }

            function setButtonLoading(btn, loading) {
                if (!btn) return;
                if (loading) {
                    btn.dataset.originalHtml = btn.dataset.originalHtml || btn.innerHTML;
                    btn.classList.add('is-loading');
                    btn.disabled = true;
                    btn.innerHTML = '<i data-lucide="loader-2"></i> Loading';
                } else {
                    btn.classList.remove('is-loading');
                    btn.disabled = false;
                    if (btn.dataset.originalHtml) btn.innerHTML = btn.dataset.originalHtml;
                }
                refreshIcons();
            }

            function openDrawer(id) {
                state.activeRequestId = id;
                var req = state.requests.filter(function (r) { return String(r.id) === String(id); })[0];
                if (req) hydrateDrawer({ request: req, items: req.items || [], events: [], comments: [] });
                if (drawerOverlay) drawerOverlay.classList.add('is-open');
                if (drawer) { drawer.classList.add('is-open'); drawer.setAttribute('aria-hidden', 'false'); }
                refreshIcons();
                requestJson('/show/' + encodeURIComponent(id)).then(function (json) {
                    state.details = json.data || null;
                    hydrateDrawer(state.details || {});
                }).catch(function (err) { showToast(err.message || 'Unable to load request details', 'error'); });
            }

            function isProcurementType(type) {
                return type === 'purchase_request' || type === 'purchase_return_request';
            }

            function isInventoryIssueType(type) {
                return type === 'stock_request' || type === 'material_request' || !isProcurementType(type);
            }

            function renderDrawerStepper(req) {
                var stepper = root.querySelector('#irqDrawerStepper');
                if (!stepper) return;
                var type = req.request_type || 'stock_request';
                var rs = String(req.request_status || 'submitted');
                var stock = String(req.stock_status || 'not_checked');
                var approval = String(req.approval_status || 'pending');
                var steps = [];
                if (isProcurementType(type)) {
                    var sentBack = req.procurement_bridge_status === 'sent_back_to_inventory' || req.procurement_bridge_status === 'po_sent_to_inventory';
                    var hasPo = !!req.procurement_po_no;
                    var hasInbound = !!(req.procurement_inbound_delivery_id || req.procurement_inbound_delivery_no);
                    var hasInvoice = !!req.procurement_vendor_invoice_no;
                    var payStatus = String(req.procurement_vendor_invoice_payment_status || '');
                    steps = [
                        { label: 'Submitted', done: true, active: ['submitted', 'under_review'].indexOf(rs) !== -1 && !sentBack },
                        { label: 'Procurement queue', done: ['sent_to_procurement', 'completed', 'closed'].indexOf(rs) !== -1 || sentBack, active: rs === 'sent_to_procurement' && !sentBack },
                        { label: hasPo ? 'PO accepted' : 'Vendor response', done: sentBack || hasPo, active: sentBack && hasPo && !hasInbound },
                        { label: 'Inbound receiving', done: hasInbound && ['received', 'checking', 'arrived'].indexOf(String(req.procurement_response && req.procurement_response.inbound_status || '')) !== -1 || hasInvoice, active: hasInbound && !hasInvoice },
                        { label: 'Vendor invoice', done: hasInvoice, active: hasInvoice && payStatus === 'pending_finance' },
                        { label: 'Finance payment', done: payStatus === 'paid', active: ['pending_finance', 'approved_awaiting_bank', 'sent_to_bank'].indexOf(payStatus) !== -1 },
                        { label: 'Close', done: ['completed', 'closed'].indexOf(rs) !== -1, active: payStatus === 'paid' && ['completed', 'closed'].indexOf(rs) === -1 }
                    ];
                } else {
                    steps = [
                        { label: 'Submitted', done: true, active: ['submitted', 'under_review'].indexOf(rs) !== -1 },
                        { label: 'Approved', done: approval === 'approved' || ['approved', 'in_progress', 'shortage', 'completed', 'closed'].indexOf(rs) !== -1, active: rs === 'approved' },
                        { label: 'Stock checked', done: stock !== 'not_checked', active: approval === 'approved' && stock === 'not_checked' },
                        { label: 'Reserve / route', done: ['reserved', 'partially_available', 'issued'].indexOf(stock) !== -1 || rs === 'shortage', active: ['available', 'partially_available', 'shortage'].indexOf(stock) !== -1 },
                        { label: 'Issue & close', done: stock === 'issued' || ['completed', 'closed'].indexOf(rs) !== -1, active: stock === 'reserved' }
                    ];
                }
                stepper.innerHTML = steps.map(function (step) {
                    var cls = step.active ? 'is-active' : (step.done ? 'is-done' : '');
                    var chipCls = step.active ? 'irq-chip-blue' : (step.done ? 'irq-chip-emerald' : 'irq-chip-slate');
                    var chip = step.active ? 'Active' : (step.done ? 'Done' : 'Pending');
                    var icon = step.done && !step.active ? 'check' : (step.active ? 'clock' : 'circle');
                    return '<div class="irq-step ' + cls + '"><div class="irq-step-dot"><i data-lucide="' + icon + '"></i></div><span>' + esc(step.label) + '</span><small class="irq-chip ' + chipCls + '">' + chip + '</small></div>';
                }).join('');
            }

            function renderDrawerActions(req) {
                var foot = root.querySelector('#irqDrawerFoot');
                if (!foot) return;
                var rs = String(req.request_status || '');
                var stock = String(req.stock_status || 'not_checked');
                var type = req.request_type || 'stock_request';
                var terminal = ['completed', 'closed', 'cancelled', 'rejected'].indexOf(rs) !== -1;
                var sentBack = req.procurement_bridge_status === 'sent_back_to_inventory' || req.procurement_bridge_status === 'po_sent_to_inventory';
                var buttons = [];
                if (sentBack && req.procurement_inventory_action_required) {
                    buttons.push({ action: 'close', label: 'Acknowledge update', icon: 'check-circle-2', primary: true });
                }
                if (!terminal) {
                    if (['submitted', 'under_review'].indexOf(rs) !== -1) {
                        buttons.push({ action: 'approve', label: 'Approve', icon: 'badge-check', primary: false });
                        buttons.push({ action: 'reject', label: 'Reject', icon: 'x-circle', primary: false });
                    }
                    if (isInventoryIssueType(type) && ['approved', 'in_progress', 'shortage'].indexOf(rs) !== -1) {
                        if (stock === 'not_checked') buttons.push({ action: 'check', label: 'Check stock', icon: 'scan-search', primary: false });
                        if (['available', 'partially_available'].indexOf(stock) !== -1) buttons.push({ action: 'reserve', label: 'Reserve', icon: 'lock', primary: false });
                        if (['reserved', 'partially_available'].indexOf(stock) !== -1) buttons.push({ action: 'issue', label: 'Issue', icon: 'arrow-up-from-line', primary: true });
                        if (stock === 'shortage' || rs === 'shortage') buttons.push({ action: 'send_to_procurement', label: 'Send to Procurement', icon: 'shopping-cart', primary: false });
                    }
                    if (isProcurementType(type) && rs !== 'sent_to_procurement') {
                        buttons.push({ action: 'send_to_procurement', label: 'Send to Procurement', icon: 'shopping-cart', primary: true });
                    }
                    buttons.push({ action: 'close', label: 'Close', icon: 'check-circle-2', primary: false });
                    buttons.push({ action: 'cancel', label: 'Cancel', icon: 'ban', primary: false });
                }
                foot.innerHTML = buttons.map(function (b) {
                    return '<button type="button" class="irq-btn' + (b.primary ? ' irq-btn-primary' : '') + '" data-request-api-action="' + b.action + '"><i data-lucide="' + b.icon + '"></i> ' + esc(b.label) + '</button>';
                }).join('');
                foot.querySelectorAll('[data-request-api-action]').forEach(function (btn) {
                    btn.addEventListener('click', function () { runRequestAction(btn.getAttribute('data-request-api-action'), btn); });
                });
            }

            function hydrateDrawer(details) {
                var req = details.request || {};
                var items = details.items || [];
                var events = details.events || [];
                var stock = stockStatus({ stock_status: req.stock_status, items: items });
                if (drawerTitle) drawerTitle.textContent = req.request_no || 'Request details';
                if (drawerSubtitle) drawerSubtitle.textContent = req.request_title || 'Stock handoff summary';
                if (detailRequest) detailRequest.textContent = label(req.request_status || 'submitted');
                if (detailStock) detailStock.textContent = req.stock_status_label || label(stock);
                if (detailFulfillment) detailFulfillment.textContent = label(req.fulfillment_status || 'not_started');
                if (detailProcurementWrap && detailProcurement) {
                    if (String(req.target_module || '') === 'procurement') {
                        detailProcurementWrap.classList.remove('is-hidden');
                        var procText = req.procurement_bridge_label || label(req.procurement_bridge_status || 'pending');
                        if (req.procurement_sourcing_request_no) {
                            procText += ' · ' + req.procurement_sourcing_request_no;
                        }
                        if (req.procurement_bridge_status === 'rejected' && req.procurement_rejection_reason) {
                            procText += ' — ' + req.procurement_rejection_reason;
                        }
                        if (req.procurement_integration_error) {
                            procText += ' — Integration error: ' + req.procurement_integration_error;
                        } else if (req.procurement_integration_processed_at) {
                            procText += ' · Synced ' + req.procurement_integration_processed_at;
                        }
                        if (req.procurement_bridge_status === 'sent_back_to_inventory') {
                            if (req.procurement_prn_no) {
                                procText = procurementReturnSummary(req);
                            } else if (req.procurement_po_no) {
                                procText = procurementPoSummary(req);
                            } else {
                                procText = procurementReturnSummary(req);
                            }
                        }
                        detailProcurement.textContent = procText;
                    } else {
                        detailProcurementWrap.classList.add('is-hidden');
                        detailProcurement.textContent = '—';
                    }
                }
                var prnSection = root.querySelector('#irqProcurementReturnSection');
                var prnBanner = root.querySelector('#irqProcurementReturnBanner');
                var showPrn = (req.procurement_bridge_status === 'sent_back_to_inventory' && (req.procurement_prn_no || req.procurement_inventory_action_required))
                    || req.procurement_po_no
                    || req.procurement_vendor_invoice_no;
                if (prnSection) prnSection.classList.toggle('is-hidden', !showPrn);
                if (prnBanner) {
                    var bannerHtml = procurementReturnBannerHtml(req) + procurementPoBannerHtml(req) + procurementInvoiceBannerHtml(req);
                    prnBanner.innerHTML = bannerHtml
                        ? bannerHtml + '<p class="irq-muted-row irq-banner-note">Open Inbound Deliveries when PO is accepted. Finance settles vendor invoice after Procurement sends it.</p>'
                        : '';
                }
                if (detailPriority) detailPriority.textContent = label(req.priority || 'normal');

                renderDrawerStepper(req);
                renderDrawerActions(req);
                renderProcurementJourney(req, details.procurement_journey || req.procurement_journey || []);

                var timeline = root.querySelector('#irqDrawerTimeline');
                if (timeline) {
                    timeline.innerHTML = events.length ? events.slice(0, 8).map(function (ev) {
                        return '<div class="irq-event"><div class="irq-event-dot"></div><div><strong>' + esc(ev.event_title || ev.event_key || 'Event') + '</strong><span>' + esc((ev.event_note || '') + (ev.created_by_name ? ' · ' + ev.created_by_name : '') + (ev.created_at ? ' · ' + ev.created_at : '')) + '</span></div></div>';
                    }).join('') : '<div class="irq-event"><div class="irq-event-dot"></div><div><strong>No timeline yet</strong><span>Events will appear after backend actions.</span></div></div>';
                }
                refreshIcons();
            }

            function closeDrawer() {
                if (drawerOverlay) drawerOverlay.classList.remove('is-open');
                if (drawer) { drawer.classList.remove('is-open'); drawer.setAttribute('aria-hidden', 'true'); }
            }

            function setFormField(form, name, value) {
                if (!form || value === undefined || value === null) return;
                var el = form.querySelector('[name="' + name + '"]');
                if (el) el.value = value;
            }

            function fillFormFromPrnPrefill(prefill) {
                var form = root.querySelector('#irqCreateForm');
                var lineWrap = root.querySelector('#irqItemLines');
                if (!form || !lineWrap || !prefill) return;

                var typeSelect = form.querySelector('#irqRequestTypeSelect');
                if (typeSelect) typeSelect.value = 'purchase_return_request';
                syncRequestTypeDefaults();

                setFormField(form, 'request_title', prefill.request_title || '');
                setFormField(form, 'request_description', prefill.request_description || '');
                setFormField(form, 'priority', prefill.priority || 'high');
                setFormField(form, 'required_date', prefill.required_date || '');
                setFormField(form, 'request_reason', prefill.request_reason || 'quality_rejected');

                var rd = prefill.return_details || {};
                setFormField(form, 'vendor_name', rd.vendor_name || '');
                setFormField(form, 'original_po_no', rd.original_po_no || '');
                setFormField(form, 'original_grn_no', rd.original_grn_no || '');
                setFormField(form, 'return_reason', rd.return_reason || 'quality_rejected');
                setFormField(form, 'expected_resolution', rd.expected_resolution || 'replacement');
                setFormField(form, 'pickup_note', rd.pickup_note || '');

                var items = prefill.items || [];
                lineWrap.innerHTML = '';
                if (!items.length) {
                    addItemLine();
                    return;
                }

                items.forEach(function (it, idx) {
                    if (idx > 0) addItemLine();
                    var line = lineWrap.querySelectorAll('.irq-item-line')[idx];
                    if (!line) return;
                    var itemSelect = line.querySelector('.irq-line-item');
                    var qtyInput = line.querySelector('.irq-line-qty');
                    var priceInput = line.querySelector('.irq-line-price');
                    var whSelect = line.querySelector('.irq-line-warehouse');
                    if (itemSelect) {
                        fillItemSelect(itemSelect);
                        itemSelect.value = String(it.item_reference_id || '');
                        bindItemChange(itemSelect);
                    }
                    if (qtyInput) qtyInput.value = String(it.return_qty || it.requested_qty || 1);
                    if (priceInput) priceInput.value = Number(it.estimated_unit_price || 0).toFixed(2);
                    if (whSelect) {
                        fillWarehouseSelect(whSelect);
                        if (it.preferred_warehouse_id) whSelect.value = String(it.preferred_warehouse_id);
                    }
                });
                refreshIcons();
            }

            function applyInboundPrnPrefill() {
                var raw = '';
                try { raw = sessionStorage.getItem('inventory_prn_prefill'); } catch (e) { return; }
                if (!raw) return;
                try { sessionStorage.removeItem('inventory_prn_prefill'); } catch (e2) {}
                var prefill;
                try { prefill = JSON.parse(raw); } catch (e3) { return; }
                if (!prefill || prefill.request_type !== 'purchase_return_request') return;
                fillFormFromPrnPrefill(prefill);
                openModal();
                showToast('Inbound delivery prefilled as purchase return request.', 'success');
            }

            function syncRequestTypeDefaults() {
                var form = root.querySelector('#irqCreateForm');
                if (!form) return;
                var typeSelect = form.querySelector('#irqRequestTypeSelect');
                var titleInput = form.querySelector('[name="request_title"]');
                var descInput = form.querySelector('[name="request_description"]');
                var reasonSelect = form.querySelector('#irqReasonSelect');
                var returnFields = form.querySelector('[data-return-fields]');
                var routeNote = root.querySelector('#irqRouteNote');
                var modalTitle = root.querySelector('#irqModalTitle');
                var modalSubtitle = root.querySelector('#irqModalSubtitle');
                if (!typeSelect) return;

                var requestType = typeSelect.value || 'stock_request';
                var isReturn = requestType === 'purchase_return_request';
                var isPurchase = requestType === 'purchase_request';
                var isMaterial = requestType === 'material_request';
                var isStock = requestType === 'stock_request';
                if (returnFields) returnFields.classList.toggle('is-hidden', !isReturn);

                if (reasonSelect) {
                    if (isReturn) {
                        reasonSelect.innerHTML = option('purchase_return_request', 'Vendor return / replacement') + option('quality_rejected', 'Quality rejected') + option('damaged_goods', 'Damaged goods') + option('wrong_item', 'Wrong item supplied') + option('excess_quantity', 'Excess quantity');
                    } else if (isPurchase) {
                        reasonSelect.innerHTML = option('production_requirement', 'Production requirement') + option('stock_shortage', 'Stock shortage') + option('reorder_level', 'Reorder level reached') + option('manual_purchase_request', 'Manual purchase request') + option('emergency_requirement', 'Emergency requirement');
                    } else {
                        reasonSelect.innerHTML = option('production_requirement', 'Production requirement') + option('stock_shortage', 'Stock shortage') + option('reorder_level', 'Reorder level reached') + option('emergency_requirement', 'Emergency requirement') + option('manual_purchase_request', 'Manual request');
                    }
                }

                if (routeNote) {
                    if (isReturn || isPurchase) {
                        routeNote.innerHTML = '<strong>Inventory → Procurement</strong><span>Purchase requests are stored in ERP and routed to Procurement when sent.</span>';
                    } else {
                        routeNote.innerHTML = '<strong>Inventory → Inventory</strong><span>Stock and material requests stay in Inventory for check, reserve, and issue workflow.</span>';
                    }
                }
                if (modalTitle) modalTitle.textContent = isReturn ? 'Create purchase return request' : (isPurchase ? 'Create purchase request' : (isMaterial ? 'Create material request' : 'Create stock request'));
                if (modalSubtitle) modalSubtitle.textContent = (isReturn || isPurchase)
                    ? 'Create a procurement request stored in ERP for future Procurement module pickup.'
                    : 'Create an internal inventory request for stock check, reservation, and issue.';

                if (isReturn) {
                    if (titleInput && (!titleInput.value || titleInput.value === 'Production material request' || titleInput.value.indexOf('Stock request') === 0)) titleInput.value = 'Purchase return request for rejected material';
                    if (descInput && descInput.value.indexOf('Raw material required') === 0) descInput.value = 'Received material needs to be returned to the vendor. Procurement should coordinate return or replacement.';
                } else if (isPurchase) {
                    if (titleInput && (!titleInput.value || titleInput.value.indexOf('Purchase return') === 0 || titleInput.value.indexOf('Stock request') === 0)) titleInput.value = 'Production material request';
                    if (descInput && descInput.value.indexOf('Received material needs') === 0) descInput.value = 'Raw material required for scheduled production batch. Procurement should source the requested items.';
                } else if (isMaterial) {
                    if (titleInput && (!titleInput.value || titleInput.value.indexOf('Purchase') === 0)) titleInput.value = 'Department material request';
                    if (descInput && descInput.value.indexOf('Procurement should') >= 0) descInput.value = 'Material required for department/production use. Inventory will check stock and issue or route shortages.';
                } else {
                    if (titleInput && (!titleInput.value || titleInput.value.indexOf('Purchase') === 0)) titleInput.value = 'Stock request for warehouse issue';
                    if (descInput && descInput.value.indexOf('Procurement should') >= 0) descInput.value = 'Stock items required from warehouse. Inventory will check availability, reserve, and issue.';
                }
            }

            function applyItemDefaults(selectEl) {
                if (!selectEl) return;
                var line = selectEl.closest('.irq-item-line');
                if (!line) return;
                var itemId = selectEl.value;
                var item = (state.dropdowns.items || []).filter(function (it) { return String(it.id) === String(itemId); })[0] || {};
                var priceInput = line.querySelector('.irq-line-price');
                if (priceInput && (!priceInput.value || Number(priceInput.value) <= 0)) {
                    priceInput.value = Number(item.standard_cost || item.purchase_price || item.last_purchase_price || 0).toFixed(2);
                }
            }

            function openModal() {
                if (modalOverlay) { modalOverlay.classList.add('is-open'); modalOverlay.setAttribute('aria-hidden', 'false'); }
                syncRequestTypeDefaults();
                root.querySelectorAll('.irq-line-item').forEach(function (sel) { fillItemSelect(sel); bindItemChange(sel); });
                root.querySelectorAll('.irq-line-warehouse').forEach(fillWarehouseSelect);
                refreshIcons();
            }
            function closeModal() {
                if (modalOverlay) { modalOverlay.classList.remove('is-open'); modalOverlay.setAttribute('aria-hidden', 'true'); }
            }

            function bindItemChange(sel) {
                if (!sel || sel.dataset.itemBound === '1') return;
                sel.dataset.itemBound = '1';
                sel.addEventListener('change', function () { applyItemDefaults(sel); });
            }

            function bindRemoveLine(btn) {
                if (!btn || btn.dataset.bound === '1') return;
                btn.dataset.bound = '1';
                btn.addEventListener('click', function () {
                    var lines = lineWrap ? lineWrap.querySelectorAll('.irq-item-line') : [];
                    if (lines.length > 1) btn.closest('.irq-item-line').remove();
                    else showToast('At least one item line is required.', 'warning');
                });
            }

            function addItemLine() {
                if (!lineWrap) return;
                var first = lineWrap.querySelector('.irq-item-line');
                if (!first) return;
                var clone = first.cloneNode(true);
                clone.querySelectorAll('select').forEach(function (s) { s.value = ''; });
                var qty = clone.querySelector('.irq-line-qty');
                if (qty) qty.value = '1';
                var price = clone.querySelector('.irq-line-price');
                if (price) price.value = '0';
                lineWrap.appendChild(clone);
                clone.querySelectorAll('[data-remove-line]').forEach(bindRemoveLine);
                clone.querySelectorAll('.irq-line-item').forEach(function (sel) { fillItemSelect(sel); bindItemChange(sel); });
                clone.querySelectorAll('.irq-line-warehouse').forEach(fillWarehouseSelect);
                refreshIcons();
            }

            function collectCreatePayload() {
                var form = root.querySelector('#irqCreateForm');
                var fd = new FormData(form);
                var requestType = fd.get('request_type') || 'stock_request';
                var isPurchaseReturn = requestType === 'purchase_return_request';
                var isProcurement = isProcurementType(requestType);
                var payload = {
                    request_title: fd.get('request_title') || '',
                    request_description: fd.get('request_description') || '',
                    request_type: requestType,
                    request_category: isPurchaseReturn ? 'vendor_return' : (requestType === 'purchase_request' ? 'material_purchase' : null),
                    source_module: 'inventory',
                    source_reference_type: requestType,
                    source_reference_no: '',
                    target_module: isProcurement ? 'procurement' : 'inventory',
                    target_reference_type: isPurchaseReturn ? 'procurement_purchase_return_request' : (isProcurement ? 'procurement_incoming_request' : 'inventory_request'),
                    department_id: fd.get('department_id') || null,
                    priority: fd.get('priority') || 'normal',
                    required_date: fd.get('required_date') || null,
                    currency_code: 'INR',
                    request_reason: fd.get('request_reason') || '',
                    purpose: fd.get('request_description') || (isPurchaseReturn ? 'Vendor return request from inventory' : (isProcurement ? 'Purchase request from inventory' : 'Inventory stock/material request')),
                    route_label: isProcurement ? 'Inventory → Procurement' : 'Inventory → Inventory',
                    return_details: isPurchaseReturn ? {
                        vendor_name: fd.get('vendor_name') || '',
                        original_po_no: fd.get('original_po_no') || '',
                        original_grn_no: fd.get('original_grn_no') || '',
                        return_reason: fd.get('return_reason') || '',
                        expected_resolution: fd.get('expected_resolution') || '',
                        pickup_note: fd.get('pickup_note') || ''
                    } : null,
                    items: []
                };
                root.querySelectorAll('.irq-item-line').forEach(function (line) {
                    var itemId = line.querySelector('.irq-line-item') ? line.querySelector('.irq-line-item').value : '';
                    var qty = line.querySelector('.irq-line-qty') ? Number(line.querySelector('.irq-line-qty').value || 0) : 0;
                    var unitPrice = line.querySelector('.irq-line-price') ? Number(line.querySelector('.irq-line-price').value || 0) : 0;
                    if (!itemId || qty <= 0) return;
                    var item = (state.dropdowns.items || []).filter(function (it) { return String(it.id) === String(itemId); })[0] || {};
                    if (unitPrice <= 0) unitPrice = Number(item.standard_cost || item.purchase_price || item.last_purchase_price || 0);
                    payload.items.push({
                        item_source_module: 'inventory',
                        item_reference_type: 'inventory_item',
                        item_reference_id: Number(itemId),
                        item_code: item.item_code || item.sku || '',
                        item_name: item.item_name || 'Inventory item',
                        category_id: item.category_id || null,
                        unit_id: item.unit_id || null,
                        unit_name: item.unit_name || '',
                        requested_qty: qty,
                        required_qty: qty,
                        estimated_unit_price: unitPrice,
                        estimated_total: qty * unitPrice,
                        preferred_warehouse_id: line.querySelector('.irq-line-warehouse') ? line.querySelector('.irq-line-warehouse').value : null,
                        return_qty: isPurchaseReturn ? qty : 0,
                        return_reason: isPurchaseReturn ? (payload.return_details ? payload.return_details.return_reason : 'purchase_return_request') : '',
                        expected_resolution: isPurchaseReturn && payload.return_details ? payload.return_details.expected_resolution : '',
                        vendor_name: isPurchaseReturn && payload.return_details ? payload.return_details.vendor_name : '',
                        original_po_no: isPurchaseReturn && payload.return_details ? payload.return_details.original_po_no : '',
                        original_grn_no: isPurchaseReturn && payload.return_details ? payload.return_details.original_grn_no : ''
                    });
                });
                return payload;
            }

            function submitCreate(event) {
                event.preventDefault();
                var btn = root.querySelector('#irqCreateForm button[type="submit"]');
                var payload = collectCreatePayload();
                if (!payload.request_title || !payload.items.length) { showToast('Request title and at least one item are required.', 'warning'); return; }
                setButtonLoading(btn, true);
                requestJson('/create', { method: 'POST', body: payload }).then(function (json) {
                    closeModal();
                    showToast(json.message || 'Request created', 'success');
                    return loadBootstrap();
                }).catch(function (err) { showToast(err.message || 'Unable to create request', 'error'); }).finally(function () { setButtonLoading(btn, false); });
            }

            function runRequestAction(action, btn) {
                var id = state.activeRequestId || (btn ? btn.getAttribute('data-request-id') : null);
                if (!id) { showToast('Open a request first.', 'warning'); return; }
                var path = '/status', body = { request_id: id, action: action, note: '' };
                var activeReq = (state.details && state.details.request) ? state.details.request : (state.requests.filter(function (r) { return String(r.id) === String(id); })[0] || {});
                if (action === 'send_to_procurement') {
                    var rt = activeReq.request_type || 'purchase_request';
                    body.request_type = isProcurementType(rt) ? rt : 'purchase_request';
                    body.request_category = rt === 'purchase_return_request' ? 'vendor_return' : 'material_purchase';
                    body.source_reference_type = body.request_type;
                    body.target_reference_type = rt === 'purchase_return_request' ? 'procurement_purchase_return_request' : 'procurement_incoming_request';
                    body.note = 'Inventory request routed to Procurement.';
                }
                if (action === 'check') { path = '/check-stock/' + encodeURIComponent(id); body = null; }
                else if (action === 'reserve') { path = '/reserve-stock/' + encodeURIComponent(id); body = null; }
                else if (action === 'issue') { path = '/issue-stock/' + encodeURIComponent(id); body = null; }
                setButtonLoading(btn, true);
                requestJson(path, { method: 'POST', body: body }).then(function (json) {
                    showToast(json.message || 'Action completed', 'success');
                    return loadBootstrap().then(function () { if (state.activeRequestId) openDrawer(state.activeRequestId); });
                }).catch(function (err) { showToast(err.message || 'Action failed', 'error'); }).finally(function () { setButtonLoading(btn, false); });
            }

            function exportRequestsCsv() {
                var lines = [['Request No', 'Title', 'Type', 'Status', 'Stock', 'Priority', 'Department', 'Needed by', 'Route']];
                (state.requests || []).forEach(function (r) {
                    lines.push([
                        r.request_no || '',
                        r.request_title || '',
                        r.request_type || '',
                        r.request_status || '',
                        r.stock_status || '',
                        r.priority || '',
                        r.department_name || '',
                        r.required_date || '',
                        (r.source_module || 'inventory') + ' → ' + (r.target_module || 'inventory')
                    ]);
                });
                var csv = lines.map(function (row) {
                    return row.map(function (c) { return '"' + String(c == null ? '' : c).replace(/"/g, '""') + '"'; }).join(',');
                }).join('\n');
                var a = document.createElement('a');
                a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
                a.download = 'inventory-requests.csv';
                a.click();
                URL.revokeObjectURL(a.href);
            }

            function bindDynamicButtons() {
                root.querySelectorAll('[data-open-drawer]').forEach(function (btn) {
                    if (btn.dataset.bound === '1') return;
                    btn.dataset.bound = '1';
                    btn.addEventListener('click', function () { openDrawer(btn.getAttribute('data-open-drawer')); });
                });
                root.querySelectorAll('[data-card-action="check"]').forEach(function (btn) {
                    if (btn.dataset.boundAction === '1') return;
                    btn.dataset.boundAction = '1';
                    btn.addEventListener('click', function () { state.activeRequestId = btn.getAttribute('data-request-id'); runRequestAction('check', btn); });
                });
            }

            function showToast(message, type) {
                var wrap = root.querySelector('#irqToastWrap');
                if (!wrap) return;
                var icon = type === 'error' ? 'x-circle' : (type === 'warning' ? 'alert-triangle' : 'check-circle');
                var toast = document.createElement('div');
                toast.className = 'irq-toast';
                toast.innerHTML = '<i data-lucide="' + icon + '"></i><span>' + esc(message) + '</span>';
                wrap.appendChild(toast);
                refreshIcons();
                window.setTimeout(function () { toast.remove(); }, 3200);
            }

            root.querySelectorAll('.irq-tab').forEach(function (tab) {
                tab.addEventListener('click', function () {
                    root.querySelectorAll('.irq-tab').forEach(function (item) { item.classList.remove('is-active'); });
                    tab.classList.add('is-active');
                    state.stage = tab.getAttribute('data-stage') || 'all';
                    state.page = 1;
                    loadList();
                });
            });
            var searchTimer = null;
            [search, sourceFilter, warehouseFilter, stockFilter, priorityFilter].forEach(function (el) {
                if (!el) return;
                el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', function () {
                    if (el === search) {
                        clearTimeout(searchTimer);
                        searchTimer = setTimeout(function () {
                            state.page = 1;
                            loadList();
                        }, 280);
                        return;
                    }
                    if (el === stockFilter || el === warehouseFilter) {
                        renderRequests();
                        return;
                    }
                    state.page = 1;
                    loadList();
                });
            });
            var clearBtn = root.querySelector('#irqClearFilters');
            if (clearBtn) clearBtn.addEventListener('click', function () {
                if (search) search.value = '';
                [sourceFilter, warehouseFilter, stockFilter, priorityFilter].forEach(function (el) { if (el) el.value = 'all'; });
                state.stage = 'all';
                state.page = 1;
                root.querySelectorAll('.irq-tab').forEach(function (tab) { tab.classList.toggle('is-active', tab.getAttribute('data-stage') === 'all'); });
                loadList();
            });
            if (pagePrev) pagePrev.addEventListener('click', function () {
                state.page = Math.max(1, Number(state.page || 1) - 1);
                loadList();
            });
            if (pageNext) pageNext.addEventListener('click', function () {
                var totalPages = Number((state.pagination || {}).total_pages || 1);
                state.page = Math.min(totalPages, Number(state.page || 1) + 1);
                loadList();
            });
            var refreshBtn = root.querySelector('#irqRefreshRequests');
            if (refreshBtn) refreshBtn.addEventListener('click', function () { setButtonLoading(refreshBtn, true); loadList().finally(function () { setButtonLoading(refreshBtn, false); }); });
            var exportBtn = root.querySelector('#irqExportRequests');
            if (exportBtn) exportBtn.addEventListener('click', exportRequestsCsv);
            root.querySelectorAll('[data-close-drawer]').forEach(function (btn) { btn.addEventListener('click', closeDrawer); });
            if (drawerOverlay) drawerOverlay.addEventListener('click', closeDrawer);
            root.querySelectorAll('[data-irq-open-modal]').forEach(function (btn) { btn.addEventListener('click', openModal); });
            root.querySelectorAll('[data-close-modal]').forEach(function (btn) { btn.addEventListener('click', closeModal); });
            if (modalOverlay) modalOverlay.addEventListener('click', function (event) { if (event.target === modalOverlay) closeModal(); });
            var addItem = root.querySelector('#irqAddItem');
            if (addItem) addItem.addEventListener('click', addItemLine);
            root.querySelectorAll('[data-remove-line]').forEach(bindRemoveLine);
            root.querySelectorAll('.irq-line-item').forEach(bindItemChange);
            var form = root.querySelector('#irqCreateForm');
            if (form) {
                form.addEventListener('submit', submitCreate);
                var requestTypeSelect = form.querySelector('#irqRequestTypeSelect');
                if (requestTypeSelect) requestTypeSelect.addEventListener('change', syncRequestTypeDefaults);
            }
            document.addEventListener('keydown', function (event) { if (event.key === 'Escape') { closeDrawer(); closeModal(); } });
            root.addEventListener('click', function (event) {
                var pageBtn = event.target.closest('[data-open-page]');
                if (pageBtn) {
                    openInventoryPage(pageBtn.getAttribute('data-open-page'), pageBtn.getAttribute('data-page-query') || '');
                }
            });
            loadBootstrap().then(function () {
                var params = new URLSearchParams(window.location.search || '');
                var requestId = params.get('request_id');
                if (requestId) openDrawer(requestId);
            });
            refreshIcons();
        }());
    </script>
</div>
