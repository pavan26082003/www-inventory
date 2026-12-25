<?php
$csPortalJson = isset($portalJsonEndpoint) ? (string) $portalJsonEndpoint : '';
$options = isset($portalCreateOptions) && is_array($portalCreateOptions)
    ? $portalCreateOptions
    : array();
$products = isset($options['products']) && is_array($options['products'])
    ? $options['products']
    : array();
$branchChoices = isset($portalBranchChoices) && is_array($portalBranchChoices)
    ? $portalBranchChoices
    : array();
$branchCount = count($branchChoices);
$defaultPriority = isset($options['default_priority']) ? (string) $options['default_priority'] : 'Medium';
if (!in_array($defaultPriority, array('Critical', 'High', 'Medium', 'Low'), true)) {
    $defaultPriority = 'Medium';
}
$selectedPriority = old('priority') ? (string) old('priority') : $defaultPriority;
$attachmentMaxMb = isset($options['attachment_max_mb']) ? (int) $options['attachment_max_mb'] : 10;
$attachmentMaxCount = isset($options['attachment_max_count']) ? (int) $options['attachment_max_count'] : 5;
$attachmentTotalMb = isset($options['attachment_total_mb']) ? (int) $options['attachment_total_mb'] : 25;
$postedBranch = old('customer_branch_id');
$selectedBranchId = 0;
$postedIsAllowed = false;
if ($postedBranch !== null && $postedBranch !== '') {
    foreach ($branchChoices as $choice) {
        if ((int) $choice['id'] === (int) $postedBranch) {
            $selectedBranchId = (int) $choice['id'];
            $postedIsAllowed = true;
            break;
        }
    }
}
if (!$postedIsAllowed && $branchCount === 1) {
    $selectedBranchId = (int) $branchChoices[0]['id'];
}
?>
<style>.form-card{padding:22px;max-width:900px}.grid{display:grid;grid-template-columns:1fr 220px;gap:16px}.group{margin-bottom:16px}.group label{display:block;font-weight:700;margin-bottom:7px}.field{width:100%;padding:11px 12px;border:1px solid #dfe4ec;border-radius:10px;background:#fff}.hint{font-size:12px;color:#6d778a;margin-top:6px}.notice{padding:13px 14px;background:#f8fafc;border:1px solid #e5e9f1;border-radius:10px;color:#667085;margin-bottom:18px}.branch-fixed{padding:11px 12px;border:1px solid #dfe4ec;border-radius:10px;background:#f8fafc;font-weight:700}.actions{display:flex;gap:10px;justify-content:flex-end;margin-top:20px}@media(max-width:700px){.grid{grid-template-columns:1fr}}</style>
<div class="page-head"><div><h1>Create support ticket</h1><p>Tell us what happened and which E-Factor product is affected.</p></div></div>
<div class="card form-card">
    <div class="notice">Tickets are created for <strong><?= esc(isset($portalContext['company']['name']) ? $portalContext['company']['name'] : 'your company') ?></strong>. Internal support routing is handled by E-Factor after submission.</div>
    <form method="post" enctype="multipart/form-data" action="<?= esc(site_url('customer-support/portal/tickets/create')) ?>">
        <?= csrf_field() ?>
        <div class="grid">
            <div class="group">
                <label>Product / Module</label>
                <select class="field" name="product_id" id="csPortalProducts" required <?= $csPortalJson !== '' ? 'disabled' : '' ?>>
                    <option value="">Select product</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= (int) $product['id'] ?>" <?= old('product_id') == (string) $product['id'] ? 'selected' : '' ?>><?= esc($product['product_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">Build 10B uses the active support product catalogue. Subscription-specific filtering will plug into this same selector.</div>
            </div>
            <div class="group">
                <label>Priority</label>
                <select class="field" name="priority" id="csPortalPriority">
                    <?php foreach (array('Critical', 'High', 'Medium', 'Low') as $priorityOption): ?>
                        <option <?= $selectedPriority === $priorityOption ? 'selected' : '' ?>><?= esc($priorityOption) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div id="csPortalBranches"></div>
        <?php if ($csPortalJson === '' && $branchCount === 1): ?>
            <div class="group">
                <label>Branch / Site</label>
                <div class="branch-fixed"><?= esc($branchChoices[0]['label']) ?></div>
                <input type="hidden" name="customer_branch_id" value="<?= (int) $selectedBranchId ?>">
                <div class="hint">Choose the branch or site this request relates to.</div>
            </div>
        <?php elseif ($csPortalJson === '' && $branchCount > 1): ?>
            <div class="group">
                <label for="customer_branch_id">Branch / Site</label>
                <select class="field" id="customer_branch_id" name="customer_branch_id">
                    <option value="">No specific branch / site</option>
                    <?php foreach ($branchChoices as $choice): ?>
                        <option value="<?= (int) $choice['id'] ?>" <?= $selectedBranchId === (int) $choice['id'] ? 'selected' : '' ?>><?= esc($choice['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">Choose the branch or site this request relates to.</div>
            </div>
        <?php endif; ?>
        <div class="group">
            <label>Subject</label>
            <input class="field" name="subject" maxlength="255" required value="<?= esc(old('subject') ? old('subject') : '') ?>" placeholder="Short summary of the issue">
        </div>
        <div class="group">
            <label>Describe the issue</label>
            <textarea class="field" name="description" rows="8" required placeholder="What happened? What did you expect? Add steps to reproduce if possible."><?= esc(old('description') ? old('description') : '') ?></textarea>
        </div>
        <div class="group">
            <label>Screenshots / files</label>
            <input class="field" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.csv">
            <div class="hint">Up to <?= (int) $attachmentMaxCount ?> files with this request. Supported images, PDF, TXT, LOG and CSV. Maximum <?= (int) $attachmentMaxMb ?> MB per file. Combined attachments cannot exceed <?= (int) $attachmentTotalMb ?> MB.</div>
        </div>
        <div class="actions">
            <a class="btn btn-light" href="<?= esc(site_url('customer-support/portal/tickets')) ?>">Cancel</a>
            <button class="btn btn-primary" id="csPortalCreateSubmit" type="submit" <?= $csPortalJson !== '' ? 'disabled' : '' ?>>Submit ticket</button>
        </div>
    </form>
</div>
