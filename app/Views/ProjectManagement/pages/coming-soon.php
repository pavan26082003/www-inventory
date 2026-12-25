<section class="pm-placeholder pm-placeholder-coming-soon" data-pm-page-root="coming-soon">
    <style>
        .pm-placeholder-coming-soon {
            display: grid;
            gap: 18px;
            width: 100%;
            min-width: 0;
        }

        .pm-placeholder-coming-soon .pm-placeholder-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 20px;
            border: 1px solid var(--pm-border);
            border-radius: var(--pm-radius-card);
            background: var(--pm-surface);
            box-shadow: var(--pm-shadow-sm);
        }

        .pm-placeholder-coming-soon .pm-placeholder-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(280px, 380px);
            gap: 16px;
            min-width: 0;
        }

        .pm-placeholder-coming-soon .pm-placeholder-panel {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 390px;
            border: 1px solid var(--pm-border);
            border-radius: var(--pm-radius-card);
            background: var(--pm-surface);
            box-shadow: var(--pm-shadow-sm);
        }

        .pm-placeholder-coming-soon .pm-placeholder-panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 16px;
            border-bottom: 1px solid var(--pm-border-soft);
        }

        .pm-placeholder-coming-soon .pm-placeholder-panel-title {
            margin: 0;
            color: var(--pm-text);
            font-size: 16px;
            font-weight: 600;
        }

        .pm-placeholder-coming-soon .pm-placeholder-panel-body {
            flex: 1 1 auto;
            min-height: 0;
            padding: 14px 16px 16px;
        }

        .pm-placeholder-coming-soon .pm-placeholder-list {
            display: grid;
            gap: 10px;
            max-height: 330px;
            overflow-y: auto;
            padding-right: 4px;
            scrollbar-width: thin;
        }

        .pm-placeholder-coming-soon .pm-placeholder-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 12px;
            border: 1px solid var(--pm-border-soft);
            border-radius: var(--pm-radius-card);
            background: var(--pm-surface-soft);
        }

        .pm-placeholder-coming-soon .pm-placeholder-row-title {
            color: var(--pm-text);
            font-size: 13px;
            font-weight: 600;
        }

        .pm-placeholder-coming-soon .pm-placeholder-row-meta {
            margin-top: 4px;
            color: var(--pm-text-muted);
            font-size: 12px;
        }

        .pm-placeholder-coming-soon .pm-placeholder-state-card {
            display: grid;
            gap: 10px;
            min-height: 160px;
            padding: 16px;
            border: 1px dashed var(--pm-border);
            border-radius: var(--pm-radius-card);
            background: var(--pm-surface-soft);
        }

        .pm-placeholder-coming-soon .pm-placeholder-state-card strong {
            color: var(--pm-text);
            font-size: 15px;
            font-weight: 600;
        }

        .pm-placeholder-coming-soon .pm-placeholder-state-card span {
            color: var(--pm-text-muted);
            font-size: 13px;
        }

        .pm-placeholder-coming-soon .pm-placeholder-mini-stack {
            display: grid;
            gap: 10px;
        }

        .pm-placeholder-coming-soon .pm-placeholder-mini-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 72px;
            padding: 12px;
            border: 1px solid var(--pm-border-soft);
            border-radius: var(--pm-radius-card);
            background: var(--pm-surface-soft);
        }

        .pm-placeholder-coming-soon .pm-placeholder-mini-card span {
            color: var(--pm-text-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .pm-placeholder-coming-soon .pm-placeholder-mini-card strong {
            color: var(--pm-text);
            font-size: 20px;
            font-weight: 600;
        }

        @media (max-width: 960px) {
            .pm-placeholder-coming-soon .pm-placeholder-header,
            .pm-placeholder-coming-soon .pm-placeholder-grid {
                grid-template-columns: 1fr;
            }

            .pm-placeholder-coming-soon .pm-placeholder-header {
                flex-direction: column;
            }
        }
    </style>

    <div class="pm-placeholder-header">
        <div>
            <span class="pm-page-eyebrow"><i data-lucide="sparkles"></i> Placeholder</span>
            <h1 class="pm-page-heading">Coming Soon</h1>
            <p class="pm-page-subtitle">This hidden page is reserved for optional PMS capabilities that are outside the current baseline.</p>
        </div>
        <div class="pm-actions">
            <button class="pm-btn pm-btn-primary" type="button" data-pm-action="placeholder-action"><i data-lucide="check"></i> Acknowledge</button>
            <button class="pm-btn" type="button" data-pm-page="dashboard"><i data-lucide="layout-dashboard"></i> Back to Dashboard</button>
        </div>
    </div>

    <div class="pm-empty-state" data-pm-no-results hidden>
        <div class="pm-empty-state-box">
            <span class="pm-status-chip pm-status-warning">No results</span>
            <h2 class="pm-page-heading">No records matched your search</h2>
            <p class="pm-page-subtitle">Use the topbar search to filter the planned capability notes on this page.</p>
        </div>
    </div>

    <section class="pm-placeholder-grid">
        <article class="pm-placeholder-panel">
            <div class="pm-placeholder-panel-head">
                <h2 class="pm-placeholder-panel-title">Planned Capability Notes</h2>
                <span class="pm-status-chip pm-status-info">Outside Baseline</span>
            </div>
            <div class="pm-placeholder-panel-body">
                <div class="pm-placeholder-list">
                    <div class="pm-placeholder-row" data-pm-search-item data-pm-search-text="optional capability outside current baseline planned">
                        <div>
                            <div class="pm-placeholder-row-title">Optional capability</div>
                            <div class="pm-placeholder-row-meta">Not part of the current PMS baseline; add only when explicitly required.</div>
                        </div>
                        <span class="pm-status-chip pm-status-pending">Pending</span>
                    </div>
                    <div class="pm-placeholder-row" data-pm-search-item data-pm-search-text="ui shell ready layout, theme, drawer, modal, toast are available approved">
                        <div>
                            <div class="pm-placeholder-row-title">UI shell ready</div>
                            <div class="pm-placeholder-row-meta">Layout, theme, drawer, modal, toast are available</div>
                        </div>
                        <span class="pm-status-chip pm-status-approved">Approved</span>
                    </div>
                    <div class="pm-placeholder-row" data-pm-search-item data-pm-search-text="baseline dynamic database workflows complete informational">
                        <div>
                            <div class="pm-placeholder-row-title">Core baseline is database-driven</div>
                            <div class="pm-placeholder-row-meta">Projects, work, execution, documents, reporting and administration use real PMS data.</div>
                        </div>
                        <span class="pm-status-chip pm-status-warning">Warning</span>
                    </div>
                </div>
            </div>
        </article>

        <aside class="pm-placeholder-panel">
            <div class="pm-placeholder-panel-head">
                <h2 class="pm-placeholder-panel-title">Readiness</h2>
                <span class="pm-status-chip pm-status-active">Shell Ready</span>
            </div>
            <div class="pm-placeholder-panel-body">
                <div class="pm-placeholder-mini-stack">
                    <div class="pm-placeholder-mini-card" data-pm-search-item data-pm-search-text="route ajax partial loading ready"><span>Route</span><strong>Ready</strong></div>
                    <div class="pm-placeholder-mini-card" data-pm-search-item data-pm-search-text="layout responsive theme ready"><span>Layout</span><strong>Ready</strong></div>
                    <div class="pm-placeholder-mini-card" data-pm-search-item data-pm-search-text="backend database next phase"><span>Backend</span><strong>Next</strong></div>
                </div>
                <div class="pm-placeholder-state-card">
                    <strong>Production shell note</strong>
                    <span>This page intentionally contains placeholder UI only. Full database models, forms, approvals, and reports can be added after approving the module shell.</span>
                    <button class="pm-btn" type="button" data-pm-action="placeholder-action"><i data-lucide="info"></i> View Note</button>
                </div>
            </div>
        </aside>
    </section>

</section>
