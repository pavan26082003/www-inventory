<?php if (!function_exists('tmh_e')) { function tmh_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } } ?>
<section class="tmh-page"
    data-endpoint="<?= site_url('hrms/admin/talent/hiring-requests') ?>"
    data-lookups-endpoint="<?= site_url('hrms/admin/talent/lookups') ?>"
    data-create-endpoint="<?= site_url('hrms/admin/talent/hiring-requests/create') ?>"
    data-approve-endpoint="<?= site_url('hrms/admin/talent/hiring-requests/approve') ?>"
    data-reject-endpoint="<?= site_url('hrms/admin/talent/hiring-requests/reject') ?>"
    data-reopen-endpoint="<?= site_url('hrms/admin/talent/hiring-requests/reopen') ?>"
    data-convert-endpoint="<?= site_url('hrms/admin/talent/hiring-requests/convert-to-job') ?>">

    <style>
        .tmh-page {
            --tmh-bg: var(--ems-surface);
            --tmh-soft: var(--ems-surface-soft);
            --tmh-control: var(--ems-control-bg);
            --tmh-hover: var(--ems-control-hover-bg);
            --tmh-text: var(--ems-text);
            --tmh-deep: var(--ems-text-deep);
            --tmh-muted: var(--ems-muted);
            --tmh-border: var(--ems-border-card);
            --tmh-border-soft: var(--ems-border-soft);
            --tmh-primary: var(--ems-primary);
            --tmh-primary-soft: var(--ems-primary-soft);
            --tmh-shadow: var(--ems-shadow-card);
            --tmh-focus: var(--ems-shadow-focus);
            --tmh-radius: 14px;
            --tmh-radius-sm: 11px;
            display: grid;
            gap: 14px;
            color: var(--tmh-text);
        }

        .tmh-page * { box-sizing: border-box; }

        .tmh-top-nav {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 8px;
            overflow-x: auto;
            border: 1px solid var(--tmh-border);
            border-radius: var(--tmh-radius);
            background:
                radial-gradient(circle at 0 0, color-mix(in srgb, var(--tmh-primary) 7%, transparent), transparent 32%),
                color-mix(in srgb, var(--tmh-bg) 82%, var(--tmh-soft));
            box-shadow: var(--tmh-shadow);
            scrollbar-width: thin;
        }

        .tmh-top-nav::-webkit-scrollbar { height: 4px; }
        .tmh-top-nav::-webkit-scrollbar-thumb { border-radius: 999px; background: var(--tmh-border); }

        .tmh-nav-link {
            min-height: 36px;
            padding: 0 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            flex: 0 0 auto;
            border-radius: 10px;
            color: var(--tmh-muted);
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: background .18s ease, color .18s ease, transform .18s ease;
        }

        .tmh-nav-link svg { width: 15px; height: 15px; }

        .tmh-nav-link:hover {
            color: var(--tmh-primary);
            background: var(--tmh-primary-soft);
            transform: translateY(-1px);
        }

        .tmh-nav-link.active {
            color: #fff;
            background: var(--ems-primary-gradient);
            box-shadow: var(--tmh-shadow);
        }

        .tmh-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }

        .tmh-title {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .tmh-title-icon {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            border-radius: 12px;
            background: var(--tmh-primary-soft);
            color: var(--tmh-primary);
            border: 1px solid color-mix(in srgb, var(--tmh-primary) 16%, transparent);
        }

        .tmh-title-icon svg,
        .tmh-btn svg,
        .tmh-icon-btn svg,
        .tmh-chip svg { width: 16px; height: 16px; }

        .tmh-title h1 {
            margin: 0;
            color: var(--tmh-deep);
            font-size: clamp(22px, 2.3vw, 30px);
            line-height: 1.05;
            font-weight: 600;
            letter-spacing: -0.035em;
        }

        .tmh-title small {
            display: block;
            margin-top: 4px;
            color: var(--tmh-muted);
            font-size: 12px;
            font-weight: 500;
        }

        .tmh-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
        }

        .tmh-btn,
        .tmh-icon-btn,
        .tmh-mini-btn {
            border: 1px solid var(--ems-border-control);
            background: var(--tmh-bg);
            color: var(--tmh-deep);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            text-decoration: none;
            transition: transform .18s ease, background .18s ease, border-color .18s ease, box-shadow .18s ease;
        }

        .tmh-btn {
            min-height: 38px;
            padding: 0 13px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 600;
        }

        .tmh-btn:hover,
        .tmh-mini-btn:hover,
        .tmh-icon-btn:hover {
            background: var(--tmh-hover);
            border-color: var(--ems-border-control-hover);
            transform: translateY(-1px);
        }

        .tmh-btn.primary,
        .tmh-mini-btn.primary {
            border-color: transparent;
            background: var(--ems-primary-gradient);
            color: #fff;
        }

        .tmh-btn.danger,
        .tmh-mini-btn.reject {
            color: var(--ems-red);
            background: color-mix(in srgb, var(--ems-red) 8%, var(--tmh-bg));
        }

        .tmh-icon-btn {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            flex: 0 0 auto;
        }

        .tmh-mini-btn {
            min-height: 31px;
            padding: 0 10px;
            border-radius: 10px;
            font-size: 11.5px;
            font-weight: 600;
        }

        .tmh-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 10px;
        }

        .tmh-summary-card {
            position: relative;
            min-height: 98px;
            padding: 14px;
            overflow: hidden;
            border: 1px solid color-mix(in srgb, var(--summary-color, var(--tmh-primary)) 15%, var(--tmh-border));
            border-radius: var(--tmh-radius);
            background:
                radial-gradient(circle at 92% 8%, color-mix(in srgb, var(--summary-color, var(--tmh-primary)) 14%, transparent), transparent 34%),
                linear-gradient(135deg,
                    color-mix(in srgb, var(--summary-color, var(--tmh-primary)) 8%, var(--tmh-bg)),
                    var(--tmh-bg) 78%);
            box-shadow: var(--tmh-shadow);
            display: grid;
            grid-template-columns: 52px minmax(0, 1fr);
            align-items: center;
            gap: 13px;
            cursor: pointer;
            text-align: left;
            transition: transform .18s ease, border-color .18s ease, box-shadow .18s ease, background .18s ease;
        }

        .tmh-summary-card[data-tone="all"] { --summary-color: var(--tmh-primary); }
        .tmh-summary-card[data-tone="submitted"] { --summary-color: var(--ems-orange); }
        .tmh-summary-card[data-tone="approved"] { --summary-color: var(--ems-green); }
        .tmh-summary-card[data-tone="converted_to_job"] { --summary-color: var(--ems-blue); }
        .tmh-summary-card[data-tone="rejected"] { --summary-color: var(--ems-red); }

        .tmh-summary-card.active,
        .tmh-summary-card:hover {
            transform: translateY(-1px);
            border-color: color-mix(in srgb, var(--summary-color, var(--tmh-primary)) 28%, var(--tmh-border));
            box-shadow: var(--ems-shadow-card-hover);
        }

        .tmh-summary-no {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: color-mix(in srgb, var(--summary-color, var(--tmh-primary)) 14%, var(--tmh-bg));
            border: 1px solid color-mix(in srgb, var(--summary-color, var(--tmh-primary)) 20%, transparent);
            color: var(--summary-color, var(--tmh-primary));
            font-size: 21px;
            font-weight: 650;
            line-height: 1;
            letter-spacing: -0.04em;
        }

        .tmh-summary-copy strong {
            display: block;
            color: var(--tmh-deep);
            font-size: 13px;
            line-height: 1.2;
            font-weight: 600;
            letter-spacing: -0.018em;
        }

        .tmh-summary-copy span {
            display: block;
            margin-top: 5px;
            color: var(--tmh-muted);
            font-size: 11.5px;
            font-weight: 500;
            line-height: 1.35;
        }

        .tmh-toolbar,
        .tmh-panel,
        .tmh-card,
        .tmh-drawer,
        .tmh-modal-card {
            border: 1px solid var(--tmh-border);
            border-radius: var(--tmh-radius);
            background: var(--tmh-bg);
            box-shadow: var(--tmh-shadow);
        }

        .tmh-toolbar {
            padding: 12px;
            display: grid;
            grid-template-columns: minmax(220px, 1fr) repeat(3, minmax(150px, 190px));
            gap: 9px;
            align-items: center;
        }

        .tmh-search,
        .tmh-select,
        .tmh-input,
        .tmh-textarea {
            width: 100%;
            border: 1px solid var(--ems-border-control);
            border-radius: 12px;
            background: var(--tmh-control);
            color: var(--tmh-deep);
            font-size: 12.5px;
            font-weight: 500;
            outline: none;
        }

        .tmh-search,
        .tmh-select,
        .tmh-input { min-height: 39px; padding: 0 11px; }
        .tmh-textarea { min-height: 84px; padding: 10px 11px; resize: vertical; }

        .tmh-search:focus,
        .tmh-select:focus,
        .tmh-input:focus,
        .tmh-textarea:focus {
            background: var(--tmh-bg);
            border-color: var(--ems-border-focus);
            box-shadow: var(--tmh-focus);
        }

        .tmh-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 360px;
            gap: 14px;
            align-items: start;
        }

        .tmh-panel {
            padding: 15px;
            min-width: 0;
            background:
                linear-gradient(180deg, color-mix(in srgb, var(--tmh-soft) 34%, var(--tmh-bg)), var(--tmh-bg) 120px);
        }

        .tmh-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }

        .tmh-panel-head h2,
        .tmh-drawer h3,
        .tmh-modal-card h3 {
            margin: 0;
            color: var(--tmh-deep);
            font-size: 15px;
            font-weight: 600;
            letter-spacing: -0.02em;
        }

        .tmh-count {
            min-width: 26px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0 8px;
            border-radius: 999px;
            background: var(--tmh-primary-soft);
            color: var(--tmh-primary);
            font-size: 11px;
            font-weight: 600;
        }

        .tmh-list { display: grid; gap: 10px; }

        .tmh-card {
            padding: 14px;
            cursor: pointer;
            transition: transform .18s ease, border-color .18s ease, background .18s ease;
        }

        .tmh-card:hover,
        .tmh-card.active {
            transform: translateY(-1px);
            border-color: color-mix(in srgb, var(--tmh-primary) 32%, var(--tmh-border));
            background: color-mix(in srgb, var(--tmh-primary) 4%, var(--tmh-bg));
        }

        .tmh-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .tmh-card-title {
            display: block;
            color: var(--tmh-deep);
            font-size: 13.5px;
            line-height: 1.3;
            font-weight: 600;
            word-break: break-word;
        }

        .tmh-card-sub {
            display: block;
            margin-top: 4px;
            color: var(--tmh-muted);
            font-size: 12px;
            font-weight: 500;
            line-height: 1.35;
        }

        .tmh-meta,
        .tmh-card-actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .tmh-meta { margin-top: 11px; }
        .tmh-card-actions { margin-top: 12px; }

        .tmh-chip {
            min-height: 24px;
            padding: 4px 8px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: color-mix(in srgb, var(--chip-color, var(--tmh-primary)) 10%, var(--tmh-bg));
            color: var(--chip-color, var(--tmh-primary));
            font-size: 11px;
            font-weight: 600;
            text-transform: capitalize;
            line-height: 1;
        }

        .tmh-chip.pending { --chip-color: var(--ems-orange); }
        .tmh-chip.approved { --chip-color: var(--ems-green); }
        .tmh-chip.converted { --chip-color: var(--ems-blue); }
        .tmh-chip.rejected { --chip-color: var(--ems-red); }
        .tmh-chip.muted { --chip-color: var(--tmh-muted); }

        .tmh-empty {
            padding: 22px;
            border: 1px dashed var(--tmh-border);
            border-radius: var(--tmh-radius);
            background: var(--tmh-soft);
            color: var(--tmh-muted);
            text-align: center;
            font-size: 12.5px;
            font-weight: 500;
        }

        .tmh-drawer {
            position: sticky;
            top: 92px;
            padding: 16px;
            min-height: 360px;
        }

        .tmh-drawer-empty {
            min-height: 320px;
            display: grid;
            place-items: center;
            color: var(--tmh-muted);
            text-align: center;
            font-size: 12.5px;
            font-weight: 500;
        }

        .tmh-drawer-title { margin-bottom: 12px; }
        .tmh-drawer-title small { display: block; margin-top: 5px; color: var(--tmh-muted); font-size: 12px; font-weight: 500; }

        .tmh-detail-grid { display: grid; gap: 8px; margin-top: 12px; }
        .tmh-detail-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 9px 0;
            border-bottom: 1px solid var(--tmh-border-soft);
        }
        .tmh-detail-row span { color: var(--tmh-muted); font-size: 11.5px; font-weight: 500; }
        .tmh-detail-row strong { color: var(--tmh-deep); font-size: 12.5px; font-weight: 600; text-align: right; }

        .tmh-modal {
            position: fixed;
            inset: 0;
            z-index: 5000;
            display: none;
            place-items: center;
            padding: 20px;
            background: var(--ems-backdrop-bg);
            backdrop-filter: blur(3px);
        }
        .tmh-modal.open { display: grid; }
        .tmh-modal-card {
            width: min(760px, 100%);
            max-height: min(86vh, 780px);
            overflow: hidden;
            padding: 0;
            border-radius: 16px;
        }
        .tmh-modal-card:not(.tmh-modal-card-wide) {
            overflow: auto;
        }
        .tmh-modal-card-wide {
            width: min(960px, 100%);
            display: grid;
            grid-template-rows: auto minmax(0, 1fr);
        }
        .tmh-modal-head,
        .tmh-modal-hero {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
        }
        .tmh-modal-head {
            padding: 18px 18px 0;
            margin-bottom: 14px;
        }
        .tmh-modal-hero {
            padding: 18px;
            border-bottom: 1px solid var(--tmh-border-soft);
            background:
                radial-gradient(circle at 0 0, color-mix(in srgb, var(--tmh-primary) 14%, transparent), transparent 36%),
                linear-gradient(135deg, color-mix(in srgb, var(--tmh-primary) 7%, var(--tmh-bg)), var(--tmh-bg));
        }
        .tmh-modal-hero-copy {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            min-width: 0;
        }
        .tmh-modal-hero-copy h3,
        .tmh-modal-head h3 {
            margin: 0;
            color: var(--tmh-deep);
            font-size: 17px;
            font-weight: 600;
            letter-spacing: -0.025em;
        }
        .tmh-modal-hero-copy p {
            margin: 5px 0 0;
            color: var(--tmh-muted);
            font-size: 12.5px;
            font-weight: 500;
            line-height: 1.45;
        }
        .tmh-modal-badge {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            border-radius: 13px;
            color: var(--tmh-primary);
            background: var(--tmh-primary-soft);
            border: 1px solid color-mix(in srgb, var(--tmh-primary) 18%, transparent);
        }
        .tmh-modal-badge svg { width: 18px; height: 18px; }
        .tmh-form { display: grid; gap: 12px; }
        .tmh-modal-card:not(.tmh-modal-card-wide) .tmh-form { padding: 0 18px 18px; }
        .tmh-premium-form {
            padding: 16px 18px 18px;
            overflow: auto;
            min-height: 0;
        }
        .tmh-form-section {
            padding: 14px;
            border: 1px solid var(--tmh-border-soft);
            border-radius: 14px;
            background: color-mix(in srgb, var(--tmh-soft) 78%, var(--tmh-bg));
        }
        .tmh-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }
        .tmh-section-head strong {
            color: var(--tmh-deep);
            font-size: 13px;
            font-weight: 600;
            letter-spacing: -0.015em;
        }
        .tmh-section-head span {
            color: var(--tmh-muted);
            font-size: 11.5px;
            font-weight: 500;
        }
        .tmh-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 11px;
        }
        .tmh-field {
            display: grid;
            gap: 6px;
            color: var(--tmh-muted);
            font-size: 11.5px;
            font-weight: 600;
        }
        .tmh-field.full { grid-column: 1 / -1; }
        .tmh-required { color: var(--ems-red); }
        .tmh-form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 9px;
            flex-wrap: wrap;
            margin-top: 2px;
        }
        .tmh-sticky-actions {
            position: sticky;
            bottom: -18px;
            padding: 12px 0 0;
            background: linear-gradient(to top, var(--tmh-bg) 70%, transparent);
        }

        @media (max-width: 1180px) {
            .tmh-layout { grid-template-columns: 1fr; }
            .tmh-drawer { position: static; min-height: auto; }
        }

        @media (max-width: 860px) {
            .tmh-toolbar { grid-template-columns: 1fr 1fr; }
            .tmh-form-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 620px) {
            .tmh-top-nav { padding: 7px; gap: 6px; }
            .tmh-nav-link { min-height: 34px; padding: 0 10px; font-size: 11.5px; }
            .tmh-head { align-items: stretch; }
            .tmh-actions { justify-content: stretch; }
            .tmh-btn { flex: 1 1 auto; }
            .tmh-toolbar { grid-template-columns: 1fr; }
            .tmh-summary { grid-template-columns: 1fr; }
            .tmh-summary-card { min-height: 86px; }
            .tmh-card-top { flex-direction: column; }
            .tmh-modal { padding: 12px; }
            .tmh-modal-hero { padding: 15px; }
            .tmh-premium-form { padding: 14px; }
            .tmh-form-section { padding: 12px; }
        }
    </style>

    <nav class="tmh-top-nav" aria-label="Talent Management navigation">
        <a class="tmh-nav-link" href="#talent-overview"><i data-lucide="layout-grid"></i> Overview</a>
        <a class="tmh-nav-link active" href="#talent-hiring-requests"><i data-lucide="send"></i> Hiring</a>
        <a class="tmh-nav-link" href="#talent-job-openings"><i data-lucide="briefcase-business"></i> Jobs</a>
        <a class="tmh-nav-link" href="#talent-candidates"><i data-lucide="users"></i> Candidates</a>
        <a class="tmh-nav-link" href="#talent-interviews"><i data-lucide="calendar-clock"></i> Interviews</a>
        <a class="tmh-nav-link" href="#talent-offers"><i data-lucide="file-check-2"></i> Offers</a>
        <a class="tmh-nav-link" href="#talent-onboarding"><i data-lucide="clipboard-check"></i> Onboarding</a>
        <a class="tmh-nav-link" href="#talent-public-forms"><i data-lucide="link"></i> Public Forms</a>
        <a class="tmh-nav-link" href="#talent-exit-management"><i data-lucide="log-out"></i> Exit</a>
    </nav>

    <header class="tmh-head">
        <div class="tmh-title">
            <span class="tmh-title-icon"><i data-lucide="clipboard-list"></i></span>
            <div>
                <h1>Hiring Requests</h1>
                <!-- <small>Approve hiring demand and move confirmed needs into job openings.</small> -->
            </div>
        </div>
        <div class="tmh-actions">
            <button type="button" class="tmh-btn primary" data-open-create><i data-lucide="plus"></i> Create Request</button>
            <button type="button" class="tmh-icon-btn" data-refresh title="Refresh"><i data-lucide="refresh-cw"></i></button>
        </div>
    </header>

    <div class="tmh-summary" data-summary></div>

    <section class="tmh-toolbar">
        <input type="search" class="tmh-search" data-search placeholder="Search request, department, requester">
        <select class="tmh-select" data-status-filter>
            <option value="">All status</option>
            <option value="submitted">Pending review</option>
            <option value="approved">Approved</option>
            <option value="converted_to_job">Converted</option>
            <option value="rejected">Rejected</option>
        </select>
        <select class="tmh-select" data-type-filter>
            <option value="">All hiring types</option>
            <option value="new_position">New position</option>
            <option value="replacement">Replacement</option>
            <option value="temporary">Temporary</option>
            <option value="internship">Internship</option>
        </select>
        <select class="tmh-select" data-sort>
            <option value="newest">Newest first</option>
            <option value="oldest">Oldest first</option>
            <option value="vacancies">Most vacancies</option>
            <option value="required_date">Required date</option>
        </select>
    </section>

    <div class="tmh-layout">
        <section class="tmh-panel">
            <div class="tmh-panel-head">
                <h2>Hiring Demand Queue</h2>
                <span class="tmh-count" data-visible-count>0</span>
            </div>
            <div class="tmh-list" data-request-list>
                <div class="tmh-empty">Loading hiring requests...</div>
            </div>
        </section>

        <aside class="tmh-drawer" data-drawer>
            <div class="tmh-drawer-empty">Select a request to review details and take action.</div>
        </aside>
    </div>

    <div class="tmh-modal" data-create-modal aria-hidden="true">
        <div class="tmh-modal-card tmh-modal-card-wide" role="dialog" aria-modal="true" aria-label="Create hiring request">
            <div class="tmh-modal-hero">
                <div class="tmh-modal-hero-copy">
                    <span class="tmh-modal-badge"><i data-lucide="user-plus"></i></span>
                    <div>
                        <h3>Create Hiring Request</h3>
                        <p>Capture the hiring demand clearly before it moves to approval and job opening creation.</p>
                    </div>
                </div>
                <button type="button" class="tmh-icon-btn" data-close-modal><i data-lucide="x"></i></button>
            </div>

            <form class="tmh-form tmh-premium-form" data-create-form>
                <div class="tmh-form-section">
                    <div class="tmh-section-head">
                        <div>
                            <strong>Request basics</strong>
                            <span>Define what role is needed and where it belongs.</span>
                        </div>
                    </div>
                    <div class="tmh-form-grid">
                        <label class="tmh-field full">Request Title <span class="tmh-required">*</span>
                            <input class="tmh-input" name="request_title" required placeholder="Example: Production Operators Needed">
                        </label>
                        <label class="tmh-field">Vacancies <span class="tmh-required">*</span>
                            <input class="tmh-input" type="number" min="1" name="vacancies" value="1" required>
                        </label>
                        <label class="tmh-field">Hiring Type
                            <select class="tmh-select" name="hiring_type" data-hiring-type>
                                <option value="new_position">New position</option>
                                <option value="replacement">Replacement</option>
                                <option value="temporary">Temporary</option>
                                <option value="internship">Internship</option>
                            </select>
                        </label>
                        <label class="tmh-field" data-replacement-wrap hidden>Replacement For
                            <select class="tmh-select" name="replacement_for_user_id" data-lookup="employees"><option value="">Select employee</option></select>
                        </label>
                        <label class="tmh-field">Branch
                            <select class="tmh-select" name="branch_id" data-lookup="branches"><option value="">Select branch</option></select>
                        </label>
                        <label class="tmh-field">Department
                            <select class="tmh-select" name="department_id" data-lookup="departments"><option value="">Select department</option></select>
                        </label>
                        <label class="tmh-field">Designation / Role
                            <select class="tmh-select" name="designation_id" data-lookup="designations"><option value="">Select designation</option></select>
                        </label>
                    </div>
                </div>

                <div class="tmh-form-section">
                    <div class="tmh-section-head">
                        <div>
                            <strong>Hiring details</strong>
                            <span>Set employment type, target date, budget and experience.</span>
                        </div>
                    </div>
                    <div class="tmh-form-grid">
                        <label class="tmh-field">Employment Type
                            <select class="tmh-select" name="employment_type">
                                <option value="full_time">Full time</option>
                                <option value="part_time">Part time</option>
                                <option value="contract">Contract</option>
                                <option value="intern">Intern</option>
                                <option value="consultant">Consultant</option>
                            </select>
                        </label>
                        <label class="tmh-field">Required By
                            <input class="tmh-input" type="date" name="required_by_date">
                        </label>
                        <label class="tmh-field">Min Salary
                            <input class="tmh-input" type="number" min="0" name="salary_range_min" placeholder="Minimum budget">
                        </label>
                        <label class="tmh-field">Max Salary
                            <input class="tmh-input" type="number" min="0" name="salary_range_max" placeholder="Maximum budget">
                        </label>
                        <label class="tmh-field full">Experience Required
                            <input class="tmh-input" name="experience_required" placeholder="Example: 2-4 years">
                        </label>
                    </div>
                </div>

                <div class="tmh-form-section">
                    <div class="tmh-section-head">
                        <div>
                            <strong>Reason and skills</strong>
                            <span>Add the business reason and the skills HR should look for.</span>
                        </div>
                    </div>
                    <div class="tmh-form-grid">
                        <label class="tmh-field">Reason
                            <textarea class="tmh-textarea" name="reason" placeholder="Why is this hiring needed?"></textarea>
                        </label>
                        <label class="tmh-field">Skills Required
                            <textarea class="tmh-textarea" name="skills_required" placeholder="List key skills or responsibilities."></textarea>
                        </label>
                    </div>
                </div>

                <div class="tmh-form-actions tmh-sticky-actions">
                    <button type="button" class="tmh-btn" data-close-modal>Cancel</button>
                    <button type="submit" class="tmh-btn primary"><i data-lucide="save"></i> Save Request</button>
                </div>
            </form>
        </div>
    </div>

    <div class="tmh-modal" data-action-modal aria-hidden="true">
        <div class="tmh-modal-card" role="dialog" aria-modal="true" aria-label="Confirm hiring request action">
            <div class="tmh-modal-head">
                <h3 data-action-title>Confirm Action</h3>
                <button type="button" class="tmh-icon-btn" data-close-action><i data-lucide="x"></i></button>
            </div>
            <form class="tmh-form" data-action-form>
                <input type="hidden" name="id" data-action-id>
                <input type="hidden" name="request_id" data-action-request-id>
                <input type="hidden" name="action" data-action-kind>
                <div data-convert-fields hidden>
                    <div class="tmh-form-grid">
                        <label class="tmh-field">Job Title
                            <input class="tmh-input" name="job_title" data-convert-title>
                        </label>
                        <label class="tmh-field">Openings
                            <input class="tmh-input" type="number" min="1" name="openings" data-convert-openings>
                        </label>
                    </div>
                </div>
                <label class="tmh-field">Note
                    <textarea class="tmh-textarea" name="review_note" data-action-note placeholder="Add a short note for this action."></textarea>
                </label>
                <div class="tmh-form-actions">
                    <button type="button" class="tmh-btn" data-close-action>Cancel</button>
                    <button type="submit" class="tmh-btn primary" data-action-submit>Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    (function () {
        'use strict';

        var root = document.currentScript.closest('.tmh-page');
        if (!root) return;

        var state = {
            rows: [],
            lookups: {},
            activeStatus: '',
            activeId: 0
        };

        var listEndpoint = String(root.getAttribute('data-endpoint') || '').replace(/\/+$/, '');
        var endpoints = {
            list: listEndpoint,
            lookups: root.getAttribute('data-lookups-endpoint') || '',
            create: root.getAttribute('data-create-endpoint') || (listEndpoint + '/create'),
            approve: root.getAttribute('data-approve-endpoint') || (listEndpoint + '/approve'),
            reject: root.getAttribute('data-reject-endpoint') || (listEndpoint + '/reject'),
            reopen: root.getAttribute('data-reopen-endpoint') || (listEndpoint + '/reopen'),
            convert: root.getAttribute('data-convert-endpoint') || (listEndpoint + '/convert-to-job')
        };

        var els = {
            summary: root.querySelector('[data-summary]'),
            list: root.querySelector('[data-request-list]'),
            drawer: root.querySelector('[data-drawer]'),
            visibleCount: root.querySelector('[data-visible-count]'),
            search: root.querySelector('[data-search]'),
            statusFilter: root.querySelector('[data-status-filter]'),
            typeFilter: root.querySelector('[data-type-filter]'),
            sort: root.querySelector('[data-sort]'),
            createModal: root.querySelector('[data-create-modal]'),
            createForm: root.querySelector('[data-create-form]'),
            actionModal: root.querySelector('[data-action-modal]'),
            actionForm: root.querySelector('[data-action-form]')
        };

        root.querySelector('[data-open-create]').addEventListener('click', openCreateModal);
        root.querySelector('[data-refresh]').addEventListener('click', loadAll);
        root.querySelectorAll('[data-close-modal]').forEach(function (btn) { btn.addEventListener('click', closeCreateModal); });
        root.querySelectorAll('[data-close-action]').forEach(function (btn) { btn.addEventListener('click', closeActionModal); });

        ['input', 'change'].forEach(function (eventName) {
            els.search.addEventListener(eventName, render);
            els.statusFilter.addEventListener(eventName, function () { state.activeStatus = els.statusFilter.value; render(); });
            els.typeFilter.addEventListener(eventName, render);
            els.sort.addEventListener(eventName, render);
        });

        var hiringType = root.querySelector('[data-hiring-type]');
        if (hiringType) {
            hiringType.addEventListener('change', function () {
                var wrap = root.querySelector('[data-replacement-wrap]');
                if (wrap) wrap.hidden = hiringType.value !== 'replacement';
            });
        }

        els.createForm.addEventListener('submit', function (event) {
            event.preventDefault();
            var submitBtn = els.createForm.querySelector('button[type="submit"]');
            var payload = readCreatePayload();

            if (!String(payload.request_title || '').trim()) {
                toast('Request title is required.', 'error');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = submitBtn.textContent;
                submitBtn.textContent = 'Saving...';
            }

            postJson(endpoints.create, payload).then(function () {
                closeCreateModal();
                els.createForm.reset();
                loadAll();
            }).catch(function () {
                // postJson already shows the toast.
            }).finally(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitBtn.dataset.originalText || 'Save Request';
                }
            });
        });

        els.actionForm.addEventListener('submit', function (event) {
            event.preventDefault();

            var submitBtn = els.actionForm.querySelector('[data-action-submit]');
            var data = readActionPayload();
            var action = String(data.action || '').trim();

            delete data.action;

            var requestId = numberValue(data.request_id || data.id);
            var url = endpoints[action];

            if (!action) {
                toast('Action type is missing. Please close and try again.', 'error');
                return;
            }

            if (!requestId) {
                toast('Hiring request ID is missing. Please refresh and try again.', 'error');
                return;
            }

            if (!url) {
                console.warn('Missing Talent action endpoint:', action, endpoints);
                toast('Action endpoint is missing for: ' + action, 'error');
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.dataset.originalText = submitBtn.textContent;
                submitBtn.textContent = 'Saving...';
            }

            postJson(url, data).then(function () {
                closeActionModal();
                loadAll();
            }).catch(function () {
                // postJson already shows the error toast.
            }).finally(function () {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitBtn.dataset.originalText || 'Confirm';
                }
            });
        });

        loadAll();

        function loadAll() {
            return Promise.all([loadLookups(), loadRows()]).then(function () {
                render();
                refreshIcons();
            });
        }

        function loadRows() {
            els.list.innerHTML = '<div class="tmh-empty">Loading hiring requests...</div>';
            return fetchJson(endpoints.list).then(function (payload) {
                state.rows = (payload.data && payload.data.rows) || [];
            }).catch(function (error) {
                els.list.innerHTML = '<div class="tmh-empty">' + esc(error.message || 'Unable to load hiring requests.') + '</div>';
            });
        }

        function loadLookups() {
            if (state.lookups && Object.keys(state.lookups).length) return Promise.resolve();
            return fetchJson(endpoints.lookups).then(function (payload) {
                state.lookups = payload.data || {};
                fillLookupSelects();
            }).catch(function () { state.lookups = {}; });
        }

        function fillLookupSelects() {
            root.querySelectorAll('[data-lookup]').forEach(function (select) {
                var key = select.getAttribute('data-lookup');
                var rows = state.lookups[key] || [];
                var first = select.querySelector('option') ? select.querySelector('option').outerHTML : '<option value="">Select</option>';
                select.innerHTML = first + rows.map(function (row) {
                    var label = row.name || row.display_name || row.employee_code || row.branch_name || row.department_name || row.designation_name || 'Option';
                    if (row.employee_code && row.display_name) label = row.employee_code + ' · ' + row.display_name;
                    return '<option value="' + esc(row.id) + '">' + esc(label) + '</option>';
                }).join('');
            });
        }

        function render() {
            renderSummary();
            var rows = filteredRows();
            els.visibleCount.textContent = rows.length;
            renderList(rows);
            renderDrawer(findActiveRow(rows));
            refreshIcons();
        }

        function renderSummary() {
            var counts = {
                '': state.rows.length,
                submitted: 0,
                approved: 0,
                converted_to_job: 0,
                rejected: 0
            };
            state.rows.forEach(function (row) {
                var status = normalizeStatus(row.status);
                if (counts[status] !== undefined) counts[status]++;
            });

            var cards = [
                { key: '', label: 'All Requests', sub: 'Every hiring demand', count: counts[''] },
                { key: 'submitted', label: 'Pending Review', sub: 'Waiting for HR action', count: counts.submitted },
                { key: 'approved', label: 'Approved', sub: 'Ready for job cards', count: counts.approved },
                { key: 'converted_to_job', label: 'Converted', sub: 'Already moved to Jobs', count: counts.converted_to_job },
                { key: 'rejected', label: 'Rejected', sub: 'Closed hiring demands', count: counts.rejected }
            ];

            els.summary.innerHTML = cards.map(function (card) {
                var tone = card.key || 'all';
                return '<button type="button" class="tmh-summary-card ' + (state.activeStatus === card.key ? 'active' : '') + '" data-tone="' + esc(tone) + '" data-summary-status="' + esc(card.key) + '">' +
                    '<span class="tmh-summary-no">' + esc(card.count) + '</span>' +
                    '<span class="tmh-summary-copy"><strong>' + esc(card.label) + '</strong><span>' + esc(card.sub) + '</span></span>' +
                '</button>';
            }).join('');

            els.summary.querySelectorAll('[data-summary-status]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    state.activeStatus = btn.getAttribute('data-summary-status') || '';
                    els.statusFilter.value = state.activeStatus;
                    render();
                });
            });
        }

        function filteredRows() {
            var q = String(els.search.value || '').toLowerCase().trim();
            var status = state.activeStatus || String(els.statusFilter.value || '');
            var type = String(els.typeFilter.value || '');
            var rows = state.rows.slice();

            if (status) {
                rows = rows.filter(function (row) { return normalizeStatus(row.status) === status; });
            }
            if (type) {
                rows = rows.filter(function (row) { return String(row.hiring_type || '') === type; });
            }
            if (q) {
                rows = rows.filter(function (row) {
                    return [row.request_title, row.department_name, row.designation_name, row.requested_by_name, row.reason].join(' ').toLowerCase().indexOf(q) !== -1;
                });
            }

            var sort = els.sort.value;
            rows.sort(function (a, b) {
                if (sort === 'oldest') return dateValue(a.created_at) - dateValue(b.created_at);
                if (sort === 'vacancies') return numberValue(b.vacancies) - numberValue(a.vacancies);
                if (sort === 'required_date') return dateValue(a.required_by_date || '9999-12-31') - dateValue(b.required_by_date || '9999-12-31');
                return dateValue(b.created_at) - dateValue(a.created_at);
            });

            return rows;
        }

        function renderList(rows) {
            if (!rows.length) {
                els.list.innerHTML = '<div class="tmh-empty">No hiring requests match the selected filters.</div>';
                return;
            }

            els.list.innerHTML = rows.map(function (row) {
                var active = numberValue(row.id) === state.activeId ? ' active' : '';
                var title = row.request_title || 'Hiring request';
                var subtitle = [row.department_name, row.designation_name].filter(Boolean).join(' · ') || row.branch_name || 'No department selected';
                return '<article class="tmh-card' + active + '" data-card-id="' + esc(row.id) + '">' +
                    '<div class="tmh-card-top"><div><strong class="tmh-card-title">' + esc(title) + '</strong><span class="tmh-card-sub">' + esc(subtitle) + '</span></div>' + statusChip(row.status) + '</div>' +
                    '<div class="tmh-meta">' +
                        '<span class="tmh-chip muted"><i data-lucide="users"></i>' + esc(row.vacancies || 0) + ' vacancies</span>' +
                        '<span class="tmh-chip muted"><i data-lucide="calendar-days"></i>' + esc(row.required_by_date || 'No date') + '</span>' +
                        '<span class="tmh-chip muted">' + esc(label(row.hiring_type || 'new_position')) + '</span>' +
                        '<span class="tmh-chip muted">By ' + esc(row.requested_by_name || 'HR') + '</span>' +
                    '</div>' +
                    renderActions(row) +
                '</article>';
            }).join('');

            els.list.querySelectorAll('[data-card-id]').forEach(function (card) {
                card.addEventListener('click', function (event) {
                    if (event.target.closest('[data-action]')) return;
                    state.activeId = numberValue(card.getAttribute('data-card-id'));
                    render();
                });
            });

            els.list.querySelectorAll('[data-action]').forEach(function (btn) {
                btn.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    var id = numberValue(btn.getAttribute('data-id'));
                    var action = btn.getAttribute('data-action');
                    var row = state.rows.find(function (r) { return numberValue(r.id) === id; });
                    openActionModal(action, row);
                });
            });
        }

        function renderActions(row) {
            var status = normalizeStatus(row.status);
            var id = esc(row.id);
            if (status === 'submitted' || status === 'under_review') {
                return '<div class="tmh-card-actions"><button class="tmh-mini-btn primary" data-action="approve" data-id="' + id + '">Approve</button><button class="tmh-mini-btn reject" data-action="reject" data-id="' + id + '">Reject</button></div>';
            }
            if (status === 'approved') {
                return '<div class="tmh-card-actions"><button class="tmh-mini-btn primary" data-action="convert" data-id="' + id + '">Convert to Job</button></div>';
            }
            if (status === 'converted_to_job') {
                return '<div class="tmh-card-actions"><a class="tmh-mini-btn" href="#talent-job-openings">Open Job Card</a></div>';
            }
            if (status === 'rejected') {
                return '<div class="tmh-card-actions"><button class="tmh-mini-btn" data-action="reopen" data-id="' + id + '">Reopen</button></div>';
            }
            return '';
        }

        function renderDrawer(row) {
            if (!row) {
                els.drawer.innerHTML = '<div class="tmh-drawer-empty">Select a request to review details and take action.</div>';
                return;
            }

            els.drawer.innerHTML = '<div class="tmh-drawer-title"><h3>' + esc(row.request_title || 'Hiring request') + '</h3><small>' + esc([row.department_name, row.designation_name].filter(Boolean).join(' · ') || 'Request details') + '</small></div>' +
                '<div class="tmh-meta">' + statusChip(row.status) + '<span class="tmh-chip muted">' + esc(label(row.hiring_type || 'new_position')) + '</span><span class="tmh-chip muted">' + esc(label(row.employment_type || 'full_time')) + '</span></div>' +
                '<div class="tmh-detail-grid">' +
                    detailRow('Vacancies', row.vacancies || 0) +
                    detailRow('Required By', row.required_by_date || 'Not set') +
                    detailRow('Requested By', row.requested_by_name || 'HR') +
                    detailRow('Branch', row.branch_name || 'Not selected') +
                    detailRow('Salary Range', salaryRange(row)) +
                    detailRow('Experience', row.experience_required || 'Not set') +
                    detailRow('Reason', row.reason || 'Not added') +
                    detailRow('Skills', row.skills_required || 'Not added') +
                    detailRow('Review Note', row.review_note || 'Not added') +
                '</div>' + renderActions(row);

            els.drawer.querySelectorAll('[data-action]').forEach(function (btn) {
                btn.addEventListener('click', function (event) {
                    event.preventDefault();
                    var action = btn.getAttribute('data-action');
                    openActionModal(action, row);
                });
            });
        }

        function findActiveRow(rows) {
            if (!state.activeId && rows.length) state.activeId = numberValue(rows[0].id);
            return rows.find(function (row) { return numberValue(row.id) === state.activeId; }) || rows[0] || null;
        }

        function openCreateModal() {
            els.createModal.classList.add('open');
            els.createModal.setAttribute('aria-hidden', 'false');
            setTimeout(function () { var input = els.createForm.querySelector('input[name="request_title"]'); if (input) input.focus(); }, 30);
        }

        function closeCreateModal() {
            if (document.activeElement && els.createModal.contains(document.activeElement)) {
                document.activeElement.blur();
            }
            els.createModal.classList.remove('open');
            els.createModal.setAttribute('aria-hidden', 'true');
        }

        function openActionModal(action, row) {
            if (!row) return;
            var titles = {
                approve: 'Approve Hiring Request',
                reject: 'Reject Hiring Request',
                reopen: 'Reopen Hiring Request',
                convert: 'Convert to Job Opening'
            };
            els.actionForm.reset();
            els.actionModal.querySelector('[data-action-title]').textContent = titles[action] || 'Confirm Action';
            els.actionModal.querySelector('[data-action-id]').value = row.id || '';
            els.actionModal.querySelector('[data-action-request-id]').value = row.id || '';
            els.actionModal.querySelector('[data-action-kind]').value = action;
            els.actionForm.dataset.pendingId = String(row.id || '');
            els.actionForm.dataset.pendingAction = action;
            var convertWrap = els.actionModal.querySelector('[data-convert-fields]');
            convertWrap.hidden = action !== 'convert';
            if (action === 'convert') {
                els.actionModal.querySelector('[data-convert-title]').value = row.request_title || '';
                els.actionModal.querySelector('[data-convert-openings]').value = row.vacancies || 1;
                els.actionModal.querySelector('[data-action-note]').value = 'Converted to job opening.';
            }
            els.actionModal.classList.add('open');
            els.actionModal.setAttribute('aria-hidden', 'false');
        }

        function closeActionModal() {
            if (document.activeElement && els.actionModal.contains(document.activeElement)) {
                document.activeElement.blur();
            }
            els.actionModal.classList.remove('open');
            els.actionModal.setAttribute('aria-hidden', 'true');
        }

        function fetchJson(url) {
            return fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).then(parseJsonResponse);
        }

        function postJson(url, data) {
            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(data || {})
            }).then(parseJsonResponse).then(function (json) {
                toast(json.message || 'Saved.', 'success');
                return json;
            }).catch(function (error) {
                toast(error.message || 'Unable to save.', 'error');
                throw error;
            });
        }

        function parseJsonResponse(res) {
            return res.text().then(function (text) {
                var json = {};
                try { json = text ? JSON.parse(text) : {}; } catch (e) { json = {}; }
                if (!res.ok || json.success === false) {
                    throw new Error(json.message || ('Request failed with status ' + res.status));
                }
                return json;
            });
        }

        function readCreatePayload() {
            function val(name) {
                var el = els.createForm.querySelector('[name="' + name + '"]');
                return el ? el.value : '';
            }

            var hiringTypeValue = val('hiring_type') || 'new_position';

            return {
                request_title: val('request_title'),
                vacancies: val('vacancies') || '1',
                branch_id: val('branch_id'),
                department_id: val('department_id'),
                designation_id: val('designation_id'),
                hiring_type: hiringTypeValue,
                replacement_for_user_id: hiringTypeValue === 'replacement' ? val('replacement_for_user_id') : '',
                employment_type: val('employment_type') || 'full_time',
                required_by_date: val('required_by_date'),
                salary_range_min: val('salary_range_min'),
                salary_range_max: val('salary_range_max'),
                experience_required: val('experience_required'),
                reason: val('reason'),
                skills_required: val('skills_required')
            };
        }

        function readActionPayload() {
            function val(selector) {
                var el = els.actionForm.querySelector(selector);
                return el ? el.value : '';
            }

            var pendingId = String(els.actionForm.dataset.pendingId || val('[data-action-request-id]') || val('[data-action-id]') || '');
            var pendingAction = String(els.actionForm.dataset.pendingAction || val('[data-action-kind]') || '');

            return {
                id: pendingId,
                request_id: pendingId,
                action: pendingAction,
                job_title: val('[data-convert-title]'),
                openings: val('[data-convert-openings]'),
                review_note: val('[data-action-note]')
            };
        }

        function normalizeStatus(status) {
            status = String(status || 'submitted');
            if (status === 'under_review') return 'submitted';
            return status;
        }

        function statusChip(status) {
            var normalized = normalizeStatus(status);
            var cls = 'pending';
            if (normalized === 'approved') cls = 'approved';
            if (normalized === 'converted_to_job') cls = 'converted';
            if (normalized === 'rejected') cls = 'rejected';
            return '<span class="tmh-chip ' + cls + '">' + esc(label(normalized)) + '</span>';
        }

        function detailRow(labelText, value) {
            return '<div class="tmh-detail-row"><span>' + esc(labelText) + '</span><strong>' + esc(value) + '</strong></div>';
        }

        function salaryRange(row) {
            if (!row.salary_range_min && !row.salary_range_max) return 'Not set';
            return (row.salary_range_min || '0') + ' - ' + (row.salary_range_max || '0');
        }

        function label(value) {
            return String(value || '').replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
        }

        function dateValue(value) {
            var time = Date.parse(value || '');
            return isNaN(time) ? 0 : time;
        }

        function numberValue(value) { return parseInt(value, 10) || 0; }

        function esc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        }

        function refreshIcons() {
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === 'function') {
                window.HRMS_ADMIN.refreshIcons();
            } else if (window.lucide && window.lucide.createIcons) {
                window.lucide.createIcons();
            }
        }

        function toast(message, type) {
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                window.HRMS_ADMIN.showToast(message, type || 'info');
                return;
            }
            var host = document.getElementById('hrmsSoftToastHost');
            if (!host) {
                host = document.createElement('div');
                host.id = 'hrmsSoftToastHost';
                host.style.cssText = 'position:fixed;top:18px;right:18px;z-index:99999;display:grid;gap:8px;width:min(360px,calc(100vw - 28px));pointer-events:none;';
                document.body.appendChild(host);
            }
            var el = document.createElement('div');
            var bg = (type === 'error' || type === 'danger') ? '#b91c1c' : (type === 'success' ? '#047857' : '#0f172a');
            el.style.cssText = 'background:' + bg + ';color:#fff;border-radius:10px;padding:10px 12px;font:600 12.5px/1.4 Outfit,system-ui,sans-serif;box-shadow:0 10px 30px rgba(15,23,42,.18);';
            el.textContent = String(message || '');
            host.appendChild(el);
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 3200);
        }
    })();
    </script>
</section>
