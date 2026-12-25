<?php
/**
 * EMS Attendance Corrections partial
 * File: app/Views/Ems/pages/attendance-corrections.php
 *
 * Injected into #appContent by EMS shell JS.
 * Demo data + scoped internal CSS + scoped internal JS.
 * Uses global EMS CSS variables for light/dark mode support.
 */

$departments = $departments ?? ["All Departments", "Marketing", "Engineering", "Product", "Operations", "HR"];
$statuses = $statuses ?? ["All Statuses", "Pending", "Approved", "Rejected"];

$corrections = $corrections ?? [
    [
        "employee" => "Neha Sharma",
        "code" => "EMP2002",
        "department" => "Marketing",
        "date" => "May 21, 2025",
        "type" => "Check-in",
        "before" => "09:45 AM",
        "after" => "09:15 AM",
        "reason" => "Forgot to punch in",
        "status" => "Pending",
        "requested_on" => "May 21, 10:02 AM",
        "avatar" => "NS",
    ],
    [
        "employee" => "Rohan Verma",
        "code" => "EMP1003",
        "department" => "Engineering",
        "date" => "May 20, 2025",
        "type" => "Check-out",
        "before" => "06:10 PM",
        "after" => "05:45 PM",
        "reason" => "Had to leave early",
        "status" => "Approved",
        "requested_on" => "May 20, 04:15 PM",
        "avatar" => "RV",
    ],
    [
        "employee" => "Vikram Joshi",
        "code" => "EMP1005",
        "department" => "Engineering",
        "date" => "May 19, 2025",
        "type" => "Check-in",
        "before" => "10:15 AM",
        "after" => "09:15 AM",
        "reason" => "Device issue",
        "status" => "Pending",
        "requested_on" => "May 19, 11:20 AM",
        "avatar" => "VJ",
    ],
    [
        "employee" => "Kavya Reddy",
        "code" => "EMP1006",
        "department" => "Product",
        "date" => "May 18, 2025",
        "type" => "Check-out",
        "before" => "06:10 PM",
        "after" => "05:50 PM",
        "reason" => "Worked late",
        "status" => "Approved",
        "requested_on" => "May 18, 02:18 PM",
        "avatar" => "KR",
    ],
    [
        "employee" => "Amit Patel",
        "code" => "EMP1007",
        "department" => "Operations",
        "date" => "May 18, 2025",
        "type" => "Check-in",
        "before" => "09:10 AM",
        "after" => "09:00 AM",
        "reason" => "Traffic delay",
        "status" => "Rejected",
        "requested_on" => "May 18, 09:05 AM",
        "avatar" => "AP",
    ],
    [
        "employee" => "Sneha Kapoor",
        "code" => "EMP1008",
        "department" => "HR",
        "date" => "May 16, 2025",
        "type" => "Check-out",
        "before" => "06:00 PM",
        "after" => "05:30 PM",
        "reason" => "Emergency exit",
        "status" => "Approved",
        "requested_on" => "May 16, 03:45 PM",
        "avatar" => "SK",
    ],
];

$totalRequests = 126;
$selected = $corrections[0];
?>

<section class="ems-correction-page" data-ems-correction-page>
    <style>
        /* ─────────────────────────────────────────────────────
           Attendance Corrections — Premium UI Refinement
           Uses EMS global CSS variables (mint theme).
           Zero horizontal overflow on any viewport.
        ───────────────────────────────────────────────────── */
        .ems-correction-page {
            --cor-card: var(--ems-surface);
            --cor-card-soft: var(--ems-surface-soft);
            --cor-control: var(--ems-control-bg);
            --cor-control-hover: var(--ems-control-hover-bg);
            --cor-text: var(--ems-text);
            --cor-text-deep: var(--ems-text-deep);
            --cor-muted: var(--ems-muted);
            --cor-border: var(--ems-border);
            --cor-border-card: var(--ems-border-card);
            --cor-primary: var(--ems-primary);
            --cor-primary-soft: var(--ems-primary-soft);
            --cor-primary-gradient: var(--ems-primary-gradient);
            --cor-green: var(--ems-green);
            --cor-red: var(--ems-red);
            --cor-orange: var(--ems-orange);
            --cor-blue: var(--ems-blue);
            --cor-shadow: var(--ems-shadow-card);
            --cor-shadow-hover: var(--ems-shadow-card-hover);
            --cor-radius-xl: var(--ems-radius-xl);
            --cor-radius-lg: var(--ems-radius-lg);
            --cor-radius-md: var(--ems-radius-md);
            --cor-radius-sm: var(--ems-radius-sm);
            color: var(--cor-text);
            width: 100%;
        }

        .ems-correction-page * { box-sizing: border-box; min-width: 0; }

        /* ── Page head ─────────────────────────────────────── */
        .cor-page-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 20px;
        }

        .cor-title h1 {
            margin: 0;
            color: var(--cor-text-deep);
            font-size: clamp(26px, 3vw, 36px);
            font-weight: 900;
            letter-spacing: -.055em;
            line-height: 1.05;
        }

        .cor-title p {
            margin: 10px 0 0;
            color: var(--cor-muted);
            font-size: 13.5px;
            font-weight: 720;
            line-height: 1.55;
        }

        /* ── Cards ─────────────────────────────────────────── */
        .cor-filter-card,
        .cor-card {
            border: 1px solid var(--cor-border-card);
            border-radius: var(--cor-radius-xl);
            background: var(--cor-card);
            box-shadow: var(--cor-shadow);
        }

        .cor-filter-card {
            padding: 14px;
            margin-bottom: 14px;
        }

        .cor-filter-grid {
            display: grid;
            grid-template-columns: minmax(170px, .85fr) minmax(190px, .95fr) minmax(240px, 1fr) auto;
            gap: 12px;
            align-items: end;
        }

        .cor-field { min-width: 0; }

        .cor-field label {
            display: block;
            margin-bottom: 7px;
            color: var(--cor-muted);
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        /* ── Form controls ─────────────────────────────────── */
        .cor-input,
        .cor-select,
        .cor-btn {
            width: 100%;
            min-height: 42px;
            border: 1px solid var(--ems-border-control);
            border-radius: var(--cor-radius-md);
            background: var(--cor-card);
            color: var(--cor-text-deep);
            padding: 0 13px;
            outline: 0;
            font-size: 12.5px;
            font-weight: 780;
            transition: border-color .18s ease, box-shadow .18s ease, background .18s ease, transform .18s ease;
        }

        .cor-input,
        .cor-select { background: var(--cor-control); }

        .cor-input:focus,
        .cor-select:focus {
            background: var(--cor-card);
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
        }

        .cor-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            cursor: pointer;
            white-space: nowrap;
            font-weight: 850;
        }

        .cor-btn:hover {
            transform: translateY(-1px);
            background: var(--cor-control-hover);
            border-color: var(--ems-border-control-hover);
        }

        .cor-btn-primary {
            border-color: transparent;
            color: #fff;
            background: var(--cor-primary-gradient);
            box-shadow: 0 8px 22px color-mix(in srgb, var(--cor-primary) 22%, transparent);
        }

        .cor-btn-primary:hover {
            background: var(--cor-primary-gradient);
            filter: brightness(1.04);
        }

        .cor-btn svg { width: 16px; height: 16px; stroke-width: 2.2; }

        /* ── Card header ──────────────────────────────────── */
        .cor-card { overflow: hidden; }

        .cor-card-head {
            min-height: 66px;
            padding: 14px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            border-bottom: 1px solid var(--cor-border-card);
        }

        .cor-card-title h2 {
            margin: 0;
            color: var(--cor-text-deep);
            font-size: 16px;
            font-weight: 900;
            letter-spacing: -.035em;
            line-height: 1.15;
        }

        .cor-card-title p {
            margin: 4px 0 0;
            color: var(--cor-muted);
            font-size: 12px;
            font-weight: 720;
        }

        .cor-card-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ── Search + icon buttons ────────────────────────── */
        .cor-search {
            width: min(280px, 36vw);
            height: 40px;
            border: 1px solid var(--ems-border-control);
            border-radius: var(--cor-radius-md);
            background: var(--cor-control);
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 0 12px;
            color: var(--cor-muted);
            transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }

        .cor-search:focus-within {
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
            background: var(--cor-card);
        }

        .cor-search svg { width: 16px; height: 16px; stroke-width: 2.2; flex: 0 0 auto; }

        .cor-search input {
            width: 100%;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--cor-text-deep);
            font-size: 12.5px;
            font-weight: 760;
        }

        .cor-icon-btn {
            width: 40px;
            height: 40px;
            border: 1px solid var(--ems-border-control);
            border-radius: var(--cor-radius-md);
            background: var(--cor-card);
            color: var(--cor-muted);
            display: grid;
            place-items: center;
            cursor: pointer;
            transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
        }

        .cor-icon-btn svg { width: 17px; height: 17px; stroke-width: 2.2; }

        .cor-icon-btn:hover {
            color: var(--cor-primary);
            background: var(--cor-primary-soft);
            border-color: color-mix(in srgb, var(--cor-primary) 22%, var(--ems-border-control));
            transform: translateY(-1px);
        }

        /* ── Table ────────────────────────────────────────── */
        .cor-table-scroll {
            width: 100%;
            overflow-x: hidden !important;
            overflow-y: visible;
        }

        .cor-table {
            width: 100%;
            min-width: 0 !important;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
        }

        .cor-table th {
            background: var(--cor-card-soft);
            color: var(--cor-muted);
            padding: 12px 14px;
            text-align: left;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: .055em;
            text-transform: uppercase;
            border-bottom: 1px solid var(--cor-border-card);
            white-space: nowrap;
        }

        .cor-table td {
            padding: 12px 14px;
            color: var(--cor-text);
            font-size: 12px;
            font-weight: 720;
            line-height: 1.4;
            border-bottom: 1px solid var(--cor-border-card);
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .cor-table tbody tr {
            cursor: pointer;
            transition: background .14s ease;
        }

        .cor-table tbody tr:hover,
        .cor-table tbody tr.is-selected { background: var(--cor-card-soft); }
        .cor-table tbody tr.is-selected { box-shadow: inset 3px 0 0 var(--cor-primary); }
        .cor-table tbody tr:last-child td { border-bottom: 0; }

        /* Column widths (9 columns) */
        .cor-table th:nth-child(1), .cor-table td:nth-child(1) { width: 19%; }
        .cor-table th:nth-child(2), .cor-table td:nth-child(2) { width: 10%; }
        .cor-table th:nth-child(3), .cor-table td:nth-child(3) { width: 8%; }
        .cor-table th:nth-child(4), .cor-table td:nth-child(4) { width: 8%; }
        .cor-table th:nth-child(5), .cor-table td:nth-child(5) { width: 8%; }
        .cor-table th:nth-child(6), .cor-table td:nth-child(6) { width: 17%; }
        .cor-table th:nth-child(7), .cor-table td:nth-child(7) { width: 9%; }
        .cor-table th:nth-child(8), .cor-table td:nth-child(8) { width: 11%; }
        .cor-table th:nth-child(9), .cor-table td:nth-child(9) { width: 10%; }

        /* ── Person cell ──────────────────────────────────── */
        .cor-person {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .cor-person > div { min-width: 0; }

        .cor-avatar {
            width: 36px;
            height: 36px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            color: #fff;
            background: var(--cor-primary-gradient);
            font-size: 11px;
            font-weight: 900;
            letter-spacing: .01em;
            box-shadow: inset 0 0 0 3px color-mix(in srgb, #fff 50%, transparent),
                        0 6px 14px color-mix(in srgb, var(--cor-primary) 22%, transparent);
        }

        .cor-person strong {
            display: block;
            color: var(--cor-text-deep);
            font-size: 12.5px;
            font-weight: 900;
            letter-spacing: -.005em;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .cor-person small {
            display: block;
            margin-top: 3px;
            color: var(--cor-muted);
            font-size: 10.5px;
            font-weight: 720;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* ── Status pills ─────────────────────────────────── */
        .cor-status {
            min-height: 26px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 10px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 900;
            letter-spacing: .005em;
            border: 1px solid transparent;
            white-space: nowrap;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .cor-status.pending {
            color: var(--cor-orange);
            background: color-mix(in srgb, var(--cor-orange) 13%, transparent);
            border-color: color-mix(in srgb, var(--cor-orange) 24%, transparent);
        }

        .cor-status.approved {
            color: var(--cor-green);
            background: color-mix(in srgb, var(--cor-green) 11%, transparent);
            border-color: color-mix(in srgb, var(--cor-green) 22%, transparent);
        }

        .cor-status.rejected {
            color: var(--cor-red);
            background: color-mix(in srgb, var(--cor-red) 11%, transparent);
            border-color: color-mix(in srgb, var(--cor-red) 22%, transparent);
        }

        /* ── Row actions ──────────────────────────────────── */
        .cor-row-actions {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .cor-action-btn {
            width: 32px;
            height: 32px;
            border: 1px solid var(--ems-border-control);
            border-radius: var(--cor-radius-sm);
            background: var(--cor-card);
            display: grid;
            place-items: center;
            cursor: pointer;
            transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
        }

        .cor-action-btn svg { width: 15px; height: 15px; stroke-width: 2.3; }

        .cor-action-btn.approve { color: var(--cor-green); }
        .cor-action-btn.reject { color: var(--cor-red); }
        .cor-action-btn.view { color: var(--cor-muted); }

        .cor-action-btn.approve:hover {
            background: color-mix(in srgb, var(--cor-green) 12%, transparent);
            border-color: color-mix(in srgb, var(--cor-green) 24%, transparent);
            transform: translateY(-1px);
        }

        .cor-action-btn.reject:hover {
            background: color-mix(in srgb, var(--cor-red) 12%, transparent);
            border-color: color-mix(in srgb, var(--cor-red) 24%, transparent);
            transform: translateY(-1px);
        }

        .cor-action-btn.view:hover {
            background: var(--cor-primary-soft);
            color: var(--cor-primary);
            border-color: color-mix(in srgb, var(--cor-primary) 24%, var(--ems-border-control));
            transform: translateY(-1px);
        }

        /* ── Footer + pagination ──────────────────────────── */
        .cor-table-footer {
            min-height: 58px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            border-top: 1px solid var(--cor-border-card);
        }

        .cor-footer-info {
            color: var(--cor-muted);
            font-size: 12.5px;
            font-weight: 720;
        }

        .cor-pagination {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .cor-page-btn {
            width: 36px;
            height: 36px;
            border: 1px solid transparent;
            border-radius: var(--cor-radius-sm);
            background: transparent;
            color: var(--cor-text);
            display: grid;
            place-items: center;
            font-size: 12.5px;
            font-weight: 900;
            cursor: pointer;
            transition: background .14s ease, color .14s ease, border-color .14s ease, transform .14s ease;
        }

        .cor-page-btn:hover { background: var(--cor-card-soft); }

        .cor-page-btn.active {
            color: #fff;
            background: var(--cor-primary-gradient);
            border-color: transparent;
            box-shadow: 0 6px 14px color-mix(in srgb, var(--cor-primary) 22%, transparent);
        }

        .cor-page-btn.bordered {
            border-color: var(--ems-border-control);
            background: var(--cor-card);
        }

        .cor-page-btn.bordered:hover {
            border-color: var(--ems-border-control-hover);
            background: var(--cor-control-hover);
        }

        .cor-page-btn svg { width: 16px; height: 16px; stroke-width: 2.2; }

        /* ── Detail grid ──────────────────────────────────── */
        .cor-detail-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(320px, .95fr);
            gap: 14px;
            margin-top: 14px;
        }

        .cor-detail-body { padding: 18px 20px 22px; }

        .cor-selected-summary {
            display: grid;
            grid-template-columns: 62px repeat(6, minmax(0, 1fr));
            gap: 14px;
            align-items: center;
            margin-bottom: 20px;
        }

        .cor-big-avatar {
            width: 58px;
            height: 58px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            color: #fff;
            background: var(--cor-primary-gradient);
            font-size: 16px;
            font-weight: 900;
            letter-spacing: .005em;
            box-shadow: inset 0 0 0 4px color-mix(in srgb, #fff 50%, transparent),
                        0 10px 22px color-mix(in srgb, var(--cor-primary) 22%, transparent);
        }

        .cor-detail-field { min-width: 0; }

        .cor-detail-field span {
            display: block;
            color: var(--cor-muted);
            font-size: 10px;
            font-weight: 900;
            margin-bottom: 6px;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .cor-detail-field strong {
            display: block;
            color: var(--cor-text-deep);
            font-size: 12.5px;
            font-weight: 900;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .cor-detail-panel {
            border: 1px solid var(--cor-border-card);
            border-radius: var(--cor-radius-lg);
            background: var(--cor-card-soft);
            padding: 16px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .cor-detail-panel-item {
            min-height: 56px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-right: 14px;
            border-right: 1px solid var(--cor-border-card);
            min-width: 0;
        }

        .cor-detail-panel-item:last-child {
            border-right: 0;
            padding-right: 0;
        }

        .cor-detail-panel-item > div { min-width: 0; }

        .cor-detail-panel-item svg {
            width: 18px;
            height: 18px;
            color: var(--cor-muted);
            flex: 0 0 auto;
            stroke-width: 2.2;
        }

        .cor-detail-panel-item span {
            display: block;
            color: var(--cor-muted);
            font-size: 10px;
            font-weight: 900;
            margin-bottom: 5px;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .cor-detail-panel-item strong {
            display: block;
            color: var(--cor-text-deep);
            font-size: 12.5px;
            font-weight: 900;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        /* ── Audit / timeline ─────────────────────────────── */
        .cor-audit-body { padding: 18px 20px 20px; }

        .cor-timeline {
            position: relative;
            display: grid;
            gap: 18px;
            margin-bottom: 18px;
        }

        .cor-timeline::before {
            content: "";
            position: absolute;
            left: 10px;
            top: 10px;
            bottom: 10px;
            width: 2px;
            background: var(--cor-border-card);
        }

        .cor-time-item {
            position: relative;
            display: grid;
            grid-template-columns: 24px 1fr;
            gap: 12px;
        }

        .cor-time-dot {
            position: relative;
            z-index: 1;
            width: 20px;
            height: 20px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            background: var(--cor-card);
            box-shadow: 0 0 0 2px var(--cor-card);
        }

        .cor-time-dot::after {
            content: "";
            width: 12px;
            height: 12px;
            border-radius: 999px;
            background: var(--cor-primary);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--cor-primary) 18%, transparent);
        }

        .cor-time-item.muted .cor-time-dot::after {
            background: var(--cor-muted);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--cor-muted) 18%, transparent);
        }

        .cor-time-copy { min-width: 0; }

        .cor-time-copy span {
            display: block;
            color: var(--cor-muted);
            font-size: 10.5px;
            font-weight: 900;
            margin-bottom: 5px;
            letter-spacing: .025em;
            text-transform: uppercase;
        }

        .cor-time-copy strong {
            display: block;
            color: var(--cor-text-deep);
            font-size: 12.5px;
            font-weight: 800;
            line-height: 1.5;
        }

        /* ── Note box ─────────────────────────────────────── */
        .cor-note-box {
            display: grid;
            gap: 10px;
        }

        .cor-note-box textarea {
            width: 100%;
            min-height: 84px;
            resize: vertical;
            border: 1px solid var(--ems-border-control);
            border-radius: var(--cor-radius-md);
            background: var(--cor-control);
            color: var(--cor-text-deep);
            padding: 12px 14px;
            outline: 0;
            font-size: 12.5px;
            font-weight: 720;
            line-height: 1.55;
            transition: border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }

        .cor-note-box textarea:focus {
            background: var(--cor-card);
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
        }

        .cor-note-box .cor-btn {
            width: auto;
            justify-self: end;
            min-width: 124px;
        }

        /* ── Empty + toast ────────────────────────────────── */
        .cor-empty {
            display: none;
            margin: 18px;
            padding: 28px;
            border: 1px dashed var(--cor-border-card);
            border-radius: var(--cor-radius-lg);
            background: var(--cor-card-soft);
            color: var(--cor-muted);
            text-align: center;
            font-size: 13px;
            font-weight: 820;
        }

        .cor-toast {
            position: fixed;
            right: 26px;
            bottom: 26px;
            z-index: 9999;
            max-width: min(360px, calc(100vw - 40px));
            padding: 13px 16px;
            border-radius: var(--cor-radius-lg);
            background: var(--cor-text-deep);
            color: var(--cor-card);
            box-shadow: 0 20px 50px color-mix(in srgb, var(--cor-text-deep) 30%, transparent);
            font-size: 12.5px;
            font-weight: 850;
            opacity: 0;
            transform: translateY(10px);
            pointer-events: none;
            transition: opacity .2s ease, transform .2s ease;
        }

        .cor-toast.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ── Responsive ───────────────────────────────────── */
        @media (max-width: 1280px) {
            .cor-detail-grid { grid-template-columns: 1fr; }
            .cor-selected-summary { grid-template-columns: 62px repeat(3, minmax(0, 1fr)); }
            .cor-table th:nth-child(8), .cor-table td:nth-child(8) { display: none; }
            .cor-table th:nth-child(1), .cor-table td:nth-child(1) { width: 22%; }
            .cor-table th:nth-child(6), .cor-table td:nth-child(6) { width: 19%; }
        }

        @media (max-width: 980px) {
            .cor-filter-grid { grid-template-columns: 1fr 1fr; }
            .cor-filter-grid > button { grid-column: 1 / -1; }

            .cor-card-head {
                align-items: flex-start;
                flex-direction: column;
                gap: 12px;
            }

            .cor-card-actions { width: 100%; }
            .cor-search { width: 100%; }

            .cor-table-footer {
                align-items: stretch;
                flex-direction: column;
                gap: 10px;
            }

            .cor-table th:nth-child(4), .cor-table td:nth-child(4),
            .cor-table th:nth-child(5), .cor-table td:nth-child(5) { display: none; }
            .cor-table th:nth-child(1), .cor-table td:nth-child(1) { width: 26%; }
            .cor-table th:nth-child(6), .cor-table td:nth-child(6) { width: 22%; }
            .cor-table th:nth-child(9), .cor-table td:nth-child(9) { width: 14%; }
        }

        @media (max-width: 720px) {
            .cor-filter-grid,
            .cor-selected-summary,
            .cor-detail-panel { grid-template-columns: 1fr; }

            .cor-selected-summary .cor-big-avatar { justify-self: start; }

            .cor-detail-panel-item {
                border-right: 0;
                border-bottom: 1px solid var(--cor-border-card);
                padding-right: 0;
                padding-bottom: 12px;
            }

            .cor-detail-panel-item:last-child {
                border-bottom: 0;
                padding-bottom: 0;
            }

            .cor-pagination { flex-wrap: wrap; }

            .cor-table th:nth-child(3), .cor-table td:nth-child(3),
            .cor-table th:nth-child(6), .cor-table td:nth-child(6) { display: none; }
            .cor-table th:nth-child(1), .cor-table td:nth-child(1) { width: 34%; }
            .cor-table th:nth-child(2), .cor-table td:nth-child(2) { width: 18%; }
            .cor-table th:nth-child(7), .cor-table td:nth-child(7) { width: 18%; }
            .cor-table th:nth-child(9), .cor-table td:nth-child(9) { width: 30%; }

            .cor-toast { left: 16px; right: 16px; bottom: 16px; max-width: none; }
        }
    </style>

    <div class="cor-page-head">
        <div class="cor-title">
            <h1>Attendance Corrections</h1>
            <p>Review and manage attendance correction requests.</p>
        </div>
    </div>

    <article class="cor-filter-card">
        <div class="cor-filter-grid">
            <div class="cor-field">
                <label>Status</label>
                <select class="cor-select" data-cor-filter="status">
                    <?php foreach ($statuses as $status): ?>
                        <option value="<?= esc($status); ?>"><?= esc($status); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="cor-field">
                <label>Department</label>
                <select class="cor-select" data-cor-filter="department">
                    <?php foreach ($departments as $department): ?>
                        <option value="<?= esc($department); ?>"><?= esc($department); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="cor-field">
                <label>Date Range</label>
                <input type="text" class="cor-input" value="May 1, 2025 - May 31, 2025" data-cor-filter="date">
            </div>

            <button type="button" class="cor-btn" data-cor-action="filters">
                <i data-lucide="list-filter"></i>
                Filters
            </button>
        </div>
    </article>

    <article class="cor-card">
        <div class="cor-card-head">
            <div class="cor-card-title">
                <h2>Correction Requests</h2>
            </div>

            <div class="cor-card-actions">
                <label class="cor-search">
                    <i data-lucide="search"></i>
                    <input type="search" placeholder="Search requests..." data-cor-filter="search">
                </label>

                <button type="button" class="cor-icon-btn" data-cor-action="refresh" title="Refresh">
                    <i data-lucide="refresh-cw"></i>
                </button>

                <button type="button" class="cor-icon-btn" data-cor-action="download" title="Download">
                    <i data-lucide="download"></i>
                </button>
            </div>
        </div>

        <div class="cor-table-scroll">
            <table class="cor-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Before</th>
                        <th>After</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Requested On</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody data-cor-table-body>
                    <?php foreach ($corrections as $index => $item): ?>
                        <?php
                            $statusClass = strtolower($item["status"]);
                            $search = strtolower(implode(" ", [
                                $item["employee"], $item["code"], $item["department"], $item["date"],
                                $item["type"], $item["before"], $item["after"], $item["reason"], $item["status"], $item["requested_on"],
                            ]));
                        ?>
                        <tr
                            data-cor-row
                            data-index="<?= (int) $index; ?>"
                            data-status="<?= esc($item["status"]); ?>"
                            data-department="<?= esc($item["department"]); ?>"
                            data-search="<?= esc($search); ?>"
                            class="<?= $index === 0 ? "is-selected" : ""; ?>"
                        >
                            <td>
                                <div class="cor-person">
                                    <div class="cor-avatar"><?= esc($item["avatar"]); ?></div>
                                    <div>
                                        <!-- added this for user profile popup //start -->
                                        <strong class="hrms-user-profile-link" data-hrms-profile-user-name="<?= esc($item["employee"]); ?>"><?= esc($item["employee"]); ?></strong>
                                        <!-- end -->
                                        <small><?= esc($item["code"]); ?> • <?= esc($item["department"]); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= esc($item["date"]); ?></td>
                            <td><?= esc($item["type"]); ?></td>
                            <td><?= esc($item["before"]); ?></td>
                            <td><?= esc($item["after"]); ?></td>
                            <td><?= esc($item["reason"]); ?></td>
                            <td><span class="cor-status <?= esc($statusClass); ?>"><?= esc($item["status"]); ?></span></td>
                            <td><?= esc($item["requested_on"]); ?></td>
                            <td>
                                <div class="cor-row-actions">
                                    <button type="button" class="cor-action-btn approve" data-cor-action="approve" data-index="<?= (int) $index; ?>" title="Approve">
                                        <i data-lucide="check"></i>
                                    </button>
                                    <button type="button" class="cor-action-btn reject" data-cor-action="reject" data-index="<?= (int) $index; ?>" title="Reject">
                                        <i data-lucide="x"></i>
                                    </button>
                                    <button type="button" class="cor-action-btn view" data-cor-action="view" data-index="<?= (int) $index; ?>" title="View">
                                        <i data-lucide="eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="cor-empty" data-cor-empty>No correction requests found for the selected filters.</div>
        </div>

        <footer class="cor-table-footer">
            <div class="cor-footer-info" data-cor-footer-info>
                Showing 1 to <?= count($corrections); ?> of <?= (int) $totalRequests; ?> requests
            </div>

            <div class="cor-pagination">
                <button type="button" class="cor-page-btn bordered" data-cor-page="prev" aria-label="Previous page">
                    <i data-lucide="chevron-left"></i>
                </button>
                <button type="button" class="cor-page-btn active" data-cor-page="1">1</button>
                <button type="button" class="cor-page-btn" data-cor-page="2">2</button>
                <button type="button" class="cor-page-btn" data-cor-page="3">3</button>
                <span class="cor-page-btn">...</span>
                <button type="button" class="cor-page-btn" data-cor-page="21">21</button>
                <button type="button" class="cor-page-btn bordered" data-cor-page="next" aria-label="Next page">
                    <i data-lucide="chevron-right"></i>
                </button>
            </div>
        </footer>
    </article>

    <div class="cor-detail-grid">
        <article class="cor-card">
            <div class="cor-card-head">
                <div class="cor-card-title">
                    <h2>Request Details</h2>
                </div>
            </div>

            <div class="cor-detail-body">
                <div class="cor-selected-summary">
                    <div class="cor-big-avatar" data-detail-avatar><?= esc($selected["avatar"]); ?></div>

                    <div class="cor-detail-field">
                        <span>Employee</span>
                        <!-- added this for user profile popup //start -->
                        <strong data-detail-employee class="hrms-user-profile-link" data-hrms-profile-user-name="<?= esc($selected["employee"]); ?>"><?= esc($selected["employee"]); ?><br><small><?= esc($selected["code"]); ?> • <?= esc($selected["department"]); ?></small></strong>
                        <!-- end -->
                    </div>

                    <div class="cor-detail-field">
                        <span>Date</span>
                        <strong data-detail-date><?= esc($selected["date"]); ?></strong>
                    </div>

                    <div class="cor-detail-field">
                        <span>Type</span>
                        <strong data-detail-type><?= esc($selected["type"]); ?></strong>
                    </div>

                    <div class="cor-detail-field">
                        <span>Before</span>
                        <strong data-detail-before><?= esc($selected["before"]); ?></strong>
                    </div>

                    <div class="cor-detail-field">
                        <span>After</span>
                        <strong data-detail-after><?= esc($selected["after"]); ?></strong>
                    </div>

                    <div class="cor-detail-field">
                        <span>Reason</span>
                        <strong data-detail-reason><?= esc($selected["reason"]); ?></strong>
                    </div>
                </div>

                <div class="cor-detail-panel">
                    <div class="cor-detail-panel-item">
                        <i data-lucide="clock-3"></i>
                        <div>
                            <span>Requested On</span>
                            <strong data-detail-requested><?= esc($selected["requested_on"]); ?></strong>
                        </div>
                    </div>

                    <div class="cor-detail-panel-item">
                        <i data-lucide="activity"></i>
                        <div>
                            <span>Current Status</span>
                            <strong><span class="cor-status pending" data-detail-status><?= esc($selected["status"]); ?></span></strong>
                        </div>
                    </div>

                    <div class="cor-detail-panel-item">
                        <i data-lucide="user-round"></i>
                        <div>
                            <span>Requested By</span>
                            <strong data-detail-requested-by><?= esc($selected["employee"]); ?> (Employee)</strong>
                        </div>
                    </div>
                </div>
            </div>
        </article>

        <article class="cor-card">
            <div class="cor-card-head">
                <div class="cor-card-title">
                    <h2>Audit Notes</h2>
                </div>
            </div>

            <div class="cor-audit-body">
                <div class="cor-timeline" data-cor-timeline>
                    <div class="cor-time-item">
                        <div class="cor-time-dot"></div>
                        <div class="cor-time-copy">
                            <span>May 21, 2025 10:02 AM</span>
                            <strong>Neha Sharma (Employee) submitted the correction request.</strong>
                        </div>
                    </div>

                    <div class="cor-time-item muted">
                        <div class="cor-time-dot"></div>
                        <div class="cor-time-copy">
                            <span>May 21, 2025 10:15 AM</span>
                            <strong>Arjun Mehta (Company Admin) reviewed the request.</strong>
                        </div>
                    </div>
                </div>

                <div class="cor-note-box">
                    <textarea placeholder="Add an internal note..." data-cor-note></textarea>
                    <button type="button" class="cor-btn cor-btn-primary" data-cor-action="save-note">Save Note</button>
                </div>
            </div>
        </article>
    </div>

    <div class="cor-toast" data-cor-toast></div>

    <script>
        (function () {
            const root = document.currentScript.closest("[data-ems-correction-page]");
            if (!root) return;

            const corrections = <?= json_encode(array_values($corrections)); ?>;

            const statusFilter = root.querySelector('[data-cor-filter="status"]');
            const departmentFilter = root.querySelector('[data-cor-filter="department"]');
            const searchInput = root.querySelector('[data-cor-filter="search"]');
            const emptyState = root.querySelector("[data-cor-empty]");
            const footerInfo = root.querySelector("[data-cor-footer-info]");
            const toast = root.querySelector("[data-cor-toast]");
            const totalRequests = <?= (int) $totalRequests; ?>;

            function showToast(message) {
                if (!toast) return;

                toast.textContent = message;
                toast.classList.add("is-visible");

                clearTimeout(root.__corToastTimer);
                root.__corToastTimer = setTimeout(function () {
                    toast.classList.remove("is-visible");
                }, 2200);
            }

            function normalize(value) {
                return String(value || "").toLowerCase().trim();
            }

            function filterRows() {
                const status = statusFilter ? statusFilter.value : "All Statuses";
                const department = departmentFilter ? departmentFilter.value : "All Departments";
                const query = searchInput ? normalize(searchInput.value) : "";
                let visibleCount = 0;

                root.querySelectorAll("[data-cor-row]").forEach(function (row) {
                    const rowStatus = row.dataset.status || "";
                    const rowDepartment = row.dataset.department || "";
                    const rowSearch = row.dataset.search || "";

                    const show =
                        (status === "All Statuses" || rowStatus === status) &&
                        (department === "All Departments" || rowDepartment === department) &&
                        (!query || rowSearch.includes(query));

                    row.style.display = show ? "" : "none";
                    if (show) visibleCount += 1;
                });

                if (emptyState) {
                    emptyState.style.display = visibleCount ? "none" : "block";
                }

                if (footerInfo) {
                    footerInfo.textContent = visibleCount
                        ? "Showing 1 to " + visibleCount + " of " + totalRequests + " requests"
                        : "Showing 0 requests";
                }
            }

            function setStatusClass(el, status) {
                if (!el) return;
                el.classList.remove("pending", "approved", "rejected");
                el.classList.add(normalize(status));
                el.textContent = status;
            }

            function selectRequest(index) {
                const item = corrections[index];
                if (!item) return;

                root.querySelectorAll("[data-cor-row]").forEach(function (row) {
                    row.classList.toggle("is-selected", row.dataset.index === String(index));
                });

                const detailAvatar = root.querySelector("[data-detail-avatar]");
                const detailEmployee = root.querySelector("[data-detail-employee]");
                const detailDate = root.querySelector("[data-detail-date]");
                const detailType = root.querySelector("[data-detail-type]");
                const detailBefore = root.querySelector("[data-detail-before]");
                const detailAfter = root.querySelector("[data-detail-after]");
                const detailReason = root.querySelector("[data-detail-reason]");
                const detailRequested = root.querySelector("[data-detail-requested]");
                const detailStatus = root.querySelector("[data-detail-status]");
                const detailRequestedBy = root.querySelector("[data-detail-requested-by]");
                const timeline = root.querySelector("[data-cor-timeline]");

                if (detailAvatar) detailAvatar.textContent = item.avatar;
                // added this for user profile popup //start
                if (detailEmployee) {
                    detailEmployee.dataset.hrmsProfileUserName = item.employee || '';
                    detailEmployee.innerHTML = item.employee + "<br><small>" + item.code + " • " + item.department + "</small>";
                }
                // end
                if (detailDate) detailDate.textContent = item.date;
                if (detailType) detailType.textContent = item.type;
                if (detailBefore) detailBefore.textContent = item.before;
                if (detailAfter) detailAfter.textContent = item.after;
                if (detailReason) detailReason.textContent = item.reason;
                if (detailRequested) detailRequested.textContent = item.requested_on;
                if (detailRequestedBy) detailRequestedBy.textContent = item.employee + " (Employee)";
                setStatusClass(detailStatus, item.status);

                if (timeline) {
                    timeline.innerHTML =
                        '<div class="cor-time-item">' +
                            '<div class="cor-time-dot"></div>' +
                            '<div class="cor-time-copy">' +
                                '<span>' + item.requested_on + '</span>' +
                                '<strong>' + item.employee + ' (Employee) submitted the correction request.</strong>' +
                            '</div>' +
                        '</div>' +
                        '<div class="cor-time-item muted">' +
                            '<div class="cor-time-dot"></div>' +
                            '<div class="cor-time-copy">' +
                                '<span>' + item.date + '</span>' +
                                '<strong>Company Admin reviewed the request.</strong>' +
                            '</div>' +
                        '</div>';
                }
            }

            [statusFilter, departmentFilter].forEach(function (field) {
                if (field) field.addEventListener("change", filterRows);
            });

            if (searchInput) {
                searchInput.addEventListener("input", filterRows);
            }

            root.querySelectorAll("[data-cor-row]").forEach(function (row) {
                row.addEventListener("click", function () {
                    selectRequest(Number(row.dataset.index || 0));
                });
            });

            root.querySelectorAll("[data-cor-action]").forEach(function (button) {
                button.addEventListener("click", function (event) {
                    const action = button.dataset.corAction || "";
                    const index = button.dataset.index;

                    if (["approve", "reject", "view"].includes(action)) {
                        event.stopPropagation();
                        selectRequest(Number(index || 0));
                    }

                    if (action === "approve") {
                        showToast("Demo approval action. Connect API later.");
                        return;
                    }

                    if (action === "reject") {
                        showToast("Demo rejection action. Connect API later.");
                        return;
                    }

                    if (action === "view") {
                        showToast("Request details loaded below.");
                        return;
                    }

                    if (action === "refresh") {
                        filterRows();
                        showToast("Correction requests refreshed.");
                        return;
                    }

                    if (action === "download") {
                        showToast("Demo download action. Connect export API later.");
                        return;
                    }

                    if (action === "filters") {
                        filterRows();
                        showToast("Filters applied.");
                        return;
                    }

                    if (action === "save-note") {
                        const note = root.querySelector("[data-cor-note]");
                        if (note && note.value.trim()) {
                            showToast("Internal note saved in demo mode.");
                            note.value = "";
                        } else {
                            showToast("Please enter a note before saving.");
                        }
                    }
                });
            });

            root.querySelectorAll("[data-cor-page]").forEach(function (button) {
                button.addEventListener("click", function () {
                    const page = button.dataset.corPage;
                    if (!page || page === "prev" || page === "next") {
                        showToast("Pagination demo action.");
                        return;
                    }

                    root.querySelectorAll("[data-cor-page]").forEach(function (item) {
                        item.classList.remove("active");
                    });

                    button.classList.add("active");
                    showToast("Page " + page + " selected in demo mode.");
                });
            });

            filterRows();
            selectRequest(0);

            if (window.lucide) {
                lucide.createIcons();
            }
        })();
    </script>
</section>