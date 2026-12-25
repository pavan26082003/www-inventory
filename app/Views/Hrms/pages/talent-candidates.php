<?php if (!function_exists('tmc_e')) { function tmc_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } } ?>
<section class="tmc-page"
    data-endpoint="<?= site_url('hrms/admin/talent/candidates') ?>"
    data-lookups-endpoint="<?= site_url('hrms/admin/talent/lookups') ?>"
    data-create-endpoint="<?= site_url('hrms/admin/talent/candidates/create') ?>"
    data-move-endpoint="<?= site_url('hrms/admin/talent/candidates/move-stage') ?>"
    data-reject-endpoint="<?= site_url('hrms/admin/talent/candidates/reject') ?>">

    <style>
        .tmc-page {
            --tmc-bg: var(--ems-surface);
            --tmc-soft: var(--ems-surface-soft);
            --tmc-control: var(--ems-control-bg);
            --tmc-hover: var(--ems-control-hover-bg);
            --tmc-text: var(--ems-text);
            --tmc-deep: var(--ems-text-deep);
            --tmc-muted: var(--ems-muted);
            --tmc-border: var(--ems-border-card);
            --tmc-border-soft: var(--ems-border-soft);
            --tmc-primary: var(--ems-primary);
            --tmc-primary-soft: var(--ems-primary-soft);
            --tmc-shadow: var(--ems-shadow-card);
            --tmc-focus: var(--ems-shadow-focus);
            --tmc-radius: 14px;
            --tmc-radius-sm: 11px;
            color: var(--tmc-text);
            display: grid;
            gap: 16px;
        }

        .tmc-page * { box-sizing: border-box; }

        .tmc-subnav {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px;
            border: 1px solid var(--tmc-border);
            border-radius: 16px;
            background: var(--tmc-soft);
            overflow: auto;
            scrollbar-width: none;
        }
        .tmc-subnav::-webkit-scrollbar { display: none; }
        .tmc-subnav a {
            height: 34px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0 11px;
            border-radius: 11px;
            color: var(--tmc-muted);
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            text-decoration: none;
            flex: 0 0 auto;
        }
        .tmc-subnav a.active {
            background: var(--tmc-bg);
            color: var(--tmc-primary);
            box-shadow: var(--tmc-shadow);
        }
        .tmc-subnav svg { width: 15px; height: 15px; }

        .tmc-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .tmc-title {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }
        .tmc-title-icon,
        .tmc-row-avatar,
        .tmc-stat-icon {
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            background: var(--tmc-primary-soft);
            color: var(--tmc-primary);
            border: 1px solid color-mix(in srgb, var(--tmc-primary) 16%, transparent);
        }
        .tmc-title-icon {
            width: 38px;
            height: 38px;
            border-radius: 12px;
        }
        .tmc-title-icon svg,
        .tmc-btn svg,
        .tmc-icon-btn svg,
        .tmc-chip svg,
        .tmc-stat-icon svg { width: 16px; height: 16px; }
        .tmc-title h1 {
            margin: 0;
            color: var(--tmc-deep);
            font-size: clamp(22px, 2.3vw, 30px);
            line-height: 1.05;
            font-weight: 600;
            letter-spacing: -0.035em;
        }
        .tmc-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }
        .tmc-btn,
        .tmc-icon-btn,
        .tmc-row-action {
            border: 1px solid var(--ems-border-control);
            background: var(--tmc-bg);
            color: var(--tmc-deep);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            text-decoration: none;
            transition: background .18s ease, border-color .18s ease, transform .18s ease, box-shadow .18s ease;
        }
        .tmc-btn {
            min-height: 38px;
            border-radius: 12px;
            padding: 0 13px;
            font-size: 12.5px;
            font-weight: 600;
        }
        .tmc-btn.primary {
            border-color: transparent;
            background: var(--ems-primary-gradient);
            color: #fff;
        }
        .tmc-btn:hover,
        .tmc-icon-btn:hover,
        .tmc-row-action:hover {
            background: var(--tmc-hover);
            border-color: var(--ems-border-control-hover);
            transform: translateY(-1px);
        }
        .tmc-btn.primary:hover { background: var(--ems-primary-gradient); }
        .tmc-icon-btn {
            width: 36px;
            height: 36px;
            border-radius: 12px;
        }

        .tmc-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(220px, 1fr));
            gap: 14px;
        }
        .tmc-stat {
            --tmc-stat-accent: var(--tmc-primary);
            --tmc-stat-card-bg: color-mix(in srgb, var(--tmc-stat-accent) 4%, var(--tmc-bg));
            --tmc-stat-card-border: color-mix(in srgb, var(--tmc-stat-accent) 18%, var(--tmc-border));
            --tmc-stat-chip-bg: color-mix(in srgb, var(--tmc-stat-accent) 13%, var(--tmc-bg));
            --tmc-stat-chip-border: color-mix(in srgb, var(--tmc-stat-accent) 20%, var(--tmc-border));
            min-width: 0;
            display: grid;
            grid-template-columns: 48px 1fr;
            align-items: center;
            gap: 14px;
            min-height: 86px;
            padding: 16px 18px;
            border: 1px solid var(--tmc-stat-card-border);
            border-radius: 14px;
            background: var(--tmc-stat-card-bg);
            box-shadow: var(--tmc-shadow);
            cursor: pointer;
            text-align: left;
            transition: border-color .18s ease, background .18s ease, box-shadow .18s ease, transform .18s ease;
        }
        .tmc-stat:hover {
            border-color: color-mix(in srgb, var(--tmc-stat-accent) 30%, var(--tmc-border));
            background: color-mix(in srgb, var(--tmc-stat-accent) 6%, var(--tmc-bg));
            transform: translateY(-1px);
            box-shadow: var(--ems-shadow-card-hover);
        }
        .tmc-stat.active {
            border-color: color-mix(in srgb, var(--tmc-stat-accent) 34%, var(--tmc-border));
            box-shadow: inset 4px 0 0 color-mix(in srgb, var(--tmc-stat-accent) 65%, transparent), var(--tmc-shadow);
            background: color-mix(in srgb, var(--tmc-stat-accent) 7%, var(--tmc-bg));
        }
        .tmc-stat.total { --tmc-stat-accent: var(--ems-primary); }
        .tmc-stat.review { --tmc-stat-accent: var(--ems-orange); }
        .tmc-stat.interview { --tmc-stat-accent: var(--ems-blue); }
        .tmc-stat.selected { --tmc-stat-accent: var(--ems-green); }
        .tmc-stat.former { --tmc-stat-accent: var(--ems-purple); }
        .tmc-stat.rejected { --tmc-stat-accent: var(--ems-red); }
        .tmc-stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            background: var(--tmc-stat-chip-bg);
            border: 1px solid var(--tmc-stat-chip-border);
            color: var(--tmc-stat-accent);
            font-size: 13px;
            font-weight: 650;
            line-height: 1;
        }
        .tmc-stat-icon svg {
            width: 18px;
            height: 18px;
            stroke-width: 2.1;
        }
        .tmc-stat-copy {
            min-width: 0;
            display: grid;
            gap: 4px;
        }
        .tmc-stat-title {
            display: flex;
            align-items: baseline;
            gap: 8px;
            min-width: 0;
        }
        .tmc-stat-title strong {
            color: var(--tmc-deep);
            font-size: 13.5px;
            line-height: 1.15;
            font-weight: 600;
            letter-spacing: -0.018em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .tmc-stat-subtitle {
            display: block;
            color: var(--tmc-muted);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.35;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .tmc-panel {
            min-width: 0;
            padding: 14px;
            border: 1px solid var(--tmc-border);
            border-radius: 16px;
            background: var(--tmc-bg);
            box-shadow: var(--tmc-shadow);
            overflow: hidden;
        }
        .tmc-panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        .tmc-panel-head h2 {
            margin: 0;
            color: var(--tmc-deep);
            font-size: 15px;
            font-weight: 600;
            letter-spacing: -0.02em;
        }
        .tmc-count {
            min-width: 26px;
            height: 24px;
            padding: 0 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--tmc-primary-soft);
            color: var(--tmc-primary);
            font-size: 11px;
            font-weight: 600;
        }

        .tmc-filters {
            display: grid;
            grid-template-columns: minmax(240px, 1.3fr) repeat(4, minmax(145px, .75fr));
            gap: 9px;
        }
        .tmc-field { display: grid; gap: 5px; color: var(--tmc-muted); font-size: 11.5px; font-weight: 600; }
        .tmc-input,
        .tmc-select,
        .tmc-textarea {
            width: 100%;
            border: 1px solid var(--ems-border-control);
            border-radius: 12px;
            background: var(--tmc-control);
            color: var(--tmc-deep);
            outline: none;
            font-size: 12.5px;
            font-weight: 500;
        }
        .tmc-input,
        .tmc-select { min-height: 39px; padding: 0 11px; }
        .tmc-textarea { min-height: 84px; padding: 10px 11px; resize: vertical; }
        .tmc-input:focus,
        .tmc-select:focus,
        .tmc-textarea:focus { border-color: var(--ems-border-focus); box-shadow: var(--tmc-focus); background: var(--tmc-bg); }

        .tmc-stage-tabs {
            display: flex;
            gap: 6px;
            overflow: auto;
            padding-bottom: 2px;
            scrollbar-width: none;
        }
        .tmc-stage-tabs::-webkit-scrollbar { display: none; }
        .tmc-stage-tab {
            height: 34px;
            padding: 0 11px;
            border: 1px solid var(--tmc-border);
            border-radius: 999px;
            background: var(--tmc-soft);
            color: var(--tmc-muted);
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
        }
        .tmc-stage-tab.active { background: var(--tmc-bg); color: var(--tmc-primary); border-color: var(--ems-border-focus); box-shadow: var(--tmc-focus); }

        .tmc-list-wrap { overflow: hidden; border: 1px solid var(--tmc-border); border-radius: var(--tmc-radius); background: var(--tmc-bg); }
        .tmc-list-head,
        .tmc-row {
            display: grid;
            grid-template-columns: minmax(260px, 1.25fr) minmax(170px, .9fr) 128px 118px 130px 86px;
            gap: 12px;
            align-items: center;
        }
        .tmc-list-head {
            min-height: 42px;
            padding: 0 14px;
            background: var(--tmc-soft);
            border-bottom: 1px solid var(--tmc-border);
            color: var(--tmc-muted);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .02em;
        }
        .tmc-list { display: grid; }
        .tmc-row {
            min-height: 74px;
            padding: 12px 14px;
            border-bottom: 1px solid var(--tmc-border-soft);
            background: var(--tmc-bg);
            cursor: pointer;
            transition: background .16s ease;
        }
        .tmc-row:last-child { border-bottom: 0; }
        .tmc-row:hover { background: var(--tmc-hover); }
        .tmc-person { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .tmc-row-avatar {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            color: var(--tmc-primary);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .tmc-main { min-width: 0; }
        .tmc-main strong { display: block; color: var(--tmc-deep); font-size: 13.5px; line-height: 1.25; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tmc-main small { display: block; margin-top: 4px; color: var(--tmc-muted); font-size: 12px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tmc-meta-inline { display: flex; flex-wrap: wrap; gap: 6px; min-width: 0; }
        .tmc-chip {
            min-height: 24px;
            padding: 4px 8px;
            border-radius: 999px;
            background: color-mix(in srgb, var(--c, var(--tmc-primary)) 11%, var(--tmc-bg));
            color: var(--c, var(--tmc-primary));
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 11px;
            font-weight: 600;
            line-height: 1;
            text-transform: capitalize;
            max-width: 100%;
        }
        .tmc-chip.green { --c: var(--ems-green); }
        .tmc-chip.orange { --c: var(--ems-orange); }
        .tmc-chip.red { --c: var(--ems-red); }
        .tmc-chip.blue { --c: var(--ems-blue); }
        .tmc-chip.purple { --c: var(--ems-purple); }
        .tmc-chip.muted { --c: var(--tmc-muted); }
        .tmc-row-actions { display: flex; justify-content: flex-end; gap: 6px; }
        .tmc-row-action { height: 32px; min-width: 64px; padding: 0 10px; border-radius: 10px; font-size: 11.5px; font-weight: 600; }
        .tmc-empty { padding: 20px; border: 1px dashed var(--tmc-border); border-radius: var(--tmc-radius); background: var(--tmc-soft); color: var(--tmc-muted); font-size: 13px; font-weight: 500; text-align: center; }
        .tmc-state { display: grid; place-items: center; min-height: 160px; }

        .tmc-overlay {
            position: fixed;
            inset: 0;
            z-index: 1600;
            display: none;
            background: var(--ems-backdrop-bg);
            backdrop-filter: blur(3px);
        }
        .tmc-overlay.open { display: block; }
        .tmc-drawer {
            position: fixed;
            top: 0;
            right: 0;
            z-index: 1610;
            width: min(520px, 100%);
            height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--tmc-bg);
            border-left: 1px solid var(--tmc-border);
            box-shadow: -22px 0 55px rgba(15, 35, 29, .18);
            transform: translateX(105%);
            transition: transform .22s ease;
        }
        .tmc-drawer.open { transform: translateX(0); }
        .tmc-drawer-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 18px;
            border-bottom: 1px solid var(--tmc-border);
        }
        .tmc-drawer-body { padding: 18px; overflow: auto; display: grid; gap: 14px; }
        .tmc-info-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .tmc-info { padding: 11px; border: 1px solid var(--tmc-border); border-radius: 12px; background: var(--tmc-soft); }
        .tmc-info span { display: block; color: var(--tmc-muted); font-size: 11px; font-weight: 600; }
        .tmc-info strong { display: block; margin-top: 5px; color: var(--tmc-deep); font-size: 13px; font-weight: 600; word-break: break-word; }
        .tmc-drawer-actions { display: flex; flex-wrap: wrap; gap: 8px; }

        .tmc-modal {
            position: fixed;
            inset: 0;
            z-index: 1700;
            display: none;
            place-items: center;
            padding: 20px;
            background: var(--ems-backdrop-bg);
            backdrop-filter: blur(3px);
        }
        .tmc-modal.open { display: grid; }
        .tmc-modal-card {
            width: min(760px, 100%);
            max-height: min(740px, calc(100vh - 34px));
            overflow: auto;
            background: var(--tmc-bg);
            border: 1px solid var(--tmc-border);
            border-radius: 16px;
            box-shadow: 0 22px 70px rgba(15, 35, 29, .22);
        }
        .tmc-modal-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            border-bottom: 1px solid var(--tmc-border);
        }
        .tmc-modal-head h2 { margin: 0; color: var(--tmc-deep); font-size: 18px; font-weight: 600; letter-spacing: -.02em; }
        .tmc-modal-body { padding: 16px; }
        .tmc-form { display: grid; gap: 11px; }
        .tmc-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .tmc-form-actions { display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap; padding-top: 4px; }


        /* Candidate refinement layer */
        .tmc-page {
            gap: 18px;
        }

        .tmc-subnav {
            padding: 6px;
            gap: 6px;
            border-radius: 15px;
        }

        .tmc-head {
            padding: 16px;
            border: 1px solid var(--tmc-border);
            border-radius: 16px;
            background:
                radial-gradient(circle at 96% 0%, color-mix(in srgb, var(--ems-primary) 9%, transparent) 0 24%, transparent 25%),
                linear-gradient(135deg, color-mix(in srgb, var(--tmc-bg) 94%, var(--ems-primary) 6%), var(--tmc-bg));
            box-shadow: var(--tmc-shadow);
        }

        .tmc-grid {
            gap: 12px;
        }

        .tmc-stat {
            min-height: 92px;
            padding: 16px;
            border-radius: 13px;
        }

        .tmc-stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            line-height: 1;
        }

        .tmc-stat-title strong {
            font-weight: 600;
            letter-spacing: -0.015em;
        }

        .tmc-stat-subtitle {
            line-height: 1.35;
        }

        .tmc-panel {
            padding: 16px;
            border-radius: 16px;
        }

        .tmc-panel-head {
            margin-bottom: 14px;
        }

        .tmc-stage-tabs {
            padding: 4px;
            gap: 7px;
            border: 1px solid var(--tmc-border);
            border-radius: 14px;
            background: var(--tmc-soft);
        }

        .tmc-stage-tab {
            border-radius: 11px;
            border-color: transparent;
            background: transparent;
        }

        .tmc-stage-tab.active {
            background: var(--tmc-bg);
            border-color: var(--tmc-border);
            box-shadow: var(--tmc-shadow);
        }

        .tmc-filters {
            gap: 10px;
            padding: 12px;
            border: 1px solid var(--tmc-border-soft);
            border-radius: 14px;
            background: color-mix(in srgb, var(--tmc-soft) 82%, transparent);
        }

        .tmc-list-wrap {
            margin-top: 14px;
            border-radius: 15px;
            background: color-mix(in srgb, var(--tmc-bg) 96%, var(--ems-primary) 4%);
        }

        .tmc-list-head {
            min-height: 44px;
            padding: 0 16px;
        }

        .tmc-row {
            min-height: 78px;
            padding: 13px 16px;
            background: var(--tmc-bg);
        }

        .tmc-row:hover {
            background: color-mix(in srgb, var(--tmc-hover) 78%, var(--tmc-bg));
        }

        .tmc-row-avatar {
            background:
                linear-gradient(135deg, color-mix(in srgb, var(--tmc-primary) 15%, var(--tmc-bg)), var(--tmc-primary-soft));
        }

        .tmc-form-section {
            display: grid;
            gap: 10px;
            padding: 13px;
            border: 1px solid var(--tmc-border-soft);
            border-radius: 14px;
            background: color-mix(in srgb, var(--tmc-soft) 84%, transparent);
        }

        .tmc-form-section-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            color: var(--tmc-deep);
            font-size: 12px;
            font-weight: 650;
            letter-spacing: -0.01em;
        }

        .tmc-form-section-title span {
            color: var(--tmc-muted);
            font-size: 11px;
            font-weight: 500;
        }

        .tmc-modal-body {
            background:
                radial-gradient(circle at 100% 0%, color-mix(in srgb, var(--ems-primary) 7%, transparent), transparent 26%),
                var(--tmc-bg);
        }

        .tmc-drawer-head {
            background:
                linear-gradient(135deg, color-mix(in srgb, var(--tmc-soft) 85%, var(--ems-primary) 15%), var(--tmc-bg));
        }


        @media (max-width: 1280px) {
            .tmc-grid { grid-template-columns: repeat(3, minmax(150px, 1fr)); }
            .tmc-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .tmc-filters .wide { grid-column: 1 / -1; }
            .tmc-list-head { display: none; }
            .tmc-row {
                grid-template-columns: minmax(0, 1fr) auto;
                grid-template-areas:
                    "person action"
                    "job job"
                    "stage stage"
                    "source exp";
                align-items: start;
            }
            .tmc-row .person-cell { grid-area: person; }
            .tmc-row .job-cell { grid-area: job; }
            .tmc-row .stage-cell { grid-area: stage; }
            .tmc-row .source-cell { grid-area: source; }
            .tmc-row .experience-cell { grid-area: exp; }
            .tmc-row .action-cell { grid-area: action; }
        }
        @media (max-width: 760px) {
            .tmc-head { align-items: flex-start; flex-direction: column; }
            .tmc-actions, .tmc-actions .tmc-btn { width: 100%; }
            .tmc-grid, .tmc-filters, .tmc-form-grid, .tmc-info-grid { grid-template-columns: 1fr; }
            .tmc-panel { padding: 12px; }
            .tmc-row { padding: 12px; grid-template-columns: 1fr; grid-template-areas: "person" "job" "stage" "source" "exp" "action"; }
            .tmc-row-actions { justify-content: stretch; }
            .tmc-row-action { width: 100%; }
            .tmc-drawer { width: 100%; }
        }
    </style>

    <nav class="tmc-subnav" aria-label="Talent Management navigation">
        <a data-route="talent-overview" href="#talent-overview"><i data-lucide="layout-dashboard"></i><span>Overview</span></a>
        <a data-route="talent-hiring-requests" href="#talent-hiring-requests"><i data-lucide="send"></i><span>Hiring</span></a>
        <a data-route="talent-job-openings" href="#talent-job-openings"><i data-lucide="briefcase-business"></i><span>Jobs</span></a>
        <a data-route="talent-candidates" href="#talent-candidates" class="active"><i data-lucide="users"></i><span>Candidates</span></a>
        <a data-route="talent-interviews" href="#talent-interviews"><i data-lucide="calendar-days"></i><span>Interviews</span></a>
        <a data-route="talent-offers" href="#talent-offers"><i data-lucide="file-check-2"></i><span>Offers</span></a>
        <a data-route="talent-onboarding" href="#talent-onboarding"><i data-lucide="user-plus"></i><span>Onboarding</span></a>
        <a data-route="talent-public-forms" href="#talent-public-forms"><i data-lucide="link"></i><span>Public Forms</span></a>
        <a data-route="talent-exit-management" href="#talent-exit-management"><i data-lucide="log-out"></i><span>Exit</span></a>
    </nav>

    <header class="tmc-head">
        <div class="tmc-title">
            <span class="tmc-title-icon"><i data-lucide="users"></i></span>
            <h1>Talent Candidates</h1>
        </div>
        <div class="tmc-actions">
            <button type="button" class="tmc-btn primary" data-open-create><i data-lucide="user-plus"></i> Add Candidate</button>
            <button type="button" class="tmc-btn" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
    </header>

    <section class="tmc-grid" data-summary></section>

    <section class="tmc-panel">
        <div class="tmc-panel-head">
            <h2>Candidate Workspace</h2>
            <span class="tmc-count" data-visible-count>0</span>
        </div>
        <div class="tmc-stage-tabs" data-stage-tabs></div>
        <div class="tmc-filters" style="margin-top:12px;">
            <label class="tmc-field wide">Search
                <input class="tmc-input" type="search" data-search placeholder="Search name, email, mobile, company">
            </label>
            <label class="tmc-field">Job
                <select class="tmc-select" data-job-filter><option value="">All jobs</option></select>
            </label>
            <label class="tmc-field">Source
                <select class="tmc-select" data-source-filter>
                    <option value="">All sources</option>
                    <option value="public_form">Public form</option>
                    <option value="manual">Manual</option>
                    <option value="import">Import</option>
                    <option value="referral">Referral</option>
                    <option value="walk_in">Walk-in</option>
                    <option value="consultancy">Consultancy</option>
                    <option value="other">Other</option>
                </select>
            </label>
            <label class="tmc-field">Former employee
                <select class="tmc-select" data-former-filter>
                    <option value="">All</option>
                    <option value="1">Former / rehire</option>
                    <option value="0">New applicants</option>
                </select>
            </label>
            <label class="tmc-field">Sort
                <select class="tmc-select" data-sort>
                    <option value="recent">Recent first</option>
                    <option value="name">Name A-Z</option>
                    <option value="experience">Experience high-low</option>
                </select>
            </label>
        </div>
    </section>

    <section class="tmc-panel">
        <div class="tmc-list-wrap">
            <div class="tmc-list-head">
                <span>Candidate</span>
                <span>Applied job</span>
                <span>Stage</span>
                <span>Source</span>
                <span>Experience</span>
                <span></span>
            </div>
            <div class="tmc-list" data-candidate-list></div>
        </div>
    </section>

    <div class="tmc-overlay" data-overlay aria-hidden="true"></div>
    <aside class="tmc-drawer" data-drawer aria-hidden="true">
        <div class="tmc-drawer-head">
            <div class="tmc-person">
                <span class="tmc-row-avatar" data-drawer-avatar>--</span>
                <div class="tmc-main">
                    <strong data-drawer-name>Candidate</strong>
                    <small data-drawer-sub>Details</small>
                </div>
            </div>
            <button type="button" class="tmc-icon-btn" data-close-drawer aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <div class="tmc-drawer-body">
            <div class="tmc-meta-inline" data-drawer-badges></div>
            <div class="tmc-info-grid" data-drawer-info></div>
            <div class="tmc-panel" style="box-shadow:none;">
                <div class="tmc-panel-head"><h2>Actions</h2></div>
                <div class="tmc-drawer-actions" data-drawer-actions></div>
            </div>
            <div class="tmc-panel" style="box-shadow:none;">
                <div class="tmc-panel-head"><h2>Notes</h2></div>
                <div class="tmc-empty" data-drawer-notes>No notes available.</div>
            </div>
        </div>
    </aside>

    <div class="tmc-modal" data-create-modal aria-hidden="true">
        <div class="tmc-modal-card">
            <div class="tmc-modal-head">
                <h2>Add Candidate</h2>
                <button type="button" class="tmc-icon-btn" data-close-create aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="tmc-modal-body">
                <form class="tmc-form" data-create-form>
                    <section class="tmc-form-section">
                        <div class="tmc-form-section-title">Candidate identity <span>Basic contact and role information</span></div>
                        <div class="tmc-form-grid">
                            <label class="tmc-field">Full name
                                <input class="tmc-input" name="display_name" required placeholder="Candidate full name">
                            </label>
                            <label class="tmc-field">Job opening
                                <select class="tmc-select" name="job_id" data-create-job-select><option value="">Select job</option></select>
                            </label>
                            <label class="tmc-field">Email
                                <input class="tmc-input" type="email" name="email" placeholder="candidate@example.com">
                            </label>
                            <label class="tmc-field">Mobile
                                <input class="tmc-input" name="mobile" placeholder="Mobile number">
                            </label>
                        </div>
                    </section>

                    <section class="tmc-form-section">
                        <div class="tmc-form-section-title">Source and experience <span>How this candidate reached HR</span></div>
                        <div class="tmc-form-grid">
                            <label class="tmc-field">Source
                                <select class="tmc-select" name="source">
                                    <option value="manual">Manual</option>
                                    <option value="public_form">Public form</option>
                                    <option value="referral">Referral</option>
                                    <option value="walk_in">Walk-in</option>
                                    <option value="consultancy">Consultancy</option>
                                    <option value="import">Import</option>
                                    <option value="other">Other</option>
                                </select>
                            </label>
                            <label class="tmc-field">Total experience
                                <input class="tmc-input" type="number" step="0.1" min="0" name="total_experience_years" placeholder="Years">
                            </label>
                            <label class="tmc-field">Current company
                                <input class="tmc-input" name="current_company" placeholder="Current / previous company">
                            </label>
                            <label class="tmc-field">Expected CTC
                                <input class="tmc-input" type="number" min="0" name="expected_ctc" placeholder="Annual CTC">
                            </label>
                        </div>
                    </section>

                    <section class="tmc-form-section">
                        <div class="tmc-form-section-title">Screening note <span>Optional internal note</span></div>
                        <label class="tmc-field">Notes
                            <textarea class="tmc-textarea" name="notes" placeholder="Add a short screening note"></textarea>
                        </label>
                    </section>

                    <div class="tmc-form-actions">
                        <button type="button" class="tmc-btn" data-close-create>Cancel</button>
                        <button type="submit" class="tmc-btn primary" data-create-submit>Save Candidate</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="tmc-modal" data-action-modal aria-hidden="true">
        <div class="tmc-modal-card" style="width:min(520px,100%);">
            <div class="tmc-modal-head">
                <h2 data-action-title>Update Candidate</h2>
                <button type="button" class="tmc-icon-btn" data-close-action aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="tmc-modal-body">
                <form class="tmc-form" data-action-form>
                    <input type="hidden" name="candidate_id" data-action-candidate-id>
                    <div data-stage-wrap>
                        <label class="tmc-field">Move to stage
                            <select class="tmc-select" name="candidate_status" data-action-stage></select>
                        </label>
                    </div>
                    <div data-reject-wrap hidden>
                        <label class="tmc-field">Rejection reason
                            <textarea class="tmc-textarea" name="reason" data-action-reason placeholder="Add a short reason"></textarea>
                        </label>
                    </div>
                    <div class="tmc-form-actions">
                        <button type="button" class="tmc-btn" data-close-action>Cancel</button>
                        <button type="submit" class="tmc-btn primary" data-action-submit>Confirm</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    (function () {
        'use strict';

        var root = document.currentScript.closest('.tmc-page');
        if (!root) return;

        var state = {
            rows: [],
            lookups: {},
            activeStage: '',
            activeId: 0
        };

        var endpoints = {
            list: root.getAttribute('data-endpoint') || '',
            lookups: root.getAttribute('data-lookups-endpoint') || '',
            create: root.getAttribute('data-create-endpoint') || '',
            move: root.getAttribute('data-move-endpoint') || '',
            reject: root.getAttribute('data-reject-endpoint') || ''
        };

        var stages = [
            ['','All'],
            ['new','New'],
            ['screening','Screening'],
            ['shortlisted','Shortlisted'],
            ['interview','Interview'],
            ['selected','Selected'],
            ['offered','Offered'],
            ['offer_accepted','Offer Accepted'],
            ['onboarding','Onboarding'],
            ['hired','Hired'],
            ['rejected','Rejected'],
            ['withdrawn','Withdrawn']
        ];

        var nextStages = {
            new: [['screening','Move to Screening'], ['shortlisted','Shortlist']],
            screening: [['shortlisted','Shortlist'], ['interview','Move to Interview']],
            shortlisted: [['interview','Move to Interview'], ['selected','Mark Selected']],
            interview: [['selected','Mark Selected']],
            selected: [],
            offered: [],
            offer_accepted: [],
            onboarding: [],
            hired: [],
            rejected: [['screening','Reopen to Screening']],
            withdrawn: [['screening','Reopen to Screening']]
        };

        var els = {
            summary: root.querySelector('[data-summary]'),
            tabs: root.querySelector('[data-stage-tabs]'),
            list: root.querySelector('[data-candidate-list]'),
            visibleCount: root.querySelector('[data-visible-count]'),
            search: root.querySelector('[data-search]'),
            jobFilter: root.querySelector('[data-job-filter]'),
            sourceFilter: root.querySelector('[data-source-filter]'),
            formerFilter: root.querySelector('[data-former-filter]'),
            sort: root.querySelector('[data-sort]'),
            overlay: root.querySelector('[data-overlay]'),
            drawer: root.querySelector('[data-drawer]'),
            createModal: root.querySelector('[data-create-modal]'),
            createForm: root.querySelector('[data-create-form]'),
            actionModal: root.querySelector('[data-action-modal]'),
            actionForm: root.querySelector('[data-action-form]')
        };

        root.querySelector('[data-open-create]').addEventListener('click', openCreateModal);
        root.querySelector('[data-refresh]').addEventListener('click', loadAll);
        root.querySelectorAll('[data-close-create]').forEach(function (btn) { btn.addEventListener('click', closeCreateModal); });
        root.querySelectorAll('[data-close-action]').forEach(function (btn) { btn.addEventListener('click', closeActionModal); });
        root.querySelector('[data-close-drawer]').addEventListener('click', closeDrawer);
        els.overlay.addEventListener('click', closeDrawer);

        ['input', 'change'].forEach(function (eventName) {
            [els.search, els.jobFilter, els.sourceFilter, els.formerFilter, els.sort].forEach(function (el) {
                if (el) el.addEventListener(eventName, render);
            });
        });


        function readFormField(form, name) {
            var el = form ? form.querySelector('[name="' + name + '"]') : null;
            return el ? String(el.value || '').trim() : '';
        }

        function collectCreateCandidatePayload() {
            return {
                display_name: readFormField(els.createForm, 'display_name'),
                job_id: readFormField(els.createForm, 'job_id'),
                email: readFormField(els.createForm, 'email'),
                mobile: readFormField(els.createForm, 'mobile'),
                source: readFormField(els.createForm, 'source') || 'manual',
                total_experience_years: readFormField(els.createForm, 'total_experience_years'),
                current_company: readFormField(els.createForm, 'current_company'),
                expected_ctc: readFormField(els.createForm, 'expected_ctc'),
                notes: readFormField(els.createForm, 'notes')
            };
        }

        els.createForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var submitBtn = els.createForm.querySelector('[data-create-submit]');
            var data = collectCreateCandidatePayload();

            if (!data.display_name) {
                toast('Candidate name is required.', 'error');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';
            }

            postJson(endpoints.create, data)
                .then(function () {
                    toast('Candidate added.');
                    closeCreateModal();
                    els.createForm.reset();
                    loadAll();
                })
                .finally(function () {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Save Candidate';
                    }
                });
        });

        els.actionForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var submitBtn = els.actionForm.querySelector('[data-action-submit]');
            var data = formToObject(els.actionForm);
            var action = String(els.actionForm.dataset.pendingAction || 'move');
            var candidateId = String(els.actionForm.dataset.pendingId || data.candidate_id || data.id || '').trim();

            data.candidate_id = candidateId;
            data.id = candidateId;

            if (!candidateId) {
                toast('Candidate ID is missing.', 'error');
                return;
            }

            var url = action === 'reject' ? endpoints.reject : endpoints.move;
            if (!url) {
                toast('Action endpoint is missing.', 'error');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Saving...';
            }

            postJson(url, data)
                .then(function () {
                    toast(action === 'reject' ? 'Candidate rejected.' : 'Candidate stage updated.');
                    closeActionModal();
                    loadAll();
                })
                .finally(function () {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Confirm';
                    }
                });
        });

        function esc(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch];
            });
        }

        function numberValue(value) {
            var n = parseInt(value, 10);
            return isNaN(n) ? 0 : n;
        }

        function label(value) {
            return String(value || 'not set').replace(/_/g, ' ');
        }

        function initials(name) {
            name = String(name || '').trim();
            if (!name) return '--';
            return name.split(/\s+/).slice(0, 2).map(function (part) { return part.charAt(0); }).join('').toUpperCase();
        }

        function chip(value, forced) {
            var s = String(value || 'pending').toLowerCase();
            var cls = forced || 'blue';
            if (/approved|open|active|accepted|completed|synced|hired|eligible|selected|success|ready/.test(s)) cls = 'green';
            if (/pending|draft|submitted|review|progress|notice|scheduled|sent|hold|paused|screening|interview|offered/.test(s)) cls = 'orange';
            if (/reject|failed|cancel|expired|exited|not_eligible|withdrawn|no_show|inactive/.test(s)) cls = 'red';
            if (/former|rehire|duplicate|review_required/.test(s)) cls = 'purple';
            if (/unknown|none|null/.test(s)) cls = 'muted';
            return '<span class="tmc-chip ' + cls + '">' + esc(label(s)) + '</span>';
        }

        function experienceText(row) {
            var exp = row.total_experience_years;
            if (exp === null || exp === undefined || exp === '') return 'Not set';
            return esc(exp) + ' yrs';
        }

        function contactText(row) {
            return row.email || row.mobile || 'No contact';
        }

        function getRow(id) {
            id = numberValue(id);
            for (var i = 0; i < state.rows.length; i++) {
                if (numberValue(state.rows[i].id) === id) return state.rows[i];
            }
            return null;
        }

        function statusCounts() {
            var counts = { all: state.rows.length };
            stages.forEach(function (stage) { if (stage[0]) counts[stage[0]] = 0; });
            state.rows.forEach(function (row) {
                var s = String(row.candidate_status || 'new');
                counts[s] = (counts[s] || 0) + 1;
            });
            return counts;
        }

        function renderSummary() {
            var total = state.rows.length;
            var review = state.rows.filter(function (r) { return ['new','screening'].indexOf(String(r.candidate_status || '')) !== -1; }).length;
            var interview = state.rows.filter(function (r) { return String(r.candidate_status || '') === 'interview'; }).length;
            var selected = state.rows.filter(function (r) { return ['selected','offered','offer_accepted','onboarding'].indexOf(String(r.candidate_status || '')) !== -1; }).length;
            var former = state.rows.filter(function (r) { return numberValue(r.is_former_employee) === 1; }).length;
            var rejected = state.rows.filter(function (r) { return String(r.candidate_status || '') === 'rejected'; }).length;

            var cards = [
                ['', 'Total candidates', 'All active records', total, 'users', 'total'],
                ['new', 'Needs review', 'New and screening', review, 'clipboard-check', 'review'],
                ['interview', 'Interview', 'Interview stage', interview, 'calendar-days', 'interview'],
                ['selected', 'Selected / offer', 'Selected to onboarding', selected, 'badge-check', 'selected'],
                ['former', 'Former employee', 'Rehire candidates', former, 'history', 'former'],
                ['rejected', 'Rejected', 'Closed candidates', rejected, 'circle-x', 'rejected']
            ];

            els.summary.innerHTML = cards.map(function (card) {
                var key = card[0];
                var active = (key === 'former' && els.formerFilter.value === '1') || (key && key !== 'former' && state.activeStage === key) || (!key && !state.activeStage && els.formerFilter.value !== '1');
                var variant = card[5] || 'total';
                return '<button type="button" class="tmc-stat ' + esc(variant) + (active ? ' active' : '') + '" data-summary-filter="' + esc(key) + '">' +
                    '<span class="tmc-stat-icon">' + esc(card[3]) + '</span>' +
                    '<span class="tmc-stat-copy">' +
                        '<span class="tmc-stat-title"><strong>' + esc(card[1]) + '</strong></span>' +
                        '<span class="tmc-stat-subtitle">' + esc(card[2]) + '</span>' +
                    '</span>' +
                    '</button>';
            }).join('');

            els.summary.querySelectorAll('[data-summary-filter]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var key = btn.getAttribute('data-summary-filter') || '';
                    if (key === 'former') {
                        els.formerFilter.value = els.formerFilter.value === '1' ? '' : '1';
                        state.activeStage = '';
                    } else {
                        els.formerFilter.value = '';
                        state.activeStage = key;
                    }
                    render();
                });
            });
        }

        function renderStageTabs() {
            var counts = statusCounts();
            els.tabs.innerHTML = stages.map(function (stage) {
                var key = stage[0];
                var count = key ? (counts[key] || 0) : counts.all;
                return '<button type="button" class="tmc-stage-tab' + (state.activeStage === key ? ' active' : '') + '" data-stage="' + esc(key) + '">' + esc(stage[1]) + ' <span>' + esc(count) + '</span></button>';
            }).join('');

            els.tabs.querySelectorAll('[data-stage]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    state.activeStage = btn.getAttribute('data-stage') || '';
                    render();
                });
            });
        }

        function filteredRows() {
            var q = String(els.search.value || '').toLowerCase().trim();
            var jobId = numberValue(els.jobFilter.value);
            var source = String(els.sourceFilter.value || '');
            var former = String(els.formerFilter.value || '');
            var rows = state.rows.slice();

            if (state.activeStage) {
                rows = rows.filter(function (r) { return String(r.candidate_status || '') === state.activeStage; });
            }
            if (jobId > 0) {
                rows = rows.filter(function (r) { return numberValue(r.job_id) === jobId; });
            }
            if (source) {
                rows = rows.filter(function (r) { return String(r.source || '') === source; });
            }
            if (former === '1' || former === '0') {
                rows = rows.filter(function (r) { return String(numberValue(r.is_former_employee)) === former; });
            }
            if (q) {
                rows = rows.filter(function (r) {
                    var hay = [r.display_name, r.email, r.mobile, r.job_title, r.current_company, r.current_designation].join(' ').toLowerCase();
                    return hay.indexOf(q) !== -1;
                });
            }

            if (els.sort.value === 'name') {
                rows.sort(function (a, b) { return String(a.display_name || '').localeCompare(String(b.display_name || '')); });
            } else if (els.sort.value === 'experience') {
                rows.sort(function (a, b) { return Number(b.total_experience_years || 0) - Number(a.total_experience_years || 0); });
            } else {
                rows.sort(function (a, b) { return String(b.updated_at || b.created_at || '').localeCompare(String(a.updated_at || a.created_at || '')); });
            }

            return rows;
        }

        function renderList(rows) {
            els.visibleCount.textContent = String(rows.length);
            if (!rows.length) {
                els.list.innerHTML = '<div class="tmc-empty">No candidates found for the selected filters.</div>';
                return;
            }

            els.list.innerHTML = rows.map(function (row) {
                var id = numberValue(row.id);
                var badges = chip(row.candidate_status || 'new') + (numberValue(row.is_former_employee) === 1 ? ' <span class="tmc-chip purple"><i data-lucide="history"></i> Former employee</span>' : '');
                return '<article class="tmc-row" data-candidate-id="' + esc(id) + '">' +
                    '<div class="tmc-person person-cell"><span class="tmc-row-avatar">' + esc(initials(row.display_name)) + '</span><div class="tmc-main"><strong>' + esc(row.display_name || 'Candidate') + '</strong><small>' + esc(contactText(row)) + '</small></div></div>' +
                    '<div class="job-cell"><div class="tmc-main"><strong>' + esc(row.job_title || 'No job linked') + '</strong><small>' + esc(row.current_designation || row.current_company || 'Profile not set') + '</small></div></div>' +
                    '<div class="stage-cell"><div class="tmc-meta-inline">' + badges + '</div></div>' +
                    '<div class="source-cell"><div class="tmc-meta-inline">' + chip(row.source || 'manual', 'blue') + '</div></div>' +
                    '<div class="experience-cell"><div class="tmc-main"><strong>' + experienceText(row) + '</strong><small>' + esc(row.expected_ctc ? ('Expected ' + row.expected_ctc) : 'CTC not set') + '</small></div></div>' +
                    '<div class="action-cell tmc-row-actions"><button type="button" class="tmc-row-action" data-view-candidate="' + esc(id) + '">View</button></div>' +
                    '</article>';
            }).join('');

            els.list.querySelectorAll('[data-candidate-id]').forEach(function (rowEl) {
                rowEl.addEventListener('click', function (event) {
                    if (event.target.closest('button,a,input,select,textarea')) return;
                    openDrawer(getRow(rowEl.getAttribute('data-candidate-id')));
                });
            });
            els.list.querySelectorAll('[data-view-candidate]').forEach(function (btn) {
                btn.addEventListener('click', function (event) {
                    event.stopPropagation();
                    openDrawer(getRow(btn.getAttribute('data-view-candidate')));
                });
            });
        }

        function render() {
            renderSummary();
            renderStageTabs();
            renderList(filteredRows());
            refreshIcons();
        }

        function openDrawer(row) {
            if (!row) return;
            state.activeId = numberValue(row.id);
            root.querySelector('[data-drawer-avatar]').textContent = initials(row.display_name);
            root.querySelector('[data-drawer-name]').textContent = row.display_name || 'Candidate';
            root.querySelector('[data-drawer-sub]').textContent = row.job_title || contactText(row);

            var badges = chip(row.candidate_status || 'new') + ' ' + chip(row.source || 'manual', 'blue');
            if (numberValue(row.is_former_employee) === 1) badges += ' <span class="tmc-chip purple"><i data-lucide="history"></i> Former employee</span> ' + chip(row.rehire_eligibility || 'review_required');
            root.querySelector('[data-drawer-badges]').innerHTML = badges;

            var info = [
                ['Email', row.email || 'Not set'],
                ['Mobile', row.mobile || 'Not set'],
                ['Applied Job', row.job_title || 'No job linked'],
                ['Experience', experienceText(row)],
                ['Current Company', row.current_company || 'Not set'],
                ['Current Role', row.current_designation || 'Not set'],
                ['Expected CTC', row.expected_ctc || 'Not set'],
                ['Notice Period', row.notice_period_days ? (row.notice_period_days + ' days') : 'Not set']
            ];
            root.querySelector('[data-drawer-info]').innerHTML = info.map(function (item) {
                return '<div class="tmc-info"><span>' + esc(item[0]) + '</span><strong>' + esc(item[1]) + '</strong></div>';
            }).join('');

            root.querySelector('[data-drawer-notes]').textContent = row.notes || 'No notes available.';
            renderDrawerActions(row);

            els.overlay.classList.add('open');
            els.overlay.setAttribute('aria-hidden', 'false');
            els.drawer.classList.add('open');
            els.drawer.setAttribute('aria-hidden', 'false');
            refreshIcons();
        }

        function renderDrawerActions(row) {
            var status = String(row.candidate_status || 'new');
            var actions = [];
            (nextStages[status] || []).forEach(function (step) {
                actions.push('<button type="button" class="tmc-btn primary" data-move-stage="' + esc(step[0]) + '">' + esc(step[1]) + '</button>');
            });
            if (['rejected','withdrawn','hired'].indexOf(status) === -1) {
                actions.push('<button type="button" class="tmc-btn" data-reject-candidate>Reject</button>');
            }
            if (status === 'shortlisted' || status === 'interview') {
                actions.push('<a class="tmc-btn" href="#talent-interviews" data-open-interviews data-candidate-id="' + esc(row.id) + '">Open Interviews</a>');
            }
            if (status === 'selected' || status === 'interview' || status === 'offered' || status === 'offer_accepted') {
                actions.push('<a class="tmc-btn" href="#talent-offers" data-open-offers data-candidate-id="' + esc(row.id) + '">Open Offers</a>');
            }
            if (status === 'offer_accepted' || status === 'onboarding') {
                actions.push('<a class="tmc-btn" href="#talent-onboarding">Open Onboarding</a>');
            }
            var wrap = root.querySelector('[data-drawer-actions]');
            wrap.innerHTML = actions.length ? actions.join('') : '<div class="tmc-empty">No direct actions for this stage.</div>';
            wrap.querySelectorAll('[data-move-stage]').forEach(function (btn) {
                btn.addEventListener('click', function () { openActionModal(row, 'move', btn.getAttribute('data-move-stage')); });
            });
            var rejectBtn = wrap.querySelector('[data-reject-candidate]');
            if (rejectBtn) rejectBtn.addEventListener('click', function () { openActionModal(row, 'reject', 'rejected'); });
            wrap.querySelectorAll('[data-open-interviews]').forEach(function (link) {
                link.addEventListener('click', function () {
                    try {
                        sessionStorage.setItem('hrms_talent_schedule_candidate', String(row.id || link.getAttribute('data-candidate-id') || ''));
                    } catch (e) {}
                    closeDrawer();
                });
            });
            wrap.querySelectorAll('[data-open-offers]').forEach(function (link) {
                link.addEventListener('click', function () {
                    try {
                        sessionStorage.setItem('hrms_talent_create_offer_candidate', String(row.id || link.getAttribute('data-candidate-id') || ''));
                    } catch (e) {}
                    closeDrawer();
                });
            });
        }

        function closeDrawer() {
            els.drawer.classList.remove('open');
            els.drawer.setAttribute('aria-hidden', 'true');
            els.overlay.classList.remove('open');
            els.overlay.setAttribute('aria-hidden', 'true');
        }

        function openCreateModal() {
            els.createModal.classList.add('open');
            els.createModal.setAttribute('aria-hidden', 'false');
        }

        function closeCreateModal() {
            if (document.activeElement && els.createModal.contains(document.activeElement)) document.activeElement.blur();
            els.createModal.classList.remove('open');
            els.createModal.setAttribute('aria-hidden', 'true');
        }

        function openActionModal(row, action, stage) {
            if (!row) return;
            els.actionForm.reset();
            els.actionForm.dataset.pendingId = String(row.id || '');
            els.actionForm.dataset.pendingAction = action;
            els.actionForm.querySelector('[data-action-candidate-id]').value = row.id || '';
            els.actionForm.querySelector('[data-action-title]');

            var title = root.querySelector('[data-action-title]');
            var stageWrap = root.querySelector('[data-stage-wrap]');
            var rejectWrap = root.querySelector('[data-reject-wrap]');
            var stageSelect = root.querySelector('[data-action-stage]');

            if (action === 'reject') {
                title.textContent = 'Reject Candidate';
                stageWrap.hidden = true;
                rejectWrap.hidden = false;
            } else {
                title.textContent = 'Move Candidate Stage';
                stageWrap.hidden = false;
                rejectWrap.hidden = true;
                var options = (nextStages[String(row.candidate_status || 'new')] || []).slice();
                if (stage && !options.some(function (item) { return item[0] === stage; })) options.unshift([stage, label(stage)]);
                stageSelect.innerHTML = options.map(function (item) { return '<option value="' + esc(item[0]) + '"' + (item[0] === stage ? ' selected' : '') + '>' + esc(item[1]) + '</option>'; }).join('');
            }

            els.actionModal.classList.add('open');
            els.actionModal.setAttribute('aria-hidden', 'false');
        }

        function closeActionModal() {
            if (document.activeElement && els.actionModal.contains(document.activeElement)) document.activeElement.blur();
            els.actionModal.classList.remove('open');
            els.actionModal.setAttribute('aria-hidden', 'true');
        }

        function fillLookups() {
            var jobs = state.lookups.jobs || state.lookups.open_jobs || [];
            var options = '<option value="">All jobs</option>' + jobs.map(function (job) {
                var title = job.job_title || job.name || ('Job #' + job.id);
                return '<option value="' + esc(job.id) + '">' + esc(title) + '</option>';
            }).join('');
            els.jobFilter.innerHTML = options;

            var createSelect = root.querySelector('[data-create-job-select]');
            if (createSelect) {
                createSelect.innerHTML = '<option value="">Select job</option>' + jobs.filter(function (job) { return String(job.status || 'open') !== 'closed'; }).map(function (job) {
                    var title = job.job_title || job.name || ('Job #' + job.id);
                    return '<option value="' + esc(job.id) + '">' + esc(title) + '</option>';
                }).join('');
            }
        }

        function formToObject(form) {
            var data = {};
            new FormData(form).forEach(function (value, key) { data[key] = value; });
            return data;
        }

        function fetchJson(url) {
            return fetch(url, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(parseJsonResponse);
        }

        function postJson(url, data) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: JSON.stringify(data || {})
            }).then(parseJsonResponse);
        }

        function parseJsonResponse(response) {
            return response.json().then(function (json) {
                if (!response.ok || !json.success) {
                    throw new Error((json && json.message) || 'Request failed.');
                }
                return json.data || {};
            });
        }

        function toast(message, type) {
            var old = document.querySelector('.tmc-toast');
            if (old) old.remove();
            var el = document.createElement('div');
            el.className = 'tmc-toast';
            el.textContent = message;
            el.style.cssText = 'position:fixed;right:22px;bottom:22px;z-index:3000;padding:12px 14px;border-radius:12px;background:' + (type === 'error' ? 'var(--ems-red)' : 'var(--ems-primary)') + ';color:#fff;font-size:13px;font-weight:600;box-shadow:var(--ems-shadow-card-hover);';
            document.body.appendChild(el);
            setTimeout(function () { el.remove(); }, 2600);
        }

        function setLoading() {
            els.list.innerHTML = '<div class="tmc-state"><div class="tmc-empty">Loading candidates...</div></div>';
        }

        function setError(message) {
            els.list.innerHTML = '<div class="tmc-state"><div class="tmc-empty">' + esc(message || 'Unable to load candidates.') + '</div></div>';
        }

        function refreshIcons() {
            if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
        }

        function buildListUrl() {
            return endpoints.list + (endpoints.list.indexOf('?') === -1 ? '?' : '&') + 'limit=200';
        }

        function loadAll() {
            setLoading();
            Promise.all([
                fetchJson(buildListUrl()),
                endpoints.lookups ? fetchJson(endpoints.lookups) : Promise.resolve({})
            ]).then(function (result) {
                state.rows = result[0].rows || [];
                state.lookups = result[1] || {};
                fillLookups();
                render();
            }).catch(function (error) {
                setError(error.message);
            });
        }

        var route = (window.location.hash || '').replace(/^#/, '');
        root.querySelectorAll('.tmc-subnav a').forEach(function (link) {
            link.classList.toggle('active', link.getAttribute('data-route') === route);
        });

        loadAll();
    })();
    </script>
</section>
