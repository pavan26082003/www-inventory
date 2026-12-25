<section class="pm-ui-page pm-projects-page" data-pm-page-root="projects" data-pm-dynamic-page="projects">
    <div class="pm-ui-hero-main pm-projects-hero pm-page-command-header">
        <nav class="pm-page-breadcrumbs" aria-label="Breadcrumb">
            <button type="button" data-pm-page="dashboard">Dashboard</button><i data-lucide="chevron-right"></i><span>Projects</span>
        </nav>
        <div class="pm-page-title-row">
            <div class="pm-page-command-copy">
                <h1 class="pm-ui-title">Projects</h1>
                <p class="pm-ui-subtitle">Create, prioritize, track, and govern every accessible project from one portfolio.</p>
            </div>
            <div class="pm-actions">
                <button class="pm-btn" type="button" data-pm-action="open-template-preview"><i data-lucide="layout-template"></i> Project Presets</button>
                <button class="pm-btn pm-btn-primary" type="button" data-pm-action="open-new-project"><i data-lucide="plus"></i> New Project</button>
            </div>
        </div>
        <div class="pm-projects-hero-metrics" aria-label="Project portfolio summary">
            <div class="pm-projects-hero-metric"><span>Total</span><strong data-pm-project-count>0</strong></div>
            <div class="pm-projects-hero-metric"><span>Active</span><strong data-pm-project-active-count>0</strong></div>
            <div class="pm-projects-hero-metric"><span>Blocked Work</span><strong data-pm-project-blocked-count>0</strong></div>
            <div class="pm-projects-hero-metric"><span>Due Soon</span><strong data-pm-project-due-soon-count>0</strong></div>
        </div>
    </div>

    <div class="pm-ui-filter-bar pm-project-filter-grid pm-page-filter-toolbar">
        <div class="pm-field"><label>Search</label><input type="search" placeholder="Search project, code, owner, starting preset" data-pm-local-filter="project-text"></div>
        <div class="pm-field"><label>Starting Preset</label><select data-pm-local-filter="project-template"><option value="">All starting presets</option></select></div>
        <div class="pm-field"><label>Status</label><select data-pm-local-filter="project-status"><option value="">All statuses</option></select></div>
        <div class="pm-field"><label>Owner</label><select data-pm-local-filter="project-owner"><option value="">All owners</option></select></div>
        <div class="pm-field"><label>Priority</label><select data-pm-local-filter="project-priority"><option value="">All priorities</option></select></div>
        <div class="pm-field"><label>Health</label><select data-pm-local-filter="project-health"><option value="">All health</option></select></div>
        <div class="pm-ui-filter-actions"><button class="pm-btn" type="button" data-pm-filter-reset="projects"><i data-lucide="rotate-ccw"></i> Reset</button></div>
    </div>

    <div class="pm-view-toggle-row">
        <div class="pm-ui-tabs" data-pm-local-tabs="project-view">
            <button class="pm-ui-tab pm-is-active" type="button" data-pm-local-tab="project-view" data-pm-target="project-cards">Cards</button>
            <button class="pm-ui-tab" type="button" data-pm-local-tab="project-view" data-pm-target="project-table">Table</button>
        </div>
        <div class="pm-saved-view-bar" data-pm-saved-views="projects">
            <select class="pm-saved-view-select" data-pm-saved-view-select aria-label="Saved project views"><option value="">Saved views</option></select>
            <button class="pm-btn" type="button" data-pm-saved-view-save><i data-lucide="bookmark-plus"></i> Save view</button>
            <button class="pm-btn pm-btn-ghost" type="button" data-pm-saved-view-update disabled>Update</button>
            <button class="pm-btn pm-btn-ghost" type="button" data-pm-saved-view-delete disabled>Delete</button>
        </div>
        <span class="pm-status-chip pm-status-info"><span data-pm-visible-project-count>0</span> visible projects</span>
    </div>

    <div class="pm-local-panel pm-is-active" data-pm-local-panel="project-view" data-pm-panel="project-cards">
        <div class="pm-ui-cards pm-project-card-grid" data-pm-project-cards aria-live="polite"></div>
        <div class="pm-ui-empty" data-pm-project-empty>
            <i data-lucide="folder-plus"></i>
            <strong>No projects yet</strong>
            <span>Create your first project and choose an optional starting preset, or configure the project manually afterward.</span>
            <button class="pm-btn pm-btn-primary" type="button" data-pm-action="open-new-project"><i data-lucide="plus"></i> New Project</button>
        </div>
        <div class="pm-ui-empty" data-pm-no-results hidden>No projects match the selected filters.</div>
    </div>

    <div class="pm-local-panel" data-pm-local-panel="project-view" data-pm-panel="project-table">
        <div class="pm-ui-table-card"><div class="pm-ui-table-wrap"><table class="pm-ui-table"><thead><tr><th>Project</th><th>Starting Preset</th><th>Status</th><th>Health</th><th>Priority</th><th>Progress</th><th>Owner</th><th>Due</th></tr></thead><tbody data-pm-project-table></tbody></table></div></div>
        <div class="pm-ui-empty" data-pm-project-table-empty>No projects yet.</div>
        <div class="pm-ui-empty" data-pm-table-no-results hidden>No table records match the selected filters.</div>
    </div>
</section>
