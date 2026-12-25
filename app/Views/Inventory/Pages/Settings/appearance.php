<section class="inv-appearance-page" data-inventory-appearance-page="1">
    <style>
        .inv-appearance-page,
        .inv-appearance-page * { box-sizing: border-box; }
        .inv-appearance-page { width: 100%; max-width: 100%; overflow-x: hidden; color: var(--inv-text); }
        .inv-appearance-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; margin-bottom: 14px; }
        .inv-appearance-title h2 { margin: 0; font-size: 22px; line-height: 1.2; font-weight: 600; color: var(--inv-text); }
        .inv-appearance-title p { margin: 6px 0 0; max-width: 760px; color: var(--inv-muted); font-size: 13px; line-height: 1.5; }
        .inv-appearance-current { min-height: 36px; display: inline-flex; align-items: center; gap: 8px; padding: 7px 10px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-text-soft); font-size: 12px; font-weight: 600; white-space: nowrap; }
        .inv-appearance-current svg { width: 16px; height: 16px; color: var(--inv-primary); }
        .inv-appearance-card { border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface); box-shadow: var(--inv-shadow-sm); overflow: hidden; }
        .inv-appearance-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; border-bottom: 1px solid var(--inv-border); }
        .inv-appearance-card-head h3 { margin: 0; display: flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 600; color: var(--inv-text); }
        .inv-appearance-card-head h3 svg { width: 17px; height: 17px; color: var(--inv-primary); }
        .inv-appearance-card-head p { margin: 4px 0 0; color: var(--inv-muted); font-size: 12px; }
        .inv-appearance-body { padding: 14px 16px 16px; }
        .inv-theme-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .inv-theme-option { min-width: 0; min-height: 68px; display: grid; grid-template-columns: 32px minmax(0, 1fr) 18px; align-items: center; gap: 10px; padding: 9px 10px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-text); text-align: left; cursor: pointer; font: inherit; transition: border-color .16s ease, background .16s ease, box-shadow .16s ease; }
        .inv-theme-option:hover { border-color: var(--inv-border-strong); background: var(--inv-surface-soft); }
        .inv-theme-option.is-selected { border-color: var(--inv-primary); box-shadow: 0 0 0 2px var(--inv-primary-soft); }
        .inv-theme-swatch { width: 30px; height: 30px; border-radius: var(--inv-radius-sm); border: 1px solid var(--inv-border); box-shadow: inset 0 0 0 1px var(--inv-border); }
        .inv-theme-copy { min-width: 0; }
        .inv-theme-copy strong { display: block; color: var(--inv-text); font-size: 12px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .inv-theme-copy small { display: block; margin-top: 2px; color: var(--inv-muted); font-size: 10.5px; }
        .inv-theme-check { width: 18px; height: 18px; color: var(--inv-primary); opacity: 0; }
        .inv-theme-option.is-selected .inv-theme-check { opacity: 1; }
        .inv-appearance-note { margin: 12px 0 0; padding: 10px 12px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface-soft); color: var(--inv-muted); font-size: 11.5px; line-height: 1.5; }
        .inv-mode-row { margin-top: 14px; display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 12px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface-soft); }
        .inv-mode-row strong { display: block; font-size: 13px; font-weight: 600; color: var(--inv-text); }
        .inv-mode-row small { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 11.5px; }
        .inv-mode-badge { min-height: 28px; display: inline-flex; align-items: center; gap: 6px; padding: 5px 8px; border-radius: var(--inv-radius-xs); background: var(--inv-primary-soft); color: var(--inv-primary); font-size: 11px; font-weight: 600; white-space: nowrap; }
        .inv-mode-badge svg { width: 14px; height: 14px; }
        @media (max-width: 1120px) { .inv-theme-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 860px) { .inv-theme-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 560px) { .inv-appearance-head { flex-direction: column; } .inv-theme-grid { grid-template-columns: 1fr; } .inv-mode-row { align-items: flex-start; flex-direction: column; } }
    </style>

    <div class="inv-appearance-head">
        <div class="inv-appearance-title">
            <h2>Appearance</h2>
            <p>Choose the Inventory accent theme. The selected accent applies across Requests, Masters, Stock Control, drawers, buttons and navigation.</p>
        </div>
        <div class="inv-appearance-current"><i data-lucide="palette"></i><span>Current:</span><strong data-current-accent-name>Graphite</strong></div>
    </div>

    <article class="inv-appearance-card">
        <div class="inv-appearance-card-head">
            <div>
                <h3><i data-lucide="swatch-book"></i> Accent themes</h3>
                <p>Select a preset to preview and save it immediately.</p>
            </div>
        </div>
        <div class="inv-appearance-body">
            <div class="inv-theme-grid" role="group" aria-label="Inventory accent themes">
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="default" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Graphite</strong><small>#344054</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="lavender" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Lavender</strong><small>#706FD3</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="red" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Signal Red</strong><small>#FF5252</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="indigo" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Indigo</strong><small>#575FCF</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="midnight" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Midnight</strong><small>#1E272E</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="coral" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Coral</strong><small>#FC5C65</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="apricot" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Apricot</strong><small>#FEA47F</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="charcoal" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Charcoal</strong><small>#2F3542</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="royal" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Royal Indigo</strong><small>#5352ED</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="slate" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Slate</strong><small>#747D8C</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="teal" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Teal</strong><small>#38ADA9</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="violet" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Violet</strong><small>#8E23CE</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
                <button class="inv-theme-option" type="button" data-inventory-accent-choice="rose" aria-pressed="false"><span class="inv-theme-swatch"></span><span class="inv-theme-copy"><strong>Rose</strong><small>#DD3290</small></span><i class="inv-theme-check" data-lucide="check"></i></button>
            </div>

            <div class="inv-mode-row">
                <div><strong>Light / dark mode</strong><small>Use the sun/moon control in the top bar. Accent and light/dark mode are independent.</small></div>
                <span class="inv-mode-badge"><i data-lucide="sun-moon"></i> Global top-bar toggle</span>
            </div>
            <p class="inv-appearance-note">Graphite is the shared ERP accent, the same one HRMS uses. The other accents stay available. The selection is stored locally and reused on future Inventory visits in this browser.</p>
        </div>
    </article>

    <script>
        (function(){
            if(window.InventoryAccentTheme && typeof window.InventoryAccentTheme.sync === 'function'){
                window.InventoryAccentTheme.sync();
            }
            if(window.lucide && window.lucide.createIcons){ window.lucide.createIcons(); }
        }());
    </script>
</section>
