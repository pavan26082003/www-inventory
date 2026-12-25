<?php include __DIR__ . '/_helpers.php'; ?>

<div class="proc-card"><span class="proc-pill red">Access Denied</span><h3>Procurement access is not enabled</h3><p><?php echo htmlspecialchars((string) ($message ?? 'Factor did not authorize procurement for this brand and branch.'), ENT_QUOTES, 'UTF-8'); ?></p></div>
