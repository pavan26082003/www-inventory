<?php
/** Shared procurement workspace tab bar. Set $procurementActiveTab before include. */
$procurementActiveTab = isset($procurementActiveTab) ? (string) $procurementActiveTab : 'procurement-hub';
$tabs = array(
    'procurement-requests' => array('n' => 1, 'label' => 'Requests'),
    'procurement-hub' => array('n' => 2, 'label' => 'Start'),
    'procurement-vendors' => array('n' => 3, 'label' => 'RFQs &amp; Vendors'),
    'procurement-quotations' => array('n' => 4, 'label' => 'Quotations'),
    'procurement-orders' => array('n' => 5, 'label' => 'Purchase Orders'),
    'procurement-recent' => array('n' => 6, 'label' => 'Receipts &amp; Invoices'),
);
?>
<nav class="ams-prc-steps" aria-label="Procurement workspace tabs">
    <?php foreach ($tabs as $slug => $tab): ?>
        <button type="button" class="<?= $procurementActiveTab === $slug ? 'is-active' : '' ?>" data-page="<?= ams_safe($slug) ?>">
            <span><?= (int) $tab['n'] ?></span><?= $tab['label'] ?>
        </button>
    <?php endforeach; ?>
</nav>
