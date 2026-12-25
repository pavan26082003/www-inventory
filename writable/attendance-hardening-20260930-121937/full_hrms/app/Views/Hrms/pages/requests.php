<?php
/**
 * HRMS Requests Page
 * Universal request center: Inbox, My Requests, Create Request, Archive.
 * PHP 7.4 compatible.
 */

$requestsData = isset($requests_data) && is_array($requests_data) ? $requests_data : array();
$rows = isset($requestsData['rows']) && is_array($requestsData['rows']) ? $requestsData['rows'] : array();
$requestTypes = isset($request_types) && is_array($request_types) ? $request_types : array();
$canManageRequests = !empty($can_manage_requests);
$endpoints = isset($endpoints) && is_array($endpoints) ? $endpoints : array();

if (!function_exists('hrms_req_e')) {
    function hrms_req_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>

<section class="rq-page"
    data-rq-root
    data-endpoints='<?= hrms_req_e(json_encode($endpoints)); ?>'
    data-can-manage="<?= $canManageRequests ? '1' : '0'; ?>">

    <style>
        .rq-page {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            min-width: 0;
            overflow-x: hidden;
            color: var(--ems-text);
            display: grid;
            gap: 0.75rem;
            font-weight: 400;
        }

        .rq-page * { box-sizing: border-box; }

        .rq-page [hidden] { display: none !important; }

        .rq-page i[data-lucide],
        .rq-page svg {
            width: 1rem;
            height: 1rem;
            stroke-width: 2.1;
            flex: 0 0 auto;
        }

        .rq-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.875rem;
            flex-wrap: wrap;
            padding: 0.875rem 1rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }

        .rq-title {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            min-width: 0;
        }

        .rq-title-icon {
            width: 2.125rem;
            height: 2.125rem;
            flex: 0 0 2.125rem;
            display: grid;
            place-items: center;
            border-radius: 8px;
            color: var(--ems-primary);
            background: var(--ems-primary-soft);
            border: 1px solid var(--ems-border-light);
            margin-top: 0.1rem;
        }

        .rq-title h1 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 1.25rem;
            line-height: 1.2;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .rq-title p {
            margin: 0.2rem 0 0;
            color: var(--ems-muted);
            font-size: 0.8125rem;
            font-weight: 500;
            line-height: 1.4;
        }

        .rq-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .rq-btn {
            min-height: 2.25rem;
            padding: 0 0.8125rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            border-radius: 6px;
            border: 1px solid var(--ems-border-control);
            background: var(--ems-surface);
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.16s ease, border-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
        }

        .rq-btn:hover {
            background: var(--ems-control-hover-bg);
            border-color: var(--ems-border-control-hover);
        }

        .rq-btn:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .rq-btn-primary {
            border-color: transparent;
            color: var(--ems-surface);
            background: var(--ems-primary-gradient);
            box-shadow: var(--ems-shadow-active);
        }

        .rq-btn-danger {
            color: var(--ems-red);
            background: var(--ems-red-soft);
            border-color: transparent;
        }

        .rq-btn-ghost {
            background: transparent;
            border-color: transparent;
            color: var(--ems-blue);
        }

        .rq-summary {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .rq-chip-card {
            position: relative;
            overflow: hidden;
            min-height: 0;
            padding: 0.625rem 0.75rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            cursor: pointer;
            color: var(--ems-text);
            text-align: left;
        }

        .rq-chip-card::before {
            content: "";
            position: absolute;
            inset: 0 auto 0 0;
            width: 0.1875rem;
            background: var(--rq-card-accent, var(--ems-primary));
        }

        .rq-chip-card:hover,
        .rq-chip-card.active {
            border-color: var(--ems-border-control-hover);
            box-shadow: var(--ems-shadow-card-hover);
        }

        .rq-chip-card strong {
            position: relative;
            z-index: 1;
            display: block;
            color: var(--ems-text-deep);
            font-size: 1.125rem;
            font-weight: 600;
            letter-spacing: -0.02em;
            line-height: 1.15;
        }

        .rq-chip-card span {
            position: relative;
            z-index: 1;
            display: block;
            margin-top: 0.2rem;
            color: var(--ems-text-deep);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .rq-chip-card small {
            position: relative;
            z-index: 1;
            display: block;
            margin-top: 0.125rem;
            color: var(--ems-muted);
            font-size: 0.6875rem;
            line-height: 1.35;
            font-weight: 500;
        }

        .rq-card-pending { --rq-card-accent: var(--ems-orange); }
        .rq-card-mine { --rq-card-accent: var(--ems-blue); }
        .rq-card-assigned { --rq-card-accent: var(--ems-purple); }
        .rq-card-lifecycle { --rq-card-accent: var(--ems-pink); }
        .rq-card-approved { --rq-card-accent: var(--ems-green); }
        .rq-card-rejected { --rq-card-accent: var(--ems-red); }

        .rq-panel {
            min-width: 0;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            overflow: hidden;
        }

        .rq-panel-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface);
        }

        .rq-panel-title {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.9375rem;
            font-weight: 600;
        }

        .rq-panel-note {
            margin: 0.2rem 0 0;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.45;
        }

        .rq-tabs {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            flex-wrap: wrap;
            padding: 0.25rem 0.5rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface-soft);
        }

        .rq-tab {
            min-height: 2rem;
            padding: 0 0.75rem;
            border-radius: 5px;
            border: 0;
            color: var(--ems-muted);
            background: transparent;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
        }

        .rq-tab:focus-visible {
            outline: 2px solid var(--ems-border-focus);
            outline-offset: 1px;
        }

        .rq-tab.active {
            color: var(--ems-text-deep);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }

        .rq-toolbar {
            display: grid;
            grid-template-columns: minmax(220px, 1.2fr) minmax(150px, 0.7fr) minmax(150px, 0.7fr) auto;
            gap: 0.5rem;
            align-items: end;
            padding: 0.625rem 0.875rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface);
        }

        .rq-field {
            display: grid;
            gap: 0.25rem;
            min-width: 0;
        }

        .rq-field label {
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .rq-field input,
        .rq-field select,
        .rq-field textarea {
            width: 100%;
            min-width: 0;
            min-height: 2.25rem;
            padding: 0 0.6875rem;
            border-radius: 6px;
            border: 1px solid var(--ems-border-control);
            background: var(--ems-control-bg);
            color: var(--ems-text-deep);
            outline: 0;
            font-size: 0.8125rem;
            font-weight: 500;
        }

        .rq-field textarea {
            min-height: 4.25rem;
            padding: 0.5rem 0.6875rem;
            resize: vertical;
            line-height: 1.45;
        }

        .rq-field input:focus,
        .rq-field select:focus,
        .rq-field textarea:focus {
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
            background: var(--ems-surface);
        }

        .rq-list {
            display: grid;
            gap: 0.5rem;
            padding: 0.75rem;
            max-height: min(32rem, calc(100vh - 20rem));
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }

        .rq-empty {
            padding: 1.25rem 1rem;
            text-align: center;
            color: var(--ems-muted);
            background: var(--ems-surface-soft);
            border: 1px dashed var(--ems-border-control);
            border-radius: 8px;
            font-size: 0.8125rem;
            font-weight: 500;
        }

        .rq-row {
            display: grid;
            grid-template-columns: 2.375rem minmax(0, 1fr) auto;
            gap: 0.75rem;
            align-items: center;
            padding: 0.75rem;
            border-radius: 8px;
            border: 1px solid var(--ems-border-light);
            background: var(--ems-surface);
            cursor: pointer;
            transition: background 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .rq-row:hover {
            background: var(--ems-surface-soft);
            border-color: var(--ems-border-control-hover);
            box-shadow: var(--ems-shadow-card);
        }

        .rq-avatar {
            width: 2.375rem;
            height: 2.375rem;
            display: grid;
            place-items: center;
            border-radius: 8px;
            color: var(--ems-primary);
            background: var(--ems-primary-soft);
            font-size: 0.75rem;
            font-weight: 600;
        }

        .rq-row-main { min-width: 0; }

        .rq-row-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .rq-row-title strong {
            min-width: 0;
            color: var(--ems-text-deep);
            font-size: 0.875rem;
            font-weight: 600;
        }

        .rq-row-meta {
            display: flex;
            gap: 0.625rem;
            flex-wrap: wrap;
            margin-top: 0.3rem;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .rq-row-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .rq-badge {
            min-height: 1.5rem;
            padding: 0.125rem 0.5rem;
            display: inline-flex;
            align-items: center;
            border-radius: 5px;
            font-size: 0.71875rem;
            font-weight: 600;
            background: var(--ems-primary-soft);
            color: var(--ems-primary);
            border: 1px solid transparent;
            white-space: nowrap;
        }

        .rq-badge-pending { background: var(--ems-orange-soft); color: var(--ems-orange); }
        .rq-badge-under_intake_review { background: var(--ems-blue-soft); color: var(--ems-blue); }
        .rq-badge-returned_for_information { background: var(--ems-orange-soft); color: var(--ems-orange); }
        .rq-badge-converted_to_exit,
        .rq-badge-converted_to_hr_case { background: var(--ems-purple-soft); color: var(--ems-purple); }
        .rq-badge-approved { background: var(--ems-green-soft); color: var(--ems-green); }
        .rq-badge-rejected { background: var(--ems-red-soft); color: var(--ems-red); }
        .rq-badge-cancelled { background: var(--ems-slate-soft); color: var(--ems-muted); }
        .rq-badge-lifecycle { background: var(--ems-purple-soft); color: var(--ems-purple); }
        .rq-badge-route { background: var(--ems-blue-soft); color: var(--ems-blue); }

        /* —— Create Request workspace —— */
        .rq-create-workspace {
            display: grid;
            grid-template-columns: minmax(15.5rem, 18.5rem) minmax(0, 1fr);
            align-items: stretch;
            height: min(36rem, calc(100vh - 15.5rem));
            max-height: calc(100vh - 13.5rem);
            min-height: 22rem;
            overflow: hidden;
            background: var(--ems-surface);
        }

        .rq-type-panel,
        .rq-form-panel {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 0;
            height: 100%;
            max-height: 100%;
            overflow: hidden;
        }

        .rq-type-panel {
            border-right: 1px solid var(--ems-border-light);
            background: var(--ems-surface-soft);
        }

        .rq-type-panel-head {
            flex: 0 0 auto;
            padding: 0.75rem 0.875rem 0.625rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface-soft);
        }

        .rq-type-panel-head h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.875rem;
            font-weight: 600;
        }

        .rq-type-panel-head p {
            margin: 0.2rem 0 0;
            color: var(--ems-muted);
            font-size: 0.71875rem;
            font-weight: 500;
            line-height: 1.4;
        }

        .rq-type-search {
            margin-top: 0.55rem;
        }

        .rq-type-search input {
            width: 100%;
            min-height: 2rem;
            padding: 0 0.625rem;
            border-radius: 6px;
            border: 1px solid var(--ems-border-control);
            background: var(--ems-control-bg);
            color: var(--ems-text-deep);
            font-size: 0.75rem;
            font-weight: 500;
            outline: 0;
        }

        .rq-type-search input:focus {
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
            background: var(--ems-surface);
        }

        .rq-type-list {
            flex: 1 1 auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            gap: 0.3125rem;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding: 0.5rem;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }

        .rq-type-list::-webkit-scrollbar { width: 0.3125rem; }
        .rq-type-list::-webkit-scrollbar-track { background: transparent; }
        .rq-type-list::-webkit-scrollbar-thumb {
            border-radius: 6px;
            background: var(--ems-border-control-hover);
        }

        .rq-type-card {
            display: flex;
            align-items: flex-start;
            gap: 0.5625rem;
            flex: 0 0 auto;
            min-height: 0;
            padding: 0.5625rem 0.625rem;
            border: 1px solid transparent;
            border-radius: 6px;
            background: transparent;
            cursor: pointer;
            text-align: left;
            color: var(--ems-text);
            transition: background 0.14s ease, border-color 0.14s ease;
        }

        .rq-type-card:hover {
            background: var(--ems-surface);
            border-color: var(--ems-border-light);
        }

        .rq-type-card:focus-visible {
            outline: 2px solid var(--ems-border-focus);
            outline-offset: 1px;
        }

        .rq-type-card.active {
            border-color: var(--ems-primary);
            background: var(--ems-primary-soft);
            box-shadow: inset 2px 0 0 var(--ems-primary);
        }

        .rq-type-icon {
            width: 1.875rem;
            height: 1.875rem;
            display: grid;
            place-items: center;
            border-radius: 6px;
            background: var(--ems-surface);
            color: var(--ems-primary);
            border: 1px solid var(--ems-border-light);
            flex: 0 0 auto;
        }

        .rq-type-card.active .rq-type-icon {
            border-color: transparent;
            background: var(--ems-surface);
        }

        .rq-type-card strong {
            display: block;
            color: var(--ems-text-deep);
            font-size: 0.78125rem;
            font-weight: 600;
            line-height: 1.25;
        }

        .rq-type-card.active strong { font-weight: 600; }

        .rq-type-card small {
            display: block;
            margin-top: 0.125rem;
            color: var(--ems-muted);
            font-size: 0.6875rem;
            font-weight: 500;
            line-height: 1.35;
        }

        .rq-form-panel {
            border: 0;
            border-radius: 0;
            background: var(--ems-surface);
        }

        .rq-form-head {
            flex: 0 0 auto;
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface);
        }

        .rq-form-head h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 0.9375rem;
            font-weight: 600;
        }

        .rq-form-head p {
            margin: 0.2rem 0 0;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.4;
        }

        .rq-form-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            -webkit-overflow-scrolling: touch;
            overscroll-behavior: contain;
            padding-bottom: 0.5rem;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }

        .rq-form-body::-webkit-scrollbar { width: 0.3125rem; }
        .rq-form-body::-webkit-scrollbar-track { background: transparent; }
        .rq-form-body::-webkit-scrollbar-thumb {
            border-radius: 6px;
            background: var(--ems-border-control-hover);
        }

        .rq-form-section {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--ems-border-light);
        }

        .rq-form-section:last-of-type { border-bottom: 0; }

        .rq-form-section h3,
        .rq-form-section h4 {
            margin: 0 0 0.55rem;
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .rq-form-grid,
        .rq-route-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.55rem 0.75rem;
        }

        .rq-field-full,
        .rq-route-help { grid-column: 1 / -1; }

        .rq-route-help {
            color: var(--ems-muted);
            background: var(--ems-surface-soft);
            border: 1px solid var(--ems-border-light);
            border-radius: 6px;
            padding: 0.55rem 0.6875rem;
            font-size: 0.71875rem;
            line-height: 1.45;
            font-weight: 500;
        }

        .rq-form-foot-bar {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
            padding: 0.625rem 1rem;
            border-top: 1px solid var(--ems-border-light);
            background: var(--ems-surface);
            z-index: 2;
        }

        .rq-review-foot {
            justify-content: flex-end;
        }

        .rq-review-form {
            padding: 1rem;
            display: grid;
            gap: 0.75rem;
        }

        .rq-drawer,
        .rq-modal {
            position: fixed;
            inset: 0;
            z-index: 5000;
            display: none;
        }

        .rq-drawer.open,
        .rq-modal.open { display: block; }

        .rq-backdrop {
            position: absolute;
            inset: 0;
            background: var(--ems-backdrop-bg);
        }

        .rq-drawer-panel {
            position: absolute;
            top: 0;
            right: 0;
            width: min(34rem, 100%);
            height: 100%;
            background: var(--ems-surface);
            border-left: 1px solid var(--ems-border-card);
            box-shadow: var(--ems-shadow-card-hover);
            display: flex;
            flex-direction: column;
        }

        .rq-modal-panel {
            position: absolute;
            inset: 50% auto auto 50%;
            transform: translate(-50%, -50%);
            width: min(35rem, calc(100% - 1.75rem));
            max-height: calc(100vh - 3.5rem);
            overflow: auto;
            background: var(--ems-surface);
            border: 1px solid var(--ems-border-card);
            border-radius: var(--ems-radius-md);
            box-shadow: var(--ems-shadow-card-hover);
        }

        .rq-drawer-head,
        .rq-modal-head {
            padding: 1rem;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.875rem;
            border-bottom: 1px solid var(--ems-border-light);
        }

        .rq-drawer-body {
            padding: 1rem;
            overflow-y: auto;
            overflow-x: hidden;
            display: grid;
            gap: 0.875rem;
        }

        .rq-drawer-title,
        .rq-modal-title {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 1rem;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .rq-close {
            width: 2.125rem;
            height: 2.125rem;
            display: grid;
            place-items: center;
            border-radius: var(--ems-radius-sm);
            background: var(--ems-surface);
            border: 1px solid var(--ems-border-control);
            color: var(--ems-muted);
            cursor: pointer;
        }

        .rq-close:hover { background: var(--ems-control-hover-bg); }

        .rq-detail-card {
            padding: 0.875rem;
            border: 1px solid var(--ems-border-light);
            border-radius: var(--ems-radius-md);
            background: var(--ems-surface-soft);
        }

        .rq-detail-card h4 {
            margin: 0 0 0.625rem;
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .rq-detail-text,
        .rq-empty-note {
            margin: 0;
            color: var(--ems-muted);
            font-size: 0.8125rem;
            line-height: 1.6;
            font-weight: 500;
        }

        .rq-kv,
        .rq-payload { display: grid; gap: 0.5rem; }

        .rq-kv div,
        .rq-payload-row {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            color: var(--ems-muted);
            font-size: 0.75rem;
            font-weight: 500;
        }

        .rq-kv strong,
        .rq-payload-row strong {
            color: var(--ems-text-deep);
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .rq-toast {
            position: fixed;
            right: 1.375rem;
            bottom: 1.375rem;
            z-index: 7000;
            display: none;
            max-width: min(26rem, calc(100% - 2.25rem));
            padding: 0.75rem 0.875rem;
            border-radius: var(--ems-radius-sm);
            border: 1px solid var(--ems-border-card);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card-hover);
            color: var(--ems-text-deep);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .rq-toast.show { display: block; }
        .rq-toast.error { color: var(--ems-red); background: var(--ems-red-soft); border-color: transparent; }
        .rq-toast.success { color: var(--ems-green); background: var(--ems-green-soft); border-color: transparent; }

        @media (max-width: 1400px) {
            .rq-summary { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 1180px) {
            .rq-create-workspace {
                grid-template-columns: 1fr;
                height: auto;
                max-height: none;
                min-height: 0;
                overflow: visible;
            }
            .rq-type-panel,
            .rq-form-panel {
                height: auto;
                max-height: none;
            }
            .rq-type-panel {
                border-right: 0;
                border-bottom: 1px solid var(--ems-border-light);
                max-height: 16rem;
            }
            .rq-type-list {
                min-height: 8rem;
            }
            .rq-form-panel {
                min-height: 22rem;
            }
            .rq-form-body {
                max-height: min(28rem, calc(100vh - 18rem));
            }
        }

        @media (max-width: 860px) {
            .rq-header { align-items: stretch; flex-direction: column; }
            .rq-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .rq-toolbar { grid-template-columns: 1fr; }
            .rq-row { grid-template-columns: 1fr; }
            .rq-row-actions { justify-content: flex-start; }
            .rq-form-grid,
            .rq-route-grid { grid-template-columns: 1fr; }
            .rq-route-help { grid-column: auto; }
            .rq-type-panel { max-height: 14rem; }
            .rq-form-body { max-height: none; }
        }

        @media (max-width: 520px) {
            .rq-actions { width: 100%; }
            .rq-actions .rq-btn { flex: 1; }
            .rq-summary { grid-template-columns: 1fr 1fr; }
        }
    </style>

    <div class="rq-header">
        <div class="rq-title">
            <span class="rq-title-icon"><i data-lucide="inbox"></i></span>
            <div>
                <h1>Request Center</h1>
                <p>Create, track and review employee requests from one place.</p>
            </div>
        </div>
        <div class="rq-actions">
            <button class="rq-btn" type="button" data-rq-refresh><i data-lucide="refresh-cw"></i>Refresh</button>
            <button class="rq-btn rq-btn-primary" type="button" data-rq-create-open><i data-lucide="plus"></i>Create Request</button>
        </div>
    </div>

    <div class="rq-summary" data-rq-summary></div>

    <div class="rq-panel">
        <div class="rq-tabs" role="tablist" aria-label="Request center views">
            <button type="button" class="rq-tab active" data-rq-tab="inbox">Inbox</button>
            <button type="button" class="rq-tab" data-rq-tab="mine">My Requests</button>
            <button type="button" class="rq-tab" data-rq-tab="create">Create Request</button>
            <button type="button" class="rq-tab" data-rq-tab="archive">Archive</button>
        </div>
        <div class="rq-toolbar" data-rq-toolbar>
            <div class="rq-field"><label>Search</label><input type="search" data-rq-search placeholder="Search request, employee, code..."></div>
            <div class="rq-field"><label>Type</label><select data-rq-type><option value="">All types</option></select></div>
            <div class="rq-field"><label>Status</label><select data-rq-status><option value="">All status</option><option value="pending">Submitted / Pending</option><option value="under_intake_review">Under intake review</option><option value="returned_for_information">Returned for information</option><option value="converted_to_exit">Converted to Exit</option><option value="converted_to_hr_case">Converted to Employee Relations</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="cancelled">Cancelled</option></select></div>
            <div class="rq-actions"><button class="rq-btn" type="button" data-rq-clear>Clear</button></div>
        </div>
        <div class="rq-list" data-rq-list></div>

        <div class="rq-create-workspace" data-rq-create-panel hidden>
            <aside class="rq-type-panel" aria-label="Request types">
                <div class="rq-type-panel-head">
                    <h3>Request Types</h3>
                    <p>Choose what you want to request.</p>
                    <div class="rq-type-search"><input type="search" data-rq-type-search placeholder="Search request types" aria-label="Search request types"></div>
                </div>
                <div class="rq-type-list" data-rq-type-picker role="listbox" aria-label="Available request types"></div>
            </aside>
            <form class="rq-form-panel" data-rq-form>
                <div class="rq-form-head">
                    <h3 data-rq-form-title>Leave Request</h3>
                    <p data-rq-form-note>Request planned leave or absence.</p>
                </div>
                <div class="rq-form-body">
                    <div class="rq-form-section" data-section-details>
                        <h4>Request Details</h4>
                        <div class="rq-form-grid">
                            <input type="hidden" name="request_type" data-rq-request-type value="leave">
                            <div class="rq-field"><label>Title</label><input name="title" data-rq-field="title" placeholder="Short request title"></div>
                            <div class="rq-field"><label>Request type</label><input data-rq-type-readonly readonly tabindex="-1" value="Leave Request"></div>
                            <div class="rq-field rq-field-full"><label data-rq-desc-label>Reason / Details</label><textarea name="description" data-rq-field="description" data-rq-desc-input placeholder="Explain the request clearly"></textarea></div>
                        </div>
                    </div>
                    <div class="rq-form-section" data-section-period>
                        <h4>Request Period</h4>
                        <div class="rq-form-grid">
                            <div class="rq-field" data-field-from-date><label>From date</label><input type="date" name="from_date" data-rq-field="from_date"></div>
                            <div class="rq-field" data-field-to-date><label>To date</label><input type="date" name="to_date" data-rq-field="to_date"></div>
                        </div>
                    </div>
                    <div class="rq-form-section" data-section-extra>
                        <h4>Request-Specific Details</h4>
                        <div class="rq-form-grid">
                            <div class="rq-field" data-extra="leave"><label>Leave type</label><select name="leave_type" data-rq-field="leave_type"><option value="casual_leave">Casual Leave</option><option value="sick_leave">Sick Leave</option><option value="earned_leave">Earned Leave</option><option value="unpaid_leave">Unpaid Leave</option></select></div>
                            <div class="rq-field" data-extra="leave"><label>Duration</label><select name="leave_session" data-rq-field="leave_session" data-leave-session><option value="full_day">Full Day</option><option value="first_half">First Half</option><option value="second_half">Second Half</option></select></div>
                            <div class="rq-field rq-field-full" data-extra="leave"><p class="rq-empty-note" style="margin:0;" data-leave-session-help>Half-day options apply only when the selected leave policy allows half-day leave. Half-day leave is not the same as attendance half-day status.</p></div>
                            <div class="rq-field" data-extra="overtime"><label>Overtime type</label><select name="overtime_type" data-rq-field="overtime_type"><option value="hourly">Hourly Overtime</option><option value="full_day">Full-Day OT (Holiday / Weekly Off)</option></select></div>
                            <div class="rq-field" data-extra="overtime"><label>Overtime date</label><input type="date" name="overtime_date" data-rq-field="overtime_date"></div>
                            <div class="rq-field" data-extra="overtime" data-overtime-hourly><label>Requested OT hours</label><input type="number" min="0.5" max="24" step="0.5" name="requested_overtime_hours" data-rq-field="requested_overtime_hours" placeholder="Example: 2"></div>
                            <div class="rq-field" data-extra="overtime"><label>Expected start (optional)</label><input type="time" name="expected_start_time" data-rq-field="expected_start_time"></div>
                            <div class="rq-field" data-extra="overtime"><label>Expected end (optional)</label><input type="time" name="expected_end_time" data-rq-field="expected_end_time"></div>
                            <div class="rq-field rq-field-full" data-extra="overtime"><p class="rq-empty-note" style="margin:0;">Overtime becomes payable only after manager/HR authorization and Attendance Workbench verification against actual attendance. Full-Day OT pays one configured Full-Day OT unit only — long worked hours on the same request do not automatically add Hourly OT.</p></div>
                            <div class="rq-field" data-extra="attendance_correction"><label>Correction date</label><input type="date" name="attendance_date" data-rq-field="attendance_date"></div>
                            <div class="rq-field" data-extra="attendance_correction"><label>Correction type</label><select name="correction_type" data-rq-field="correction_type"><option value="missed_check_in">Missed Check-In</option><option value="missed_check_out">Missed Check-Out</option><option value="wrong_time">Wrong Time</option><option value="status_change">Status Change</option></select></div>
                            <div class="rq-field" data-extra="attendance_correction"><label>Requested check-in</label><input type="time" name="requested_check_in" data-rq-field="requested_check_in"></div>
                            <div class="rq-field" data-extra="attendance_correction"><label>Requested check-out</label><input type="time" name="requested_check_out" data-rq-field="requested_check_out"></div>
                            <div class="rq-field" data-extra="attendance_correction"><label>Requested status</label><select name="requested_status" data-rq-field="requested_status"><option value="">Keep current status</option><option value="present">Present</option><option value="late">Late</option><option value="absent">Absent</option><option value="half_day">Half Day</option><option value="on_leave">On Leave</option><option value="week_off">Week Off</option><option value="holiday">Holiday</option><option value="work_from_home">Work From Home</option><option value="missed_punch">Missed Punch</option></select></div>
                            <div class="rq-field rq-field-full" data-extra="attendance_correction"><label>Evidence / reference (optional)</label><input name="attachment_note" data-rq-field="attachment_note" placeholder="Optional document, message, device issue reference, or evidence note"></div>
                            <div class="rq-field" data-extra="work_from_home"><label>Work mode</label><select name="work_mode" data-rq-field="work_mode"><option value="full_day">Full day</option><option value="half_day">Half day</option></select></div>
                            <div class="rq-field" data-extra="work_from_home"><label>Contact during WFH</label><input name="contact_during_wfh" data-rq-field="contact_during_wfh" placeholder="Mobile / email"></div>
                            <div class="rq-field" data-extra="hiring_request"><label>Branch</label><select name="branch_id" data-rq-field="branch_id" data-rq-branches><option value="">All branches / not decided</option></select></div>
                            <div class="rq-field" data-extra="hiring_request"><label>Department</label><select name="department_id" data-rq-field="department_id" data-rq-departments><option value="">Select department</option></select></div>
                            <div class="rq-field" data-extra="hiring_request"><label>Designation</label><select name="designation_id" data-rq-field="designation_id" data-rq-designations><option value="">Select designation</option></select></div>
                            <div class="rq-field" data-extra="hiring_request"><label>Vacancies</label><input type="number" min="1" name="vacancies" data-rq-field="vacancies" value="1"></div>
                            <div class="rq-field" data-extra="hiring_request"><label>Hiring type</label><select name="hiring_type" data-rq-field="hiring_type"><option value="new_position">New Position</option><option value="replacement">Replacement</option><option value="temporary">Temporary</option><option value="internship">Internship</option></select></div>
                            <div class="rq-field" data-extra="hiring_request"><label>Required by</label><input type="date" name="required_by_date" data-rq-field="required_by_date"></div>
                            <div class="rq-field" data-extra="hiring_request"><label>Experience required</label><input name="experience_required" data-rq-field="experience_required" placeholder="Example: 2-4 years"></div>
                            <div class="rq-field rq-field-full" data-extra="hiring_request"><label>Skills required</label><textarea name="skills_required" data-rq-field="skills_required" placeholder="Key skills, tools, machine experience, etc."></textarea></div>
                            <div class="rq-field" data-extra="exit_request"><label>Requested last working day</label><input type="date" name="requested_last_working_date" data-rq-field="requested_last_working_date"></div>
                            <div class="rq-field rq-field-full" data-extra="exit_request"><label>Attachment / reference (optional)</label><input name="attachment_note" data-rq-field="attachment_note" placeholder="Optional attachment reference"></div>
                            <input type="hidden" name="exit_type" value="resignation" data-rq-field="exit_type" data-extra="exit_request">
                            <div class="rq-field" data-extra="hr_case_request,grievance_request,complaint_request"><label>Person involved (optional)</label><select name="subject_user_id" data-rq-field="subject_user_id" data-rq-employees><option value="">Not specified</option></select></div>
                            <div class="rq-field rq-field-full" data-extra="hr_case_request,grievance_request,complaint_request"><label>Attachment / reference (optional)</label><input name="attachment_note" data-rq-field="attachment_note" placeholder="Optional document, message, or evidence reference"></div>
                            <div class="rq-field" data-extra="payroll_query"><label>Payroll month</label><input type="month" name="payroll_month" data-rq-field="payroll_month"></div>
                            <div class="rq-field" data-extra="document_request"><label>Document type</label><input name="document_type" data-rq-field="document_type" placeholder="Experience letter, salary certificate..."></div>
                            <div class="rq-field" data-extra="profile_update"><label>Profile field</label><input name="profile_field" data-rq-field="profile_field" placeholder="Address, bank, phone..."></div>
                        </div>
                    </div>
                    <div class="rq-form-section" data-section-routing>
                        <h4 data-rq-route-title>Routing</h4>
                        <div class="rq-route-grid">
                            <div class="rq-field">
                                <label>Send request to</label>
                                <select name="assigned_to_type" data-rq-field="assigned_to_type" data-rq-route-target>
                                    <option value="hr">Auto HR Queue</option>
                                    <option value="specific_hr">Specific HR Person</option>
                                    <option value="department_manager">Department Manager</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            <div class="rq-field" data-rq-reviewer-field hidden>
                                <label>Specific HR reviewer</label>
                                <select name="assigned_to_user_id" data-rq-field="assigned_to_user_id" data-rq-reviewers>
                                    <option value="">Select HR reviewer</option>
                                </select>
                            </div>
                            <div class="rq-route-help" data-rq-route-help>
                                This request will be routed according to the selected request type and your organization permissions.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="rq-form-foot-bar">
                    <button type="button" class="rq-btn" data-rq-reset>Reset</button>
                    <button type="submit" class="rq-btn rq-btn-primary" data-rq-submit>Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <div class="rq-drawer" data-rq-drawer aria-hidden="true">
        <div class="rq-backdrop" data-rq-close></div>
        <aside class="rq-drawer-panel">
            <div class="rq-drawer-head"><div><h3 class="rq-drawer-title" data-rq-drawer-title>Request</h3><p class="rq-panel-note" data-rq-drawer-subtitle></p></div><button class="rq-close" type="button" data-rq-close><i data-lucide="x"></i></button></div>
            <div class="rq-drawer-body" data-rq-drawer-body></div>
        </aside>
    </div>

    <div class="rq-modal" data-rq-review-modal aria-hidden="true">
        <div class="rq-backdrop" data-rq-review-close></div>
        <div class="rq-modal-panel">
            <div class="rq-modal-head"><div><h3 class="rq-modal-title" data-rq-review-title>Review Request</h3><p class="rq-panel-note" data-rq-review-subtitle></p></div><button class="rq-close" type="button" data-rq-review-close><i data-lucide="x"></i></button></div>
            <form class="rq-review-form" data-rq-review-form>
                <input type="hidden" name="id" data-rq-review-id>
                <input type="hidden" name="action" data-rq-review-action>
                <div class="rq-field" data-rq-er-referral-fields hidden>
                    <label>Employee Relations category</label>
                    <select data-rq-er-case-type>
                        <option value="workplace_environment">Workplace Environment</option>
                        <option value="workplace_conflict">Workplace Conflict</option>
                        <option value="manager_conduct">Manager Conduct</option>
                        <option value="bullying">Bullying</option>
                        <option value="harassment">Harassment</option>
                        <option value="other_hr_concern">Other HR Concern</option>
                    </select>
                    <small class="rq-panel-note">The subject employee can remain unknown. HR can identify participants later during triage or investigation.</small>
                </div>
                <div class="rq-field"><label data-rq-review-note-label>Note</label><textarea name="note" data-rq-review-note placeholder="Add a short note for audit trail"></textarea></div>
                <div class="rq-actions rq-review-foot"><button type="button" class="rq-btn" data-rq-review-close>Cancel</button><button type="submit" class="rq-btn rq-btn-primary" data-rq-review-submit>Confirm</button></div>
            </form>
        </div>
    </div>

    <div class="rq-toast" data-rq-toast></div>

    <script>
    (function () {
        'use strict';
        var root = document.querySelector('[data-rq-root]');
        if (!root || root.dataset.ready === '1') return;
        root.dataset.ready = '1';

        var endpoints = {};
        try { endpoints = JSON.parse(root.getAttribute('data-endpoints') || '{}') || {}; } catch (e) { endpoints = {}; }
        var canManage = root.getAttribute('data-can-manage') === '1';
        var state = { rows: <?= json_encode($rows); ?> || [], tab: 'inbox', summary: 'all', search: '', type: '', status: '', currentType: 'leave', lookupsLoaded: false, lookups: { branches: [], departments: [], designations: [], employees: [], reviewers: [] } };
        var requestTypes = <?= json_encode($requestTypes); ?> || {};
        var typeMeta = {
            leave: { label: 'Leave Request', note: 'Request planned leave or absence.', icon: 'calendar-days' },
            overtime: { label: 'Overtime Request', note: 'Request hourly OT or approved full-day work on a holiday / weekly off.', icon: 'timer' },
            attendance_correction: { label: 'Attendance Correction', note: 'Fix missed punch or status.', icon: 'clock-3' },
            work_from_home: { label: 'Work From Home', note: 'Ask for remote work approval.', icon: 'home' },
            hiring_request: { label: 'Hiring Request', note: 'Request new/replacement manpower.', icon: 'user-plus' },
            exit_request: { label: 'Exit / Resignation', note: 'Submit a resignation request for Manager/HR intake. Exit case is created after conversion.', icon: 'log-out' },
            hr_case_request: { label: 'Workplace / HR Concern', note: 'Raise a workplace concern for HR Case intake.', icon: 'shield-alert' },
            grievance_request: { label: 'Grievance Request', note: 'Submit a formal grievance for HR Case intake.', icon: 'message-circle-warning' },
            complaint_request: { label: 'Complaint Request', note: 'Submit a complaint for HR Case intake.', icon: 'flag' },
            payroll_query: { label: 'Payroll Query', note: 'Raise salary or payroll concern.', icon: 'wallet' },
            document_request: { label: 'Document Request', note: 'Ask HR for official document.', icon: 'file-text' },
            profile_update: { label: 'Profile Update', note: 'Request update to employee details.', icon: 'id-card' },
            other: { label: 'Other Request', note: 'General HR/admin request.', icon: 'message-square' }
        };

        var els = {
            summary: root.querySelector('[data-rq-summary]'), list: root.querySelector('[data-rq-list]'), toolbar: root.querySelector('[data-rq-toolbar]'), tabs: root.querySelectorAll('[data-rq-tab]'), search: root.querySelector('[data-rq-search]'), type: root.querySelector('[data-rq-type]'), status: root.querySelector('[data-rq-status]'), clear: root.querySelector('[data-rq-clear]'), refresh: root.querySelector('[data-rq-refresh]'), createOpen: root.querySelector('[data-rq-create-open]'), createPanel: root.querySelector('[data-rq-create-panel]'), typePicker: root.querySelector('[data-rq-type-picker]'), typeSearch: root.querySelector('[data-rq-type-search]'), form: root.querySelector('[data-rq-form]'), formTitle: root.querySelector('[data-rq-form-title]'), formNote: root.querySelector('[data-rq-form-note]'), typeReadonly: root.querySelector('[data-rq-type-readonly]'), requestTypeInput: root.querySelector('[data-rq-request-type]'), drawer: root.querySelector('[data-rq-drawer]'), drawerTitle: root.querySelector('[data-rq-drawer-title]'), drawerSubtitle: root.querySelector('[data-rq-drawer-subtitle]'), drawerBody: root.querySelector('[data-rq-drawer-body]'), modal: root.querySelector('[data-rq-review-modal]'), reviewForm: root.querySelector('[data-rq-review-form]'), routeTarget: root.querySelector('[data-rq-route-target]'), reviewerField: root.querySelector('[data-rq-reviewer-field]'), reviewerSelect: root.querySelector('[data-rq-reviewers]'), routeHelp: root.querySelector('[data-rq-route-help]'), routeTitle: root.querySelector('[data-rq-route-title]'), erReferralFields: root.querySelector('[data-rq-er-referral-fields]'), erCaseType: root.querySelector('[data-rq-er-case-type]'), reviewNoteLabel: root.querySelector('[data-rq-review-note-label]'), toast: root.querySelector('[data-rq-toast]')
        };

        function esc(v) { return String(v == null ? '' : v).replace(/[&<>'"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]; }); }
        function num(v) { var n = parseInt(v, 10); return isNaN(n) ? 0 : n; }
        function isLifecycleType(t) { return t === 'hiring_request' || t === 'exit_request'; }
        function isAttendanceCorrectionType(t) { return t === 'attendance_correction'; }
        function isAttendanceWorkbenchType(t) { return t === 'attendance_correction' || t === 'leave' || t === 'overtime'; }
        function isHrCaseIntakeType(t) { return t === 'hr_case_request' || t === 'grievance_request' || t === 'complaint_request'; }
        function isManagedWorkflowType(t) { return isLifecycleType(t) || isHrCaseIntakeType(t) || isAttendanceWorkbenchType(t); }
        function extraMatches(el, type) {
            var raw = String(el.getAttribute('data-extra') || '');
            if (!raw) return false;
            return raw.split(',').map(function(v){ return v.trim(); }).indexOf(type) !== -1;
        }
        function labelType(t) { return (typeMeta[t] && typeMeta[t].label) || String(t || 'other').replace(/_/g, ' ').replace(/\b\w/g, function (m) { return m.toUpperCase(); }); }
        function displayStatusLabel(r) { return r && r.is_mine && r.status === 'cancelled' ? 'Withdrawn' : ((r && (r.status_label || r.status)) || ''); }
        function toast(msg, type) { if (!els.toast) return; els.toast.textContent = msg; els.toast.className = 'rq-toast show ' + (type || ''); clearTimeout(toast.t); toast.t = setTimeout(function(){ els.toast.className = 'rq-toast'; }, 2800); }
        function icon(name) { return '<i data-lucide="' + esc(name) + '"></i>'; }
        function renderLucide() { if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }

        function filteredRows() {
            var rows = state.rows.slice();
            if (state.tab === 'mine') rows = rows.filter(function (r) { return !!r.is_mine; });
            if (state.tab === 'inbox') rows = rows.filter(function (r) { return !!r.is_inbox; });
            if (state.tab === 'archive') rows = rows.filter(function (r) { return r.status !== 'pending'; });
            if (state.summary === 'pending') rows = rows.filter(function (r) { return r.status === 'pending'; });
            if (state.summary === 'mine') rows = rows.filter(function (r) { return !!r.is_mine; });
            if (state.summary === 'assigned') rows = rows.filter(function (r) { return !!r.is_inbox; });
            if (state.summary === 'lifecycle') rows = rows.filter(function (r) { return isLifecycleType(r.request_type); });
            if (state.summary === 'approved') rows = rows.filter(function (r) { return r.status === 'approved'; });
            if (state.summary === 'rejected') rows = rows.filter(function (r) { return r.status === 'rejected' || r.status === 'cancelled'; });
            if (state.type) rows = rows.filter(function (r) { return r.request_type === state.type; });
            if (state.status) rows = rows.filter(function (r) { return r.status === state.status; });
            if (state.search) {
                var s = state.search.toLowerCase();
                rows = rows.filter(function (r) { return [r.title, r.request_code, r.display_name, r.employee_code, r.description, r.request_type_label].join(' ').toLowerCase().indexOf(s) !== -1; });
            }
            return rows;
        }

        function counts() {
            var rows = state.rows;
            return { pending: rows.filter(function(r){return r.status === 'pending';}).length, mine: rows.filter(function(r){return !!r.is_mine;}).length, assigned: rows.filter(function(r){return !!r.is_inbox;}).length, lifecycle: rows.filter(function(r){return isManagedWorkflowType(r.request_type);}).length, approved: rows.filter(function(r){return r.status === 'approved';}).length, rejected: rows.filter(function(r){return r.status === 'rejected' || r.status === 'cancelled';}).length };
        }

        function renderSummary() {
            var c = counts();
            var cards = [
                ['pending', c.pending, 'Pending Review', 'Awaiting action', 'rq-card-pending'],
                ['mine', c.mine, 'My Requests', 'Submitted by me', 'rq-card-mine'],
                ['assigned', c.assigned, 'Assigned Inbox', 'Needs my review', 'rq-card-assigned'],
                ['lifecycle', c.lifecycle, 'Linked Workflows', 'Recruitment · Exit · ER', 'rq-card-lifecycle'],
                ['approved', c.approved, 'Approved', 'Completed', 'rq-card-approved'],
                ['rejected', c.rejected, 'Closed / Rejected', 'Rejected or cancelled', 'rq-card-rejected']
            ];
            els.summary.innerHTML = cards.map(function(card){ return '<button type="button" class="rq-chip-card '+card[4]+' '+(state.summary===card[0]?'active':'')+'" data-rq-summary-key="'+card[0]+'"><strong>'+card[1]+'</strong><span>'+esc(card[2])+'</span><small>'+esc(card[3])+'</small></button>'; }).join('');
        }

        function renderTypeOptions() {
            var html = '<option value="">All types</option>';
            Object.keys(requestTypes).forEach(function (key) { html += '<option value="'+esc(key)+'">'+esc(requestTypes[key])+'</option>'; });
            els.type.innerHTML = html;
        }

        function syncCreateView() {
            var isCreate = state.tab === 'create';
            if (els.createPanel) els.createPanel.hidden = !isCreate;
            if (els.toolbar) els.toolbar.hidden = isCreate;
            if (els.list) els.list.hidden = isCreate;
            if (!isCreate && els.typeSearch && els.typeSearch.value) {
                els.typeSearch.value = '';
            }
        }

        function preferredTypeOrder() {
            return ['leave','overtime','attendance_correction','work_from_home','hiring_request','exit_request','hr_case_request','grievance_request','complaint_request','payroll_query','document_request','profile_update','other'];
        }

        function authorizedTypeKeys() {
            var configured = requestTypes && typeof requestTypes === 'object' ? Object.keys(requestTypes) : [];
            if (!configured.length) {
                return preferredTypeOrder().slice();
            }
            var ordered = [];
            preferredTypeOrder().forEach(function (key) {
                if (configured.indexOf(key) !== -1) ordered.push(key);
            });
            configured.forEach(function (key) {
                if (ordered.indexOf(key) === -1) ordered.push(key);
            });
            return ordered;
        }

        function renderTypePicker() {
            var keys = authorizedTypeKeys();
            var q = els.typeSearch ? String(els.typeSearch.value || '').trim().toLowerCase() : '';
            var html = keys.map(function(key){
                var meta = typeMeta[key] || { label: requestTypes[key] || labelType(key), note: '', icon: 'message-square' };
                var label = requestTypes[key] || meta.label || labelType(key);
                var note = meta.note || '';
                if (q) {
                    var hay = (label + ' ' + note + ' ' + key).toLowerCase();
                    if (hay.indexOf(q) === -1) return '';
                }
                var active = state.currentType === key;
                return '<button type="button" class="rq-type-card '+(active?'active':'')+'" data-rq-type-key="'+esc(key)+'" role="option" aria-selected="'+(active?'true':'false')+'"><span class="rq-type-icon">'+icon(meta.icon || 'message-square')+'</span><span><strong>'+esc(label)+'</strong><small>'+esc(note)+'</small></span></button>';
            }).join('');
            els.typePicker.innerHTML = html || '<div class="rq-empty">No request types match your search.</div>';
            renderLucide();
        }

        function renderList() {
            syncCreateView();
            if (state.tab === 'create') {
                renderTypePicker();
                return;
            }
            var rows = filteredRows();
            if (!rows.length) {
                var emptyMsg = 'No requests found for this view.';
                if (state.tab === 'inbox') emptyMsg = 'No requests need your attention.';
                else if (state.tab === 'mine') emptyMsg = "You haven't submitted any requests yet.";
                else if (state.tab === 'archive') emptyMsg = 'No archived requests.';
                els.list.innerHTML = '<div class="rq-empty">'+esc(emptyMsg)+'</div>';
                return;
            }
            els.list.innerHTML = rows.map(function(r){
                var statusClass = 'rq-badge-' + esc(r.status || 'pending');
                var openLifecycle = isLifecycleType(r.request_type) && r.linked_record_id;
                var openHrCase = isHrCaseIntakeType(r.request_type) && r.linked_record_id && ['hr_cases','employee_relations_v2'].indexOf(String(r.linked_module || '')) !== -1;
                var openAttendanceCorrection = isAttendanceCorrectionType(r.request_type) && r.linked_record_id;
                var canReviewRow = !!r.can_review && r.request_type !== 'exit_request' && !isHrCaseIntakeType(r.request_type) && !isAttendanceWorkbenchType(r.request_type);
                var canConvert = !!r.can_convert_to_exit;
                var canConvertHr = !!r.can_convert_to_hr_case;
                var canOpenErFromExit = !!r.can_open_er_from_exit_request;
                var activeErCaseId = num(r.hr_case_id);
                var cancelledErCaseId = num(r.cancelled_hr_case_id);
                var canReturn = !!r.can_return_for_information;
                var canCancelMine = !!r.is_mine && ['pending','under_intake_review','returned_for_information'].indexOf(r.status) !== -1 && (!r.linked_record_id || isAttendanceCorrectionType(r.request_type));
                var lifecycleLabel = r.request_type === 'exit_request' ? 'Exit' : 'Recruitment';
                var workflowLabel = isAttendanceWorkbenchType(r.request_type) ? 'Attendance Workbench' : (isHrCaseIntakeType(r.request_type) ? 'Employee Relations' : lifecycleLabel);
                var showWorkflowBadge = isManagedWorkflowType(r.request_type) && !r.is_mine;
                var showRoutingBadge = !!r.assignment_label && !r.is_mine;
                var actions = '';
                if (!r.is_mine && (r.request_type === 'leave' || r.request_type === 'overtime')) {
                    actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle="attendance_workbench" data-request-id="'+num(r.id)+'" data-workbench-tab="'+esc(r.request_type)+'">Open Attendance Workbench</button>';
                } else if (openAttendanceCorrection && !r.is_mine) {
                    actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle="attendance_correction" data-record-id="'+num(r.linked_record_id)+'">Open Attendance Workbench</button>';
                } else if (openHrCase && !r.is_mine) {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="'+(String(r.linked_module||'')==='employee_relations_v2'?'er_v2_case':'hr_case')+'" data-record-id="'+num(r.linked_record_id)+'">Open Employee Relations</button>';
                } else if (openLifecycle && r.request_type === 'exit_request' && String(r.linked_module || '') === 'exit_management_v2' && !r.is_mine) {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="exit_v2_case" data-record-id="'+num(r.linked_record_id)+'">Open Exit Case</button>';
                } else if (openLifecycle && r.request_type === 'exit_request' && String(r.linked_module || '') !== 'exit_management_v2') {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="exit_case" data-record-id="'+num(r.linked_record_id)+'">Open Exit Case</button>';
                } else if (openLifecycle) {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="'+esc(r.request_type)+'">Open in '+lifecycleLabel+'</button>';
                }
                if (!r.is_mine && r.request_type === 'exit_request' && activeErCaseId) {
                    actions += '<button type="button" class="rq-btn" data-rq-lifecycle="'+(String(r.hr_case_module||'')==='employee_relations_v2'?'er_v2_case':'hr_case')+'" data-record-id="'+activeErCaseId+'">Open Employee Relations</button>';
                }
                if (canConvert) actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-review="convert_to_exit" data-id="'+num(r.id)+'">Take into Exit Management</button>';
                if (canConvertHr) actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-review="convert_to_hr_case" data-id="'+num(r.id)+'">Take into Employee Relations</button>';
                if (canOpenErFromExit) actions += '<button type="button" class="rq-btn" data-rq-review="open_er_from_exit_request" data-id="'+num(r.id)+'">'+(cancelledErCaseId?'Open replacement ER Case':'Open Employee Relations Case')+'</button>';
                if (canReturn) actions += '<button type="button" class="rq-btn" data-rq-review="return_for_information" data-id="'+num(r.id)+'">Return for Information</button>';
                if (canReviewRow) actions += '<button type="button" class="rq-btn rq-btn-primary" data-rq-review="approve" data-id="'+num(r.id)+'">Approve</button><button type="button" class="rq-btn rq-btn-danger" data-rq-review="reject" data-id="'+num(r.id)+'">Reject</button>';
                if (canCancelMine) actions += '<button type="button" class="rq-btn rq-btn-danger" data-rq-review="cancel" data-id="'+num(r.id)+'">Withdraw Request</button>';
                return '<div class="rq-row" data-rq-open="'+num(r.id)+'"><div class="rq-avatar">'+esc(r.initials || 'RQ')+'</div><div class="rq-row-main"><div class="rq-row-title"><strong>'+esc(r.title)+'</strong><span class="rq-badge '+statusClass+'">'+esc(displayStatusLabel(r))+'</span>'+(showWorkflowBadge?'<span class="rq-badge rq-badge-lifecycle">'+esc(workflowLabel)+'</span>':'')+(showRoutingBadge?'<span class="rq-badge rq-badge-route">'+esc(r.assignment_label)+'</span>':'')+'</div><div class="rq-row-meta"><span>'+esc(r.request_code || '')+'</span><span>'+esc(r.request_type_label || labelType(r.request_type))+'</span><span>'+esc(r.display_name || 'User')+'</span><span>'+esc(r.created_label || '')+'</span></div></div><div class="rq-row-actions">'+actions+'</div></div>';
            }).join('');
            renderLucide();
        }

        function renderAll() { renderSummary(); renderList(); renderLucide(); }


        function fillLookupSelect(selector, rows, firstLabel, formatter) {
            root.querySelectorAll(selector).forEach(function (select) {
                var current = select.value;
                var html = '<option value="">' + esc(firstLabel || 'Select') + '</option>';
                (rows || []).forEach(function (row) {
                    var label = formatter ? formatter(row) : (row.name || row.display_name || row.department_name || row.designation_name || row.branch_name || ('#' + row.id));
                    html += '<option value="' + esc(row.id) + '">' + esc(label) + '</option>';
                });
                select.innerHTML = html;
                if (current) select.value = current;
            });
        }

        function populateLookups() {
            fillLookupSelect('[data-rq-branches]', state.lookups.branches, 'All branches / not decided', function (row) {
                return row.branch_name || row.name || ('Branch #' + row.id);
            });
            fillLookupSelect('[data-rq-departments]', state.lookups.departments, 'Select department', function (row) {
                return row.department_name || row.name || ('Department #' + row.id);
            });
            fillLookupSelect('[data-rq-designations]', state.lookups.designations, 'Select designation', function (row) {
                return row.designation_name || row.name || ('Designation #' + row.id);
            });
            fillLookupSelect('[data-rq-employees]', state.lookups.employees, 'Not specified', function (row) {
                var code = row.employee_code ? (' · ' + row.employee_code) : '';
                var dept = row.department_name ? (' · ' + row.department_name) : '';
                return (row.display_name || row.name || row.employee_code || 'Employee') + code + dept;
            });
            fillLookupSelect('[data-rq-reviewers]', state.lookups.reviewers, 'Select HR reviewer', function (row) {
                var code = row.employee_code ? (' · ' + row.employee_code) : '';
                var dept = row.department_name ? (' · ' + row.department_name) : '';
                var roles = row.role_keys ? (' · ' + String(row.role_keys).replace(/,/g, ', ')) : '';
                return (row.display_name || row.name || ('Reviewer #' + row.id)) + code + dept + roles;
            });
        }

        function appendAuthUrl(url) {
            if (!url) return '';
            try {
                var out = new URL(url, window.location.origin);
                var current = new URLSearchParams(window.location.search || '');
                current.forEach(function(value, key) {
                    if (!out.searchParams.has(key)) out.searchParams.set(key, value);
                });
                return out.toString();
            } catch (e) {
                return url;
            }
        }

        function loadLookupsIfNeeded() {
            if (state.lookupsLoaded || !endpoints.lookups) {
                populateLookups();
                return Promise.resolve(state.lookups);
            }

            return fetch(appendAuthUrl(endpoints.lookups), { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (json) {
                        if (!res.ok || json.success === false) {
                            throw new Error(json.message || 'Unable to load request lookups.');
                        }
                        return json;
                    });
                })
                .then(function (json) {
                    state.lookups = json.data || state.lookups;
                    state.lookupsLoaded = true;
                    populateLookups();
                    return state.lookups;
                })
                .catch(function (err) {
                    toast(err.message || 'Unable to load departments/designations.', 'error');
                    populateLookups();
                    return state.lookups;
                });
        }

        function setType(type) {
            state.currentType = type || 'other';
            els.requestTypeInput.value = state.currentType;
            var meta = typeMeta[state.currentType] || typeMeta.other;
            if (els.formTitle) els.formTitle.textContent = meta.label;
            if (els.formNote) els.formNote.textContent = meta.note;
            if (els.typeReadonly) els.typeReadonly.value = meta.label;
            root.querySelectorAll('[data-extra]').forEach(function(el){ el.hidden = !extraMatches(el, state.currentType); });
            var needsRange = ['leave','work_from_home'].indexOf(state.currentType) !== -1;
            var isExit = state.currentType === 'exit_request';
            var isHrCaseIntake = isHrCaseIntakeType(state.currentType);
            var fromField = root.querySelector('[data-field-from-date]');
            var toField = root.querySelector('[data-field-to-date]');
            if (fromField) fromField.hidden = isExit || !needsRange;
            if (toField) toField.hidden = isExit || !needsRange;
            var periodSection = root.querySelector('[data-section-period]');
            if (periodSection) {
                var showPeriod = (fromField && !fromField.hidden) || (toField && !toField.hidden);
                periodSection.hidden = !showPeriod;
            }
            var extraSection = root.querySelector('[data-section-extra]');
            if (extraSection) {
                var anyExtra = false;
                extraSection.querySelectorAll('[data-extra]').forEach(function(el){
                    if (!el.hidden) anyExtra = true;
                });
                extraSection.hidden = !anyExtra;
            }
            var overtimeHourly = root.querySelector('[data-overtime-hourly]');
            var overtimeType = root.querySelector('[data-rq-field="overtime_type"]');
            if (overtimeHourly) {
                overtimeHourly.hidden = state.currentType !== 'overtime' || (overtimeType && overtimeType.value === 'full_day');
            }
            var leaveSession = root.querySelector('[data-leave-session]');
            if (leaveSession && state.currentType === 'leave') {
                var isHalf = leaveSession.value === 'first_half' || leaveSession.value === 'second_half';
                if (toField) toField.hidden = isHalf;
                if (isHalf) {
                    var fromInput = root.querySelector('[data-rq-field="from_date"]');
                    var toInput = root.querySelector('[data-rq-field="to_date"]');
                    if (fromInput && toInput && fromInput.value) toInput.value = fromInput.value;
                }
            }
            var descLabel = root.querySelector('[data-rq-desc-label]');
            var descInput = root.querySelector('[data-rq-desc-input]');
            if (descLabel) {
                descLabel.textContent = isExit ? 'Reason for resignation' : (isHrCaseIntake ? 'Concern / grievance details' : 'Reason / Details');
            }
            if (descInput) {
                descInput.placeholder = isExit ? 'Why are you resigning?' : (isHrCaseIntake ? 'Describe what happened and the context HR should know. You can provide further details later.' : 'Explain the request clearly');
            }
            if (els.routeTarget && (isExit || state.currentType === 'leave' || state.currentType === 'overtime') && !els.routeTarget.dataset.userTouched) {
                els.routeTarget.value = 'department_manager';
            } else if (els.routeTarget && isHrCaseIntake) {
                els.routeTarget.value = 'hr';
            }
            renderTypePicker();
            syncRouteFields();
            if (state.currentType === 'hiring_request' || state.currentType === 'exit_request' || isHrCaseIntake) {
                loadLookupsIfNeeded();
            }
        }

        function syncRouteFields() {
            var isHrCaseIntake = isHrCaseIntakeType(state.currentType);
            if (els.routeTarget) {
                Array.prototype.forEach.call(els.routeTarget.options || [], function(option) {
                    var allowed = !isHrCaseIntake || option.value === 'hr' || option.value === 'specific_hr';
                    option.hidden = !allowed;
                    option.disabled = !allowed;
                });
                if (isHrCaseIntake && ['hr','specific_hr'].indexOf(els.routeTarget.value) === -1) {
                    els.routeTarget.value = 'hr';
                }
            }
            var target = els.routeTarget ? els.routeTarget.value : 'hr';
            var needsSpecific = target === 'specific_hr';
            if (els.reviewerField) els.reviewerField.hidden = !needsSpecific;
            if (els.routeTitle) els.routeTitle.textContent = isHrCaseIntake ? 'Confidential HR Routing' : 'Routing';
            if (els.routeHelp) {
                var copy = 'Auto HR Queue is visible to HR reviewers. Specific HR Person keeps the request visible only to the selected reviewer and admin.';
                if (isHrCaseIntake) copy = 'Employee Relations concerns are routed only to HR. Choose the HR queue or a specific eligible HR reviewer.';
                if (target === 'specific_hr') copy = 'Only the selected HR reviewer and authorized administrators can view or act on this request.';
                if (!isHrCaseIntake && target === 'department_manager') copy = 'The request will be routed to the requester department manager. Admin can still view it.';
                if (!isHrCaseIntake && target === 'admin') copy = 'The request will be routed directly to admin. Admin can view all requests.';
                els.routeHelp.textContent = copy;
            }
            if (needsSpecific) {
                loadLookupsIfNeeded().then(function () {
                    if (els.reviewerSelect && (!state.lookups.reviewers || !state.lookups.reviewers.length)) {
                        els.reviewerSelect.innerHTML = '<option value="">No HR reviewers found</option>';
                    }
                });
            }
        }

        function readCreatePayload() {
            var payload = { request_type: state.currentType };
            root.querySelectorAll('[data-rq-form] [data-rq-field]').forEach(function(field){ var name = field.getAttribute('name'); if (!name) return; var wrapper = field.closest('[data-extra]'); if (wrapper && !extraMatches(wrapper, state.currentType)) return; if (field.offsetParent === null && !wrapper) return; payload[name] = field.value || ''; });
            if (!payload.title) payload.title = labelType(state.currentType);
            if (!payload.description && payload.reason) payload.description = payload.reason;
            if (payload.request_type === 'attendance_correction' && payload.attendance_date) {
                payload.from_date = payload.attendance_date;
                payload.to_date = payload.attendance_date;
            }
            if (payload.request_type === 'overtime' && payload.overtime_date) {
                payload.from_date = payload.overtime_date;
                payload.to_date = payload.overtime_date;
                if (payload.overtime_type === 'full_day') {
                    payload.requested_overtime_hours = '';
                }
            }
            return payload;
        }

        function request(url, data) {
            return fetch(appendAuthUrl(url), { method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'}, body: JSON.stringify(data || {}) }).then(function(res){ return res.json().catch(function(){ return {}; }).then(function(json){ if (!res.ok || json.success === false) throw new Error(json.message || 'Request failed.'); return json; }); });
        }

        function load() {
            var qs = new URLSearchParams();
            if (state.type) qs.set('request_type', state.type);
            if (state.status) qs.set('status', state.status);
            if (state.search) qs.set('search', state.search);
            var url = appendAuthUrl(endpoints.data || '');
            try {
                var out = new URL(url, window.location.origin);
                qs.forEach(function(value, key) { out.searchParams.set(key, value); });
                url = out.toString();
            } catch (e) {
                url = (endpoints.data || '') + (qs.toString() ? ('?' + qs.toString()) : '');
            }
            return fetch(url, { credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest'} }).then(function(res){ return res.json(); }).then(function(json){ if (json && json.success && json.data) { state.rows = json.data.rows || []; requestTypes = json.data.request_types || requestTypes; renderTypeOptions(); renderAll(); } });
        }

        function lookupLabel(kind, id) {
            var target = num(id);
            if (!target) return '';
            var rows = (state.lookups && state.lookups[kind]) || [];
            var row = rows.find(function(item){ return num(item.id) === target; });
            if (!row) return '';
            if (kind === 'employees' || kind === 'reviewers') return row.display_name || row.name || row.employee_code || '';
            if (kind === 'departments') return row.department_name || row.name || '';
            if (kind === 'designations') return row.designation_name || row.name || '';
            if (kind === 'branches') return row.branch_name || row.name || '';
            return row.name || '';
        }

        function humanizeValue(value) {
            var raw = String(value == null ? '' : value).trim();
            if (!raw) return '';
            return raw.replace(/_/g, ' ').replace(/\b\w/g, function(m){ return m.toUpperCase(); });
        }

        function submittedDetailsHtml(r) {
            var payload = r.payload || {};
            var rows = [];
            function add(label, value) {
                var clean = String(value == null ? '' : value).trim();
                if (!clean || clean === '0') return;
                rows.push('<div class="rq-payload-row"><span>'+esc(label)+'</span><strong>'+esc(clean)+'</strong></div>');
            }

            if (isHrCaseIntakeType(r.request_type)) {
                var subjectId = num(payload.subject_user_id || payload.primary_subject_user_id);
                if (subjectId) add('Person involved', lookupLabel('employees', subjectId) || 'Selected employee');
                else add('Person involved', 'Not specified');
                add('Attachment / reference', payload.attachment_note || payload.attachment_reference);
                return rows.join('');
            }

            var labels = {
                leave_type: 'Leave type', leave_session: 'Leave duration', overtime_type: 'Overtime type', overtime_date: 'Overtime date', requested_overtime_hours: 'Requested OT hours', expected_start_time: 'Expected start', expected_end_time: 'Expected end', attendance_date: 'Correction date', correction_type: 'Correction type',
                requested_check_in: 'Requested check-in', requested_check_out: 'Requested check-out', requested_status: 'Requested status',
                overtime_hours: 'Overtime hours', document_type: 'Document type', payroll_month: 'Payroll month',
                profile_field: 'Profile field', profile_changes: 'Requested changes', correction_area: 'Correction area',
                current_value: 'Current value', requested_value: 'Requested value', work_mode: 'Work mode',
                contact_during_wfh: 'Contact during WFH', attachment_note: 'Attachment / reference', vacancies: 'Vacancies',
                hiring_type: 'Hiring type', employment_type: 'Employment type', required_by_date: 'Required by',
                experience_required: 'Experience required', skills_required: 'Skills required', exit_type: 'Exit type',
                requested_last_working_date: 'Requested last working day', replacement_required: 'Replacement required'
            };
            Object.keys(payload).forEach(function(k){
                if (k === 'submitted_from' || k === 'subject_user_id' || k === 'primary_subject_user_id' || k === 'assigned_to_user_id' || k === 'assigned_to_role_key') return;
                var value = payload[k];
                if (k === 'branch_id') return add('Branch', lookupLabel('branches', value) || (num(value) ? 'Selected branch' : ''));
                if (k === 'department_id') return add('Department', lookupLabel('departments', value) || (num(value) ? 'Selected department' : ''));
                if (k === 'designation_id') return add('Designation', lookupLabel('designations', value) || (num(value) ? 'Selected designation' : ''));
                if (value && typeof value === 'object' && !Array.isArray(value)) {
                    Object.keys(value).forEach(function(nestedKey){ add(humanizeValue(nestedKey), value[nestedKey]); });
                    return;
                }
                var displayValue = Array.isArray(value) ? value.join(', ') : value;
                if (['leave_type','leave_session','overtime_type','correction_type','requested_status','work_mode','hiring_type','employment_type','exit_type','replacement_required'].indexOf(k) !== -1) displayValue = humanizeValue(displayValue);
                add(labels[k] || humanizeValue(k), displayValue);
            });
            return rows.join('');
        }

        function requesterDetailsHtml(r) {
            var parts = [];
            function row(label, value) {
                var clean = String(value == null ? '' : value).trim();
                if (!clean) return;
                parts.push('<div><span>'+esc(label)+'</span><strong>'+esc(clean)+'</strong></div>');
            }
            row('Name', r.display_name);
            row('Employee code', r.employee_code);
            row('Department', r.department_name);
            row('Role', r.designation_name);
            row('Status', displayStatusLabel(r));
            return parts.join('');
        }

        function selfNextStepHtml(r) {
            var copy = 'Your request has been submitted and is waiting for review. You will be contacted if more information is needed.';
            if (isHrCaseIntakeType(r.request_type)) {
                copy = 'Your request has been sent confidentially to HR for review. HR will contact you if more information is needed.';
                if (r.status === 'converted_to_hr_case' || r.converted_message) copy = 'HR has taken this concern into a confidential Employee Relations review. You will be contacted if further information or participation is required.';
            } else if (r.request_type === 'exit_request') {
                copy = 'Your resignation request has been submitted for Manager/HR intake. An Exit case will be created after it is taken into Exit Management.';
                if (r.status === 'converted_to_exit' || r.linked_record_id) copy = 'Your resignation request is now being handled by HR in Exit Management.';
            } else if (r.request_type === 'leave') {
                copy = 'Your leave request is waiting in Attendance Workbench. Approval will apply the leave policy, balance, paid leave / LOP treatment, and attendance result.';
                if (r.status === 'approved') copy = 'Your leave was approved and applied to attendance.';
                if (r.status === 'rejected') copy = 'Your leave request was reviewed and rejected.';
            } else if (r.request_type === 'overtime') {
                copy = 'Your overtime request is waiting for manager/HR authorization. Payable overtime is finalized only after actual attendance is verified.';
                if (r.status === 'approved') copy = 'Your overtime request is authorized. Attendance Workbench will reconcile actual attendance before payable OT is finalized.';
                if (r.status === 'rejected') copy = 'Your overtime request was reviewed and rejected.';
            } else if (isAttendanceCorrectionType(r.request_type)) {
                copy = 'Your attendance correction has been sent directly to Attendance Workbench for review.';
                if (r.status === 'approved') copy = 'Your attendance correction was approved and applied to attendance.';
                if (r.status === 'rejected') copy = 'Your attendance correction was reviewed and rejected. See the request note for the decision.';
                if (r.status === 'cancelled') copy = 'You withdrew this attendance correction request.';
            } else if (r.status === 'returned_for_information') {
                copy = 'More information is required before this request can continue. Review the latest note and update the request as instructed.';
            }
            return '<div class="rq-detail-card"><h4>What happens next</h4><p class="rq-detail-text">'+esc(copy)+'</p></div>';
        }

        function renderRequestDrawer(r) {
            els.drawerTitle.textContent = r.title || 'Request';
            els.drawerSubtitle.textContent = (r.request_code || '') + ' · ' + (r.request_type_label || labelType(r.request_type));
            var payloadHtml = submittedDetailsHtml(r);
            var lifecycleLink = '';
            if (!r.is_mine && (r.request_type === 'leave' || r.request_type === 'overtime')) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="attendance_workbench" data-request-id="'+num(r.id)+'" data-workbench-tab="'+esc(r.request_type)+'">Open Attendance Workbench</button>';
            } else if (!r.is_mine && isAttendanceCorrectionType(r.request_type) && r.linked_record_id) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="attendance_correction" data-record-id="'+num(r.linked_record_id)+'">Open Attendance Workbench</button>';
            } else if (r.request_type === 'exit_request' && r.linked_record_id && String(r.linked_module || '') === 'exit_management_v2' && !r.is_mine) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="exit_v2_case" data-record-id="'+num(r.linked_record_id)+'">Open Exit Case</button>';
            } else if (r.request_type === 'exit_request' && r.linked_record_id && String(r.linked_module || '') !== 'exit_management_v2') {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="exit_case" data-record-id="'+num(r.linked_record_id)+'">Open Exit Case</button>';
            } else if (!r.is_mine && isHrCaseIntakeType(r.request_type) && r.linked_record_id && ['hr_cases','employee_relations_v2'].indexOf(String(r.linked_module || '')) !== -1) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="'+(String(r.linked_module||'')==='employee_relations_v2'?'er_v2_case':'hr_case')+'" data-record-id="'+num(r.linked_record_id)+'">Open Employee Relations</button>';
            } else if (r.request_type === 'hiring_request' && r.linked_record_id) {
                lifecycleLink += '<button type="button" class="rq-btn rq-btn-primary" data-rq-lifecycle-open="hiring_request">Open in Recruitment</button>';
            }
            if (!r.is_mine && r.request_type === 'exit_request' && num(r.hr_case_id)) {
                lifecycleLink += '<button type="button" class="rq-btn" data-rq-lifecycle-open="'+(String(r.hr_case_module||'')==='employee_relations_v2'?'er_v2_case':'hr_case')+'" data-record-id="'+num(r.hr_case_id)+'">Open Employee Relations</button>';
            }
            var canReviewRow = !!r.can_review && r.request_type !== 'exit_request' && !isHrCaseIntakeType(r.request_type) && !isAttendanceWorkbenchType(r.request_type);
            var canConvert = !!r.can_convert_to_exit;
            var canConvertHr = !!r.can_convert_to_hr_case;
            var canOpenErFromExit = !!r.can_open_er_from_exit_request;
            var canReturn = !!r.can_return_for_information;
            var canCancelMine = !!r.is_mine && ['pending','under_intake_review','returned_for_information'].indexOf(r.status) !== -1 && (!r.linked_record_id || isAttendanceCorrectionType(r.request_type));
            var convertedNote = r.converted_message ? '<p class="rq-detail-text">'+esc(r.converted_message)+(r.linked_record_id && !r.is_mine ? ' Linked case is available from this request.' : '')+'</p>' : '';
            var actionHtml = lifecycleLink
                +(canConvert?'<button class="rq-btn rq-btn-primary" data-rq-review="convert_to_exit" data-id="'+num(r.id)+'">Take into Exit Management</button>':'')
                +(canConvertHr?'<button class="rq-btn rq-btn-primary" data-rq-review="convert_to_hr_case" data-id="'+num(r.id)+'">Take into Employee Relations</button>':'')
                +(canOpenErFromExit?'<button class="rq-btn" data-rq-review="open_er_from_exit_request" data-id="'+num(r.id)+'">'+(num(r.cancelled_hr_case_id)?'Open replacement ER Case':'Open Employee Relations Case')+'</button>':'')
                +(canReturn?'<button class="rq-btn" data-rq-review="return_for_information" data-id="'+num(r.id)+'">Return for Information</button>':'')
                +(canReviewRow?'<button class="rq-btn rq-btn-primary" data-rq-review="approve" data-id="'+num(r.id)+'">Approve</button><button class="rq-btn rq-btn-danger" data-rq-review="reject" data-id="'+num(r.id)+'">Reject</button>':'')
                +(canCancelMine?'<button class="rq-btn rq-btn-danger" data-rq-review="cancel" data-id="'+num(r.id)+'">Withdraw Request</button>':'');

            var requesterCard = '<div class="rq-detail-card"><h4>'+(r.is_mine?'Your Request':'Requester')+'</h4><div class="rq-kv">'+requesterDetailsHtml(r)+'</div>'+convertedNote+'</div>';
            var routingCard = r.is_mine
                ? selfNextStepHtml(r)
                : '<div class="rq-detail-card"><h4>Routing</h4><div class="rq-kv"><div><span>Assigned to</span><strong>'+esc(r.assignment_label || 'HR Queue')+'</strong></div><div><span>Reviewer</span><strong>'+esc(r.assigned_to_name || (r.assigned_to_role_key ? humanizeValue(r.assigned_to_role_key) : 'Queue'))+'</strong></div></div></div>';
            var detailsCard = '<div class="rq-detail-card"><h4>Submitted Details</h4><div class="rq-payload">'+(payloadHtml || '<p class="rq-empty-note">No additional details were submitted.</p>')+'</div></div>';
            els.drawerBody.innerHTML = requesterCard+routingCard+'<div class="rq-detail-card"><h4>Description</h4><p class="rq-detail-text">'+esc(r.description || '—')+'</p></div>'+detailsCard+'<div class="rq-detail-card"><h4>Actions</h4><div class="rq-actions">'+(actionHtml || '<p class="rq-empty-note">No available actions for your current role.</p>')+'</div></div>';
            els.drawer.classList.add('open'); els.drawer.setAttribute('aria-hidden','false'); renderLucide();
        }

        function openDrawer(id) {
            var r = state.rows.find(function(row){ return num(row.id) === num(id); });
            if (!r) return;
            var payload = r.payload || {};
            var needsEmployeeLookup = isHrCaseIntakeType(r.request_type) && num(payload.subject_user_id || payload.primary_subject_user_id) > 0;
            var needsOrgLookup = !!(num(payload.branch_id) || num(payload.department_id) || num(payload.designation_id));
            if (!state.lookupsLoaded && (needsEmployeeLookup || needsOrgLookup)) {
                els.drawerTitle.textContent = r.title || 'Request';
                els.drawerSubtitle.textContent = (r.request_code || '') + ' · ' + (r.request_type_label || labelType(r.request_type));
                els.drawerBody.innerHTML = '<div class="rq-empty">Loading request details…</div>';
                els.drawer.classList.add('open'); els.drawer.setAttribute('aria-hidden','false');
                loadLookupsIfNeeded().then(function(){ renderRequestDrawer(r); });
                return;
            }
            renderRequestDrawer(r);
        }

        function closeDrawer() { if (document.activeElement && els.drawer.contains(document.activeElement)) document.activeElement.blur(); els.drawer.classList.remove('open'); els.drawer.setAttribute('aria-hidden','true'); }
        function openReview(id, action) {
            var r = state.rows.find(function(row){return num(row.id)===num(id);});
            if (!r) return;
            var titles = {
                approve: 'Approve Request',
                reject: 'Reject Request',
                cancel: 'Withdraw Request',
                convert_to_exit: 'Take into Exit Management',
                convert_to_hr_case: 'Take into Employee Relations',
                open_er_from_exit_request: 'Open Employee Relations Case',
                return_for_information: 'Return for Information'
            };
            var subs = {
                convert_to_exit: 'Creates an Exit case for review. This is not resignation approval.',
                convert_to_hr_case: 'Creates a governed Employee Relations case from this intake request. This is an intake handoff, not a finding or disciplinary decision.',
                open_er_from_exit_request: 'Opens a separate confidential Employee Relations case. The resignation Request and any Exit case continue independently.',
                return_for_information: 'Ask the employee for more information before conversion.',
                cancel: 'Withdraw this request while it is still in intake. HR will stop processing this intake unless it has already moved into a governed downstream workflow.'
            };
            els.modal.classList.add('open');
            els.modal.setAttribute('aria-hidden','false');
            els.modal.querySelector('[data-rq-review-id]').value = id;
            els.modal.querySelector('[data-rq-review-action]').value = action;
            els.modal.querySelector('[data-rq-review-title]').textContent = titles[action] || (action.charAt(0).toUpperCase()+action.slice(1)+' Request');
            els.modal.querySelector('[data-rq-review-subtitle]').textContent = subs[action] || (r.title || '');
            var erReferral = action === 'open_er_from_exit_request';
            if (els.erReferralFields) els.erReferralFields.hidden = !erReferral;
            if (els.erCaseType) els.erCaseType.value = 'workplace_environment';
            var noteField = els.modal.querySelector('[data-rq-review-note]');
            if (noteField) {
                noteField.value = '';
                noteField.required = erReferral;
                noteField.placeholder = erReferral ? 'Confidential HR intake note. Do not copy this into the Exit reason.' : 'Add a short note for audit trail';
            }
            if (els.reviewNoteLabel) els.reviewNoteLabel.textContent = erReferral ? 'Confidential HR intake note' : 'Note';
        }
        function closeReview() { if (document.activeElement && els.modal.contains(document.activeElement)) document.activeElement.blur(); els.modal.classList.remove('open'); els.modal.setAttribute('aria-hidden','true'); }

        function openLifecycle(type, recordId, requestId, workbenchTab) {
            if (type === 'exit_v2_case') {
                if (recordId && window.sessionStorage) window.sessionStorage.setItem('hrmsExitV2OpenCaseId', String(recordId));
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('exit-management-v2');
                } else {
                    window.location.hash = 'exit-management-v2';
                }
                return;
            }
            if (type === 'exit_case') {
                if (recordId && window.sessionStorage) window.sessionStorage.setItem('hrms_exit_case_id', String(recordId));
                window.location.hash = 'exit-case-overview';
                return;
            }
            if (type === 'exit_request') {
                window.location.hash = 'exit-my-exit';
                return;
            }
            if (type === 'er_v2_case') {
                if (recordId && window.sessionStorage) window.sessionStorage.setItem('hrmsErV2OpenCaseId', String(recordId));
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('employee-relations-v2');
                } else {
                    window.location.hash = 'employee-relations-v2';
                }
                return;
            }
            if (type === 'hr_case') {
                if (recordId && window.sessionStorage) {
                    window.sessionStorage.setItem('hrms.hrCases.openCaseId', String(recordId));
                }
                window.location.hash = 'hr-cases-cases';
                return;
            }
            if (type === 'attendance_workbench') {
                var wbQuery = { request_id: requestId || null, tab: workbenchTab || null };
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('attendance-workbench', wbQuery);
                } else {
                    var wbUrl = new URL(window.location.href);
                    if (requestId) wbUrl.searchParams.set('request_id', String(requestId));
                    if (workbenchTab) wbUrl.searchParams.set('tab', String(workbenchTab));
                    wbUrl.hash = 'attendance-workbench';
                    window.location.href = wbUrl.toString();
                }
                return;
            }
            if (type === 'attendance_correction') {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('attendance-workbench', { correction_id: recordId || null, tab: 'attendance' });
                } else {
                    var url = new URL(window.location.href);
                    if (recordId) url.searchParams.set('correction_id', String(recordId));
                    url.searchParams.set('tab', 'attendance');
                    url.hash = 'attendance-workbench';
                    window.location.href = url.toString();
                }
                return;
            }
            window.location.hash = 'recruitment-hiring-jobs';
        }

        root.addEventListener('click', function(e){
            var summary = e.target.closest('[data-rq-summary-key]'); if (summary) { state.summary = state.summary === summary.dataset.rqSummaryKey ? 'all' : summary.dataset.rqSummaryKey; renderAll(); return; }
            var tab = e.target.closest('[data-rq-tab]'); if (tab) {
                state.tab = tab.dataset.rqTab;
                els.tabs.forEach(function(t){t.classList.toggle('active', t===tab);});
                renderList();
                if (state.tab === 'create') { syncRouteFields(); loadLookupsIfNeeded(); }
                return;
            }
            var typeBtn = e.target.closest('[data-rq-type-key]'); if (typeBtn) { setType(typeBtn.dataset.rqTypeKey); return; }
            if (e.target.closest('[data-rq-refresh]')) {
                load();
                return;
            }
            if (e.target.closest('[data-rq-create-open]')) { state.tab='create'; els.tabs.forEach(function(t){t.classList.toggle('active', t.dataset.rqTab==='create');}); renderList(); syncRouteFields(); loadLookupsIfNeeded(); if (els.createPanel) els.createPanel.scrollIntoView({behavior:'smooth', block:'nearest'}); return; }
            if (e.target.closest('[data-rq-clear]')) { state.search='';state.type='';state.status='';els.search.value='';els.type.value='';els.status.value='';load(); return; }
            var review = e.target.closest('[data-rq-review]'); if (review) { e.stopPropagation(); openReview(review.dataset.id, review.dataset.rqReview); return; }
            var lifecycle = e.target.closest('[data-rq-lifecycle], [data-rq-lifecycle-open]'); if (lifecycle) { e.stopPropagation(); openLifecycle(
                    lifecycle.getAttribute('data-rq-lifecycle') || lifecycle.getAttribute('data-rq-lifecycle-open'),
                    num(lifecycle.getAttribute('data-record-id')),
                    num(lifecycle.getAttribute('data-request-id')),
                    lifecycle.getAttribute('data-workbench-tab') || ''
                ); return; }
            var row = e.target.closest('[data-rq-open]'); if (row) { openDrawer(row.dataset.rqOpen); return; }
            if (e.target.closest('[data-rq-close]')) closeDrawer();
            if (e.target.closest('[data-rq-review-close]')) closeReview();
            if (e.target.closest('[data-rq-reset]')) { els.form.reset(); setType(state.currentType); syncRouteFields(); }
        });

        ['input','change'].forEach(function(evt){
            els.search.addEventListener(evt, function(){ state.search = els.search.value.trim(); renderList(); });
            els.type.addEventListener(evt, function(){ state.type = els.type.value; renderList(); });
            els.status.addEventListener(evt, function(){ state.status = els.status.value; renderList(); });
        });

        if (els.typeSearch) {
            els.typeSearch.addEventListener('input', function(){ renderTypePicker(); });
        }

        if (els.routeTarget) {
            els.routeTarget.addEventListener('change', syncRouteFields);
        }
        var overtimeTypeField = root.querySelector('[data-rq-field="overtime_type"]');
        if (overtimeTypeField) {
            overtimeTypeField.addEventListener('change', function(){ setType(state.currentType); });
        }
        var leaveSessionField = root.querySelector('[data-leave-session]');
        if (leaveSessionField) {
            leaveSessionField.addEventListener('change', function(){ setType(state.currentType); });
        }
        var leaveFromField = root.querySelector('[data-rq-field="from_date"]');
        if (leaveFromField) {
            leaveFromField.addEventListener('change', function(){
                var session = root.querySelector('[data-leave-session]');
                var toInput = root.querySelector('[data-rq-field="to_date"]');
                if (session && toInput && (session.value === 'first_half' || session.value === 'second_half') && leaveFromField.value) {
                    toInput.value = leaveFromField.value;
                }
            });
        }

        els.form.addEventListener('submit', function(e){
            e.preventDefault();
            var btn = root.querySelector('[data-rq-submit]');
            var payload = readCreatePayload();
            if (!payload.description && payload.request_type !== 'hiring_request') { toast('Please enter request details.', 'error'); return; }
            if (payload.request_type === 'overtime' && !payload.overtime_date) { toast('Please select the overtime date.', 'error'); return; }
            if (payload.request_type === 'overtime' && payload.overtime_type === 'hourly' && (!payload.requested_overtime_hours || parseFloat(payload.requested_overtime_hours) <= 0)) { toast('Enter requested overtime hours.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && !payload.attendance_date) { toast('Please select the correction date.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && payload.correction_type === 'missed_check_in' && !payload.requested_check_in) { toast('Enter the requested check-in time.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && payload.correction_type === 'missed_check_out' && !payload.requested_check_out) { toast('Enter the requested check-out time.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && payload.correction_type === 'wrong_time' && !payload.requested_check_in && !payload.requested_check_out) { toast('Enter at least one corrected time.', 'error'); return; }
            if (payload.request_type === 'attendance_correction' && payload.correction_type === 'status_change' && !payload.requested_status) { toast('Select the requested attendance status.', 'error'); return; }
            if (payload.request_type === 'exit_request' && !payload.requested_last_working_date) { toast('Please select the requested last working day.', 'error'); return; }
            if (payload.assigned_to_type === 'specific_hr' && !payload.assigned_to_user_id) { toast('Please select the HR reviewer.', 'error'); return; }
            btn.disabled = true; btn.textContent = 'Submitting...';
            request(endpoints.store || '', payload).then(function(json){ toast(json.message || 'Request submitted.', 'success'); els.form.reset(); setType(state.currentType); syncRouteFields(); state.tab='inbox'; els.tabs.forEach(function(t){t.classList.toggle('active', t.dataset.rqTab==='inbox');}); return load(); }).catch(function(err){ toast(err.message || 'Unable to submit.', 'error'); }).finally(function(){ btn.disabled=false; btn.textContent='Submit Request'; });
        });

        els.reviewForm.addEventListener('submit', function(e){
            e.preventDefault();
            var id = els.modal.querySelector('[data-rq-review-id]').value;
            var action = els.modal.querySelector('[data-rq-review-action]').value;
            var note = els.modal.querySelector('[data-rq-review-note]').value || '';
            var url = action === 'cancel' ? endpoints.cancel
                : (action === 'approve' ? endpoints.approve
                : (action === 'reject' ? endpoints.reject
                : (action === 'convert_to_exit' ? endpoints.convert_to_exit
                : (action === 'convert_to_hr_case' ? endpoints.convert_to_hr_case
                : (action === 'open_er_from_exit_request' ? endpoints.open_er_from_exit_request
                : (action === 'return_for_information' ? endpoints.return_for_information : ''))))));
            if (action === 'open_er_from_exit_request' && !note.trim()) { toast('Add a short confidential HR intake note.', 'error'); return; }
            var reviewPayload = { id:id, request_id:id, note:note, admin_note:note };
            if (action === 'open_er_from_exit_request') reviewPayload.case_type_key = els.erCaseType ? els.erCaseType.value : 'workplace_environment';
            request(url || '', reviewPayload).then(function(json){ toast(json.message || 'Updated.', 'success'); closeReview(); closeDrawer(); return load(); }).catch(function(err){ toast(err.message || 'Unable to update.', 'error'); });
        });

        renderTypeOptions(); renderTypePicker(); setType('leave'); syncRouteFields(); renderAll();
    })();
    </script>
</section>
