<?php defined('SYSTEMPATH') || exit('No direct script access allowed');
$ctx = isset($finance_context) && is_array($finance_context) ? $finance_context : array();
$nav = isset($navigation) && is_array($navigation) ? $navigation : array();
$display = (string) ($ctx['display_name'] ?? 'Signed in');
$role = (string) ($ctx['role_name'] ?? (!empty($ctx['is_current_owner']) ? 'Owner' : 'User'));
$photo = (string) ($ctx['profile_photo_url'] ?? '');
$userInitial = strtoupper(substr(trim($display), 0, 1));
if ($userInitial === '') { $userInitial = 'U'; }
?>
<header class="fn-top">
  <div class="fn-top-left">
    <nav class="fn-tabs" aria-label="Workspaces">
      <?php foreach (array('home' => 'Home', 'finance' => 'Finance', 'accounting' => 'Accounting') as $key => $label) : ?>
        <?php if (!empty($nav[$key])) : ?>
          <button type="button" class="fn-tab" data-workspace="<?= esc($key) ?>"><?= esc($label) ?></button>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
  </div>

  <label class="fn-search" id="fnSearchWrap" aria-label="Global search">
    <button type="button" class="fn-search-toggle" id="fnSearchToggle" aria-label="Search">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M16 16l4 4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
    </button>
    <input id="fnSearch" type="search" placeholder="Search this workspace" autocomplete="off">
  </label>

  <div class="fn-top-right">
    <label class="fn-chip fn-year">
      <span id="fnYearLabel">FY</span>
      <select id="fnYear" aria-label="Financial year"></select>
    </label>
    <label class="fn-chip fn-branch">
      <select id="fnBranch" aria-label="Branch"></select>
    </label>
    <div class="fn-drop">
      <button type="button" class="fn-create" id="fnCreate" aria-expanded="false">Create</button>
      <div class="fn-menu" id="fnCreateMenu" hidden>
        <button type="button" data-create="invoice">Invoice</button>
        <button type="button" data-create="quote">Quote</button>
        <button type="button" data-create="bill">Bill</button>
        <button type="button" data-create="expense">Expense</button>
        <button type="button" data-create="receipt">Payment received</button>
        <button type="button" data-create="payment">Payment made</button>
        <button type="button" data-create="customer">Customer</button>
        <button type="button" data-create="vendor">Vendor</button>
        <button type="button" data-create="voucher">Accounting voucher</button>
      </div>
    </div>
    <button type="button" class="fn-icon" id="fnTheme" aria-label="Theme light" aria-pressed="false">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
    </button>
    <button type="button" class="fn-icon" id="fnNotes" aria-label="Notifications">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9a6 6 0 1 1 12 0c0 5 2 6 2 6H4s2-1 2-6z" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M10 18a2 2 0 0 0 4 0" fill="none" stroke="currentColor" stroke-width="1.8"/></svg>
    </button>
    <button type="button" class="fn-user" id="fnUser" aria-label="Account">
      <img id="fnUserPhoto" class="fn-avatar" src="<?= esc($photo) ?>" alt="" <?= $photo === '' ? 'hidden' : '' ?> onerror="this.hidden=true;var n=document.getElementById('fnUserInitial');if(n){n.hidden=false;}">
      <span class="fn-avatar" id="fnUserInitial" <?= $photo !== '' ? 'hidden' : '' ?>><?= esc($userInitial) ?></span>
      <span class="fn-usercopy">
        <strong><?= esc($display) ?></strong>
        <small><?= esc($role) ?></small>
      </span>
    </button>
  </div>
</header>
<div class="fn-popover" id="fnNoteMenu" hidden>
  <strong>Notifications</strong>
  <div id="fnNoteList"></div>
</div>
<div class="fn-popover" id="fnUserMenu" hidden>
  <div class="fn-person">
    <span class="fn-avatar"><?= esc($userInitial) ?></span>
    <span>
      <strong><?= esc($display) ?></strong>
      <small><?= esc($role) ?></small>
    </span>
  </div>
  <button type="button" data-go="common/appearance">Appearance</button>
  <button type="button" data-go="common/theme">Custom theme</button>
  <button type="button" data-go="common/language">Language</button>
  <button type="button" data-go="common/timezone">Timezone and date format</button>
  <button type="button" data-go="common/notifications">Notifications</button>
  <button type="button" data-go="common/employees">Employee directory</button>
  <button type="button" data-go="common/roles">Roles and permissions</button>
</div>
