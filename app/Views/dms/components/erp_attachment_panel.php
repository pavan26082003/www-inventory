<?php
/**
 * Reusable DMS ERP attachment panel.
 *
 * Include this partial inside HRMS, Finance, Procurement, Inventory, or AMSERP
 * record detail pages after setting these variables:
 *   $dmsModuleName, $dmsRecordType, $dmsRecordNo, $dmsRecordId, $dmsRecordTitle
 */
$moduleName = isset($dmsModuleName) ? (string) $dmsModuleName : 'HRMS';
$recordType = isset($dmsRecordType) ? (string) $dmsRecordType : 'Employee';
$recordNo = isset($dmsRecordNo) ? (string) $dmsRecordNo : '';
$recordId = isset($dmsRecordId) ? (string) $dmsRecordId : $recordNo;
$recordTitle = isset($dmsRecordTitle) ? (string) $dmsRecordTitle : $recordNo;
$dmsApiBase = isset($dmsApiBase) ? (string) $dmsApiBase : base_url('dms/');
$dmsAssetBase = isset($dmsAssetBase) ? (string) $dmsAssetBase : base_url('dms_assets');
?>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($dmsAssetBase, '/'), ENT_QUOTES, 'UTF-8'); ?>/css/dms-erp-attachments.css">
<div
    data-dms-erp-attachments
    data-dms-api-base="<?= htmlspecialchars(rtrim($dmsApiBase, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>"
    data-dms-shell-url="<?= htmlspecialchars(rtrim($dmsApiBase, '/') . '/', ENT_QUOTES, 'UTF-8'); ?>"
    data-module="<?= htmlspecialchars($moduleName, ENT_QUOTES, 'UTF-8'); ?>"
    data-record-type="<?= htmlspecialchars($recordType, ENT_QUOTES, 'UTF-8'); ?>"
    data-record-id="<?= htmlspecialchars($recordId, ENT_QUOTES, 'UTF-8'); ?>"
    data-record-no="<?= htmlspecialchars($recordNo, ENT_QUOTES, 'UTF-8'); ?>"
    data-record-title="<?= htmlspecialchars($recordTitle, ENT_QUOTES, 'UTF-8'); ?>"
></div>
<script src="<?= htmlspecialchars(rtrim($dmsAssetBase, '/'), ENT_QUOTES, 'UTF-8'); ?>/js/dms-erp-attachments.js"></script>
