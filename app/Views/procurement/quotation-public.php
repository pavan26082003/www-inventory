<?php
$data = isset($quote_data) && is_array($quote_data) ? $quote_data : array();
$items = isset($data['items']) && is_array($data['items']) ? $data['items'] : array();
$token = isset($token) ? (string)$token : '';
$brandId = isset($data['brand_id']) ? (int)$data['brand_id'] : 1;
$settings = array();

try {
    $settingsModel = new \App\Models\ProcurementSettingsModel();
    $settings = $settingsModel->settings($brandId);
} catch (\Throwable $e) {
    $settings = array();
}

if (!function_exists('pq_safe')) {
    function pq_safe($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('pq_money')) {
    function pq_money($value, $symbol = '₹')
    {
        return $symbol . number_format((float)$value, 2);
    }
}

$rfqNo = isset($data['rfq_no']) ? $data['rfq_no'] : 'RFQ';
$rfqTitle = isset($data['rfq_title']) ? $data['rfq_title'] : '';
$requestNo = isset($data['request_no']) ? $data['request_no'] : '-';
$dueDate = !empty($data['due_date']) ? $data['due_date'] : '-';
$vendorName = isset($data['vendor_name']) ? $data['vendor_name'] : '';
$vendorEmail = isset($data['email']) ? $data['email'] : '';
$vendorPhone = isset($data['phone']) ? $data['phone'] : '';
$legalEntityName = isset($data['legal_entity_name']) ? $data['legal_entity_name'] : '';
$vendorCode = isset($data['vendor_code']) ? $data['vendor_code'] : '';
$vendorGstin = isset($data['gstin']) ? $data['gstin'] : '';
$vendorPan = isset($data['pan_no']) ? $data['pan_no'] : '';
$vendorTaxId = isset($data['tax_id']) ? $data['tax_id'] : '';
$vendorTagUid = isset($data['vendor_tag_uid']) ? $data['vendor_tag_uid'] : '';
$vendorMsme = isset($data['msme_udyam_no']) ? $data['msme_udyam_no'] : '';
$vendorCity = isset($data['city']) ? $data['city'] : '';
$vendorState = isset($data['state']) ? $data['state'] : '';
$vendorAddress = isset($data['address']) ? $data['address'] : '';
$deliveryWarehouseName = isset($data['delivery_warehouse_name']) ? trim((string) $data['delivery_warehouse_name']) : '';
$deliveryAddress = isset($data['delivery_address']) ? trim((string) $data['delivery_address']) : '';
if ($deliveryAddress === '' && isset($data['warehouse_address'])) {
    $deliveryAddress = trim((string) $data['warehouse_address']);
}
$vendorPaymentTerms = isset($data['vendor_payment_terms']) ? trim((string) $data['vendor_payment_terms']) : '';
$vendorBankName = isset($data['bank_name']) ? $data['bank_name'] : '';
$vendorIfsc = isset($data['ifsc_code']) ? $data['ifsc_code'] : '';
$vendorUpi = isset($data['upi_id']) ? $data['upi_id'] : '';
$vendorAccountHolder = isset($data['account_holder_name']) ? $data['account_holder_name'] : '';
$vendorAccountNumber = isset($data['account_number']) ? $data['account_number'] : '';
$oldPaymentTerms = isset($_POST['payment_terms']) ? (string) $_POST['payment_terms'] : $vendorPaymentTerms;
$terms = isset($data['terms']) ? $data['terms'] : '';
$companyName = isset($settings['company_name']) && trim((string)$settings['company_name']) !== '' ? $settings['company_name'] : 'Procurement';
$legalName = isset($settings['legal_name']) ? $settings['legal_name'] : '';
$companyEmail = isset($settings['company_email']) ? $settings['company_email'] : '';
$currency = isset($settings['default_currency_code']) && trim((string)$settings['default_currency_code']) !== '' ? strtoupper((string)$settings['default_currency_code']) : 'INR';
$currencySymbol = $currency === 'INR' ? '₹' : $currency . ' ';
$displayCompanyName = trim((string)$legalName) !== '' ? $legalName : $companyName;
$companyInitial = strtoupper(substr(trim((string)$companyName) !== '' ? trim((string)$companyName) : 'P', 0, 1));
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Quotation Submission · <?= pq_safe($rfqNo); ?></title>
    <style>
        :root {
            --pq-bg: #f5f7fb;
            --pq-surface: #ffffff;
            --pq-surface-soft: #f8fafc;
            --pq-border: #dce3ec;
            --pq-border-soft: #e8edf3;
            --pq-text: #172033;
            --pq-muted: #687386;
            --pq-faint: #8a94a6;
            --pq-primary: #1f5eff;
            --pq-primary-dark: #1748c7;
            --pq-primary-soft: #eef4ff;
            --pq-danger: #b42318;
            --pq-danger-bg: #fff4f2;
            --pq-radius: 6px;
            --pq-radius-lg: 8px;
            --pq-shadow: 0 12px 28px rgba(20, 32, 50, .07);
        }

        * {
            box-sizing: border-box;
        }

        html {
            width: 100%;
            min-width: 0;
            -webkit-text-size-adjust: 100%;
        }

        body {
            width: 100%;
            min-width: 0;
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
            background: var(--pq-bg);
            color: var(--pq-text);
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.4;
        }

        button,
        input,
        select,
        textarea {
            font: inherit;
        }

        .pq-shell {
            width: min(1160px, calc(100% - 24px));
            min-width: 0;
            margin: 0 auto;
            padding: 14px 0 24px;
        }

        .pq-document {
            min-width: 0;
            overflow: hidden;
            border: 1px solid var(--pq-border);
            border-radius: var(--pq-radius-lg);
            background: var(--pq-surface);
            box-shadow: var(--pq-shadow);
        }

        .pq-document-header {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(230px, 280px);
            gap: 14px;
            align-items: start;
            min-width: 0;
            padding: 16px 18px;
            border-bottom: 1px solid var(--pq-border-soft);
            background: var(--pq-surface);
        }

        .pq-brand-line {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .pq-logo {
            flex: 0 0 auto;
            width: 36px;
            height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--pq-radius);
            background: #0f172a;
            color: #ffffff;
            font-size: 13px;
            font-weight: 650;
            letter-spacing: -.02em;
        }

        .pq-company {
            min-width: 0;
        }

        .pq-company strong,
        .pq-info-row strong,
        .pq-meta-row strong,
        .pq-item-title {
            overflow-wrap: anywhere;
            word-break: normal;
        }

        .pq-company strong {
            display: block;
            color: var(--pq-text);
            font-size: 14.5px;
            font-weight: 650;
            line-height: 1.25;
        }

        .pq-company span {
            display: block;
            margin-top: 2px;
            color: var(--pq-muted);
            font-size: 11.5px;
            font-weight: 400;
        }

        .pq-title-block {
            margin-top: 14px;
        }

        .pq-title-block .pq-kicker {
            color: var(--pq-muted);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .pq-title-block h1 {
            margin: 4px 0 0;
            color: var(--pq-text);
            font-size: clamp(20px, 2.2vw, 26px);
            line-height: 1.14;
            font-weight: 650;
            letter-spacing: -.025em;
        }

        .pq-title-block p {
            max-width: 680px;
            margin: 6px 0 0;
            color: var(--pq-muted);
            font-size: 12.5px;
            line-height: 1.45;
            font-weight: 400;
        }

        .pq-meta-card {
            min-width: 0;
            display: grid;
            gap: 8px;
            padding: 11px;
            border: 1px solid var(--pq-border);
            border-radius: var(--pq-radius-lg);
            background: var(--pq-surface-soft);
        }

        .pq-meta-row {
            display: grid;
            grid-template-columns: 82px minmax(0, 1fr);
            gap: 8px;
            align-items: start;
            min-width: 0;
        }

        .pq-meta-row span,
        .pq-info-row span {
            color: var(--pq-muted);
            font-size: 10px;
            font-weight: 600;
            line-height: 1.2;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .pq-meta-row strong {
            color: var(--pq-text);
            font-size: 12px;
            font-weight: 600;
            line-height: 1.25;
            text-align: right;
        }

        .pq-content {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 286px;
            align-items: stretch;
            min-width: 0;
        }

        .pq-main {
            min-width: 0;
            padding: 16px 18px 18px;
        }

        .pq-side {
            min-width: 0;
            padding: 16px;
            border-left: 1px solid var(--pq-border-soft);
            background: #fbfcfe;
        }

        .pq-form {
            display: grid;
            gap: 15px;
            min-width: 0;
        }

        .pq-section {
            display: grid;
            gap: 9px;
            min-width: 0;
        }

        .pq-section-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 10px;
            min-width: 0;
            padding-bottom: 7px;
            border-bottom: 1px solid var(--pq-border-soft);
        }

        .pq-section-head strong {
            color: var(--pq-text);
            font-size: 13.5px;
            font-weight: 650;
            line-height: 1.25;
        }

        .pq-section-head span {
            max-width: 420px;
            color: var(--pq-muted);
            font-size: 11.5px;
            line-height: 1.35;
            font-weight: 400;
            text-align: right;
        }

        .pq-form-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 9px;
            min-width: 0;
        }

        .pq-field {
            display: grid;
            gap: 5px;
            min-width: 0;
        }

        .pq-field.full {
            grid-column: 1 / -1;
        }

        .pq-field label {
            color: var(--pq-muted);
            font-size: 10.8px;
            line-height: 1.2;
            font-weight: 600;
        }

        .pq-input,
        .pq-select,
        .pq-textarea {
            width: 100%;
            min-width: 0;
            max-width: 100%;
            border: 1px solid var(--pq-border);
            border-radius: var(--pq-radius);
            background: #ffffff;
            color: var(--pq-text);
            outline: none;
            transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
        }

        .pq-input,
        .pq-select {
            height: 36px;
            padding: 0 9px;
            font-size: 12.5px;
            line-height: 1.2;
            font-weight: 400;
        }

        .pq-textarea {
            min-height: 78px;
            padding: 9px;
            resize: vertical;
            font-size: 12.5px;
            line-height: 1.45;
            font-weight: 400;
        }

        .pq-input::placeholder,
        .pq-textarea::placeholder {
            color: #a0a8b5;
        }

        .pq-input:focus,
        .pq-select:focus,
        .pq-textarea:focus {
            border-color: var(--pq-primary);
            box-shadow: 0 0 0 3px rgba(31, 94, 255, .1);
        }

        .pq-alert {
            min-width: 0;
            padding: 9px 10px;
            border: 1px solid #ffd3ca;
            border-radius: var(--pq-radius);
            background: var(--pq-danger-bg);
            color: var(--pq-danger);
            font-size: 12px;
            line-height: 1.35;
            font-weight: 500;
            overflow-wrap: anywhere;
        }

        .pq-alert[hidden] {
            display: none;
        }

        .pq-table-wrap {
            width: 100%;
            min-width: 0;
            max-width: 100%;
            overflow-x: hidden;
            border: 1px solid var(--pq-border);
            border-radius: var(--pq-radius-lg);
            background: #ffffff;
        }

        .pq-table {
            width: 100%;
            min-width: 0;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .pq-table th,
        .pq-table td {
            min-width: 0;
            padding: 9px 8px;
            border-bottom: 1px solid var(--pq-border-soft);
            color: var(--pq-text);
            text-align: left;
            vertical-align: top;
            font-size: 12px;
            line-height: 1.35;
            overflow-wrap: anywhere;
            word-break: normal;
        }

        .pq-table th {
            background: var(--pq-surface-soft);
            color: var(--pq-muted);
            font-size: 9.8px;
            line-height: 1.15;
            font-weight: 600;
            letter-spacing: .035em;
            text-transform: uppercase;
        }

        .pq-table tr:last-child td {
            border-bottom: 0;
        }

        .pq-item-title {
            display: block;
            color: var(--pq-text);
            font-size: 12.2px;
            font-weight: 600;
            line-height: 1.3;
        }

        .pq-item-meta {
            display: block;
            margin-top: 3px;
            color: var(--pq-muted);
            font-size: 11px;
            line-height: 1.3;
            font-weight: 400;
        }

        .pq-number-cell {
            width: 112px;
        }

        .pq-amount-cell {
            width: 112px;
            white-space: normal;
        }

        .pq-remark-cell {
            width: 136px;
        }

        .pq-table .pq-input {
            height: 34px;
            padding: 0 8px;
            font-size: 12px;
        }

        .pq-line-total {
            display: inline-flex;
            min-height: 34px;
            align-items: center;
            color: var(--pq-text);
            font-size: 12px;
            font-weight: 650;
        }

        .pq-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 9px;
            min-width: 0;
        }

        .pq-summary-box {
            min-width: 0;
            padding: 10px 11px;
            border: 1px solid var(--pq-border);
            border-radius: var(--pq-radius-lg);
            background: var(--pq-surface-soft);
        }

        .pq-summary-box span {
            display: block;
            color: var(--pq-muted);
            font-size: 10px;
            line-height: 1.2;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .pq-summary-box strong {
            display: block;
            margin-top: 5px;
            color: var(--pq-text);
            font-size: 16px;
            line-height: 1.15;
            font-weight: 650;
            letter-spacing: -.015em;
            overflow-wrap: anywhere;
        }

        .pq-summary-box.total {
            border-color: #111827;
            background: #111827;
        }

        .pq-summary-box.total span,
        .pq-summary-box.total strong {
            color: #ffffff;
        }

        .pq-submit {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            min-width: 0;
            padding-top: 13px;
            border-top: 1px solid var(--pq-border-soft);
        }

        .pq-submit-note {
            min-width: 0;
            color: var(--pq-muted);
            font-size: 11.5px;
            line-height: 1.4;
            font-weight: 400;
        }

        .pq-btn {
            flex: 0 0 auto;
            min-height: 38px;
            max-width: 100%;
            padding: 0 15px;
            border: 1px solid var(--pq-primary);
            border-radius: var(--pq-radius);
            background: var(--pq-primary);
            color: #ffffff;
            cursor: pointer;
            font-size: 12.5px;
            line-height: 1.2;
            font-weight: 650;
            white-space: nowrap;
            box-shadow: 0 8px 16px rgba(31, 94, 255, .16);
            transition: background .15s ease, border-color .15s ease, transform .15s ease, box-shadow .15s ease;
        }

        .pq-btn:hover {
            background: var(--pq-primary-dark);
            border-color: var(--pq-primary-dark);
            box-shadow: 0 10px 18px rgba(31, 94, 255, .2);
            transform: translateY(-1px);
        }

        .pq-side-card {
            min-width: 0;
            margin-bottom: 10px;
            overflow: hidden;
            border: 1px solid var(--pq-border);
            border-radius: var(--pq-radius-lg);
            background: #ffffff;
        }

        .pq-side-head {
            padding: 10px 11px;
            border-bottom: 1px solid var(--pq-border-soft);
            background: var(--pq-surface-soft);
        }

        .pq-side-head strong {
            display: block;
            color: var(--pq-text);
            font-size: 13px;
            font-weight: 650;
            line-height: 1.25;
        }

        .pq-side-head span {
            display: block;
            margin-top: 2px;
            color: var(--pq-muted);
            font-size: 11px;
            line-height: 1.3;
            font-weight: 400;
            overflow-wrap: anywhere;
        }

        .pq-info-list {
            display: grid;
            gap: 8px;
            padding: 10px 11px;
        }

        .pq-info-row {
            display: grid;
            gap: 3px;
            min-width: 0;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--pq-border-soft);
        }

        .pq-info-row:last-child {
            padding-bottom: 0;
            border-bottom: 0;
        }

        .pq-info-row strong {
            color: var(--pq-text);
            font-size: 12px;
            line-height: 1.35;
            font-weight: 500;
        }

        .pq-terms {
            padding: 10px 11px;
            color: #334155;
            font-size: 12px;
            line-height: 1.5;
            font-weight: 400;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .pq-muted-note {
            color: var(--pq-muted);
            font-size: 11.5px;
            line-height: 1.5;
            font-weight: 400;
            overflow-wrap: anywhere;
        }

        @media (max-width: 1080px) {
            .pq-content {
                grid-template-columns: 1fr;
            }

            .pq-side {
                border-top: 1px solid var(--pq-border-soft);
                border-left: 0;
            }
        }

        @media (max-width: 860px) {
            .pq-shell {
                width: min(100% - 18px, 1160px);
                padding: 9px 0 18px;
            }

            .pq-document-header {
                grid-template-columns: 1fr;
                gap: 11px;
                padding: 13px;
            }

            .pq-meta-card {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .pq-meta-row {
                grid-template-columns: 1fr;
                gap: 3px;
            }

            .pq-meta-row strong {
                text-align: left;
            }

            .pq-main,
            .pq-side {
                padding: 13px;
            }

            .pq-form-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .pq-section-head {
                align-items: flex-start;
                flex-direction: column;
                gap: 3px;
            }

            .pq-section-head span {
                max-width: 100%;
                text-align: left;
            }
        }

        @media (max-width: 680px) {
            .pq-title-block {
                margin-top: 12px;
            }

            .pq-title-block h1 {
                font-size: clamp(18px, 5vw, 22px);
            }

            .pq-title-block p {
                font-size: 12px;
            }

            .pq-form {
                gap: 12px;
            }

            .pq-form-grid,
            .pq-summary,
            .pq-meta-card {
                grid-template-columns: 1fr;
            }

            .pq-table-wrap {
                border: 0;
                background: transparent;
                overflow: visible;
            }

            .pq-table,
            .pq-table thead,
            .pq-table tbody,
            .pq-table tr,
            .pq-table th,
            .pq-table td {
                display: block;
                width: 100%;
            }

            .pq-table {
                border-collapse: separate;
                border-spacing: 0;
            }

            .pq-table thead {
                display: none;
            }

            .pq-table tr {
                margin-bottom: 9px;
                overflow: hidden;
                border: 1px solid var(--pq-border);
                border-radius: var(--pq-radius-lg);
                background: #ffffff;
            }

            .pq-table td {
                display: grid;
                grid-template-columns: 112px minmax(0, 1fr);
                gap: 8px;
                align-items: center;
                padding: 8px 10px;
                border-bottom: 1px solid var(--pq-border-soft);
            }

            .pq-table td::before {
                content: attr(data-label);
                color: var(--pq-muted);
                font-size: 9.8px;
                line-height: 1.2;
                font-weight: 600;
                letter-spacing: .035em;
                text-transform: uppercase;
            }

            .pq-table td:last-child {
                border-bottom: 0;
            }

            .pq-number-cell,
            .pq-amount-cell,
            .pq-remark-cell {
                width: auto;
            }

            .pq-line-total {
                min-height: 32px;
            }

            .pq-submit {
                align-items: stretch;
                flex-direction: column;
            }

            .pq-btn {
                width: 100%;
            }
        }

        @media (max-width: 430px) {
            .pq-shell {
                width: min(100% - 12px, 1160px);
            }

            .pq-document-header,
            .pq-main,
            .pq-side {
                padding: 10px;
            }

            .pq-brand-line {
                align-items: flex-start;
                gap: 8px;
            }

            .pq-logo {
                width: 32px;
                height: 32px;
                font-size: 12px;
            }

            .pq-company strong {
                font-size: 13px;
            }

            .pq-company span {
                font-size: 10.8px;
            }

            .pq-table td {
                grid-template-columns: 1fr;
                gap: 5px;
            }

            .pq-input,
            .pq-select {
                height: 34px;
                font-size: 12px;
            }

            .pq-textarea {
                min-height: 72px;
            }
        }
    </style>
</head>

<body>
    <div class="pq-shell">
        <div class="pq-document">
            <header class="pq-document-header">
                <div>
                    <div class="pq-brand-line">
                        <div class="pq-logo"><?= pq_safe($companyInitial); ?></div>
                        <div class="pq-company">
                            <strong><?= pq_safe($displayCompanyName); ?></strong>
                            <span><?= pq_safe($companyEmail !== '' ? $companyEmail : 'Procurement Department'); ?></span>
                        </div>
                    </div>

                    <div class="pq-title-block">
                        <div class="pq-kicker">Request for Quotation</div>
                        <h1>Quotation Submission</h1>
                        <p><?= pq_safe($rfqTitle !== '' ? $rfqTitle : 'Please submit your commercial quotation for the requested items.'); ?></p>
                    </div>
                </div>

                <div class="pq-meta-card" aria-label="RFQ details">
                    <div class="pq-meta-row"><span>RFQ No</span><strong><?= pq_safe($rfqNo); ?></strong></div>
                    <div class="pq-meta-row"><span>Request</span><strong><?= pq_safe($requestNo); ?></strong></div>
                    <div class="pq-meta-row"><span>Due Date</span><strong><?= pq_safe($dueDate); ?></strong></div>
                    <div class="pq-meta-row"><span>Currency</span><strong><?= pq_safe($currency); ?></strong></div>
                </div>
            </header>

            <div class="pq-content">
                <main class="pq-main">
                    <form class="pq-form" method="post" action="<?= pq_safe(site_url('procurement/quotation/public/' . $token)); ?>" autocomplete="off">
                        <?php if (function_exists('csrf_field')): ?>
                            <?= csrf_field(); ?>
                        <?php endif; ?>

                        <?php if (function_exists('session') && session()->getFlashdata('error')): ?>
                            <div class="pq-alert"><?= pq_safe(session()->getFlashdata('error')); ?></div>
                        <?php endif; ?>

                        <div class="pq-alert" id="quoteClientError" hidden></div>

                        <input type="hidden" name="token" value="<?= pq_safe($token); ?>">
                        <input type="hidden" name="submit_method" id="submitMethod" value="form">

                        <section class="pq-section">
                            <div class="pq-section-head">
                                <strong>Supplier Information</strong>
                                <span>Auto-filled from vendor master linked to this RFQ<?= $vendorTagUid !== '' ? ' · Ecosystem Tag: ' . pq_safe($vendorTagUid) : ''; ?>.</span>
                            </div>
                            <div class="pq-form-grid">
                                <div class="pq-field">
                                    <label>Vendor Name</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorName !== '' ? $vendorName : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Legal Entity</label>
                                    <input class="pq-input" value="<?= pq_safe($legalEntityName !== '' ? $legalEntityName : ($vendorName !== '' ? $vendorName : '-')); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Vendor Code</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorCode !== '' ? $vendorCode : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Ecosystem Tag ID</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorTagUid !== '' ? $vendorTagUid : 'Standalone (not tagged)'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Email</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorEmail !== '' ? $vendorEmail : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Phone</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorPhone !== '' ? $vendorPhone : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>GSTIN</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorGstin !== '' ? $vendorGstin : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>PAN</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorPan !== '' ? $vendorPan : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Tax ID</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorTaxId !== '' ? $vendorTaxId : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>MSME / Udyam</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorMsme !== '' ? $vendorMsme : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>City / State</label>
                                    <input class="pq-input" value="<?= pq_safe(trim(($vendorCity !== '' ? $vendorCity : '-') . ($vendorState !== '' ? ', ' . $vendorState : ''))); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Address</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorAddress !== '' ? $vendorAddress : '-'); ?>" readonly>
                                </div>
                            </div>
                        </section>

                        <section class="pq-section">
                            <div class="pq-section-head">
                                <strong>Delivery Location</strong>
                                <span>Warehouse address from Inventory for goods delivery (read-only).</span>
                            </div>
                            <div class="pq-form-grid">
                                <div class="pq-field">
                                    <label>Warehouse</label>
                                    <input class="pq-input" value="<?= pq_safe($deliveryWarehouseName !== '' ? $deliveryWarehouseName : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field" style="grid-column:1 / -1;">
                                    <label>Delivery Address</label>
                                    <textarea class="pq-input" rows="2" readonly style="resize:vertical;min-height:64px;"><?= pq_safe($deliveryAddress !== '' ? $deliveryAddress : 'Delivery address not provided by Inventory'); ?></textarea>
                                </div>
                            </div>
                        </section>

                        <?php if ($vendorBankName !== '' || $vendorIfsc !== '' || $vendorUpi !== '' || $vendorAccountNumber !== ''): ?>
                        <section class="pq-section">
                            <div class="pq-section-head">
                                <strong>Registered Bank Details</strong>
                                <span>Read-only details from vendor master (for your reference while quoting).</span>
                            </div>
                            <div class="pq-form-grid">
                                <div class="pq-field">
                                    <label>Bank Name</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorBankName !== '' ? $vendorBankName : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Account Holder</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorAccountHolder !== '' ? $vendorAccountHolder : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>Account Number</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorAccountNumber !== '' ? $vendorAccountNumber : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>IFSC</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorIfsc !== '' ? $vendorIfsc : '-'); ?>" readonly>
                                </div>
                                <div class="pq-field">
                                    <label>UPI ID</label>
                                    <input class="pq-input" value="<?= pq_safe($vendorUpi !== '' ? $vendorUpi : '-'); ?>" readonly>
                                </div>
                            </div>
                        </section>
                        <?php endif; ?>

                        <section class="pq-section">
                            <div class="pq-section-head">
                                <strong>Commercial Details</strong>
                                <span>Enter quotation validity, delivery commitment and payment terms.</span>
                            </div>
                            <div class="pq-form-grid">
                                <div class="pq-field">
                                    <label for="quotationNo">Quotation No</label>
                                    <input class="pq-input" id="quotationNo" name="quotation_no" placeholder="Your reference number">
                                </div>
                                <div class="pq-field">
                                    <label for="validUntil">Valid Until</label>
                                    <input class="pq-input" id="validUntil" type="date" name="valid_until">
                                </div>
                                <div class="pq-field">
                                    <label for="deliveryDays">Delivery Days *</label>
                                    <input class="pq-input" id="deliveryDays" type="number" min="1" name="delivery_days" required placeholder="Example: 7">
                                </div>
                                <div class="pq-field">
                                    <label for="qualityGrade">Quality Grade</label>
                                    <select class="pq-select" id="qualityGrade" name="quality_grade">
                                        <option value="A">A</option>
                                        <option value="B" selected>B</option>
                                        <option value="C">C</option>
                                    </select>
                                </div>
                                <div class="pq-field">
                                    <label for="warrantyMonths">Warranty Months</label>
                                    <input class="pq-input" id="warrantyMonths" type="number" min="0" name="warranty_months" value="0">
                                </div>
                                <div class="pq-field">
                                    <label for="taxAmount">Tax Amount</label>
                                    <input class="pq-input" id="taxAmount" type="number" min="0" step="0.01" name="tax_amount" value="0">
                                </div>
                                <div class="pq-field full">
                                    <label for="paymentTerms">Payment Terms</label>
                                    <input class="pq-input" id="paymentTerms" name="payment_terms" value="<?= pq_safe($oldPaymentTerms); ?>" placeholder="Example: 30 days from invoice date">
                                </div>
                                <div class="pq-field full">
                                    <label for="returnPolicy">Return / Replacement Policy</label>
                                    <input class="pq-input" id="returnPolicy" name="return_policy" placeholder="Mention replacement, warranty or return conditions">
                                </div>
                            </div>
                        </section>

                        <section class="pq-section">
                            <div class="pq-section-head">
                                <strong>Item Pricing</strong>
                                <span>Enter unit prices and quoted quantities for each line item.</span>
                            </div>
                            <div class="pq-table-wrap">
                                <table class="pq-table">
                                    <thead>
                                        <tr>
                                            <th>Item Description</th>
                                            <th>Required Qty</th>
                                            <th>Quoted Qty</th>
                                            <th>Unit Price</th>
                                            <th>Subtotal</th>
                                            <th>Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($items)): ?>
                                            <?php foreach ($items as $i => $it): ?>
                                                <?php
                                                $requiredQty = isset($it['required_qty']) ? $it['required_qty'] : '0';
                                                $uom = isset($it['uom']) ? $it['uom'] : 'Nos';
                                                ?>
                                                <tr data-line-row>
                                                    <td data-label="Item">
                                                        <span class="pq-item-title"><?= pq_safe(isset($it['item_name']) ? $it['item_name'] : ''); ?></span>
                                                        <span class="pq-item-meta"><?= pq_safe(isset($it['item_code']) ? $it['item_code'] : ''); ?> · <?= pq_safe($uom); ?></span>
                                                        <input type="hidden" name="items[<?= (int)$i; ?>][rfq_item_id]" value="<?= (int)(isset($it['id']) ? $it['id'] : 0); ?>">
                                                        <input type="hidden" name="items[<?= (int)$i; ?>][sourcing_item_id]" value="<?= (int)(isset($it['sourcing_item_id']) ? $it['sourcing_item_id'] : 0); ?>">
                                                        <input type="hidden" name="items[<?= (int)$i; ?>][line_no]" value="<?= (int)(isset($it['line_no']) ? $it['line_no'] : 1); ?>">
                                                        <input type="hidden" name="items[<?= (int)$i; ?>][item_code]" value="<?= pq_safe(isset($it['item_code']) ? $it['item_code'] : ''); ?>">
                                                        <input type="hidden" name="items[<?= (int)$i; ?>][item_name]" value="<?= pq_safe(isset($it['item_name']) ? $it['item_name'] : ''); ?>">
                                                        <input type="hidden" name="items[<?= (int)$i; ?>][uom]" value="<?= pq_safe($uom); ?>">
                                                    </td>
                                                    <td data-label="Required Qty" class="pq-number-cell"><?= pq_safe($requiredQty); ?> <?= pq_safe($uom); ?></td>
                                                    <td data-label="Quoted Qty" class="pq-number-cell"><input class="pq-input q-qty" type="number" min="0" step="0.001" name="items[<?= (int)$i; ?>][quoted_qty]" value="<?= pq_safe($requiredQty); ?>"></td>
                                                    <td data-label="Unit Price" class="pq-number-cell"><input class="pq-input q-rate" type="number" min="0" step="0.01" name="items[<?= (int)$i; ?>][unit_price]"></td>
                                                    <td data-label="Subtotal" class="pq-amount-cell"><strong class="pq-line-total" data-line-total><?= pq_money(0, $currencySymbol); ?></strong></td>
                                                    <td data-label="Remarks" class="pq-remark-cell"><input class="pq-input" name="items[<?= (int)$i; ?>][remarks]" placeholder="Optional"></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td data-label="Items" colspan="6">No RFQ line items are available for this invitation.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        <section class="pq-section">
                            <div class="pq-section-head">
                                <strong>Additional Notes</strong>
                                <span>Optional comments for delivery, packaging, or commercial conditions.</span>
                            </div>
                            <textarea class="pq-textarea" name="notes" placeholder="Add any important notes for this quotation"></textarea>
                        </section>

                        <section class="pq-summary" aria-label="Quotation totals">
                            <div class="pq-summary-box"><span>Subtotal</span><strong id="quoteSubtotal"><?= pq_money(0, $currencySymbol); ?></strong></div>
                            <div class="pq-summary-box"><span>Taxes</span><strong id="quoteTax"><?= pq_money(0, $currencySymbol); ?></strong></div>
                            <div class="pq-summary-box total"><span>Grand Total</span><strong id="quoteGrand"><?= pq_money(0, $currencySymbol); ?></strong></div>
                        </section>

                        <div class="pq-submit">
                            <div class="pq-submit-note">Review the entered values before submission. This form has one final submit action only.</div>
                            <button class="pq-btn" type="submit">Submit Quotation</button>
                        </div>
                    </form>
                </main>

                <aside class="pq-side" aria-label="Request information">
                    <div class="pq-side-card">
                        <div class="pq-side-head">
                            <strong>Request Details</strong>
                            <span><?= pq_safe($requestNo); ?></span>
                        </div>
                        <div class="pq-info-list">
                            <div class="pq-info-row"><span>Vendor</span><strong><?= pq_safe($vendorName !== '' ? $vendorName : '-'); ?></strong></div>
                            <div class="pq-info-row"><span>Email</span><strong><?= pq_safe($vendorEmail !== '' ? $vendorEmail : '-'); ?></strong></div>
                            <div class="pq-info-row"><span>Phone</span><strong><?= pq_safe($vendorPhone !== '' ? $vendorPhone : '-'); ?></strong></div>
                            <div class="pq-info-row"><span>RFQ No</span><strong><?= pq_safe($rfqNo); ?></strong></div>
                            <div class="pq-info-row"><span>Due Date</span><strong><?= pq_safe($dueDate); ?></strong></div>
                            <div class="pq-info-row"><span>Warehouse</span><strong><?= pq_safe($deliveryWarehouseName !== '' ? $deliveryWarehouseName : '-'); ?></strong></div>
                            <div class="pq-info-row"><span>Deliver To</span><strong><?= pq_safe($deliveryAddress !== '' ? $deliveryAddress : 'Not provided'); ?></strong></div>
                        </div>
                    </div>

                    <?php if (trim((string)$terms) !== ''): ?>
                        <div class="pq-side-card">
                            <div class="pq-side-head">
                                <strong>Terms & Instructions</strong>
                                <span>Applicable for this quotation</span>
                            </div>
                            <div class="pq-terms"><?= nl2br(pq_safe($terms)); ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="pq-muted-note">
                        Submitted quotations will be reviewed by the procurement team based on price, delivery commitment, quality grade, warranty and commercial terms.
                    </div>
                </aside>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var currencySymbol = <?= json_encode($currencySymbol, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;

        function money(value) {
            value = Number(value || 0);
            if (isNaN(value) || value < 0) value = 0;
            return currencySymbol + value.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function calc() {
            var subtotal = 0;
            document.querySelectorAll('[data-line-row]').forEach(function (row) {
                var qtyInput = row.querySelector('.q-qty');
                var rateInput = row.querySelector('.q-rate');
                var qty = Number(qtyInput ? qtyInput.value || 0 : 0);
                var rate = Number(rateInput ? rateInput.value || 0 : 0);
                var lineTotal = qty * rate;

                if (isNaN(lineTotal) || lineTotal < 0) lineTotal = 0;
                subtotal += lineTotal;

                var target = row.querySelector('[data-line-total]');
                if (target) target.textContent = money(lineTotal);
            });

            var taxInput = document.getElementById('taxAmount');
            var tax = Number(taxInput ? taxInput.value || 0 : 0);
            if (isNaN(tax) || tax < 0) tax = 0;

            var subtotalBox = document.getElementById('quoteSubtotal');
            var taxBox = document.getElementById('quoteTax');
            var grandBox = document.getElementById('quoteGrand');

            if (subtotalBox) subtotalBox.textContent = money(subtotal);
            if (taxBox) taxBox.textContent = money(tax);
            if (grandBox) grandBox.textContent = money(subtotal + tax);
        }

        function showError(message) {
            var box = document.getElementById('quoteClientError');
            if (!box) return;
            box.textContent = message;
            box.hidden = false;
            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function clearError() {
            var box = document.getElementById('quoteClientError');
            if (!box) return;
            box.textContent = '';
            box.hidden = true;
        }

        document.addEventListener('input', function () {
            clearError();
            calc();
        });

        var form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function (event) {
                var submitMethod = document.getElementById('submitMethod');
                if (submitMethod) submitMethod.value = 'form';

                var hasRate = false;
                var rateInputs = document.querySelectorAll('.q-rate');
                rateInputs.forEach(function (input) {
                    input.required = true;
                    if (Number(input.value || 0) > 0) hasRate = true;
                });

                if (rateInputs.length && !hasRate) {
                    event.preventDefault();
                    showError('Enter at least one valid unit price before submitting the quotation.');
                    return false;
                }
            });
        }

        calc();
    }());
    </script>
</body>

</html>
