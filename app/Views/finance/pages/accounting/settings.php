<?php defined('SYSTEMPATH') || exit('No direct script access allowed');
$sections = (new \App\Services\Finance\Setup\AccountingSetupService())->sections();
?>
<section class="fn-screen is-tally" data-workspace="<?= esc($workspace ?? 'accounting') ?>" data-page="<?= esc($page ?? 'settings') ?>">
  <div id="fnScreenBody" class="fn-screen-body">
    <div class="ty-setup" data-setup-root="accounting">
      <header class="ty-setup-head">
        <div>
          <p class="fn-kicker">Accounting</p>
          <h1>Company Features — Accounting Setup</h1>
          <p data-setup-company></p>
        </div>
        <nav class="ty-setup-nav">
          <button type="button" class="is-on" data-setup-tab="features">Company Features</button>
          <button type="button" data-setup-tab="financial">Financial Years</button>
          <button type="button" data-setup-tab="masters">Masters</button>
          <button type="button" data-setup-tab="numbering">Voucher Numbering</button>
          <button type="button" data-setup-tab="gst">GST Setup</button>
          <button type="button" data-setup-tab="posting">Posting Engine</button>
          <button type="button" data-setup-tab="reports">Reports</button>
        </nav>
      </header>
      <div data-setup-panel="features">
        <?php foreach ($sections as $section) : ?>
          <section class="ty-block">
            <h2><?= esc($section['title']) ?></h2>
            <?php foreach ($section['items'] as $item) : ?>
              <div class="ty-yn" data-feature="<?= esc($item['key']) ?>"<?= !empty($item['locked']) ? ' data-locked="1"' : '' ?>>
                <span><?= esc($item['label']) ?></span>
                <span class="ty-choice">
                  <button type="button" data-val="1">Yes</button>
                  <button type="button" data-val="0">No</button>
                </span>
              </div>
            <?php endforeach; ?>
          </section>
        <?php endforeach; ?>
        <div class="ty-accept"><span>Company configuration</span><button type="button" data-setup-save>Accept Configuration</button></div>
      </div>
      <div data-setup-panel="financial" hidden>
        <section class="ty-block">
          <h2>Financial Configuration</h2>
          <p>Base currency <strong data-setup-currency>INR</strong></p>
          <p>Financial year begins <strong data-setup-year></strong></p>
          <p>Books beginning <strong data-setup-books></strong></p>
          <p>Posted vouchers stay in the year they were entered. Changing a feature does not rewrite them.</p>
        </section>
      </div>
      <div data-setup-panel="masters" hidden>
        <section class="ty-block">
          <h2>Accounting Masters</h2>
          <button type="button" data-go="accounting/groups">Groups and the 28 predefined groups</button>
          <button type="button" data-go="accounting/ledgers">Ledger configuration</button>
          <button type="button" data-go="accounting/voucher-types">Voucher types</button>
          <button type="button" data-go="accounting/stock-items">Stock items</button>
        </section>
      </div>
      <div data-setup-panel="numbering" hidden>
        <section class="ty-block">
          <h2>Voucher Numbering</h2>
          <form id="fnNumberForm">
            <label>Voucher type<select name="voucher_type_id" data-setup-types></select></label>
            <label>Numbering<select name="numbering"><option value="auto">Automatic</option><option value="manual">Manual</option></select></label>
            <label>Prefix<input name="prefix" maxlength="20"></label>
            <label>Suffix<input name="suffix" maxlength="20"></label>
            <label>Next number<input name="next_number" value="1"></label>
            <button type="submit">Save numbering</button>
            <p data-setup-msg></p>
          </form>
          <h2>Custom voucher type</h2>
          <form id="fnTypeForm">
            <label>Name<input name="name" required></label>
            <label>Base type<select name="base_type">
              <option value="payment">Payment</option>
              <option value="receipt">Receipt</option>
              <option value="contra">Contra</option>
              <option value="journal">Journal</option>
              <option value="sales">Sales</option>
              <option value="purchase">Purchase</option>
              <option value="credit_note">Credit Note</option>
              <option value="debit_note">Debit Note</option>
            </select></label>
            <label>Prefix<input name="prefix" maxlength="20"></label>
            <button type="submit">Create voucher type</button>
          </form>
        </section>
      </div>
      <div data-setup-panel="gst" hidden>
        <section class="ty-block">
          <h2>GST and Statutory</h2>
          <p>GSTIN <strong data-setup-gstin></strong></p>
          <p>State <strong data-setup-state></strong></p>
          <label>Registration GSTIN<input data-setup-gstin-input maxlength="20"></label>
          <label>State code<input data-setup-state-input maxlength="8"></label>
          <p>E-invoicing and e-way bill stay unavailable until a government integration is verified.</p>
          <button type="button" data-setup-save>Accept Configuration</button>
        </section>
      </div>
      <div data-setup-panel="posting" hidden>
        <section class="ty-block">
          <h2>Posting Engine</h2>
          <p>Approval-first and auto-post are in Company Features. Posted vouchers use one accounting engine.</p>
          <button type="button" data-go="accounting/posting-requests">Open posting requests</button>
        </section>
      </div>
      <div data-setup-panel="reports" hidden>
        <section class="ty-block">
          <h2>Report Configuration</h2>
          <div class="ty-yn" data-feature="report_view">
            <span>Detailed view</span>
            <span class="ty-choice">
              <button type="button" data-val="detailed">Detailed</button>
              <button type="button" data-val="condensed">Condensed</button>
            </span>
          </div>
          <button type="button" data-setup-save>Accept Configuration</button>
        </section>
      </div>
    </div>
  </div>
</section>
