<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$vendors = isset($vendors) && is_array($vendors) ? $vendors : array();

$vendorSaveUrl = function_exists('site_url') ? site_url('procurement/vendors/save') : 'procurement/vendors/save';
$vendorUpdateUrl = function_exists('site_url') ? site_url('procurement/vendors/update') : 'procurement/vendors/update';
$vendorDeleteUrl = function_exists('site_url') ? site_url('procurement/vendors/delete') : 'procurement/vendors/delete';
$vendorBatchUrl = function_exists('site_url') ? site_url('procurement/vendors/batch-status') : 'procurement/vendors/batch-status';

if (!function_exists('vnd_safe')) {
    function vnd_safe($value)
    {
        if (function_exists('proc_safe')) {
            return proc_safe($value);
        }
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('vnd_label')) {
    function vnd_label($value)
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '-';
        }
        if (function_exists('proc_label')) {
            return proc_label($value);
        }
        return ucwords(str_replace('_', ' ', $value));
    }
}

if (!function_exists('vnd_value')) {
    function vnd_value($row, $key, $fallback = '')
    {
        return isset($row[$key]) && $row[$key] !== null && $row[$key] !== '' ? $row[$key] : $fallback;
    }
}

if (!function_exists('vnd_number')) {
    function vnd_number($value, $fallback = 0)
    {
        return is_numeric($value) ? (float)$value : (float)$fallback;
    }
}

if (!function_exists('vnd_money')) {
    function vnd_money($value)
    {
        return '₹' . number_format(vnd_number($value), 2);
    }
}

if (!function_exists('vnd_rating')) {
    function vnd_rating($value, $fallback = 0)
    {
        $num = vnd_number($value, $fallback);
        if ($num < 0) {
            $num = 0;
        }
        if ($num > 5) {
            $num = 5;
        }
        return number_format($num, 1);
    }
}

if (!function_exists('vnd_percent')) {
    function vnd_percent($value, $fallback = 0)
    {
        $num = vnd_number($value, $fallback);
        if ($num < 0) {
            $num = 0;
        }
        if ($num > 100) {
            $num = 100;
        }
        return number_format($num, 1) . '%';
    }
}

if (!function_exists('vnd_status')) {
    function vnd_status($vendor)
    {
        $status = strtolower((string)vnd_value($vendor, 'status', vnd_value($vendor, 'vendor_status', 'active')));
        if ($status === 'approved') {
            $status = 'active';
        }
        if ($status === 'suspended') {
            $status = 'blocked';
        }
        if (!in_array($status, array('active', 'inactive', 'blocked', 'deleted'), true)) {
            $status = 'active';
        }
        return $status;
    }
}

if (!function_exists('vnd_tier')) {
    function vnd_tier($vendor)
    {
        $tier = strtolower((string)vnd_value($vendor, 'vendor_tier', 'preferred'));
        if (!in_array($tier, array('strategic', 'preferred', 'tactical'), true)) {
            $tier = 'preferred';
        }
        return $tier;
    }
}

if (!function_exists('vnd_compliance')) {
    function vnd_compliance($vendor)
    {
        $value = strtolower(str_replace(' ', '_', (string)vnd_value($vendor, 'compliance_status', 'pending_review')));
        if (!in_array($value, array('compliant', 'pending_review', 'expired', 'not_available'), true)) {
            $value = 'pending_review';
        }
        return $value;
    }
}

if (!function_exists('vnd_bank')) {
    function vnd_bank($vendor)
    {
        $value = strtolower(str_replace(' ', '_', (string)vnd_value($vendor, 'bank_verification_status', 'pending')));
        if (!in_array($value, array('verified', 'pending', 'failed', 'not_available'), true)) {
            $value = 'pending';
        }
        return $value;
    }
}

if (!function_exists('vnd_contract')) {
    function vnd_contract($vendor)
    {
        $value = strtolower(str_replace(' ', '_', (string)vnd_value($vendor, 'contract_status', 'active')));
        if (!in_array($value, array('active', 'pending_review', 'expiring_soon', 'expired', 'not_available'), true)) {
            $value = 'active';
        }
        return $value;
    }
}

if (!function_exists('vnd_integration')) {
    function vnd_integration($vendor)
    {
        $value = strtolower(str_replace(' ', '_', (string)vnd_value($vendor, 'integration_key_status', 'not_configured')));
        if (!in_array($value, array('active', 'pending_rotation', 'disabled', 'not_configured'), true)) {
            $value = 'not_configured';
        }
        return $value;
    }
}

if (!function_exists('vnd_overall')) {
    function vnd_overall($vendor)
    {
        if (vnd_value($vendor, 'overall_rating', '') !== '') {
            return vnd_number($vendor['overall_rating']);
        }
        if (vnd_value($vendor, 'rating', '') !== '') {
            return vnd_number($vendor['rating']);
        }
        $quality = vnd_number(vnd_value($vendor, 'quality_rating', 0));
        $delivery = vnd_number(vnd_value($vendor, 'delivery_rating', 0));
        $price = vnd_number(vnd_value($vendor, 'price_rating', 0));
        return ($quality + $delivery + $price) > 0 ? (($quality + $delivery + $price) / 3) : 0;
    }
}

if (!function_exists('vnd_risk_score')) {
    function vnd_risk_score($vendor)
    {
        $score = (int)vnd_number(vnd_value($vendor, 'security_risk_score', 45));
        if ($score < 0) {
            $score = 0;
        }
        if ($score > 100) {
            $score = 100;
        }
        return $score;
    }
}

if (!function_exists('vnd_risk_label')) {
    function vnd_risk_label($vendor)
    {
        $score = vnd_risk_score($vendor);
        if ($score >= 70) {
            return 'high_risk';
        }
        if ($score >= 40) {
            return 'medium_risk';
        }
        return 'low_risk';
    }
}

if (!function_exists('vnd_attr_json')) {
    function vnd_attr_json($data)
    {
        return htmlspecialchars(json_encode($data), ENT_QUOTES, 'UTF-8');
    }
}

$vendorRows = array();
$totalVendors = count($vendors);
$activeVendors = 0;
$strategicVendors = 0;
$preferredVendors = 0;
$compliantVendors = 0;
$highRiskVendors = 0;
$totalSpend = 0;
$openPos = 0;
$ratingTotal = 0;

foreach ($vendors as $vendor) {
    $status = vnd_status($vendor);
    $tier = vnd_tier($vendor);
    $compliance = vnd_compliance($vendor);
    $bank = vnd_bank($vendor);
    $contract = vnd_contract($vendor);
    $integration = vnd_integration($vendor);
    $riskScore = vnd_risk_score($vendor);
    $riskLabel = vnd_risk_label($vendor);
    $overall = vnd_overall($vendor);
    $spend = vnd_number(vnd_value($vendor, 'total_spend_to_date', 0));
    $poCount = (int)vnd_number(vnd_value($vendor, 'open_po_count', 0));
    $qualityRating = vnd_number(vnd_value($vendor, 'quality_rating', 0));
    $deliveryRating = vnd_number(vnd_value($vendor, 'delivery_rating', 0));
    $priceRating = vnd_number(vnd_value($vendor, 'price_rating', 0));
    $deliveryReliability = vnd_number(vnd_value($vendor, 'delivery_reliability', $deliveryRating > 0 ? $deliveryRating * 20 : 0));
    $qualityScore = vnd_number(vnd_value($vendor, 'quality_score', $qualityRating > 0 ? $qualityRating * 20 : 0));

    if ($status === 'active') {
        $activeVendors++;
    }
    if ($tier === 'strategic') {
        $strategicVendors++;
    }
    if ($tier === 'preferred') {
        $preferredVendors++;
    }
    if ($compliance === 'compliant') {
        $compliantVendors++;
    }
    if ($riskLabel === 'high_risk') {
        $highRiskVendors++;
    }
    $totalSpend += $spend;
    $openPos += $poCount;
    $ratingTotal += $overall;

    $row = array_merge($vendor, array(
        'id' => (int)vnd_value($vendor, 'id', 0),
        'vendor_code' => (string)vnd_value($vendor, 'vendor_code', ''),
        'vendor_name' => (string)vnd_value($vendor, 'vendor_name', ''),
        'legal_entity_name' => (string)vnd_value($vendor, 'legal_entity_name', vnd_value($vendor, 'vendor_name', '')),
        'vendor_tier' => $tier,
        'vendor_type' => strtolower((string)vnd_value($vendor, 'vendor_type', 'goods_supplier')),
        'contact_person' => (string)vnd_value($vendor, 'contact_person', ''),
        'primary_contact_name' => (string)vnd_value($vendor, 'primary_contact_name', vnd_value($vendor, 'contact_person', '')),
        'primary_contact_email' => (string)vnd_value($vendor, 'primary_contact_email', vnd_value($vendor, 'email', '')),
        'primary_contact_phone' => (string)vnd_value($vendor, 'primary_contact_phone', vnd_value($vendor, 'phone', '')),
        'email' => (string)vnd_value($vendor, 'email', ''),
        'phone' => (string)vnd_value($vendor, 'phone', ''),
        'official_website_url' => (string)vnd_value($vendor, 'official_website_url', ''),
        'city' => (string)vnd_value($vendor, 'city', ''),
        'state' => (string)vnd_value($vendor, 'state', ''),
        'country' => (string)vnd_value($vendor, 'country', 'India'),
        'address' => (string)vnd_value($vendor, 'address', ''),
        'gstin' => (string)vnd_value($vendor, 'gstin', ''),
        'gst_registration_type' => (string)vnd_value($vendor, 'gst_registration_type', ''),
        'pan_no' => (string)vnd_value($vendor, 'pan_no', ''),
        'tax_id' => (string)vnd_value($vendor, 'tax_id', vnd_value($vendor, 'gstin', '')),
        'msme_udyam_no' => (string)vnd_value($vendor, 'msme_udyam_no', ''),
        'cin_no' => (string)vnd_value($vendor, 'cin_no', ''),
        'trade_license_no' => (string)vnd_value($vendor, 'trade_license_no', ''),
        'trade_license_valid_until' => (string)vnd_value($vendor, 'trade_license_valid_until', ''),
        'license_authority' => (string)vnd_value($vendor, 'license_authority', ''),
        'certifications' => (string)vnd_value($vendor, 'certifications', 'Not available'),
        'compliance_status' => $compliance,
        'contract_status' => $contract,
        'contract_renewal_date' => (string)vnd_value($vendor, 'contract_renewal_date', ''),
        'payment_terms' => (string)vnd_value($vendor, 'payment_terms', ''),
        'terms_conditions' => (string)vnd_value($vendor, 'terms_conditions', ''),
        'supply_keywords' => (string)vnd_value($vendor, 'supply_keywords', ''),
        'bank_name' => (string)vnd_value($vendor, 'bank_name', ''),
        'account_holder_name' => (string)vnd_value($vendor, 'account_holder_name', ''),
        'account_number' => (string)vnd_value($vendor, 'account_number', ''),
        'account_type' => (string)vnd_value($vendor, 'account_type', ''),
        'ifsc_code' => (string)vnd_value($vendor, 'ifsc_code', ''),
        'upi_id' => (string)vnd_value($vendor, 'upi_id', ''),
        'swift_code' => (string)vnd_value($vendor, 'swift_code', ''),
        'bank_branch' => (string)vnd_value($vendor, 'bank_branch', ''),
        'status' => $status,
        'quality_rating' => $qualityRating,
        'delivery_rating' => $deliveryRating,
        'price_rating' => $priceRating,
        'overall_rating' => $overall,
        'rating' => $overall,
        'total_spend_to_date' => $spend,
        'open_po_count' => $poCount,
        'bank_verification_status' => $bank,
        'sla_uptime' => vnd_number(vnd_value($vendor, 'sla_uptime', 0)),
        'delivery_reliability' => $deliveryReliability,
        'quality_score' => $qualityScore,
        'incident_count' => (int)vnd_number(vnd_value($vendor, 'incident_count', 0)),
        'security_risk_score' => $riskScore,
        'risk_label' => $riskLabel,
        'integration_key_status' => $integration,
        'communication_log' => (string)vnd_value($vendor, 'communication_log', 'No recent communication log.'),
        'vendor_tag_uid' => (string)vnd_value($vendor, 'vendor_tag_uid', ''),
        'tag_link_mode' => (string)vnd_value($vendor, 'tag_link_mode', !empty(vnd_value($vendor, 'vendor_tag_uid', '')) ? 'linked' : 'standalone'),
        'tag_entity_type' => (string)vnd_value($vendor, 'tag_entity_type', !empty(vnd_value($vendor, 'vendor_tag_uid', '')) ? 'vendor' : ''),
        'in_ecosystem' => !empty(vnd_value($vendor, 'vendor_tag_uid', ''))
    ));

    $row['_search'] = strtolower(implode(' ', array(
        $row['vendor_name'],
        $row['vendor_code'],
        $row['vendor_tag_uid'],
        $row['legal_entity_name'],
        $row['email'],
        $row['phone'],
        $row['contact_person'],
        $row['primary_contact_name'],
        $row['tax_id'],
        $row['gstin'],
        $row['pan_no'],
        $row['msme_udyam_no'],
        $row['cin_no'],
        $row['trade_license_no'],
        $row['bank_name'],
        $row['ifsc_code'],
        $row['upi_id'],
        $row['account_number'],
        $row['certifications'],
        $row['supply_keywords'],
        $row['city'],
        $row['state'],
        $row['payment_terms'],
        $row['terms_conditions'],
        $row['communication_log'],
        $row['vendor_type'],
        $row['vendor_tier'],
        $row['compliance_status'],
        $row['risk_label']
    )));

    $vendorRows[] = $row;
}

$avgRating = $totalVendors > 0 ? ($ratingTotal / $totalVendors) : 0;
$complianceRate = $totalVendors > 0 ? (($compliantVendors / $totalVendors) * 100) : 0;
?>

<style>
    .vnd-page {
        display: grid;
        gap: 7px;
        width: 100%;
        max-width: 100%;
        overflow: hidden
    }

    .vnd-hero.proc-hero-card {
        border-radius: 18px;
        padding: 18px;
        align-items: center
    }

    .vnd-hero h2 {
        font-size: 22px;
        font-weight: 650;
        letter-spacing: -.025em
    }

    .vnd-hero p {
        font-size: 12.5px;
        font-weight: 400;
        max-width: 760px
    }

    .vnd-hero-actions {
        display: flex;
        gap: 8px;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap
    }

    .vnd-btn {
        min-height: 34px;
        border: 1px solid var(--line);
        border-radius: 8px;
        padding: 8px 11px;
        background: var(--card);
        color: var(--text);
        font-size: 12px;
        font-weight: 550;
        line-height: 1;
        cursor: pointer;
        white-space: nowrap;
        transition: .15s ease
    }

    .vnd-btn:hover {
        background: color-mix(in srgb, var(--brand) 7%, var(--card));
        border-color: color-mix(in srgb, var(--brand) 20%, var(--line))
    }

    .vnd-btn.primary {
        background: var(--brand);
        border-color: var(--brand);
        color: #fff
    }

    .vnd-btn.soft {
        background: color-mix(in srgb, var(--brand) 7%, var(--card));
        color: var(--brand);
        border-color: color-mix(in srgb, var(--brand) 18%, var(--line))
    }

    .vnd-btn.danger {
        background: color-mix(in srgb, #dc2626 8%, var(--card));
        border-color: color-mix(in srgb, #dc2626 20%, var(--line));
        color: #dc2626
    }

    .vnd-btn.ghost {
        background: transparent
    }

    .vnd-icon-btn {
        width: 34px;
        height: 34px;
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--card);
        color: var(--text);
        display: grid;
        place-items: center;
        cursor: pointer
    }

    .vnd-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px
    }

    .vnd-kpi {
        border: 1px solid var(--line);
        border-radius: 14px;
        background: var(--card);
        padding: 12px 13px;
        box-shadow: 0 8px 22px rgba(15, 23, 42, .04)
    }

    .vnd-kpi span {
        display: block;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: .055em;
        text-transform: uppercase;
        color: var(--muted)
    }

    .vnd-kpi strong {
        display: block;
        margin-top: 6px;
        color: var(--text);
        font-size: 20px;
        line-height: 1;
        font-weight: 650
    }

    .vnd-kpi small {
        display: block;
        margin-top: 6px;
        color: var(--muted);
        font-size: 11px
    }

    .vnd-panel {
        border: 1px solid var(--line);
        border-radius: 16px;
        background: var(--card);
        overflow: hidden;
        box-shadow: 0 10px 26px rgba(15, 23, 42, .045)
    }

   


    .vnd-toolbar {
        display: grid;
        grid-template-columns: minmax(240px, 1fr) 130px 130px 150px 150px auto;
        gap: 8px;
        padding: 12px;
        border-bottom: 1px solid var(--line);
        align-items: center
    }

    .vnd-input,
    .vnd-select,
    .vnd-textarea {
        width: 100%;
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--card);
        color: var(--text);
        font-size: 12.5px;
        font-weight: 400;
        outline: none
    }

    .vnd-input,
    .vnd-select {
        height: 34px;
        padding: 0 10px
    }

    .vnd-textarea {
        min-height: 76px;
        padding: 9px 10px;
        resize: vertical
    }

    .vnd-input:focus,
    .vnd-select:focus,
    .vnd-textarea:focus {
        border-color: color-mix(in srgb, var(--brand) 45%, var(--line));
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 12%, transparent)
    }

    .vnd-table-wrap {
        width: 100%;
        min-height: 260px;
        overflow-x: hidden;
        overflow-y: auto;
        scrollbar-gutter: stable;
        scroll-behavior: smooth
    }

    .vnd-table-wrap::-webkit-scrollbar,
    .vnd-dialog-body::-webkit-scrollbar {
        width: 8px
    }

    .vnd-table-wrap::-webkit-scrollbar-track,
    .vnd-dialog-body::-webkit-scrollbar-track {
        background: color-mix(in srgb, var(--bg) 72%, var(--card));
        border-radius: 999px
    }

    .vnd-table-wrap::-webkit-scrollbar-thumb,
    .vnd-dialog-body::-webkit-scrollbar-thumb {
        background: color-mix(in srgb, var(--muted) 34%, transparent);
        border-radius: 999px;
        border: 2px solid color-mix(in srgb, var(--bg) 72%, var(--card))
    }

    .vnd-table-wrap::-webkit-scrollbar-thumb:hover,
    .vnd-dialog-body::-webkit-scrollbar-thumb:hover {
        background: color-mix(in srgb, var(--brand) 46%, var(--muted))
    }

    .vnd-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 0;
        table-layout: fixed
    }

    .vnd-table th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: color-mix(in srgb, var(--bg) 86%, var(--card));
        border-bottom: 1px solid var(--line);
        color: var(--muted);
        font-size: 10.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .05em;
        text-align: left;
        padding: 9px 10px;
        white-space: normal;
        overflow-wrap: anywhere
    }

    .vnd-table td {
        border-bottom: 1px solid var(--line);
        padding: 10px;
        vertical-align: middle;
        color: var(--text);
        font-size: 12.5px;
        overflow-wrap: anywhere;
        word-break: normal
    }

    .vnd-table tr[data-vnd-row] {
        cursor: pointer;
        transition: background .16s ease, box-shadow .16s ease, transform .16s ease
    }

    .vnd-table tr[data-vnd-row]:hover td,
    .vnd-table tr[data-vnd-row]:focus-within td {
        background: color-mix(in srgb, var(--brand) 4%, var(--card))
    }

    .vnd-table tr[data-vnd-row]:focus {
        outline: 2px solid color-mix(in srgb, var(--brand) 34%, transparent);
        outline-offset: -2px
    }

    .vnd-vendor-cell {
        display: flex;
        gap: 10px;
        align-items: center;
        min-width: 0
    }

    .vnd-avatar {
        width: 34px;
        height: 34px;
        flex: 0 0 34px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        background: linear-gradient(145deg, color-mix(in srgb, var(--brand) 18%, #fff), color-mix(in srgb, var(--brand) 8%, var(--card)));
        border: 1px solid color-mix(in srgb, var(--brand) 16%, var(--line));
        color: var(--brand);
        font-size: 11px;
        font-weight: 750;
        letter-spacing: .02em;
        text-transform: uppercase
    }

    .vnd-vendor-meta {
        min-width: 0
    }

    .vnd-vendor-title {
        font-weight: 650;
        color: var(--text);
        line-height: 1.25;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap
    }

    .vnd-vendor-sub {
        margin-top: 2px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.2;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap
    }

    .vnd-contact-cell {
        display: grid;
        gap: 2px;
        min-width: 0
    }

    .vnd-contact-cell strong {
        display: block;
        font-size: 12px;
        font-weight: 550;
        color: var(--text);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap
    }

    .vnd-contact-cell span,
    .vnd-location,
    .vnd-spend {
        color: var(--muted);
        font-size: 11.5px
    }

    .vnd-spend {
        color: var(--text);
        font-weight: 600;
        white-space: nowrap
    }

    .vnd-tag-id {
        display: inline-flex;
        max-width: 100%;
        padding: 4px 8px;
        border-radius: 6px;
        background: color-mix(in srgb, var(--brand) 10%, var(--card));
        border: 1px solid color-mix(in srgb, var(--brand) 14%, var(--line));
        color: var(--brand);
        font-size: 11px;
        font-weight: 650;
        letter-spacing: .02em;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap
    }

    .vnd-kpi small {
        display: none
    }

    .vnd-muted {
        color: var(--muted);
        font-size: 12px
    }

    .vnd-vendor-sub {
        margin-top: 2px;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.25
    }

    .vnd-muted {
        color: var(--muted) !important
    }

    .vnd-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace
    }

    .vnd-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border: 1px solid var(--line);
        border-radius: 999px;
        padding: 4px 7px;
        font-size: 10.5px;
        font-weight: 600;
        white-space: nowrap;
        text-transform: capitalize
    }

    .vnd-pill:before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 999px;
        background: currentColor
    }

    .vnd-pill.active,
    .vnd-pill.compliant,
    .vnd-pill.verified,
    .vnd-pill.low_risk {
        background: color-mix(in srgb, #16a34a 9%, var(--card));
        border-color: color-mix(in srgb, #16a34a 22%, var(--line));
        color: #15803d
    }

    .vnd-pill.pending,
    .vnd-pill.pending_review,
    .vnd-pill.medium_risk,
    .vnd-pill.expiring_soon,
    .vnd-pill.pending_rotation {
        background: color-mix(in srgb, #d97706 10%, var(--card));
        border-color: color-mix(in srgb, #d97706 22%, var(--line));
        color: #b45309
    }

    .vnd-pill.blocked,
    .vnd-pill.failed,
    .vnd-pill.high_risk,
    .vnd-pill.expired,
    .vnd-pill.disabled,
    .vnd-pill.inactive {
        background: color-mix(in srgb, #dc2626 9%, var(--card));
        border-color: color-mix(in srgb, #dc2626 22%, var(--line));
        color: #dc2626
    }

    .vnd-pill.strategic {
        background: color-mix(in srgb, var(--brand) 9%, var(--card));
        border-color: color-mix(in srgb, var(--brand) 18%, var(--line));
        color: var(--brand)
    }

    .vnd-pill.preferred {
        background: color-mix(in srgb, #0ea5e9 9%, var(--card));
        border-color: color-mix(in srgb, #0ea5e9 20%, var(--line));
        color: #0369a1
    }

    .vnd-pill.tactical,
    .vnd-pill.not_available,
    .vnd-pill.not_configured {
        background: color-mix(in srgb, var(--muted) 9%, var(--card));
        border-color: color-mix(in srgb, var(--muted) 18%, var(--line));
        color: var(--muted)
    }

    .vnd-score {
        display: grid;
        gap: 4px;
        min-width: 94px
    }

    .vnd-bar {
        height: 6px;
        border-radius: 999px;
        background: color-mix(in srgb, var(--line) 70%, transparent);
        overflow: hidden
    }

    .vnd-bar i {
        display: block;
        height: 100%;
        border-radius: 999px;
        background: var(--brand)
    }

    .vnd-bar.good i {
        background: #16a34a
    }

    .vnd-bar.warn i {
        background: #d97706
    }

    .vnd-bar.bad i {
        background: #dc2626
    }

    .vnd-actions {
        position: relative;
        display: flex;
        gap: 6px;
        justify-content: flex-end
    }

    .vnd-action-menu {
        display: none;
        position: absolute;
        right: 0;
        top: 38px;
        z-index: 20;
        min-width: 176px;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: var(--card);
        box-shadow: 0 18px 42px rgba(15, 23, 42, .14);
        padding: 6px
    }

    .vnd-action-menu.open {
        display: grid
    }

    .vnd-action-menu button {
        border: 0;
        background: transparent;
        color: var(--text);
        text-align: left;
        padding: 8px 9px;
        border-radius: 7px;
        font-size: 12px;
        cursor: pointer
    }

    .vnd-action-menu button:hover {
        background: color-mix(in srgb, var(--brand) 8%, var(--card))
    }

    .vnd-batchbar {
        display: none;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--brand) 6%, var(--card));
        font-size: 12px
    }

    .vnd-batchbar.show {
        display: flex
    }

    .vnd-empty {
        margin: 14px;
        padding: 28px 18px;
        border: 1px dashed var(--line);
        border-radius: 14px;
        text-align: center;
        background: color-mix(in srgb, var(--bg) 50%, var(--card));
        color: var(--muted)
    }

    .vnd-empty strong {
        display: block;
        color: var(--text);
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 5px
    }

    .vnd-focus-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        padding: 12px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--card) 97%, var(--bg))
    }

    .vnd-focus-card {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 10px;
        background: var(--card)
    }

    .vnd-focus-card span {
        display: block;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: var(--muted)
    }

    .vnd-focus-card strong {
        display: block;
        margin-top: 5px;
        font-size: 14px;
        font-weight: 600;
        color: var(--text)
    }

    .vnd-modal {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: grid;
        place-items: center;
        padding: 16px
    }

    .vnd-modal[hidden] {
        display: none !important
    }

    .vnd-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, .52);
        backdrop-filter: blur(8px)
    }

    .vnd-dialog {
        position: relative;
        z-index: 1;
        width: min(1040px, calc(100vw - 34px));
        max-height: calc(100vh - 34px);
        display: grid;
        grid-template-rows: auto minmax(0, 1fr) auto;
        border: 1px solid var(--line);
        border-radius: 16px;
        background: var(--card);
        box-shadow: 0 34px 100px rgba(15, 23, 42, .34);
        overflow: hidden
    }

    .vnd-dialog.sm {
        width: min(880px, calc(100vw - 34px))
    }

    .vnd-dialog-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 34px;
        gap: 10px;
        align-items: center;
        padding: 14px 16px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--card) 97%, var(--bg))
    }

    .vnd-dialog-head h3 {
        margin: 3px 0 0;
        color: var(--text);
        font-size: 18px;
        font-weight: 650
    }

    .vnd-dialog-head p {
        margin: 3px 0 0;
        color: var(--muted);
        font-size: 12px
    }

    .vnd-kicker {
        font-size: 10.5px;
        font-weight: 650;
        letter-spacing: .075em;
        text-transform: uppercase;
        color: var(--brand)
    }

    .vnd-close {
        width: 34px;
        height: 34px;
        border: 1px solid var(--line);
        border-radius: 9px;
        background: var(--card);
        color: var(--text);
        font-size: 20px;
        line-height: 1;
        cursor: pointer
    }

    .vnd-dialog-body {
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 14px 16px;
        scrollbar-gutter: stable
    }

    .vnd-dialog form[data-vnd-vendor-form] {
        min-height: 0;
        display: grid;
        grid-template-rows: minmax(0, 1fr) auto;
        overflow: hidden
    }

    #vndVendorModal .vnd-dialog-body {
        max-height: calc(100vh - 170px)
    }

    .vnd-dialog-foot {
        display: flex;
        gap: 8px;
        align-items: center;
        justify-content: flex-end;
        padding: 12px 16px;
        border-top: 1px solid var(--line);
        background: color-mix(in srgb, var(--card) 98%, var(--bg))
    }

    .vnd-form-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px
    }

    .vnd-field {
        min-width: 0
    }

    .vnd-field.full {
        grid-column: 1/-1
    }

    .vnd-field.half {
        grid-column: span 2
    }

    .vnd-field label {
        display: block;
        margin-bottom: 5px;
        color: var(--muted);
        font-size: 11px;
        font-weight: 550
    }

    .vnd-fieldset {
        grid-column: 1/-1;
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px;
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 11px;
        background: color-mix(in srgb, var(--bg) 40%, var(--card))
    }

    .vnd-fieldset-title {
        grid-column: 1/-1;
        font-size: 11px;
        font-weight: 650;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: var(--brand);
        margin-bottom: 1px
    }

    .vnd-fieldset.full {
        grid-column: 1 / -1
    }

    .vnd-help {
        grid-column: 1 / -1;
        margin: 0 0 4px;
        font-size: 12px;
        color: var(--muted);
        line-height: 1.45
    }

    .vnd-inline {
        display: flex;
        gap: 8px;
        align-items: center
    }

    .vnd-inline .vnd-input {
        flex: 1
    }

    .vnd-message.ok {
        display: block;
        background: color-mix(in srgb, var(--green, #16a34a) 12%, transparent);
        color: var(--green, #16a34a)
    }

    .vnd-message.err {
        display: block;
        background: color-mix(in srgb, var(--red, #dc2626) 12%, transparent);
        color: var(--red, #dc2626)
    }

    .vnd-message {
        display: none;
        margin-right: auto;
        padding: 8px 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 550
    }

    .vnd-message.show {
        display: block
    }

    .vnd-message.success {
        background: #dcfce7;
        color: #166534
    }

    .vnd-message.error {
        background: #fee2e2;
        color: #991b1b
    }

    .vnd-message.info {
        background: #e0f2fe;
        color: #075985
    }

    .vnd-profile-header {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 12px;
        align-items: center;
        margin-bottom: 12px
    }

    .vnd-profile-quick {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 12px
    }

    .vnd-profile-quick .vnd-profile-box {
        border-radius: 10px
    }
.vnd-profile-title h4 {
        margin: 0;
        color: var(--text);
        font-size: 18px;
        font-weight: 650
    }

    .vnd-profile-title p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 12px
    }

    .vnd-profile-tabs {
        display: flex;
        gap: 6px;
        border-bottom: 1px solid var(--line);
        margin-bottom: 12px;
        overflow: auto
    }

    .vnd-profile-tab {
        border: 0;
        background: transparent;
        color: var(--muted);
        padding: 9px 10px;
        font-size: 12px;
        font-weight: 550;
        cursor: pointer;
        border-bottom: 2px solid transparent;
        white-space: nowrap
    }

    .vnd-profile-tab.active {
        color: var(--brand);
        border-bottom-color: var(--brand)
    }

    .vnd-profile-panel {
        display: none
    }

    .vnd-profile-panel.active {
        display: block
    }

    .vnd-profile-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10px
    }

    .vnd-profile-box {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 10px;
        background: color-mix(in srgb, var(--bg) 42%, var(--card))
    }

    .vnd-profile-box-wide {
        grid-column: 1 / -1;
    }

    .vnd-purchase-toolbar {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }

    .vnd-purchase-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .vnd-purchase-filters .vnd-btn.is-period-active {
        border-color: var(--brand, #25346f);
        color: var(--brand, #25346f);
        background: color-mix(in srgb, var(--brand, #25346f) 8%, var(--card, #fff));
    }

    .vnd-purchase-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 12px;
    }

    .vnd-purchase-summary .vnd-profile-box strong {
        font-size: 15px;
    }

    .vnd-purchase-lists {
        display: grid;
        gap: 12px;
    }

    .vnd-purchase-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }

    .vnd-purchase-table th,
    .vnd-purchase-table td {
        text-align: left;
        padding: 8px 6px;
        border-bottom: 1px solid var(--line, #e2e8f0);
        vertical-align: top;
    }

    .vnd-purchase-table th {
        color: var(--muted, #64748b);
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    @media (max-width: 720px) {
        .vnd-purchase-summary {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    .vnd-profile-box span {
        display: block;
        color: var(--muted);
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: .05em;
        font-weight: 600
    }

    .vnd-profile-box strong {
        display: block;
        margin-top: 6px;
        color: var(--text);
        font-size: 12.5px;
        font-weight: 550;
        line-height: 1.35;
        word-break: break-word
    }

    .vnd-table th:nth-child(1),
    .vnd-table td:nth-child(1) { width: 24%; }
    .vnd-table th:nth-child(2),
    .vnd-table td:nth-child(2) { width: 16%; }
    .vnd-table th:nth-child(3),
    .vnd-table td:nth-child(3) { width: 20%; }
    .vnd-table th:nth-child(4),
    .vnd-table td:nth-child(4) { width: 14%; text-align: left; }
    .vnd-table th:nth-child(5),
    .vnd-table td:nth-child(5) { width: 12%; }
    .vnd-table th:nth-child(6),
    .vnd-table td:nth-child(6) { width: 10%; }
    .vnd-table th:nth-child(7),
    .vnd-table td:nth-child(7) { width: 70px; text-align: right; }

    @media(max-width:1200px) {
        .vnd-kpi-grid {
            grid-template-columns: repeat(3, 1fr)
        }

        .vnd-toolbar {
            grid-template-columns: 1fr 1fr 1fr
        }

        .vnd-focus-strip {
            grid-template-columns: repeat(2, 1fr)
        }
    }

    @media(max-width:980px) {
        .vnd-table-wrap {
            max-height: min(620px, calc(100vh - 280px));
            overflow-x: hidden;
            overflow-y: auto
        }

        .vnd-table,
        .vnd-table tbody,
        .vnd-table tr,
        .vnd-table td {
            display: block;
            width: 100% !important
        }

        .vnd-table thead {
            display: none
        }

        .vnd-table tr {
            border-bottom: 1px solid var(--line);
            padding: 10px 12px
        }

        .vnd-table td {
            border-bottom: 0;
            padding: 6px 0
        }

        .vnd-actions {
            justify-content: flex-start
        }

        .vnd-action-menu {
            left: 0;
            right: auto
        }

        .vnd-vendor-cell {
            align-items: flex-start
        }
    }

    @media(max-width:780px) {
        .vnd-hero.proc-hero-card {
            display: grid
        }

        .vnd-hero-actions,
        .vnd-dialog-foot,
        .vnd-batchbar {
            display: grid;
            grid-template-columns: 1fr
        }

        .vnd-btn,
        .vnd-select {
            width: 100%
        }

        .vnd-kpi-grid,
        .vnd-toolbar,
        .vnd-focus-strip,
        .vnd-form-grid,
        .vnd-fieldset,
        .vnd-profile-grid,
        .vnd-profile-quick,
        .vnd-profile-header {
            grid-template-columns: 1fr
        }

        .vnd-field.half {
            grid-column: 1/-1
        }
    }
    .vnd-hero{
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
        .vnd-kpi-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    }

    .vnd-pill:before {
        content: none !important;
        display: none !important;
    }

    @media(max-width: 1200px) {
        .vnd-kpi-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        }
    }

    @media(max-width: 780px) {
        .vnd-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }

    @media(max-width: 520px) {
        .vnd-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }


    /* Safe responsive polish: CSS-only. Keeps existing PHP, JS hooks, IDs, and actions unchanged. */
    .vnd-page,
    .vnd-panel,
    .vnd-table-wrap,
    .vnd-toolbar,
    .vnd-hero,
    .vnd-dialog,
    .vnd-dialog-body {
        min-width: 0;
        max-width: 100%;
        box-sizing: border-box;
    }

    .vnd-page,
    .vnd-panel,
    .vnd-table-wrap {
        overflow-x: hidden !important;
    }

    .vnd-hero {
        gap: 10px;
        min-height: 48px;
        padding: 0;
    }

    .vnd-hero > div:first-child {
        min-width: 0;
        flex: 1 1 auto;
    }

    .vnd-hero h2 {
        margin: 0;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: clamp(15px, 2vw, 22px);
        line-height: 1.2;
    }

    .vnd-hero-actions {
        display: flex !important;
        flex: 0 0 auto;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        flex-wrap: nowrap !important;
        min-width: 0;
    }

    .vnd-hero-actions .vnd-btn {
        width: auto !important;
        min-width: 0;
        min-height: 32px;
        padding: 7px 10px;
        font-size: 11.5px;
    }

    .vnd-toolbar {
        grid-template-columns: minmax(190px, 1.55fr) repeat(4, minmax(105px, .82fr)) minmax(64px, .46fr) !important;
        gap: 7px;
        padding: 10px;
        overflow: hidden;
    }

    .vnd-toolbar .vnd-input,
    .vnd-toolbar .vnd-select,
    .vnd-toolbar .vnd-btn {
        min-width: 0;
        height: 32px;
        font-size: 11.5px;
        border-radius: 6px;
    }

    .vnd-toolbar .vnd-input,
    .vnd-toolbar .vnd-select {
        padding-inline: 8px;
    }

    .vnd-toolbar .vnd-btn {
        width: 100% !important;
        padding-inline: 8px;
    }

    .vnd-table {
        display: table !important;
        width: 100% !important;
        min-width: 0 !important;
        table-layout: fixed !important;
    }

    .vnd-table thead {
        display: table-header-group !important;
    }

    .vnd-table tbody {
        display: table-row-group !important;
    }

    .vnd-table tr {
        display: table-row !important;
        width: auto !important;
        padding: 0 !important;
        border-bottom: 0 !important;
    }

    .vnd-table th,
    .vnd-table td {
        display: table-cell !important;
        width: auto;
        min-width: 0;
        box-sizing: border-box;
    }

    .vnd-table td,
    .vnd-table th,
    .vnd-vendor-title,
    .vnd-pill {
        overflow-wrap: anywhere;
        word-break: normal;
    }

    .vnd-table th:nth-child(1),
    .vnd-table td:nth-child(1) {
        width: 46% !important;
    }

    .vnd-table th:nth-child(2),
    .vnd-table td:nth-child(2) {
        width: 22% !important;
    }

    .vnd-table th:nth-child(3),
    .vnd-table td:nth-child(3) {
        width: 20% !important;
    }

    .vnd-table th:nth-child(4),
    .vnd-table td:nth-child(4) {
        width: 12% !important;
        text-align: right;
    }

    .vnd-actions {
        justify-content: flex-end !important;
    }

    .vnd-action-menu {
        left: auto !important;
        right: 0 !important;
    }

    @media(max-width: 1120px) {
        .vnd-toolbar {
            grid-template-columns: minmax(160px, 1.45fr) repeat(4, minmax(86px, .8fr)) minmax(56px, .44fr) !important;
            gap: 6px;
            padding: 9px;
        }

        .vnd-toolbar .vnd-input,
        .vnd-toolbar .vnd-select,
        .vnd-toolbar .vnd-btn {
            height: 31px;
            font-size: 11px;
            padding-inline: 7px;
        }
    }

    @media(max-width: 820px) {
        .vnd-hero {
            grid-template-columns: none !important;
            display: flex !important;
            align-items: center;
        }

        .vnd-hero-actions,
        .vnd-dialog-foot,
        .vnd-batchbar {
            display: flex !important;
        }

        .vnd-hero-actions .vnd-btn {
            min-height: 30px;
            padding: 6px 8px;
            font-size: 10.5px;
        }

        .vnd-toolbar {
            grid-template-columns: minmax(0, 1.35fr) repeat(2, minmax(0, .82fr)) minmax(0, .62fr) !important;
        }

        .vnd-toolbar .vnd-input,
        .vnd-toolbar .vnd-select,
        .vnd-toolbar .vnd-btn {
            width: 100% !important;
            height: 30px;
            font-size: 10.5px;
            padding-inline: 6px;
        }

        .vnd-table th,
        .vnd-table td {
            padding: 7px 6px;
            font-size: 11px;
        }

        .vnd-vendor-cell {
            gap: 6px;
        }

        .vnd-vendor-title {
            font-size: 11.5px;
            line-height: 1.25;
        }

        .vnd-pill {
            max-width: 100%;
            padding: 3px 5px;
            border-radius: 6px;
            font-size: 9.5px;
            line-height: 1.15;
            white-space: normal;
        }

        .vnd-icon-btn {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            font-size: 15px;
        }

        .vnd-action-menu {
            top: 31px;
            min-width: 146px;
        }
    }

    @media(max-width: 560px) {
        .vnd-hero {
            padding: 8px;
            gap: 6px;
        }

        .vnd-hero h2 {
            font-size: 14px;
        }

        .vnd-hero-actions {
            gap: 4px;
        }

        .vnd-hero-actions .vnd-btn {
            min-height: 28px;
            padding: 5px 6px;
            font-size: 9.8px;
            letter-spacing: -.01em;
        }

        .vnd-toolbar {
            grid-template-columns: minmax(0, 1.2fr) repeat(2, minmax(0, .9fr)) !important;
            padding: 8px;
            gap: 5px;
        }

        .vnd-toolbar .vnd-input,
        .vnd-toolbar .vnd-select,
        .vnd-toolbar .vnd-btn {
            height: 28px;
            font-size: 9.8px;
            padding-inline: 5px;
            border-radius: 5px;
        }

        .vnd-table th,
        .vnd-table td {
            padding: 6px 4px;
            font-size: 10px;
        }

        .vnd-table th:nth-child(1),
        .vnd-table td:nth-child(1) {
            width: 43% !important;
        }

        .vnd-table th:nth-child(2),
        .vnd-table td:nth-child(2) {
            width: 22% !important;
        }

        .vnd-table th:nth-child(3),
        .vnd-table td:nth-child(3) {
            width: 22% !important;
        }

        .vnd-table th:nth-child(4),
        .vnd-table td:nth-child(4) {
            width: 13% !important;
        }

        .vnd-pill {
            padding: 2px 4px;
            font-size: 8.8px;
        }

        .vnd-icon-btn {
            width: 26px;
            height: 26px;
        }
    }


    .vnd-hero {
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        border-radius: 0 !important;
    }

    .vnd-kpi-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    }

    @media(max-width: 780px) {
        .vnd-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 7px;
        }

        .vnd-kpi {
            padding: 9px 10px;
            border-radius: 8px;
        }

        .vnd-kpi span {
            font-size: 9px;
            letter-spacing: .035em;
        }

        .vnd-kpi strong {
            font-size: 16px;
            margin-top: 5px;
        }

        .vnd-kpi small {
            font-size: 9.5px;
            line-height: 1.25;
        }
    }

    @media(max-width: 420px) {
        .vnd-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 6px;
        }

        .vnd-kpi {
            padding: 8px;
        }

        .vnd-kpi strong {
            font-size: 14px;
        }
    }

</style>

<div class="proc-page-stack vnd-page" data-vnd-root data-vnd-save-url="<?= vnd_safe($vendorSaveUrl); ?>" data-vnd-update-url="<?= vnd_safe($vendorUpdateUrl); ?>" data-vnd-delete-url="<?= vnd_safe($vendorDeleteUrl); ?>" data-vnd-batch-url="<?= vnd_safe($vendorBatchUrl); ?>">
    <section class="vnd-hero">
        <div>
            <h2>Manage Vendors</h2>
            <p style="margin:4px 0 0;color:var(--muted,#64748b);font-size:13px;">Add, edit, view, and deactivate vendor master records.</p>
        </div>
        <div class="vnd-hero-actions">
            <button class="vnd-btn" type="button" id="vndExportAllBtn">Export all</button>
            <button class="vnd-btn primary" type="button" id="vndAddVendorBtn">+ Add Vendor</button>
        </div>
    </section>

    <section class="vnd-kpi-grid">
                <div class="vnd-kpi"><span>Total vendors</span><strong><?= (int)$totalVendors; ?></strong></div>
        <div class="vnd-kpi"><span>Active</span><strong><?= (int)$activeVendors; ?></strong></div>
        <div class="vnd-kpi"><span>Compliance</span><strong><?= vnd_safe(number_format($complianceRate, 0)); ?>%</strong></div>
        <div class="vnd-kpi"><span>Preferred</span><strong><?= (int)$preferredVendors; ?></strong></div>
    </section>

    <section class="vnd-panel">

        <div class="vnd-toolbar">
            <input class="vnd-input" id="vndSearchInput" type="search" placeholder="Search vendors">
            <select class="vnd-select" id="vndStatusFilter">
                <option value="">All status</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
                <option value="blocked">Blocked</option>
            </select>
            <select class="vnd-select" id="vndTierFilter">
                <option value="">All tiers</option>
                <option value="strategic">Strategic</option>
                <option value="preferred">Preferred</option>
                <option value="tactical">Tactical</option>
            </select>
            <select class="vnd-select" id="vndComplianceFilter">
                <option value="">All compliance</option>
                <option value="compliant">Compliant</option>
                <option value="pending_review">Pending review</option>
                <option value="expired">Expired</option>
                <option value="not_available">Not available</option>
            </select>
            <select class="vnd-select" id="vndBankFilter">
                <option value="">All bank status</option>
                <option value="verified">Verified</option>
                <option value="pending">Pending</option>
                <option value="failed">Failed</option>
                <option value="not_available">Not available</option>
            </select>
            <button class="vnd-btn ghost" type="button" id="vndClearFiltersBtn">Clear</button>
        </div>

        <div class="vnd-table-wrap">
            <table class="vnd-table" id="vndVendorTable">
                <thead>
                    <tr>
                        <th data-vnd-sort="vendor_name">Vendor</th>
                        <th data-vnd-sort="vendor_tag_uid">Ecosystem ID</th>
                        <th data-vnd-sort="email">Contact</th>
                        <th data-vnd-sort="city">Location</th>
                        <th data-vnd-sort="vendor_tier">Tier</th>
                        <th data-vnd-sort="status">Status</th>
                        <th style="width:70px;text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody id="vndVendorTbody">
                    <?php foreach ($vendorRows as $vendor): ?>
                        <?php
                        $initials = strtoupper(substr(preg_replace('/\s+/', '', (string)$vendor['vendor_name']), 0, 2));
                        if ($initials === '') {
                            $initials = 'VN';
                        }
                        $rowJson = $vendor;
                        $locationBits = array_filter(array(
                            trim((string)($vendor['city'] ?? '')),
                            trim((string)($vendor['state'] ?? '')),
                        ));
                        $contactPrimary = trim((string)($vendor['email'] ?? ''));
                        $contactPhone = trim((string)($vendor['phone'] ?? ''));
                        ?>
                        <tr data-vnd-row tabindex="0" aria-label="<?= vnd_safe($vendor['vendor_name']); ?>" data-vnd-json="<?= vnd_attr_json($rowJson); ?>" data-search="<?= vnd_safe($vendor['_search']); ?>" data-status="<?= vnd_safe($vendor['status']); ?>" data-tier="<?= vnd_safe($vendor['vendor_tier']); ?>" data-type="<?= vnd_safe($vendor['vendor_type']); ?>" data-compliance="<?= vnd_safe($vendor['compliance_status']); ?>" data-bank="<?= vnd_safe($vendor['bank_verification_status']); ?>">
                            <td>
                                <div class="vnd-vendor-cell">
                                    <div class="vnd-vendor-meta">
                                        <div class="vnd-vendor-title"><?= vnd_safe($vendor['vendor_name']); ?></div>
                                        <div class="vnd-vendor-sub"><?= vnd_safe($vendor['vendor_code'] ?: vnd_label($vendor['vendor_type'] ?: 'goods_supplier')); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($vendor['vendor_tag_uid'])): ?>
                                    <span class="vnd-tag-id"><?= vnd_safe($vendor['vendor_tag_uid']); ?></span>
                                <?php else: ?>
                                    <span class="vnd-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="vnd-contact-cell">
                                    <strong><?= vnd_safe($contactPrimary !== '' ? $contactPrimary : '—'); ?></strong>
                                    <?php if ($contactPhone !== ''): ?>
                                        <span><?= vnd_safe($contactPhone); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="vnd-location"><?= vnd_safe(!empty($locationBits) ? implode(', ', $locationBits) : '—'); ?></span>
                            </td>
                            <td>
                                <span class="vnd-pill <?= vnd_safe($vendor['vendor_tier']); ?>"><?= vnd_safe(vnd_label($vendor['vendor_tier'])); ?></span>
                            </td>
                            <td>
                                <span class="vnd-pill <?= vnd_safe($vendor['status']); ?>"><?= vnd_safe(vnd_label($vendor['status'])); ?></span>
                            </td>
                            <td>
                                <div class="vnd-actions">
                                    <button class="vnd-icon-btn" type="button" data-vnd-actions-toggle title="Actions">⋯</button>
                                    <div class="vnd-action-menu">
                                        <button type="button" data-vnd-view>View</button>
                                        <button type="button" data-vnd-edit>Edit</button>
                                        <button type="button" data-vnd-export>Export</button>
                                        <button type="button" class="danger" data-vnd-delete>Delete</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (empty($vendorRows)): ?>
                <div class="vnd-empty">No vendors yet.</div>
            <?php endif; ?>
            <div class="vnd-empty" id="vndEmptyFilterState" style="display:none">No matching vendors.</div>
        </div>
    </section>
</div>

<div class="vnd-modal" id="vndVendorModal" hidden>
    <div class="vnd-backdrop" data-vnd-close-form></div>
    <div class="vnd-dialog" role="dialog" aria-modal="true">
        <div class="vnd-dialog-head">
            <div><span class="vnd-kicker" id="vndFormKicker">Create Vendor</span>
                <h3 id="vndFormTitle">Add Vendor</h3>
               
            </div>
            <button class="vnd-close" type="button" data-vnd-close-form>×</button>
        </div>
        <form data-vnd-vendor-form method="post" action="<?= vnd_safe($vendorSaveUrl); ?>">
            <div class="vnd-dialog-body">
                <input type="hidden" name="vendor_id">
                <input type="hidden" name="id">
                <div class="vnd-form-grid">
                    <div class="vnd-field"><label>Vendor Code</label><input class="vnd-input" name="vendor_code" placeholder="VND-0001"></div>
                    <div class="vnd-field"><label>Vendor Name *</label><input class="vnd-input" name="vendor_name" required></div>
                    <div class="vnd-field"><label>Legal Entity</label><input class="vnd-input" name="legal_entity_name"></div>
                    <div class="vnd-field"><label>Ecosystem ID</label><input class="vnd-input" name="vendor_tag_uid" placeholder="Ecosystem ID"></div>

                    <div class="vnd-field"><label>Tier</label><select class="vnd-select" name="vendor_tier">
                            <option value="strategic">Strategic</option>
                            <option value="preferred" selected>Preferred</option>
                            <option value="tactical">Tactical</option>
                        </select></div>
                    <div class="vnd-field"><label>Vendor Type</label><select class="vnd-select" name="vendor_type">
                            <option value="goods_supplier" selected>Goods Supplier</option>
                            <option value="service_provider">Service Provider</option>
                            <option value="manufacturer">Manufacturer</option>
                            <option value="distributor">Distributor</option>
                            <option value="contractor">Contractor</option>
                            <option value="consultant">Consultant</option>
                            <option value="logistics">Logistics / Transport</option>
                            <option value="both">Goods &amp; Services</option>
                            <option value="other">Other</option>
                        </select></div>
                    <div class="vnd-field"><label>Status</label><select class="vnd-select" name="status">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="blocked">Blocked</option>
                        </select></div>
                    <div class="vnd-field"><label>Payment Terms</label><select class="vnd-select" name="payment_terms">
                            <option value="Net 30">Net 30</option>
                            <option value="Net 45">Net 45</option>
                            <option value="Net 60">Net 60</option>
                            <option value="Advance">Advance</option>
                            <option value="On Delivery">On Delivery</option>
                        </select></div>

                    <div class="vnd-fieldset full">
                        <div class="vnd-fieldset-title">Terms &amp; Conditions</div>
                        <div class="vnd-field full">
                            <label>Vendor Terms &amp; Conditions</label>
                            <textarea class="vnd-textarea" name="terms_conditions" rows="5" placeholder="Payment, delivery, warranty, penalty, return, and other commercial terms agreed with this vendor"></textarea>
                        </div>
                    </div>

                    <div class="vnd-fieldset">
                        <div class="vnd-fieldset-title">Tax &amp; Statutory IDs</div>
                        <div class="vnd-field"><label>GSTIN</label><input class="vnd-input" name="gstin" placeholder="22AAAAA0000A1Z5"></div>
                        <div class="vnd-field"><label>GST Registration Type</label><select class="vnd-select" name="gst_registration_type">
                                <option value="">Select</option>
                                <option value="regular">Regular</option>
                                <option value="composition">Composition</option>
                                <option value="unregistered">Unregistered</option>
                                <option value="sez">SEZ</option>
                            </select></div>
                        <div class="vnd-field"><label>PAN</label><input class="vnd-input" name="pan_no" placeholder="AAAAA0000A"></div>
                        <div class="vnd-field"><label>Tax ID</label><input class="vnd-input" name="tax_id"></div>
                        <div class="vnd-field"><label>MSME / Udyam No</label><input class="vnd-input" name="msme_udyam_no" placeholder="UDYAM-XX-00-0000000"></div>
                        <div class="vnd-field"><label>CIN</label><input class="vnd-input" name="cin_no" placeholder="Company Identification Number"></div>
                        <div class="vnd-field"><label>Certifications</label><input class="vnd-input" name="certifications" placeholder="ISO 9001, SOC2"></div>
                        <div class="vnd-field"><label>Compliance</label><select class="vnd-select" name="compliance_status">
                                <option value="compliant">Compliant</option>
                                <option value="pending_review">Pending review</option>
                                <option value="expired">Expired</option>
                                <option value="not_available">Not available</option>
                            </select></div>
                        <div class="vnd-field"><label>Contract Status</label><select class="vnd-select" name="contract_status">
                                <option value="active">Active</option>
                                <option value="pending_review">Pending review</option>
                                <option value="expiring_soon">Expiring soon</option>
                                <option value="expired">Expired</option>
                                <option value="not_available">Not available</option>
                            </select></div>
                        <div class="vnd-field"><label>Renewal Date</label><input class="vnd-input" type="date" name="contract_renewal_date"></div>
                    </div>

                    <div class="vnd-fieldset">
                        <div class="vnd-fieldset-title">Licenses</div>
                        <div class="vnd-field"><label>Trade License No</label><input class="vnd-input" name="trade_license_no"></div>
                        <div class="vnd-field"><label>License Valid Until</label><input class="vnd-input" type="date" name="trade_license_valid_until"></div>
                        <div class="vnd-field full"><label>Issuing Authority</label><input class="vnd-input" name="license_authority" placeholder="Municipal / state licensing authority"></div>
                    </div>

                    <div class="vnd-fieldset">
                        <div class="vnd-fieldset-title">Contacts &amp; Location</div>
                        <div class="vnd-field"><label>Contact Person</label><input class="vnd-input" name="contact_person"></div>
                        <div class="vnd-field"><label>Email *</label><input class="vnd-input" type="email" name="email" required></div>
                        <div class="vnd-field"><label>Phone *</label><input class="vnd-input" name="phone" required></div>
                        <div class="vnd-field"><label>Primary Contact</label><input class="vnd-input" name="primary_contact_name"></div>
                        <div class="vnd-field"><label>Primary Contact Email</label><input class="vnd-input" type="email" name="primary_contact_email"></div>
                        <div class="vnd-field"><label>Primary Contact Phone</label><input class="vnd-input" name="primary_contact_phone"></div>
                        <div class="vnd-field"><label>Website</label><input class="vnd-input" name="official_website_url"></div>
                        <div class="vnd-field"><label>City</label><input class="vnd-input" name="city"></div>
                        <div class="vnd-field"><label>State</label><input class="vnd-input" name="state"></div>
                        <div class="vnd-field full"><label>Address</label><textarea class="vnd-textarea" name="address"></textarea></div>
                    </div>

                    <div class="vnd-fieldset">
                        <div class="vnd-fieldset-title">Bank &amp; Payment Details</div>
                        <div class="vnd-field"><label>Bank Name</label><input class="vnd-input" name="bank_name"></div>
                        <div class="vnd-field"><label>Account Holder Name</label><input class="vnd-input" name="account_holder_name"></div>
                        <div class="vnd-field"><label>Account Number</label><input class="vnd-input" name="account_number"></div>
                        <div class="vnd-field"><label>Account Type</label><select class="vnd-select" name="account_type">
                                <option value="">Select</option>
                                <option value="current">Current</option>
                                <option value="savings">Savings</option>
                                <option value="overdraft">Overdraft</option>
                            </select></div>
                        <div class="vnd-field"><label>IFSC</label><input class="vnd-input" name="ifsc_code" placeholder="HDFC0001234"></div>
                        <div class="vnd-field"><label>UPI ID</label><input class="vnd-input" name="upi_id" placeholder="vendor@upi"></div>
                        <div class="vnd-field"><label>SWIFT</label><input class="vnd-input" name="swift_code"></div>
                        <div class="vnd-field"><label>Bank Branch</label><input class="vnd-input" name="bank_branch"></div>
                        <div class="vnd-field"><label>Bank Verification</label><select class="vnd-select" name="bank_verification_status">
                                <option value="verified">Verified</option>
                                <option value="pending" selected>Pending</option>
                                <option value="failed">Failed</option>
                                <option value="not_available">Not available</option>
                            </select></div>
                        <div class="vnd-field"><label>Open POs</label><input class="vnd-input" type="number" min="0" step="1" name="open_po_count"></div>
                    </div>
                </div>
            </div>
            <div class="vnd-dialog-foot">
                <div class="vnd-message" data-vnd-form-msg></div>
                <button class="vnd-btn" type="button" data-vnd-close-form>Cancel</button>
                <button class="vnd-btn primary" type="submit" id="vndSubmitBtn">Save Vendor</button>
            </div>
        </form>
    </div>
</div>

<div class="vnd-modal" id="vndProfileModal" hidden>
    <div class="vnd-backdrop" data-vnd-close-profile></div>
    <div class="vnd-dialog sm" role="dialog" aria-modal="true">
        <div class="vnd-dialog-head">
            <div><span class="vnd-kicker">Vendor Profile</span>
                <h3 id="vndProfileName">Vendor</h3>
                <p id="vndProfileSub">—</p>
            </div>
            <button class="vnd-close" type="button" data-vnd-close-profile>×</button>
        </div>
        <div class="vnd-dialog-body">
            <div class="vnd-profile-header">
                <div class="vnd-profile-title">
                    <h4 id="vndProfileTitle">Vendor</h4>
                    <p id="vndProfileMeta">-</p>
                </div>
                <div><span class="vnd-pill" id="vndProfileTierPill">Tier</span></div>
            </div>
            <div class="vnd-profile-quick" id="vndProfileQuick"></div>
            <div class="vnd-profile-tabs">
                <button class="vnd-profile-tab active" type="button" data-vnd-profile-tab="profile">Profile & Compliance</button>
                <button class="vnd-profile-tab" type="button" data-vnd-profile-tab="contact">Contact & Location</button>
                <button class="vnd-profile-tab" type="button" data-vnd-profile-tab="financials">Financials</button>
                <button class="vnd-profile-tab" type="button" data-vnd-profile-tab="operations">Performance & Logs</button>
            </div>
            <div class="vnd-profile-panel active" data-vnd-profile-panel="profile">
                <div class="vnd-profile-grid" id="vndProfilePanelProfile"></div>
            </div>
            <div class="vnd-profile-panel" data-vnd-profile-panel="contact">
                <div class="vnd-profile-grid" id="vndProfilePanelContact"></div>
            </div>
            <div class="vnd-profile-panel" data-vnd-profile-panel="financials">
                <div class="vnd-profile-grid" id="vndProfilePanelFinancials"></div>
            </div>
            <div class="vnd-profile-panel" data-vnd-profile-panel="operations">
                <div class="vnd-profile-grid" id="vndProfilePanelOperations"></div>
            </div>
        </div>
        <div class="vnd-dialog-foot">
            <button class="vnd-btn" type="button" data-vnd-close-profile>Close</button>
            <button class="vnd-btn" type="button" id="vndSubmitFinanceBtn" title="Submit vendor to Finance for bank/payment verification">Submit to Finance</button>
            <button class="vnd-btn primary" type="button" id="vndProfileEditBtn">Edit Vendor</button>
        </div>
    </div>
</div>

<script>
    (function() {
        'use strict';
        window.VND_VENDOR_SAVE_URL = <?= json_encode($vendorSaveUrl); ?>;
        window.VND_VENDOR_UPDATE_URL = <?= json_encode($vendorUpdateUrl); ?>;
        window.VND_VENDOR_DELETE_URL = <?= json_encode($vendorDeleteUrl); ?>;
        window.VND_VENDOR_BATCH_URL = <?= json_encode($vendorBatchUrl); ?>;

        var activeProfileVendor = null;
        var sortState = {
            key: '',
            direction: 'asc'
        };

        function closest(el, selector) {
            while (el && el.nodeType === 1) {
                if (el.matches && el.matches(selector)) return el;
                el = el.parentElement;
            }
            return null;
        }

        function normalize(v) {
            return String(v == null ? '' : v).toLowerCase().trim();
        }

        function label(v) {
            return String(v || '-').replace(/_/g, ' ').replace(/\b\w/g, function(c) {
                return c.toUpperCase();
            });
        }

        function money(v) {
            var n = Number(v || 0);
            if (isNaN(n)) n = 0;
            return '₹' + n.toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function pct(v) {
            var n = Number(v || 0);
            if (isNaN(n)) n = 0;
            return Math.max(0, Math.min(100, n)).toFixed(1) + '%';
        }

        function esc(v) {
            return String(v == null ? '' : v).replace(/[&<>"']/g, function(c) {
                return {
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                } [c];
            });
        }

        function rows() {
            return Array.prototype.slice.call(document.querySelectorAll('[data-vnd-row]'));
        }

        function getVendor(row) {
            if (!row) return {};
            try {
                return JSON.parse(row.getAttribute('data-vnd-json') || '{}');
            } catch (e) {
                return {};
            }
        }

        function visibleRows() {
            return rows().filter(function(r) {
                return r.style.display !== 'none';
            });
        }

        function activeTab() {
            var btn = document.querySelector('[data-vnd-tab].active');
            return btn ? btn.getAttribute('data-vnd-tab') : 'all';
        }

        function postJson(url, formData) {
            formData = formData || new FormData();
            var auth = window.PROCUREMENT_AUTH_QUERY || {};
            var ctx = window.PROCUREMENT_COMPANY_CONTEXT || {};
            Object.keys(auth).forEach(function(key) {
                if (auth[key] !== null && auth[key] !== undefined && String(auth[key]) !== '' && !formData.has(key)) {
                    formData.append(key, String(auth[key]));
                }
            });
            if (parseInt(ctx.brand_id || 0, 10) > 0 && !formData.has('brand_id')) {
                formData.append('brand_id', String(ctx.brand_id));
            }
            var finalUrl = url;
            if (typeof window.procAuthUrl === 'function') {
                finalUrl = window.procAuthUrl(url);
            } else {
                try {
                    var qs = '';
                    var params = new URLSearchParams();
                    Object.keys(auth).forEach(function(key) {
                        if (auth[key] !== null && auth[key] !== undefined && String(auth[key]) !== '') {
                            params.set(key, String(auth[key]));
                        }
                    });
                    if (parseInt(ctx.brand_id || 0, 10) > 0) {
                        params.set('brand_id', String(ctx.brand_id));
                    }
                    qs = params.toString();
                    if (qs) {
                        finalUrl = String(url || '') + (String(url || '').indexOf('?') >= 0 ? '&' : '?') + qs;
                    }
                } catch (e) {}
            }
            return fetch(finalUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function(r) {
                return r.text().then(function(t) {
                    var j;
                    if (!r.ok) throw new Error('HTTP ' + r.status + ' ' + t.substring(0, 180));
                    try {
                        j = JSON.parse(t);
                    } catch (e) {
                        throw new Error('Invalid JSON: ' + t.substring(0, 180));
                    }
                    return j;
                });
            });
        }

        function modal(id) {
            return document.getElementById(id);
        }

        function openModal(m) {
            if (m) {
                m.hidden = false;
                document.documentElement.classList.add('vnd-modal-open');
            }
        }

        function closeModal(m) {
            if (m) {
                m.hidden = true;
                document.documentElement.classList.remove('vnd-modal-open');
            }
        }

        function setMsg(form, type, text) {
            var box = form ? form.querySelector('[data-vnd-form-msg]') : null;
            if (!box) return;
            box.className = 'vnd-message ' + type + ' show';
            box.textContent = text || '';
        }

        function updateColumns() {
            var tab = activeTab();
            Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-col]'), function(cell) {
                var col = cell.getAttribute('data-vnd-col');
                cell.style.display = (tab === 'all' || col === tab) ? '' : 'none';
            });
            var labels = {
                all: ['Visible vendors', 'Compliant', 'Spend visible', 'Open POs'],
                profile: ['Profiles visible', 'Compliant', 'Contracts due', 'Tax records'],
                financials: ['Financial records', 'Open POs', 'Spend visible', 'Bank status'],
            };
            var l = labels[tab] || labels.all;
            ['vndFocusLabel1', 'vndFocusLabel2', 'vndFocusLabel3', 'vndFocusLabel4'].forEach(function(id, i) {
                var el = document.getElementById(id);
                if (el) el.textContent = l[i];
            });
        }

        function applyFilters() {
            var q = normalize(document.getElementById('vndSearchInput') && document.getElementById('vndSearchInput').value);
            var status = normalize(document.getElementById('vndStatusFilter') && document.getElementById('vndStatusFilter').value);
            var tier = normalize(document.getElementById('vndTierFilter') && document.getElementById('vndTierFilter').value);
            var comp = normalize(document.getElementById('vndComplianceFilter') && document.getElementById('vndComplianceFilter').value);
            var bank = normalize(document.getElementById('vndBankFilter') && document.getElementById('vndBankFilter').value);
            var count = 0,
                compliant = 0,
                spend = 0,
                po = 0,
                tax = 0,
                contractsDue = 0;
            rows().forEach(function(row) {
                var data = getVendor(row);
                var ok = true;
                if (q && String(row.getAttribute('data-search') || '').indexOf(q) === -1) ok = false;
                if (status && normalize(row.getAttribute('data-status')) !== status) ok = false;
                if (tier && normalize(row.getAttribute('data-tier')) !== tier) ok = false;
                if (comp && normalize(row.getAttribute('data-compliance')) !== comp) ok = false;
                if (bank && normalize(row.getAttribute('data-bank')) !== bank) ok = false;
                row.style.display = ok ? '' : 'none';
                if (ok) {
                    count++;
                    if (data.compliance_status === 'compliant') compliant++;
                    if (data.tax_id || data.gstin || data.pan_no) tax++;
                    if (data.contract_status === 'expiring_soon' || data.contract_status === 'pending_review') contractsDue++;
                    spend += Number(data.total_spend_to_date || 0);
                    po += Number(data.open_po_count || 0);
                }
            });
            var tab = activeTab();
            var v1 = document.getElementById('vndVisibleCount'),
                v2 = document.getElementById('vndVisibleCompliant'),
                v3 = document.getElementById('vndVisibleSpend'),
                v4 = document.getElementById('vndVisibleRisk');
            if (v1) v1.textContent = count;
            if (tab === 'financials') {
                if (v2) v2.textContent = po;
                if (v3) v3.textContent = money(spend);
                if (v4) v4.textContent = '-';
            } else if (tab === 'profile') {
                if (v2) v2.textContent = compliant;
                if (v3) v3.textContent = contractsDue;
                if (v4) v4.textContent = tax;
            } else {
                if (v2) v2.textContent = compliant;
                if (v3) v3.textContent = money(spend);
                if (v4) v4.textContent = po;
            }
            var empty = document.getElementById('vndEmptyFilterState');
            if (empty) empty.style.display = count ? 'none' : '';
            updateColumns();
        }

        function fillForm(vendor) {
            var form = document.querySelector('[data-vnd-vendor-form]');
            if (!form) return;
            form.reset();
            Object.keys(vendor || {}).forEach(function(k) {
                var el = form.elements[k];
                if (el) el.value = vendor[k] == null ? '' : vendor[k];
            });
            if (form.elements.vendor_id) form.elements.vendor_id.value = vendor.id || '';
            if (form.elements.id) form.elements.id.value = vendor.id || '';
            var title = document.getElementById('vndFormTitle');
            if (title) title.textContent = vendor.id ? 'Edit Vendor' : 'Add Vendor';
            var kicker = document.getElementById('vndFormKicker');
            if (kicker) kicker.textContent = vendor.id ? 'Update Vendor' : 'Create Vendor';
            var submit = document.getElementById('vndSubmitBtn');
            if (submit) submit.textContent = vendor.id ? 'Update Vendor' : 'Save Vendor';
            setMsg(form, '', '');
            var box = form.querySelector('[data-vnd-form-msg]');
            if (box) box.className = 'vnd-message';
            openModal(modal('vndVendorModal'));
        }

        function resetForm() {
            fillForm({
                vendor_tier: 'preferred',
                vendor_type: 'goods_supplier',
                status: 'active',
                payment_terms: 'Net 30',
                terms_conditions: '',
                compliance_status: 'pending_review',
                contract_status: 'active',
                bank_verification_status: 'pending',
                integration_key_status: 'not_configured',
                vendor_tag_uid: ''
            });
        }

        function field(labelText, value) {
            return '<div class="vnd-profile-box"><span>' + esc(labelText) + '</span><strong>' + esc(value || '-') + '</strong></div>';
        }

        function fieldBlock(labelText, value) {
            return '<div class="vnd-profile-box vnd-profile-box-wide"><span>' + esc(labelText) + '</span><strong style="white-space:pre-wrap;font-weight:500;line-height:1.45">' + esc(value || '-') + '</strong></div>';
        }

        function setPill(id, value) {
            var el = document.getElementById(id);
            if (!el) return;
            el.className = 'vnd-pill ' + normalize(value);
            el.textContent = label(value);
        }

        function setText(id, value) {
            var el = document.getElementById(id);
            if (el) el.textContent = value;
        }

        function openProfile(v) {
            if (!v || !v.id) return;
            activeProfileVendor = v;
            window.__procActiveVendorProfile = v;
            var locationText = [v.city, v.state, v.country].filter(Boolean).join(', ') || '-';            setText('vndProfileName', v.vendor_name || 'Vendor');
            setText('vndProfileTitle', v.vendor_name || 'Vendor');
            setText('vndProfileSub', (v.email || v.phone || '—'));
            setText('vndProfileMeta', [v.vendor_code || ('#' + v.id), label(v.vendor_type || 'goods_supplier'), locationText].filter(Boolean).join(' · '));
            setPill('vndProfileTierPill', v.vendor_tier || 'preferred');
            var quick = document.getElementById('vndProfileQuick');
            if (quick) {
                quick.innerHTML = field('Status', label(v.status))
                    + field('Finance verify', label(v.finance_verification_status || 'not_submitted'))
                    + field('Payment eligible', label(v.finance_payment_eligibility || 'not_eligible'))
                    + field('Compliance', label(v.compliance_status))
                    + field('Open POs', v.open_po_count || 0);
            }
            document.getElementById('vndProfilePanelProfile').innerHTML =
                field('Vendor Code', v.vendor_code || ('#' + v.id)) +
                field('Vendor Name', v.vendor_name) +
                field('Legal Entity', v.legal_entity_name) +
                field('Ecosystem ID', v.vendor_tag_uid || '—') +
                field('Tier', label(v.vendor_tier)) +
                field('Vendor Type', label(v.vendor_type || 'goods_supplier')) +
                field('Status', label(v.status)) +
                field('Lifecycle', label(v.lifecycle_status || v.status)) +
                field('Finance party ID', v.finance_party_id || '—') +
                field('Finance verification', label(v.finance_verification_status || 'not_submitted')) +
                field('Payment eligibility', label(v.finance_payment_eligibility || 'not_eligible')) +
                field('Payment hold', v.finance_payment_hold ? ('Yes — ' + (v.finance_hold_reason || '')) : 'No') +
                field('Bank verification', label(v.bank_verification_status || 'unverified')) +
                field('Tax ID', v.tax_id || v.gstin) +
                field('GSTIN', v.gstin) +
                field('GST Type', v.gst_registration_type) +
                field('PAN', v.pan_no) +
                field('MSME / Udyam', v.msme_udyam_no) +
                field('CIN', v.cin_no) +
                field('Trade License', v.trade_license_no) +
                field('License Valid Until', v.trade_license_valid_until) +
                field('License Authority', v.license_authority) +
                field('Certifications', v.certifications) +
                field('Compliance', label(v.compliance_status)) +
                field('Contract', label(v.contract_status)) +
                field('Renewal Date', v.contract_renewal_date);
            document.getElementById('vndProfilePanelContact').innerHTML =
                field('Contact Person', v.contact_person) +
                field('Primary Contact', v.primary_contact_name) +
                field('Primary Email', v.primary_contact_email || v.email) +
                field('Primary Phone', v.primary_contact_phone || v.phone) +
                field('Vendor Email', v.email) +
                field('Vendor Phone', v.phone) +
                field('Website', v.official_website_url) +
                field('City', v.city) +
                field('State', v.state) +
                field('Country', v.country) +
                field('Address', v.address);
            document.getElementById('vndProfilePanelFinancials').innerHTML =
                field('Open POs', v.open_po_count) +
                field('Payment Terms', v.payment_terms) +
                fieldBlock('Terms & Conditions', v.terms_conditions) +
                field('Bank Name', v.bank_name) +
                field('Account Holder', v.account_holder_name) +
                field('Account Number', v.account_number) +
                field('Account Type', v.account_type) +
                field('IFSC', v.ifsc_code) +
                field('UPI ID', v.upi_id) +
                field('SWIFT', v.swift_code) +
                field('Bank Branch', v.bank_branch) +
                field('Bank Verification', label(v.bank_verification_status)) +
                field('Contract Status', label(v.contract_status)) +
                field('Contract Renewal', v.contract_renewal_date);
            document.getElementById('vndProfilePanelOperations').innerHTML =
                field('Overall Rating', v.overall_rating ? Number(v.overall_rating).toFixed(1) + ' / 5' : '-') +
                field('Quality Rating', v.quality_rating ? Number(v.quality_rating).toFixed(1) + ' / 5' : '-') +
                field('Delivery Rating', v.delivery_rating ? Number(v.delivery_rating).toFixed(1) + ' / 5' : '-') +
                field('Price Rating', v.price_rating ? Number(v.price_rating).toFixed(1) + ' / 5' : '-') +
                field('Delivery Reliability', pct(v.delivery_reliability)) +
                field('Quality Score', pct(v.quality_score)) +
                field('SLA Uptime', pct(v.sla_uptime)) +
                field('Incident Count', v.incident_count) +
                field('Risk Label', label(v.risk_label)) +
                field('Security Risk Score', (v.security_risk_score || 0) + ' / 100') +
                field('Integration Key', label(v.integration_key_status)) +
                field('Supply Keywords', v.supply_keywords) +
                field('Communication Log', v.communication_log);
            Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-profile-tab]'), function(b) {
                b.classList.toggle('active', b.getAttribute('data-vnd-profile-tab') === 'profile');
            });
            Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-profile-panel]'), function(p) {
                p.classList.toggle('active', p.getAttribute('data-vnd-profile-panel') === 'profile');
            });
            openModal(modal('vndProfileModal'));
        }

        function sortTable(key) {
            if (sortState.key === key) sortState.direction = sortState.direction === 'asc' ? 'desc' : 'asc';
            else {
                sortState.key = key;
                sortState.direction = 'asc';
            }
            var tbody = document.getElementById('vndVendorTbody');
            if (!tbody) return;
            var sorted = rows().sort(function(a, b) {
                var av = getVendor(a),
                    bv = getVendor(b);
                var va = av[key],
                    vb = bv[key];
                var na = Number(va),
                    nb = Number(vb);
                var cmp;
                if (!isNaN(na) && !isNaN(nb) && String(va) !== '' && String(vb) !== '') cmp = na - nb;
                else cmp = normalize(va).localeCompare(normalize(vb));
                return sortState.direction === 'asc' ? cmp : -cmp;
            });
            sorted.forEach(function(r) {
                tbody.appendChild(r);
            });
            applyFilters();
        }

        function csvValue(v) {
            var s = String(v == null ? '' : v);
            return '"' + s.replace(/"/g, '""') + '"';
        }

        function showVendorToast(message, type) {
            var host = document.getElementById('procSoftToastHost');
            if (!host) {
                host = document.createElement('div');
                host.id = 'procSoftToastHost';
                host.style.cssText = 'position:fixed;top:18px;right:18px;z-index:99999;display:grid;gap:8px;width:min(360px,calc(100vw - 28px));pointer-events:none;';
                document.body.appendChild(host);
            }
            var el = document.createElement('div');
            var bg = '#0f172a';
            if (type === 'error' || type === 'danger') bg = '#b91c1c';
            else if (type === 'success') bg = '#047857';
            el.style.cssText = 'background:' + bg + ';color:#fff;border-radius:10px;padding:10px 12px;font:600 12.5px/1.4 Outfit,system-ui,sans-serif;box-shadow:0 10px 30px rgba(15,23,42,.18);';
            el.textContent = String(message || '');
            host.appendChild(el);
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 3200);
        }

        function exportCsv(mode) {
            var selected = mode === 'all' ? rows() : visibleRows();
            if (!selected.length) {
                showVendorToast('No vendor rows available to export.', 'error');
                return;
            }
            var cols = ['vendor_code', 'vendor_name', 'vendor_tag_uid', 'legal_entity_name', 'vendor_type', 'vendor_tier', 'status', 'email', 'phone', 'city', 'state', 'gstin', 'gst_registration_type', 'pan_no', 'tax_id', 'msme_udyam_no', 'cin_no', 'trade_license_no', 'trade_license_valid_until', 'license_authority', 'certifications', 'compliance_status', 'contract_status', 'contract_renewal_date', 'payment_terms', 'terms_conditions', 'bank_name', 'account_holder_name', 'account_number', 'account_type', 'ifsc_code', 'upi_id', 'swift_code', 'bank_branch', 'total_spend_to_date', 'open_po_count', 'bank_verification_status', 'primary_contact_name', 'primary_contact_email', 'primary_contact_phone'];
            var csv = [cols.join(',')];
            selected.forEach(function(row) {
                var v = getVendor(row);
                csv.push(cols.map(function(c) {
                    return csvValue(v[c]);
                }).join(','));
            });
            var blob = new Blob([csv.join('\n')], {
                type: 'text/csv;charset=utf-8;'
            });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = 'procurement_vendors_' + mode + '_' + new Date().toISOString().slice(0, 10) + '.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        if (!window.__VND_VENDOR_WORKING_BOUND) {
            window.__VND_VENDOR_WORKING_BOUND = true;
            document.addEventListener('click', function(event) {
                var add = closest(event.target, '#vndAddVendorBtn'),
                    view = closest(event.target, '[data-vnd-view]'),
                    edit = closest(event.target, '[data-vnd-edit]'),
                    del = closest(event.target, '[data-vnd-delete]'),
                    toggle = closest(event.target, '[data-vnd-actions-toggle]'),
                    tab = closest(event.target, '[data-vnd-tab]'),
                    sort = closest(event.target, '[data-vnd-sort]'),
                    closeForm = closest(event.target, '[data-vnd-close-form]'),
                    closeProfile = closest(event.target, '[data-vnd-close-profile]'),
                    profileTab = closest(event.target, '[data-vnd-profile-tab]'),
                    clear = closest(event.target, '#vndClearFiltersBtn'),
                    exAll = closest(event.target, '#vndExportAllBtn'),
                    profEdit = closest(event.target, '#vndProfileEditBtn'),
                    profFinance = closest(event.target, '#vndSubmitFinanceBtn'),
                    menu = closest(event.target, '.vnd-action-menu'),
                    rowOpen = closest(event.target, '[data-vnd-row]');
                if (!menu && !toggle) {
                    Array.prototype.forEach.call(document.querySelectorAll('.vnd-action-menu.open'), function(m) {
                        m.classList.remove('open');
                    });
                }
                if (add) {
                    event.preventDefault();
                    resetForm();
                    return;
                }
                if (closeForm) {
                    event.preventDefault();
                    closeModal(modal('vndVendorModal'));
                    return;
                }
                if (closeProfile) {
                    event.preventDefault();
                    closeModal(modal('vndProfileModal'));
                    return;
                }
                if (profFinance) {
                    event.preventDefault();
                    var vid = activeProfileVendor && activeProfileVendor.id ? activeProfileVendor.id : 0;
                    if (!vid) { toast('Open a vendor profile first.', true); return; }
                    var base = (window.PROCUREMENT_BASE || (window.location.origin + '/index.php/procurement')).replace(/\/$/, '');
                    var q = (typeof window.procCurrentQueryString === 'function') ? window.procCurrentQueryString() : (window.location.search || '');
                    fetch(base + '/vendors/submit-to-finance/' + vid + q, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    }).then(function (r) { return r.json(); }).then(function (j) {
                        var msg = (j && j.message) || (j && j.success ? 'Submitted to Finance' : 'Submit failed');
                        if (window.ErpDialog && ErpDialog.alert) { ErpDialog.alert(msg); }
                        else { window.alert(msg); }
                    }).catch(function (e) {
                        if (window.ErpDialog && ErpDialog.alert) { ErpDialog.alert(String(e)); }
                        else { window.alert(String(e)); }
                    });
                    return;
                }
                if (profEdit) {
                    event.preventDefault();
                    closeModal(modal('vndProfileModal'));
                    fillForm(activeProfileVendor || {});
                    return;
                }
                if (toggle) {
                    event.preventDefault();
                    var wrap = closest(toggle, '.vnd-actions');
                    var m = wrap ? wrap.querySelector('.vnd-action-menu') : null;
                    if (m) m.classList.toggle('open');
                    return;
                }
                if (view) {
                    event.preventDefault();
                    openProfile(getVendor(closest(view, '[data-vnd-row]')));
                    return;
                }
                if (edit) {
                    event.preventDefault();
                    fillForm(getVendor(closest(edit, '[data-vnd-row]')));
                    return;
                }
                if (del) {
                    event.preventDefault();
                    var row = closest(del, '[data-vnd-row]'),
                        v = getVendor(row);
                    if (!v.id) {
                        showVendorToast('Vendor ID is missing for this row.', 'error');
                        return;
                    }
                    if (!confirm('Delete this vendor?')) return;
                    var fd = new FormData();
                    fd.append('vendor_id', v.id);
                    fd.append('id', v.id);
                    postJson(window.VND_VENDOR_DELETE_URL, fd).then(function(j) {
                        if (j.success) {
                            showVendorToast(j.message || 'Vendor deleted successfully.', 'success');
                            if (window.procurementLoadPage) {
                                window.procurementLoadPage('vendors');
                            } else {
                                window.location.reload();
                            }
                        } else showVendorToast(j.message || 'Unable to delete vendor.', 'error');
                    }).catch(function(e) {
                        showVendorToast(e.message || 'Unable to delete vendor.', 'error');
                    });
                    return;
                }
                if (rowOpen && !closest(event.target, 'button, a, input, select, textarea, label, .vnd-actions')) {
                    event.preventDefault();
                    openProfile(getVendor(rowOpen));
                    return;
                }
                if (tab) {
                    event.preventDefault();
                    Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-tab]'), function(b) {
                        b.classList.toggle('active', b === tab);
                    });
                    applyFilters();
                    return;
                }
                if (profileTab) {
                    event.preventDefault();
                    var t = profileTab.getAttribute('data-vnd-profile-tab');
                    Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-profile-tab]'), function(b) {
                        b.classList.toggle('active', b === profileTab);
                    });
                    Array.prototype.forEach.call(document.querySelectorAll('[data-vnd-profile-panel]'), function(p) {
                        p.classList.toggle('active', p.getAttribute('data-vnd-profile-panel') === t);
                    });
                    return;
                }
                if (sort) {
                    event.preventDefault();
                    sortTable(sort.getAttribute('data-vnd-sort'));
                    return;
                }
                if (clear) {
                    event.preventDefault();
                    ['vndSearchInput', 'vndStatusFilter', 'vndTierFilter', 'vndComplianceFilter', 'vndBankFilter'].forEach(function(id) {
                        var el = document.getElementById(id);
                        if (el) el.value = '';
                    });
                    applyFilters();
                    return;
                }
                if (exAll) {
                    event.preventDefault();
                    exportCsv('all');
                    return;
                }
            }, true);
            document.addEventListener('input', function(event) {
                if (event.target && event.target.id === 'vndSearchInput') applyFilters();
            }, true);
            document.addEventListener('change', function(event) {
                if (event.target && ['vndStatusFilter', 'vndTierFilter', 'vndComplianceFilter', 'vndBankFilter'].indexOf(event.target.id) !== -1) applyFilters();
            }, true);
            document.addEventListener('keydown', function(event) {
                if ((event.ctrlKey || event.metaKey) && String(event.key || '').toLowerCase() === 'k') {
                    var s = document.getElementById('vndSearchInput');
                    if (s) {
                        event.preventDefault();
                        s.focus();
                    }
                }
                var activeRow = closest(event.target, '[data-vnd-row]');
                if (activeRow && (event.key === 'Enter' || event.key === ' ')) {
                    event.preventDefault();
                    openProfile(getVendor(activeRow));
                    return;
                }
                if (event.key === 'Escape') {
                    closeModal(modal('vndVendorModal'));
                    closeModal(modal('vndProfileModal'));
                }
            });
            document.addEventListener('submit', function(event) {
                var form = closest(event.target, '[data-vnd-vendor-form]');
                if (!form) return;
                event.preventDefault();
                event.stopPropagation();
                var vendorId = form.elements.vendor_id ? form.elements.vendor_id.value : '';
                var btn = document.getElementById('vndSubmitBtn');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = vendorId ? 'Updating...' : 'Saving...';
                }
                setMsg(form, 'info', vendorId ? 'Updating vendor...' : 'Saving vendor...');
                postJson(vendorId ? window.VND_VENDOR_UPDATE_URL : window.VND_VENDOR_SAVE_URL, new FormData(form)).then(function(j) {
                    if (!j.success) {
                        setMsg(form, 'error', j.message || 'Save failed.');
                        if (btn) {
                            btn.disabled = false;
                            btn.textContent = vendorId ? 'Update Vendor' : 'Save Vendor';
                        }
                        return;
                    }
                    setMsg(form, 'success', j.message || 'Saved.');
                    setTimeout(function() {
                        closeModal(modal('vndVendorModal'));
                        if (window.procurementLoadPage) {
                            window.procurementLoadPage('vendors');
                        } else {
                            window.location.reload();
                        }
                    }, 450);
                }).catch(function(e) {
                    setMsg(form, 'error', e.message || 'Save failed.');
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = vendorId ? 'Update Vendor' : 'Save Vendor';
                    }
                });
            }, true);
        }
        applyFilters();
    }());

</script>