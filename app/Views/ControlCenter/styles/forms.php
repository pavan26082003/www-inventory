/* Control Center — minimal form system (.cc-page + #ajaxModal) */

body.cc-standalone .cc-page .form-control,
body.cc-standalone .cc-page select.form-control,
body.cc-standalone .cc-page textarea.form-control,
body.cc-standalone .cc-field input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]),
body.cc-standalone .cc-field select,
body.cc-standalone .cc-field textarea,
#ajaxModal .form-control,
#ajaxModal select.form-control,
#ajaxModal textarea.form-control,
#ajaxModal .cc-field input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]),
#ajaxModal .cc-field select,
#ajaxModal .cc-field textarea,
#ajaxModal .cc-search,
#ajaxModal .cc-select,
#ajaxModal .cc-input {
    width: 100%;
    min-height: 36px;
    height: 36px;
    padding: 0 11px;
    border: 1px solid var(--cc-border-strong);
    border-radius: 8px;
    background: var(--cc-input);
    color: var(--cc-text);
    font-family: var(--cc-font);
    font-size: 0.84rem;
    line-height: 1.3;
    box-shadow: none;
    transition: border-color var(--cc-ease), box-shadow var(--cc-ease), background var(--cc-ease);
}

body.cc-standalone .cc-page textarea.form-control,
body.cc-standalone .cc-field textarea,
#ajaxModal textarea.form-control,
#ajaxModal .cc-field textarea {
    min-height: 72px;
    height: auto;
    resize: vertical;
    padding: 9px 11px;
}

body.cc-standalone .cc-page .form-control:focus,
body.cc-standalone .cc-page select.form-control:focus,
body.cc-standalone .cc-page textarea.form-control:focus,
body.cc-standalone .cc-field input:focus,
body.cc-standalone .cc-field select:focus,
body.cc-standalone .cc-field textarea:focus,
#ajaxModal .form-control:focus,
#ajaxModal select.form-control:focus,
#ajaxModal textarea.form-control:focus,
#ajaxModal .cc-field input:focus,
#ajaxModal .cc-field select:focus,
#ajaxModal .cc-field textarea:focus,
#ajaxModal .cc-search:focus,
#ajaxModal .cc-select:focus,
#ajaxModal .cc-input:focus {
    outline: none;
    border-color: var(--cc-primary);
    box-shadow: 0 0 0 3px var(--cc-ring);
}

body.cc-standalone .cc-page .form-control::placeholder,
body.cc-standalone .cc-field input::placeholder,
body.cc-standalone .cc-field textarea::placeholder,
#ajaxModal .form-control::placeholder,
#ajaxModal .cc-field input::placeholder,
#ajaxModal .cc-field textarea::placeholder {
    color: var(--cc-subtle);
}

body.cc-standalone .cc-page .form-control:disabled,
body.cc-standalone .cc-page select.form-control:disabled,
body.cc-standalone .cc-field input:disabled,
body.cc-standalone .cc-field select:disabled,
#ajaxModal .form-control:disabled,
#ajaxModal select.form-control:disabled,
#ajaxModal .cc-field input:disabled,
#ajaxModal .cc-field select:disabled {
    background: var(--cc-elevated);
    color: var(--cc-muted);
    cursor: not-allowed;
}

body.cc-standalone .cc-page .form-group,
#ajaxModal .form-group,
body.cc-standalone .cc-field,
#ajaxModal .cc-field {
    margin-bottom: 0;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}

body.cc-standalone .cc-page .form-group > label,
#ajaxModal .form-group > label,
body.cc-standalone .cc-field > label,
#ajaxModal .cc-field > label {
    display: block;
    margin: 0;
    font-size: 0.68rem;
    font-weight: 650;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--cc-muted);
}

body.cc-standalone .cc-field > label:has(input[type="checkbox"]),
#ajaxModal .cc-field > label:has(input[type="checkbox"]),
body.cc-standalone .cc-field > label:has(input[type="radio"]),
#ajaxModal .cc-field > label:has(input[type="radio"]) {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 36px;
    font-size: 0.84rem;
    font-weight: 600;
    letter-spacing: 0;
    text-transform: none;
    color: var(--cc-text);
    cursor: pointer;
}

body.cc-standalone .cc-page input[type="checkbox"],
body.cc-standalone .cc-page input[type="radio"],
#ajaxModal input[type="checkbox"],
#ajaxModal input[type="radio"] {
    width: 15px;
    height: 15px;
    margin: 0;
    accent-color: var(--cc-primary);
    vertical-align: middle;
    flex-shrink: 0;
}

body.cc-standalone .cc-page .general-form,
#ajaxModal .general-form {
    min-width: 0;
}

body.cc-standalone .cc-brand-id-hint,
#ajaxModal .cc-brand-id-hint,
body.cc-standalone .cc-brand-logo-hint,
#ajaxModal .cc-brand-logo-hint {
    margin: 0;
    font-size: 0.68rem;
    line-height: 1.35;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-module-multi {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6px;
    max-height: 200px;
    overflow: auto;
    padding: 6px;
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-elevated);
}

body.cc-standalone .cc-module-multi-item {
    display: flex;
    gap: 8px;
    align-items: flex-start;
    margin: 0;
    padding: 7px 9px;
    border-radius: 8px;
    background: var(--cc-card);
    border: 1px solid var(--cc-border);
    cursor: pointer;
    transition: border-color var(--cc-ease), background var(--cc-ease);
}

body.cc-standalone .cc-module-multi-item:hover {
    border-color: color-mix(in srgb, var(--cc-primary) 35%, var(--cc-border));
    background: var(--cc-primary-tint);
}

body.cc-standalone .cc-module-multi-item strong {
    display: block;
    font-size: 0.78rem;
    font-weight: 650;
    color: var(--cc-ink);
    line-height: 1.25;
}

body.cc-standalone .cc-module-multi-item em {
    display: block;
    font-style: normal;
    font-size: 0.66rem;
    color: var(--cc-muted);
    line-height: 1.25;
}

body.cc-standalone .cc-module-config-card,
#ajaxModal .cc-module-config-card {
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-elevated);
    padding: 8px 10px;
}

body.cc-standalone .cc-module-config-head,
#ajaxModal .cc-module-config-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
}

body.cc-standalone .cc-perm-box,
#ajaxModal .cc-perm-box {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    max-height: 160px;
    overflow: auto;
}

body.cc-standalone .cc-perm-item,
#ajaxModal .cc-perm-item {
    display: inline-flex;
    gap: 6px;
    align-items: center;
    margin: 0;
    min-height: 28px;
    padding: 3px 8px;
    border-radius: 999px;
    background: var(--cc-card);
    border: 1px solid var(--cc-border);
    font-size: 0.72rem;
    cursor: pointer;
}

body.cc-standalone .cc-access-stack,
#ajaxModal .cc-access-stack {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

body.cc-standalone .cc-access-lead,
#ajaxModal .cc-access-lead {
    margin: 0;
    font-size: 0.78rem;
    line-height: 1.4;
    color: var(--cc-muted);
}

body.cc-standalone .cc-access-section,
#ajaxModal .cc-access-section {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 12px 12px 11px;
    border: 1px solid var(--cc-border);
    border-radius: 10px;
    background: var(--cc-elevated);
}

body.cc-standalone .cc-access-section-head,
#ajaxModal .cc-access-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    min-height: 22px;
}

body.cc-standalone .cc-access-section-title,
#ajaxModal .cc-access-section-title {
    margin: 0;
    font-family: var(--cc-display, "Outfit", sans-serif);
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--cc-ink);
}

body.cc-standalone .cc-access-section-note,
#ajaxModal .cc-access-section-note {
    font-size: 0.66rem;
    font-weight: 600;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-access-scope,
body.cc-standalone .cc-access-defaults,
body.cc-standalone .cc-access-grid,
body.cc-standalone .cc-access-split,
#ajaxModal .cc-access-scope,
#ajaxModal .cc-access-defaults,
#ajaxModal .cc-access-grid,
#ajaxModal .cc-access-split {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px 12px;
}

body.cc-standalone .cc-branch-scope-options,
#ajaxModal .cc-branch-scope-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
}

body.cc-standalone .cc-branch-scope-option,
#ajaxModal .cc-branch-scope-option {
    display: flex;
    gap: 8px;
    align-items: flex-start;
    margin: 0;
    padding: 10px 12px;
    border: 1px solid var(--cc-border);
    border-radius: 10px;
    background: var(--cc-card);
    cursor: pointer;
}

body.cc-standalone .cc-branch-scope-option:has(input:checked),
#ajaxModal .cc-branch-scope-option:has(input:checked) {
    border-color: var(--cc-border-strong);
    box-shadow: inset 0 0 0 1px var(--cc-border-strong);
}

body.cc-standalone .cc-branch-scope-option input,
#ajaxModal .cc-branch-scope-option input {
    margin-top: 3px;
}

body.cc-standalone .cc-branch-scope-option strong,
#ajaxModal .cc-branch-scope-option strong {
    display: block;
    font-size: 0.84rem;
}

body.cc-standalone .cc-branch-scope-option em,
#ajaxModal .cc-branch-scope-option em {
    display: block;
    font-style: normal;
    font-size: 0.72rem;
    color: var(--cc-muted);
    margin-top: 2px;
}

body.cc-standalone .cc-field-label,
#ajaxModal .cc-field-label {
    display: block;
    margin-bottom: 6px;
    font-size: 0.78rem;
    font-weight: 600;
}

body.cc-standalone .cc-access-apps-tools,
#ajaxModal .cc-access-apps-tools {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

body.cc-standalone .cc-access-apps-count,
#ajaxModal .cc-access-apps-count {
    font-size: 0.68rem;
    font-weight: 600;
    color: var(--cc-muted);
    margin-right: 2px;
}

body.cc-standalone .cc-access-tool,
#ajaxModal .cc-access-tool {
    appearance: none;
    border: 1px solid var(--cc-border-strong);
    background: var(--cc-card);
    color: var(--cc-text);
    border-radius: 999px;
    min-height: 24px;
    padding: 0 9px;
    font-size: 0.66rem;
    font-weight: 650;
    letter-spacing: 0.02em;
    cursor: pointer;
    transition: border-color var(--cc-ease), background var(--cc-ease), color var(--cc-ease);
}

body.cc-standalone .cc-access-tool:hover,
#ajaxModal .cc-access-tool:hover {
    border-color: color-mix(in srgb, var(--cc-primary) 40%, var(--cc-border-strong));
    background: var(--cc-primary-tint);
    color: var(--cc-primary);
}

body.cc-standalone .cc-access-form .cc-module-multi,
#ajaxModal .cc-access-form .cc-module-multi {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 6px;
    max-height: 220px;
    padding: 6px;
    overflow-y: auto;
    background: var(--cc-card);
    border: 1px solid var(--cc-border);
    border-radius: 8px;
}

body.cc-standalone .cc-access-form .cc-module-multi-item,
#ajaxModal .cc-access-form .cc-module-multi-item {
    align-items: center;
    margin: 0;
    padding: 8px 9px;
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-surface, #fff);
    transition: border-color var(--cc-ease), background var(--cc-ease), box-shadow var(--cc-ease);
}

body.cc-standalone .cc-access-form .cc-module-multi-item:hover,
#ajaxModal .cc-access-form .cc-module-multi-item:hover {
    border-color: color-mix(in srgb, var(--cc-primary) 35%, var(--cc-border));
    background: var(--cc-primary-tint);
}

body.cc-standalone .cc-access-form .cc-module-multi-item.is-on,
#ajaxModal .cc-access-form .cc-module-multi-item.is-on {
    border-color: color-mix(in srgb, var(--cc-primary) 55%, var(--cc-border));
    background: var(--cc-primary-soft, var(--cc-primary-tint));
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--cc-primary) 25%, transparent);
}

body.cc-standalone .cc-access-form .cc-module-multi-item strong,
#ajaxModal .cc-access-form .cc-module-multi-item strong {
    font-size: 0.78rem;
}

body.cc-standalone .cc-access-form .cc-module-multi-item em,
#ajaxModal .cc-access-form .cc-module-multi-item em {
    font-size: 0.64rem;
}

body.cc-standalone .cc-access-advanced:not(.is-open),
#ajaxModal .cc-access-advanced:not(.is-open) {
    display: none;
}

body.cc-standalone .cc-access-form .cc-module-config,
#ajaxModal .cc-access-form .cc-module-config {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 220px;
    overflow-y: auto;
}

body.cc-standalone .cc-access-span {
    grid-column: 1 / -1;
}

body.cc-standalone .cc-user-results,
#ajaxModal .cc-user-results,
#ajaxModal .cc-owner-menu {
    margin-top: 4px;
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-card);
    max-height: 168px;
    overflow: auto;
    box-shadow: var(--cc-shadow-md);
    z-index: 5;
}

body.cc-standalone .cc-user-item,
body.cc-standalone .cc-role-user-item,
#ajaxModal .cc-user-item,
#ajaxModal .cc-role-user-item,
#ajaxModal .cc-owner-menu button {
    display: block;
    width: 100%;
    text-align: left;
    border: 0;
    border-bottom: 1px solid var(--cc-border);
    background: transparent;
    padding: 8px 10px;
    font-size: 0.8rem;
    cursor: pointer;
    color: var(--cc-text);
}

body.cc-standalone .cc-user-item:hover,
#ajaxModal .cc-user-item:hover,
#ajaxModal .cc-owner-menu button:hover {
    background: var(--cc-primary-soft);
    color: var(--cc-primary);
}

body.cc-standalone .cc-user-empty {
    padding: 10px;
    color: var(--cc-muted);
    font-size: 0.8rem;
}

#ajaxModal .cc-user-pick,
body.cc-standalone .cc-user-pick {
    display: grid;
    gap: 8px;
}

#ajaxModal .cc-user-pick-search,
body.cc-standalone .cc-user-pick-search {
    position: relative;
}

#ajaxModal .cc-user-pick-selected,
body.cc-standalone .cc-user-pick-selected {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    border: 1px solid var(--cc-border);
    border-radius: 12px;
    background: linear-gradient(180deg, var(--cc-elevated) 0%, var(--cc-card) 100%);
}

#ajaxModal .cc-user-pick-selected .cc-grant-identity,
body.cc-standalone .cc-user-pick-selected .cc-grant-identity {
    flex: 1;
    min-width: 0;
}

#ajaxModal .cc-user-pick-selected .cc-grant-identity strong,
body.cc-standalone .cc-user-pick-selected .cc-grant-identity strong {
    display: block;
    font-size: 0.88rem;
    line-height: 1.25;
}

#ajaxModal .cc-user-pick-selected .cc-grant-identity span,
body.cc-standalone .cc-user-pick-selected .cc-grant-identity span {
    display: block;
    color: var(--cc-muted);
    font-size: 0.72rem;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

#ajaxModal .cc-user-item.cc-role-user-item,
body.cc-standalone .cc-user-item.cc-role-user-item {
    display: flex;
    align-items: center;
    gap: 10px;
}

#ajaxModal .cc-user-pick-avatar,
body.cc-standalone .cc-user-pick-avatar {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    font-size: 0.68rem;
    flex: 0 0 auto;
}

#ajaxModal .cc-user-pick-copy,
body.cc-standalone .cc-user-pick-copy {
    display: grid;
    gap: 1px;
    min-width: 0;
}

#ajaxModal .cc-user-pick-copy strong,
body.cc-standalone .cc-user-pick-copy strong {
    font-size: 0.8rem;
    line-height: 1.25;
}

#ajaxModal .cc-user-pick-copy span,
body.cc-standalone .cc-user-pick-copy span {
    color: var(--cc-muted);
    font-size: 0.68rem;
    line-height: 1.25;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

#ajaxModal .cc-user-pick .cc-user-results,
body.cc-standalone .cc-user-pick .cc-user-results {
    position: absolute;
    left: 0;
    right: 0;
    top: calc(100% + 4px);
    z-index: 60;
    margin-top: 0;
}

/* Owner menu overlays content below the owner field */
#ajaxModal .cc-owner-field .cc-owner-menu {
    position: absolute;
    left: 0;
    right: 0;
    top: 100%;
    margin-top: 4px;
    z-index: 60;
}

body.cc-standalone .cc-check {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 36px;
    font-size: 0.84rem;
    font-weight: 600;
    cursor: pointer;
}

#ajaxModal .cc-module-level {
    width: auto;
    min-width: 120px;
    flex: 0 0 auto;
}

#ajaxModal .cc-module-config-head strong {
    font-size: 0.82rem;
    font-weight: 650;
    color: var(--cc-ink);
}

body.cc-standalone .cc-form-msg,
#ajaxModal .cc-form-msg,
#ajaxModal #cc-module-msg,
#ajaxModal .text-off {
    margin-top: 8px;
    padding: 8px 10px;
    border-radius: 8px;
    font-size: 0.8rem;
}

body.cc-standalone .cc-form-msg.is-error,
#ajaxModal .cc-form-msg.is-error {
    background: rgba(220, 38, 38, 0.08);
    border: 1px solid rgba(220, 38, 38, 0.22);
    color: var(--cc-danger, #b91c1c);
}

body.cc-standalone .cc-form-msg.is-ok,
#ajaxModal .cc-form-msg.is-ok {
    background: rgba(16, 185, 129, 0.1);
    border: 1px solid rgba(16, 185, 129, 0.22);
    color: var(--cc-ok, #047857);
}

#ajaxModal .cc-dup-box {
    grid-column: 1 / -1;
    margin: 0;
    padding: 12px 14px;
    border-radius: 12px;
    background: color-mix(in srgb, var(--cc-danger) 9%, var(--cc-card));
    border: 1px solid color-mix(in srgb, var(--cc-danger) 32%, var(--cc-border));
    color: var(--cc-ink);
}

#ajaxModal .cc-dup-box[hidden] {
    display: none !important;
}

#ajaxModal .cc-dup-copy,
#ajaxModal .cc-dup-existing,
#ajaxModal .cc-dup-hint {
    margin: 0;
    font-size: 0.8rem;
    line-height: 1.45;
    color: var(--cc-ink);
}

#ajaxModal .cc-dup-existing,
#ajaxModal .cc-dup-hint {
    margin-top: 6px;
    color: var(--cc-muted);
}

#ajaxModal .cc-dup-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}

#ajaxModal .cc-dup-chip {
    appearance: none;
    border: 1px solid color-mix(in srgb, var(--cc-primary) 35%, var(--cc-border));
    background: var(--cc-card);
    color: var(--cc-primary);
    border-radius: 999px;
    padding: 5px 12px;
    font: inherit;
    font-size: 0.75rem;
    font-weight: 650;
    cursor: pointer;
}

#ajaxModal .cc-dup-chip:hover,
#ajaxModal .cc-dup-chip:focus {
    background: var(--cc-primary-soft);
    outline: none;
}

#ajaxModal .cc-brand-name-hint,
#ajaxModal .cc-brand-name-status,
#ajaxModal .cc-branch-name-status {
    margin: 6px 0 0;
    font-size: 0.75rem;
    line-height: 1.4;
}

#ajaxModal .cc-brand-name-hint {
    color: var(--cc-muted);
}

#ajaxModal .cc-brand-name-status[hidden],
#ajaxModal .cc-branch-name-status[hidden] {
    display: none !important;
}

#ajaxModal .cc-brand-name-status.is-checking,
#ajaxModal .cc-branch-name-status.is-checking {
    color: var(--cc-muted);
}

#ajaxModal .cc-brand-name-status.is-available,
#ajaxModal .cc-brand-name-status.is-current,
#ajaxModal .cc-branch-name-status.is-available,
#ajaxModal .cc-branch-name-status.is-current {
    color: var(--cc-ok, #047857);
}

#ajaxModal .cc-brand-name-status.is-taken,
#ajaxModal .cc-brand-name-status.is-invalid,
#ajaxModal .cc-branch-name-status.is-taken,
#ajaxModal .cc-branch-name-status.is-invalid {
    color: var(--cc-danger, #b42318);
}

#ajaxModal #cc-brand-name:focus + .cc-brand-name-hint {
    color: var(--cc-muted);
}

html[data-cc-theme="dark"] #ajaxModal .cc-brand-name-status.is-available,
html[data-cc-theme="dark"] #ajaxModal .cc-brand-name-status.is-current,
html[data-cc-theme="dark"] #ajaxModal .cc-branch-name-status.is-available,
html[data-cc-theme="dark"] #ajaxModal .cc-branch-name-status.is-current {
    color: #6ee7b7;
}

html[data-cc-theme="dark"] #ajaxModal .cc-brand-name-status.is-taken,
html[data-cc-theme="dark"] #ajaxModal .cc-brand-name-status.is-invalid,
html[data-cc-theme="dark"] #ajaxModal .cc-branch-name-status.is-taken,
html[data-cc-theme="dark"] #ajaxModal .cc-branch-name-status.is-invalid {
    color: #fda4af;
}

/* Premium grant / access / subscription module pickers */
#ajaxModal .cc-grant-pro-stack {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

#ajaxModal .cc-grant-pro-lead {
    margin: 0;
    font-size: 0.8rem;
    line-height: 1.45;
    color: var(--cc-muted);
}

#ajaxModal .cc-grant-pro-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

#ajaxModal .cc-grant-brand-native {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    opacity: 0 !important;
    pointer-events: none !important;
}

#ajaxModal .cc-grant-mod-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 6px;
}

#ajaxModal .cc-grant-mod-head > label {
    margin: 0;
}

#ajaxModal .cc-grant-all-check {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    font-size: 0.72rem;
    font-weight: 650;
    letter-spacing: 0.02em;
    text-transform: uppercase;
    color: var(--cc-muted);
    cursor: pointer;
    user-select: none;
}

#ajaxModal .cc-grant-mod-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    max-height: 240px;
    overflow: auto;
    padding: 8px;
    border: 1px solid var(--cc-border);
    border-radius: 10px;
    background: var(--cc-elevated);
}

#ajaxModal .cc-grant-mod-item {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0;
    padding: 8px 10px;
    border: 1px solid var(--cc-border);
    border-radius: 10px;
    background: var(--cc-card);
    cursor: pointer;
    transition: border-color var(--cc-ease), background var(--cc-ease);
}

#ajaxModal .cc-grant-mod-item:hover,
#ajaxModal .cc-grant-mod-item.is-on {
    border-color: color-mix(in srgb, var(--cc-primary) 45%, var(--cc-border));
    background: var(--cc-primary-tint);
}

#ajaxModal .cc-grant-mod-item input {
    margin: 0;
    flex-shrink: 0;
}

#ajaxModal .cc-grant-mod-logo {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: var(--cc-elevated);
    color: var(--cc-muted);
    border: 1px solid var(--cc-border);
    font-size: 0.72rem;
    font-weight: 700;
}

#ajaxModal .cc-grant-mod-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

#ajaxModal .cc-grant-mod-copy strong {
    display: block;
    font-size: 0.8rem;
    font-weight: 650;
    color: var(--cc-ink);
    line-height: 1.25;
}

/* Shared branch multi-select (access / subscription / role / manage) */
#ajaxModal .cc-branch-check-list,
body.cc-standalone .cc-branch-check-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 220px;
    overflow: auto;
    padding: 8px 10px;
    border: 1px solid var(--cc-border-strong, #dfe5ef);
    border-radius: 10px;
    background: var(--cc-card, #fff);
}

#ajaxModal .cc-branch-check,
body.cc-standalone .cc-branch-check {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
    font-size: 0.84rem;
    font-weight: 500;
    color: var(--cc-text);
    cursor: pointer;
}

#ajaxModal .cc-branch-check-toolbar,
body.cc-standalone .cc-branch-check-toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0 0 8px;
}

#ajaxModal .cc-link,
body.cc-standalone .modal-body .cc-link {
    appearance: none;
    border: 0;
    background: transparent;
    padding: 0;
    margin: 0;
    font: inherit;
    font-size: 0.72rem;
    font-weight: 650;
    letter-spacing: 0.02em;
    color: var(--cc-primary);
    cursor: pointer;
    text-decoration: none;
}

#ajaxModal .cc-link:hover,
body.cc-standalone .modal-body .cc-link:hover {
    text-decoration: underline;
}

#ajaxModal .cc-field > label .text-danger,
#ajaxModal .cc-sub-field > label .text-danger,
#ajaxModal .form-group > label .text-danger,
body.cc-standalone .cc-field > label .text-danger {
    font-weight: 700;
    margin-left: 2px;
}

/* Keep brand picker above following branch/module panels */
#ajaxModal .cc-field:has(> .cc-brand-pick),
#ajaxModal .cc-sub-field:has(> .cc-brand-pick) {
    position: relative;
    z-index: 40;
    overflow: visible;
}

/* User / owner search lists overlay following sections (do not use position:relative here) */
#ajaxModal .cc-owner-field,
#ajaxModal .cc-grant-user-pick,
#ajaxModal .cc-field:has(> .cc-user-results),
#ajaxModal .cc-grant-section:has(.cc-grant-user-pick) {
    position: relative;
    z-index: 45;
    overflow: visible;
}

@media (max-width: 640px) {
    body.cc-standalone .cc-access-scope,
    body.cc-standalone .cc-access-defaults,
    body.cc-standalone .cc-access-grid,
    body.cc-standalone .cc-access-split,
    #ajaxModal .cc-access-scope,
    #ajaxModal .cc-access-defaults,
    #ajaxModal .cc-access-grid,
    #ajaxModal .cc-access-split,
    body.cc-standalone .cc-module-multi,
    body.cc-standalone .cc-access-form .cc-module-multi,
    #ajaxModal .cc-access-form .cc-module-multi,
    #ajaxModal .cc-grant-mod-grid,
    #ajaxModal .cc-grant-pro-row {
        grid-template-columns: 1fr;
    }
}
