<?php defined('SYSTEMPATH') || exit('No direct script access allowed'); ?>
<section class="fn-screen is-settings" data-workspace="<?= esc($workspace ?? 'common') ?>" data-page="<?= esc($page ?? 'appearance') ?>">
<div class="fincore-settings-page" data-fincore-settings-page data-settings-scope="<?= esc($settings_scope ?? 'common') ?>" data-settings-tab="<?= esc($settings_tab ?? 'appearance') ?>">
<div class="set-toast" data-settings-toast></div>

    <div class="set-page-stack">
        <header class="set-header-card">
            <div class="set-title">
                <span class="set-title-badge" data-i18n="ui.Finance Settings">Finance Settings</span>
                <strong data-i18n="nav.settings">Settings</strong>
                <span data-i18n="ui.Appearance, finance defaults, notifications and saved preferences for the whole finance website.">Appearance, finance defaults, notifications and saved preferences for the whole finance website.</span>
            </div>
            <div class="set-actions">
                <span class="set-auto-save-note"><i data-lucide="zap"></i><span data-i18n="ui.Changes apply instantly">Changes apply instantly</span></span>
                <button class="set-btn" type="button" data-settings-action="reset">
                    <i data-lucide="rotate-ccw"></i><span data-i18n="ui.Reset">Reset</span>
                </button>
            </div>
        </header>

        <nav class="set-card set-tabs" aria-label="Settings sections">
            <button class="set-tab-pill is-active" type="button" data-set-tab="appearance"><i data-lucide="palette"></i><span data-i18n="ui.Appearance">Appearance</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="theme"><i data-lucide="swatch-book"></i><span>Custom Theme</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="language"><i data-lucide="languages"></i><span>Language</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="timezone"><i data-lucide="clock"></i><span>Timezone</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="finance-settings"><i data-lucide="sliders-horizontal"></i><span data-i18n="ui.Finance Settings">Finance Settings</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="templates"><i data-lucide="printer"></i><span>Print</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="transaction"><i data-lucide="receipt"></i><span>Transaction</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="txn-message"><i data-lucide="message-square"></i><span>Transaction Message</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="party"><i data-lucide="users"></i><span>Party</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="item"><i data-lucide="package"></i><span>Item</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="notifications"><i data-lucide="bell"></i><span data-i18n="ui.Notifications">Notifications</span></button>
            <button class="set-tab-pill" type="button" data-set-tab="saved-summary"><i data-lucide="database"></i><span data-i18n="ui.Saved Summary">Saved Summary</span></button>
        </nav>

        <div class="set-tab-panels">
                <section class="set-card set-panel set-tab-panel is-active" data-set-panel="appearance" id="set-appearance-section">
                    <div class="set-crumb">Finance <span>›</span> Settings <span>›</span> Appearance</div>
                    <div class="set-panel-title">
                        <div>
                            <strong data-i18n="ui.Appearance">Appearance</strong>
                            <span>Workspace look, colors, density, and motion. Saved for this finance workspace.</span>
                        </div>
                        <span class="set-live-pill"><i></i>Live preview</span>
                    </div>

                    <div class="set-appear-studio">
                        <div class="set-appear-block">
                            <div>
                                <h3>Theme</h3>
                                <p>Light, dark, or follow the device setting.</p>
                            </div>
                            <div class="set-theme-grid" role="radiogroup" aria-label="Theme">
                                <button class="set-theme-card" type="button" data-appearance="light">
                                    <span class="set-theme-preview light"><i></i><span></span><span></span></span>
                                    <span><strong>Light</strong><small>Bright workspace</small></span>
                                </button>
                                <button class="set-theme-card" type="button" data-appearance="dark">
                                    <span class="set-theme-preview dark"><i></i><span></span><span></span></span>
                                    <span><strong>Dark</strong><small>Low-glare workspace</small></span>
                                </button>
                                <button class="set-theme-card" type="button" data-appearance="system">
                                    <span class="set-theme-preview system"><i></i><span></span><span></span></span>
                                    <span><strong>System</strong><small>Match device setting</small></span>
                                </button>
                            </div>
                        </div>

                        <div class="set-appear-block">
                            <div>
                                <h3>Custom theme</h3>
                                <p>Sidebar, header, selection and buttons are chosen separately. A previously saved palette is kept as your starting theme.</p>
                            </div>
                            <button class="set-btn" type="button" data-set-tab="theme">Open theme builder</button>
                        </div>

                        <div class="set-appear-block">
                            <div>
                                <h3>Density</h3>
                                <p>Control padding and control size across Finance.</p>
                            </div>
                            <div class="set-choice-row">
                                <button class="set-choice" type="button" data-density="compact">Compact</button>
                                <button class="set-choice" type="button" data-density="comfortable">Comfortable</button>
                                <button class="set-choice" type="button" data-density="spacious">Spacious</button>
                            </div>
                        </div>

                        <div class="set-appear-block">
                            <div>
                                <h3>Corners</h3>
                                <p>Sharp, soft Google-like, or fully rounded.</p>
                            </div>
                            <div class="set-choice-row">
                                <button class="set-choice" type="button" data-radius="sharp">Sharp</button>
                                <button class="set-choice" type="button" data-radius="soft">Soft</button>
                                <button class="set-choice" type="button" data-radius="round">Round</button>
                            </div>
                        </div>

                        <div class="set-choice-grid">
                            <div class="set-appear-block">
                                <div><h3>Motion</h3><p>Animation level for loaders and hovers.</p></div>
                                <div class="set-choice-row">
                                    <button class="set-choice" type="button" data-motion="full">Full</button>
                                    <button class="set-choice" type="button" data-motion="reduced">Reduced</button>
                                </div>
                            </div>
                            <div class="set-appear-block">
                                <div><h3>Top bar</h3><p>Solid or frosted glass header.</p></div>
                                <div class="set-choice-row">
                                    <button class="set-choice" type="button" data-header="solid">Solid</button>
                                    <button class="set-choice" type="button" data-header="glass">Glass</button>
                                </div>
                            </div>
                            <div class="set-appear-block">
                                <div><h3>Contrast</h3><p>Standard or higher-contrast text.</p></div>
                                <div class="set-choice-row">
                                    <button class="set-choice" type="button" data-contrast="standard">Standard</button>
                                    <button class="set-choice" type="button" data-contrast="high">High</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="finance-settings" id="set-defaults-section">
                    <div class="set-panel-title">
                        <div>
                            <strong data-i18n="ui.Finance Settings">Finance Settings</strong>
                            <span data-i18n="ui.Currency, posting mode, date display and financial year defaults used across vouchers, reports, and module APIs.">Currency, posting mode, date display and financial year defaults used across vouchers, reports, and module APIs.</span>
                        </div>
                    </div>

                    <div class="set-form">
                        <div class="set-field" data-accounting-field="1">
                            <label data-i18n="ui.Base Currency">Base Currency</label>
                            <select class="set-select" data-setting-field="currency">
                                <option>INR - Indian Rupee</option>
                                <option>USD - US Dollar</option>
                                <option>AED - UAE Dirham</option>
                                <option>GBP - British Pound</option>
                            </select>
                        </div>
                        <div class="set-field" data-accounting-field="1">
                            <label data-i18n="ui.Financial Year Start">Financial Year Start</label>
                            <select class="set-select" data-setting-field="financial_year_start">
                                <option>April</option>
                                <option>January</option>
                                <option>July</option>
                                <option>October</option>
                            </select>
                        </div>
                        <div class="set-field" data-accounting-field="1">
                            <label data-i18n="ui.Posting Mode">Posting Mode</label>
                            <select class="set-select" data-setting-field="posting_mode">
                                <option>Approval first</option>
                                <option>Direct posting</option>
                                <option>Draft then approve</option>
                            </select>
                        </div>
                    </div>

                    <div class="set-shell-bridge"><i></i><span data-i18n="ui.Every option saves automatically and applies across Home, Finance and Accounting.">Every option saves automatically and applies across Home, Finance and Accounting.</span></div>

                    <div class="set-live-preview" data-settings-live-preview>
                        <div class="set-live-preview-item"><small data-i18n="ui.Language">Language</small><strong data-settings-preview="language">—</strong></div>
                        <div class="set-live-preview-item"><small data-i18n="ui.Date & Time">Date &amp; Time</small><strong data-settings-preview="datetime">—</strong></div>
                        <div class="set-live-preview-item"><small data-i18n="ui.Sample Amount">Sample Amount</small><strong data-settings-preview="currency">—</strong></div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="theme" id="set-theme-section">
                    <div class="set-crumb">General Settings <span>›</span> Custom Theme Builder</div>
                    <div class="set-panel-title">
                        <div>
                            <strong>Custom Theme Builder</strong>
                            <span>Pick each surface on its own. Text colour is chosen automatically so it stays readable.</span>
                        </div>
                    </div>
                    <div class="fn-theme-builder" data-theme-builder>
                        <div class="fn-theme-library" data-theme-library></div>
                        <label class="fn-theme-link"><input type="checkbox" data-theme-link> Use the same colour for the sidebar and the top bar</label>
                        <div class="fn-theme-slots">
                            <div class="fn-slot is-on" data-slot="side" tabindex="0"><span>Sidebar background</span><input type="color" data-slot-color="side" value="#142D4E" aria-label="Sidebar background"></div>
                            <div class="fn-slot" data-slot="header" tabindex="0"><span>Top bar background</span><input type="color" data-slot-color="header" value="#1C3B60" aria-label="Top bar background"></div>
                            <div class="fn-slot" data-slot="tab" tabindex="0"><span>Selected workspace tab</span><input type="color" data-slot-color="tab" value="#34577D" aria-label="Selected workspace tab"></div>
                            <div class="fn-slot" data-slot="module" tabindex="0"><span>Selected module</span><input type="color" data-slot-color="module" value="#34577D" aria-label="Selected module"></div>
                            <div class="fn-slot" data-slot="primary" tabindex="0"><span>Primary action buttons</span><input type="color" data-slot-color="primary" value="#142D4E" aria-label="Primary action buttons"></div>
                            <div class="fn-slot" data-slot="secondary" tabindex="0"><span>Secondary accents</span><input type="color" data-slot-color="secondary" value="#4879B0" aria-label="Secondary accents"></div>
                            <div class="fn-slot" data-slot="canvas" tabindex="0"><span>Content background</span><input type="color" data-slot-color="canvas" value="#EAF0F7" aria-label="Content background"></div>
                        </div>
                        <div class="fn-theme-tools">
                            <label>HEX <input type="text" data-theme-hex maxlength="7" spellcheck="false" value="#142D4E"></label>
                            <label>R <input type="number" data-theme-r min="0" max="255" value="20"></label>
                            <label>G <input type="number" data-theme-g min="0" max="255" value="45"></label>
                            <label>B <input type="number" data-theme-b min="0" max="255" value="78"></label>
                            <p data-theme-contrast></p>
                        </div>
                        <div class="fn-theme-swatches" data-theme-swatches></div>
                        <div class="fn-theme-row"><span>Suggested</span><div data-theme-suggest></div></div>
                        <div class="fn-theme-row"><span>Recent</span><div data-theme-recent></div></div>
                        <div class="fn-theme-preview" data-theme-preview>
                            <div data-prev-side><b></b><i></i><i></i></div>
                            <div data-prev-main>
                                <div data-prev-top><span data-prev-tab>Finance</span><span data-prev-btn>Create</span></div>
                                <div data-prev-body><span data-prev-mod>Invoices</span></div>
                            </div>
                        </div>
                        <div class="fn-theme-actions">
                            <button type="button" class="set-btn" data-theme-action="save">Save Theme</button>
                            <button type="button" class="set-btn" data-theme-action="save-new">Save as New Theme</button>
                            <button type="button" class="set-btn" data-theme-action="rename">Rename Theme</button>
                            <button type="button" class="set-btn" data-theme-action="duplicate">Duplicate Theme</button>
                            <button type="button" class="set-btn" data-theme-action="delete">Delete Custom Theme</button>
                            <button type="button" class="set-btn" data-theme-action="restore">Restore Default</button>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="language" id="set-language-section">
                    <div class="set-crumb">General Settings <span>›</span> Language</div>
                    <div class="set-panel-title">
                        <div>
                            <strong>Language</strong>
                            <span>Applies across Home, Finance and Accounting.</span>
                        </div>
                    </div>
                    <div class="set-form">
                        <div class="set-field">
                            <label>Language</label>
                            <select class="set-select" data-setting-field="language">
                                <option>English (US)</option>
                                <option>English (India)</option>
                                <option>Hindi</option>
                                <option>Telugu</option>
                                <option>Tamil</option>
                            </select>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="timezone" id="set-timezone-section">
                    <div class="set-crumb">General Settings <span>›</span> Timezone and Date Format</div>
                    <div class="set-panel-title">
                        <div>
                            <strong>Timezone and Date Format</strong>
                            <span>Applies across Home, Finance and Accounting.</span>
                        </div>
                    </div>
                    <div class="set-form">
                        <div class="set-field">
                            <label>Timezone</label>
                            <select class="set-select" data-setting-field="timezone">
                                <option>Asia/Kolkata</option>
                                <option>Asia/Dubai</option>
                                <option>Europe/London</option>
                                <option>America/New_York</option>
                                <option>UTC</option>
                            </select>
                        </div>
                        <div class="set-field">
                            <label>Date Format</label>
                            <select class="set-select" data-setting-field="date_format">
                                <option>May 25, 2026</option>
                                <option>25 May 2026</option>
                                <option>25/05/2026</option>
                                <option>2026-05-25</option>
                            </select>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="templates" id="set-templates-section">
                    <div class="set-panel-title">
                        <div>
                            <strong>Print</strong>
                            <span>Pick a print layout, company header fields, and colors. The invoice on the right updates as you change the theme.</span>
                        </div>
                        <button class="set-primary-btn" type="button" data-tpl-save>Save Print Theme</button>
                    </div>
                    <div class="print-designer" data-print-designer>
                        <div class="print-designer-left">
                            <div class="print-type-row">
                                <select id="printVoucherType">
                                    <option value="sales">Sale</option>
                                    <option value="purchase">Purchase</option>
                                    <option value="payment">Payment</option>
                                    <option value="receipt">Receipt</option>
                                    <option value="journal">Journal</option>
                                    <option value="contra">Contra</option>
                                    <option value="credit_note">Credit Note</option>
                                    <option value="debit_note">Debit Note</option>
                                </select>
                            </div>
                            <div class="print-top-tabs">
                                <button type="button" class="print-top-tab is-active" data-printer="regular">Regular Printer</button>
                                <button type="button" class="print-top-tab" data-printer="thermal">Thermal Printer</button>
                            </div>
                            <div class="print-sub-tabs">
                                <button type="button" class="print-sub-tab is-active" data-print-pane="layout">Change Layout</button>
                                <button type="button" class="print-sub-tab" data-print-pane="colors">Change Colors</button>
                            </div>
                            <div data-print-pane-body="layout">
                                <div class="print-theme-row">
                                    <button type="button" class="print-theme-nav" id="printThemePrev" aria-label="Previous themes">&lt;</button>
                                    <div class="print-theme-track" id="printThemeTrack"></div>
                                    <button type="button" class="print-theme-nav" id="printThemeNext" aria-label="Next themes">&gt;</button>
                                </div>
                                <h4 class="print-header-title">Print Company Info / Header</h4>
                                <div class="print-opt"><input type="checkbox" id="printDefaultPrinter" checked> <div class="print-opt-body"><label for="printDefaultPrinter" id="printDefaultPrinterLabel">Make Regular Printer Default</label></div></div>
                                <div class="print-opt"><input type="checkbox" id="printRepeatHeader" checked> <div class="print-opt-body"><label for="printRepeatHeader">Print repeat header in all pages</label></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowCompany" checked> <div class="print-opt-body"><label for="printShowCompany">Company Name</label><input type="text" id="printCompanyName"></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowLogo" checked> <div class="print-opt-body"><label for="printShowLogo">Company Logo</label></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowAddress" checked> <div class="print-opt-body"><label for="printShowAddress">Address</label><input type="text" id="printCompanyAddress"></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowEmail" checked> <div class="print-opt-body"><label for="printShowEmail">Email</label><input type="email" id="printCompanyEmail"></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowPhone" checked> <div class="print-opt-body"><label for="printShowPhone">Phone Number</label><input type="text" id="printCompanyPhone"></div></div>
                                <div class="print-opt"><input type="checkbox" id="printShowGstin" checked> <div class="print-opt-body"><label for="printShowGstin">GSTIN on Sale</label><input type="text" id="printCompanyGstin"></div></div>
                            </div>
                            <div data-print-pane-body="colors" hidden>
                                <div class="print-color-row">
                                    <div><label for="printAccent">Accent / table header</label><input type="color" id="printAccent" value="#6d5cae"></div>
                                    <div><label for="printTitleColor">Title color</label><input type="color" id="printTitleColor" value="#c026d3"></div>
                                </div>
                            </div>
                        </div>
                        <div class="print-designer-right">
                            <iframe id="printPreviewFrame" class="print-preview-frame" title="Print preview"></iframe>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="transaction" id="set-transaction-section">
                    <div class="set-panel-title"><div><strong>Transaction</strong><span>Invoice header, item table, taxes, prefixes, and billing type used on sales and purchase vouchers.</span></div></div>
                    <div class="biz-grid">
                        <div class="biz-col">
                            <h4>Transaction Header</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.invoice_no"><span>Invoice/Bill No.</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.add_time"><span>Add Time on Transactions</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.cash_sale_default"><span>Cash Sale by default</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.billing_name"><span>Billing Name of Parties</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.customer_po"><span>Customers P.O. Details on Transactions</span></label>
                            <h4 style="margin-top:18px;">More Transaction Features</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.eway_bill"><span>E-way bill no</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.quick_entry"><span>Quick Entry</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.hide_invoice_preview"><span>Do not Show Invoice Preview</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.repeat_invoices"><span>Repeat Invoices</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.barcode_edit"><span>Enable Passcode for transaction edit/delete</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.discount_during_payments"><span>Discount During Payments</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.link_payments"><span>Link Payments to Invoices</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.due_dates"><span>Due Dates and Payment Terms</span></label>
                        </div>
                        <div class="biz-col">
                            <h4>Items Table</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.inclusive_tax"><span>Inclusive/Exclusive Tax on Rate(Price/Unit)</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.display_purchase_price"><span>Display Purchase Price of Items</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.last_5_sale_price"><span>Show last 5 Sale Price of Items</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.last_5_purchase_price"><span>Show last 5 Purchase Price of Items</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.free_item_qty"><span>Free Item Quantity</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.count_column"><span>Count</span></label>
                            <h4 style="margin-top:18px;">Transaction Prefixes</h4>
                            <div class="biz-row"><span>Firm</span><input type="text" data-biz-text="transaction.firm" placeholder="Company prefix"></div>
                            <div class="biz-prefix-box">
                                <div><label>Sale</label><input type="text" data-biz-text="transaction.prefix_sale"></div>
                                <div><label>Credit Note</label><input type="text" data-biz-text="transaction.prefix_credit_note"></div>
                                <div><label>Sale Order</label><input type="text" data-biz-text="transaction.prefix_sale_order"></div>
                                <div><label>Purchase Order</label><input type="text" data-biz-text="transaction.prefix_purchase_order"></div>
                                <div><label>Estimate</label><input type="text" data-biz-text="transaction.prefix_estimate"></div>
                                <div><label>Proforma Invoice</label><input type="text" data-biz-text="transaction.prefix_proforma"></div>
                                <div><label>Delivery Challan</label><input type="text" data-biz-text="transaction.prefix_delivery"></div>
                                <div><label>Payment In</label><input type="text" data-biz-text="transaction.prefix_payment_in"></div>
                            </div>
                        </div>
                        <div class="biz-col">
                            <h4>Taxes, Discount &amp; Totals</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.txn_wise_tax"><span>Transaction wise Tax</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.txn_wise_discount"><span>Transaction wise Discount</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="transaction.round_off"><span>Round Off Total</span></label>
                            <div class="biz-row">Nearest <select data-biz-text="transaction.round_nearest"><option>1</option><option>0.5</option><option>0.05</option></select> To <select data-biz-text="transaction.round_to"><option>1</option><option>5</option><option>10</option></select></div>
                            <h4 style="margin-top:18px;">Billing Type</h4>
                            <label class="biz-radio"><input type="radio" name="bizBillingType" value="lite" data-biz-radio="transaction.billing_type"> Lite Sale</label>
                            <label class="biz-radio"><input type="radio" name="bizBillingType" value="full" data-biz-radio="transaction.billing_type"> Full Sale</label>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="txn-message" id="set-txn-message-section">
                    <div class="set-panel-title"><div><strong>Transaction Message</strong><span>Choose how invoices are shared and which voucher types send a message automatically.</span></div></div>
                    <div class="msg-wrap">
                        <div>
                            <h4 class="biz-col" style="display:block;margin-bottom:8px;">Select Message Type:</h4>
                            <div class="msg-channel">
                                <button type="button" class="msg-channel-btn is-active" data-msg-channel="app">Send via App</button>
                                <button type="button" class="msg-channel-btn" data-msg-channel="whatsapp">Send via Personal WhatsApp</button>
                            </div>
                            <h4>Message Recipient Settings:</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="message.send_to_party"><span>Send Message to Party</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.send_update"><span>Send Transaction Update Message</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.copy_to_self"><span>Send Message Copy to Self</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.auto_share_network"><span>Auto Share Invoices on Network</span></label>
                            <h4 style="margin-top:16px;">Message Content:</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="message.include_balance"><span>Party Current Balance in Message</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.web_invoice_link"><span>Web invoice link in Message</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="message.payment_link"><span>Send payment link in Message</span></label>
                            <h4 style="margin-top:16px;">Send Automatic Message for:</h4>
                            <div class="msg-auto">
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_sales"><span>Sales</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_purchase"><span>Purchase</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_sales_return"><span>Sales Return</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_purchase_return"><span>Purchase Return</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_payment_in"><span>Payment In</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_payment_out"><span>Payment Out</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_sale_order"><span>Sale Order</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_purchase_order"><span>Purchase Order</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_estimate"><span>Estimate</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_proforma"><span>Proforma Invoice</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_delivery"><span>Delivery Challan</span></label>
                                <label class="biz-check"><input type="checkbox" data-biz="message.auto_cancelled"><span>Cancelled Invoice</span></label>
                            </div>
                        </div>
                        <div class="msg-edit">
                            <div class="biz-row">Transaction Type:
                                <select data-biz-text="message.txn_type" id="msgTxnType">
                                    <option value="sales">Sales Transaction</option>
                                    <option value="purchase">Purchase Transaction</option>
                                    <option value="payment_in">Payment In</option>
                                    <option value="payment_out">Payment Out</option>
                                </select>
                            </div>
                            <label>Edit Message</label>
                            <textarea data-biz-text="message.body" id="msgBody"></textarea>
                            <input type="text" data-biz-text="message.footer" id="msgFooter" placeholder="Footer" style="width:100%;margin-top:8px;min-height:36px;border:1px solid #e2e8f0;border-radius:8px;padding:8px 10px;">
                            <div class="msg-preview" id="msgPreview"><small>Message Preview</small><div data-msg-preview-body></div></div>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="party" id="set-party-section">
                    <div class="set-panel-title"><div><strong>Party</strong><span>Party grouping, shipping, payment reminders, extra print fields, and loyalty.</span></div></div>
                    <div class="biz-grid">
                        <div class="biz-col">
                            <h4>Party Settings</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="party.grouping"><span>Party Grouping</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="party.shipping_address"><span>Shipping Address</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="party.manage_status"><span>Manage Party Status</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="party.payment_reminder"><span>Enable Payment Reminder</span></label>
                            <div class="biz-row">Remind me for payment due in <input type="number" min="1" data-biz-text="party.reminder_days" style="width:72px;"> (days)</div>
                        </div>
                        <div class="biz-col">
                            <h4>Additional fields</h4>
                            <div class="biz-extra"><input type="checkbox" data-biz="party.extra1"><input type="text" data-biz-text="party.extra1_label"><label class="biz-switch"><input type="checkbox" data-biz="party.extra1_print"> Show In Print</label></div>
                            <div class="biz-extra"><input type="checkbox" data-biz="party.extra2"><input type="text" data-biz-text="party.extra2_label"><label class="biz-switch"><input type="checkbox" data-biz="party.extra2_print"> Show In Print</label></div>
                            <div class="biz-extra"><input type="checkbox" data-biz="party.extra3"><input type="text" data-biz-text="party.extra3_label"><label class="biz-switch"><input type="checkbox" data-biz="party.extra3_print"> Show In Print</label></div>
                            <div class="biz-extra"><input type="checkbox" data-biz="party.extra4"><input type="text" data-biz-text="party.extra4_label"><label class="biz-switch"><input type="checkbox" data-biz="party.extra4_print"> Show In Print</label></div>
                        </div>
                        <div class="biz-col">
                            <h4>Enable Loyalty Point</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="party.loyalty"><span>Enable Loyalty Point</span></label>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="item" id="set-item-section">
                    <div class="set-panel-title"><div><strong>Item</strong><span>Stock, units, tax, MRP, serial/batch tracking, and extra item fields on vouchers.</span></div></div>
                    <div class="biz-grid">
                        <div class="biz-col">
                            <h4>Item Settings</h4>
                            <label class="biz-check"><input type="checkbox" data-biz="item.enable_item"><span>Enable Item</span></label>
                            <div class="biz-row">What do you sell?
                                <select data-biz-text="item.sell_type">
                                    <option value="product_service">Product/Service</option>
                                    <option value="product">Product</option>
                                    <option value="service">Service</option>
                                </select>
                            </div>
                            <label class="biz-check"><input type="checkbox" data-biz="item.barcode"><span>Barcode Scan</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.stock"><span>Stock Maintenance</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.manufacturing"><span>Manufacturing</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.low_stock_dialog"><span>Show Low Stock Dialog</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.items_unit"><span>Items Unit</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.default_unit"><span>Default Unit</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.category"><span>Item Category</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.party_wise_rate"><span>Party Wise Item Rate</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.description"><span>Description</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.item_wise_tax"><span>Item wise Tax</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.item_wise_discount"><span>Item wise Discount</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.update_sale_price"><span>Update Sale Price from Transaction</span></label>
                        </div>
                        <div class="biz-col">
                            <h4>Additional Item Fields</h4>
                            <div class="biz-extra"><input type="checkbox" data-biz="item.mrp"><input type="text" data-biz-text="item.mrp_label"></div>
                            <label class="biz-check"><input type="checkbox" data-biz="item.tax_on_mrp"><span>Calculate Tax based on MRP</span></label>
                            <h4 style="margin-top:16px;">Serial No. Tracking</h4>
                            <div class="biz-extra"><input type="checkbox" data-biz="item.serial"><input type="text" data-biz-text="item.serial_label"></div>
                            <h4 style="margin-top:16px;">Batch Tracking</h4>
                            <div class="biz-extra"><input type="checkbox" data-biz="item.batch"><input type="text" data-biz-text="item.batch_label"></div>
                            <label class="biz-check"><input type="checkbox" data-biz="item.exp_date"><span>Exp Date</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.mfg_date"><span>Mfg Date</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.model_no"><span>Model No.</span></label>
                            <label class="biz-check"><input type="checkbox" data-biz="item.size"><span>Size</span></label>
                        </div>
                        <div class="biz-col">
                            <h4>Item Custom Fields</h4>
                            <p style="font-size:13px;color:#64748b;">Turn on extra columns here. They appear on item entry and can be printed when enabled for the party extra fields as well.</p>
                        </div>
                    </div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="notifications" id="set-notifications-section">
                    <div class="set-panel-title">
                        <div>
                            <strong>Notifications</strong>
                            <span>Controls the finance notification bell, email alerts, weekly reports and finance alert rules.</span>
                        </div>
                        <span class="set-live-pill"><i></i>Bell sync</span>
                    </div>

                    <div class="set-shell-bridge"><i></i>Notification toggles sync with the topbar bell and finance request alerts across the ERP shell.</div>
                    <div data-settings-notifications></div>
                </section>

                <section class="set-card set-panel set-tab-panel" data-set-panel="saved-summary" id="set-summary-section">
                    <div class="set-panel-title">
                        <div>
                            <strong>Saved Summary</strong>
                            <span>Live preferences stored in finance_db and applied to the whole finance website.</span>
                        </div>
                    </div>

                    <div class="set-kpi-row" data-settings-kpis></div>

                    <div class="set-charts">
                        <div class="set-chart-card">
                            <div class="set-chart-title">
                                <strong>Notification Mix</strong>
                                <span>Enabled vs disabled notification channels.</span>
                            </div>
                            <div class="set-chart-bars" data-settings-notification-chart></div>
                        </div>
                        <div class="set-chart-card">
                            <div class="set-chart-title">
                                <strong>Alert Rule Health</strong>
                                <span>Severity distribution for configured alert rules.</span>
                            </div>
                            <div class="set-chart-bars" data-settings-alert-chart></div>
                        </div>
                    </div>

                    <div class="set-mini-list" data-settings-summary></div>
                    <div class="set-detail set-card" data-settings-detail></div>

                    <div class="set-info-list" style="margin-top:14px;">
                        <div class="set-info-item">
                            <span class="set-info-icon"><i data-lucide="shield-check"></i></span>
                            <div><strong>No accounting data changed</strong><span>Theme and notification changes do not touch vouchers or ledger entries.</span></div>
                        </div>
                        <div class="set-info-item">
                            <span class="set-info-icon"><i data-lucide="refresh-cw"></i></span>
                            <div><strong>Shell sync enabled</strong><span>Saved settings update the current topbar, sidebar theme and notification bell without page reload.</span></div>
                        </div>
                    </div>
                </section>
        </div>
    </div>

    </div></section>
