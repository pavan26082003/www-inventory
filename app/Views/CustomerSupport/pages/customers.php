<?php

$customers =
    isset($customers) && is_array($customers)
        ? $customers
        : array();

$companies =
    isset($companies) && is_array($companies)
        ? $companies
        : array();

$brandId =
    isset($brand_id)
        ? (int) $brand_id
        : 0;

$customerSupportError =
    isset($customer_support_error)
        ? trim((string) $customer_support_error)
        : '';


$authorization =
    isset($authorization)
    && is_array($authorization)
        ? $authorization
        : array();

$authorizationPermissions =
    isset($authorization['permissions'])
    && is_array($authorization['permissions'])
        ? $authorization['permissions']
        : array('__all__' => true);

$authorizationAll =
    !empty($authorization['compatibility_mode'])
    || !empty($authorizationPermissions['__all__']);

$canUiPermission =
    function ($permissionKey) use (
        $authorizationAll,
        $authorizationPermissions
    ) {
        return $authorizationAll
            || !empty(
                $authorizationPermissions[
                    $permissionKey
                ]
            );
    };

$canCustomerCreate = $canUiPermission('customer.create');
$canCustomerEdit = $canUiPermission('customer.edit');
$canCustomerDelete = $canUiPermission('customer.delete');
$csCustomerJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';

$companyMap = array();

foreach ($companies as $company) {

    if (!isset($company['id'])) {
        continue;
    }

    $companyMap[
        (string) $company['id']
    ] =
        isset($company['name'])
            ? $company['name']
            : '—';
}

?>

<style>

.cs-customers-page {
    max-width: 1500px;
    margin: 0 auto;
}

.cs-page-alert {
    margin-bottom: 18px;
    padding: 14px 16px;
    border-radius: 12px;
    border: 1px solid #fecaca;
    background: #fef2f2;
    color: #991b1b;
    font-size: 14px;
    line-height: 1.5;
}

.cs-page-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 24px;
}

.cs-page-heading h1 {
    margin: 0;
    font-size: 28px;
    color: var(--cs-text);
    letter-spacing: -0.02em;
}

.cs-page-heading p {
    margin: 7px 0 0;
    color: var(--cs-text-muted);
    font-size: 14px;
}

.cs-primary-button {
    height: 42px;
    padding: 0 17px;
    border: 0;
    border-radius: 12px;
    background: var(--cs-brand);
    color: #ffffff;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
}

.cs-primary-button:hover {
    background: var(--cs-brand-strong);
}

.cs-customer-stats {
    display: grid;
    grid-template-columns:
        repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}

.cs-stat-card {
    background: var(--cs-surface);
    border: 1px solid #e4e9f2;
    border-radius: 14px;
    padding: 18px;
}

.cs-stat-label {
    color: var(--cs-text-muted);
    font-size: 13px;
    font-weight: 600;
}

.cs-stat-value {
    margin-top: 7px;
    color: var(--cs-text);
    font-size: 26px;
    font-weight: 750;
}

.cs-stat-note {
    margin-top: 4px;
    color: #94a3b8;
    font-size: 13px;
}

.cs-customer-card {
    background: var(--cs-surface);
    border: 1px solid #e4e9f2;
    border-radius: 16px;
    overflow: hidden;
}

.cs-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 17px 18px;
    border-bottom: 1px solid #eef1f7;
}

.cs-toolbar-left {
    display: flex;
    align-items: center;
    gap: 9px;
    flex: 1;
}

.cs-customer-search {
    width: 330px;
    height: 39px;
    padding: 0 12px;
    border: 1px solid #dbe3ec;
    border-radius: 10px;
    outline: none;
    background: #f8fafc;
    color: #334155;
    font-size: 14px;
}

.cs-customer-search:focus {
    background: var(--cs-surface);
    border-color: var(--cs-brand-soft-2);
}

.cs-filter-select {
    height: 39px;
    padding: 0 10px;
    border: 1px solid #dbe3ec;
    border-radius: 10px;
    background: var(--cs-surface);
    color: #475569;
    outline: none;
    font-size: 13.5px;
}

.cs-results-count {
    color: var(--cs-text-muted);
    font-size: 13.5px;
    white-space: nowrap;
}

.cs-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.cs-customer-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

.cs-customer-table th {
    height: 44px;
    padding: 0 18px;
    text-align: left;
    background: #f8fafc;
    border-bottom: 1px solid #eef1f7;
    color: var(--cs-text-muted);
    font-size: 12.5px;
    font-weight: 750;
    letter-spacing: .05em;
    text-transform: uppercase;
}

.cs-customer-table td {
    padding: 14px 18px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    font-size: 14px;
    vertical-align: middle;
}

.cs-customer-table tbody tr:hover {
    background: #fbfdff;
}

.cs-customer-name {
    color: var(--cs-text);
    font-weight: 700;
}

.cs-customer-code {
    margin-top: 3px;
    color: #94a3b8;
    font-size: 13px;
}

.cs-company-name {
    color: #475569;
}

.cs-muted {
    color: #94a3b8;
}

.cs-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 9px;
    border-radius: 999px;
    font-size: 12.5px;
    font-weight: 700;
}

.cs-status.active {
    background: #ecfdf5;
    color: #047857;
}

.cs-status.inactive {
    background: #f1f5f9;
    color: var(--cs-text-muted);
}

.cs-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.cs-row-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

.cs-action-button {
    height: 31px;
    padding: 0 9px;
    border: 1px solid #dfe5ee;
    border-radius: 10px;
    background: var(--cs-surface);
    color: #475569;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
}

.cs-action-button:hover {
    background: #f8fafc;
}

.cs-action-button.danger:hover {
    border-color: #fecaca;
    background: #fef2f2;
    color: #b91c1c;
}

.cs-empty {
    padding: 70px 20px;
    text-align: center;
}

.cs-empty-icon {
    width: 46px;
    height: 46px;
    margin: 0 auto 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    background: var(--cs-brand-soft);
    color: var(--cs-brand);
    font-size: 23px;
}

.cs-empty h3 {
    margin: 0;
    color: var(--cs-text);
    font-size: 17px;
}

.cs-empty p {
    margin: 6px 0 18px;
    color: var(--cs-text-muted);
    font-size: 13.5px;
}

.cs-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 500;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, .42);
}

.cs-modal-backdrop.open {
    display: flex;
}

.cs-content .cs-modal {
    width: min(620px, 100%);
    max-height: calc(100vh - 40px);
    overflow-y: auto;
    border: 1px solid var(--cs-border);
    border-radius: 18px;
    background: var(--cs-surface);
    box-shadow: var(--cs-shadow-lg);
}

.cs-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 16px 18px;
    border-bottom: 1px solid var(--cs-border);
}

.cs-modal-header h2 {
    margin: 0;
    color: var(--cs-text);
    font-size: 18px;
}

.cs-modal-close {
    width: 32px;
    height: 32px;
    flex: none;
    border: 1px solid transparent;
    border-radius: var(--cs-radius-xs);
    background: var(--cs-surface-2);
    color: var(--cs-text-muted);
    cursor: pointer;
    font-size: 19px;
    line-height: 1;
}

.cs-modal-close:hover {
    background: var(--cs-surface-3);
    color: var(--cs-text);
}

.cs-modal-close:focus-visible {
    outline: 2px solid var(--cs-brand);
    outline-offset: 2px;
}

.cs-modal-body {
    padding: 21px;
}

.cs-form-grid {
    display: grid;
    grid-template-columns:
        repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.cs-form-group.full {
    grid-column: 1 / -1;
}

.cs-content .cs-modal .cs-form-label {
    display: block;
    margin-bottom: 6px;
    color: var(--cs-text-muted);
    font-size: 13px;
    font-weight: 700;
}

.cs-required {
    color: #dc2626;
}

.cs-content .cs-modal .cs-form-input,
.cs-content .cs-modal .cs-form-select {
    width: 100%;
    height: 40px;
    min-height: 40px;
    padding: 0 11px;
    border: 1px solid var(--cs-border-strong);
    border-radius: var(--cs-radius-xs);
    outline: none;
    background-color: var(--cs-surface);
    color: var(--cs-text);
    font-size: 14px;
    box-shadow: none;
}

.cs-content .cs-modal .cs-form-input::placeholder {
    color: var(--cs-text-subtle);
}

.cs-content .cs-modal .cs-form-input:focus,
.cs-content .cs-modal .cs-form-select:focus {
    border-color: var(--cs-brand);
    box-shadow: 0 0 0 3px var(--cs-brand-ring);
}

.cs-modal-footer {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px;
    padding: 14px 18px;
    border-top: 1px solid var(--cs-border);
}

.cs-content .cs-modal .cs-secondary-button {
    height: 40px;
    min-height: 40px;
    padding: 0 15px;
    border: 1px solid var(--cs-border-strong);
    border-radius: var(--cs-radius-xs);
    background: var(--cs-surface-2);
    color: var(--cs-text);
    font-size: 13.5px;
    font-weight: 650;
    cursor: pointer;
}

.cs-modal-message {
    display: none;
    margin-bottom: 15px;
    padding: 10px 12px;
    border-radius: 10px;
    font-size: 13.5px;
}

.cs-modal-message.error {
    display: block;
    background: var(--cs-danger-soft);
    color: var(--cs-text);
}

.cs-modal-message.success {
    display: block;
    background: var(--cs-success-soft);
    color: var(--cs-text);
}

@media (max-width: 900px) {

    .cs-customer-stats {
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
    }

    .cs-page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

}

@media (max-width: 650px) {

    .cs-customer-stats {
        grid-template-columns: 1fr;
    }

    .cs-toolbar {
        align-items: stretch;
        flex-direction: column;
    }

    .cs-toolbar-left {
        flex-direction: column;
        align-items: stretch;
    }

    .cs-customer-search {
        width: 100%;
    }

    .cs-form-grid {
        grid-template-columns: 1fr;
    }

    .cs-form-group.full {
        grid-column: auto;
    }

}

</style>


<div
    class="cs-customers-page"
    data-brand-id="<?= esc($brandId) ?>"
>

    <?php if ($customerSupportError !== ''): ?>
        <div class="cs-page-alert">
            <?= esc($customerSupportError) ?>
        </div>
    <?php endif; ?>

    <div class="cs-page-heading">

        <div>
            <h1>Customers</h1>

            <p>
                Manage customers belonging to the current
                Customer Support tenant.
            </p>
        </div>

        <?php if ($canCustomerCreate): ?>
            <button
                type="button"
                class="cs-primary-button"
                onclick="CSCustomers.openCreate()"
            >
                + New Customer
            </button>
        <?php endif; ?>

    </div>


    <div class="cs-customer-stats">

        <div class="cs-stat-card">

            <div class="cs-stat-label">
                Total Customers
            </div>

            <div
                class="cs-stat-value"
                id="csTotalCustomers"
            >
                <?= $csCustomerJson !== '' ? '…' : count($customers) ?>
            </div>

            <div class="cs-stat-note">
                Current tenant
            </div>

        </div>


        <div class="cs-stat-card">

            <div class="cs-stat-label">
                Active
            </div>

            <div
                class="cs-stat-value"
                id="csActiveCustomers"
            >
                <?= $csCustomerJson !== '' ? '…' : '0' ?>
            </div>

            <div class="cs-stat-note">
                Active customer records
            </div>

        </div>


        <div class="cs-stat-card">

            <div class="cs-stat-label">
                Inactive
            </div>

            <div
                class="cs-stat-value"
                id="csInactiveCustomers"
            >
                <?= $csCustomerJson !== '' ? '…' : '0' ?>
            </div>

            <div class="cs-stat-note">
                Inactive records
            </div>

        </div>


        <div class="cs-stat-card">

            <div class="cs-stat-label">
                Companies
            </div>

            <div class="cs-stat-value" id="csCustomerCompanyCount">
                <?= $csCustomerJson !== '' ? '…' : count($companies) ?>
            </div>

            <div class="cs-stat-note">
                Customer companies
            </div>

        </div>

    </div>


    <div class="cs-customer-card">

        <div class="cs-toolbar" data-cs-filters="customers">

            <div class="cs-toolbar-left">

                <input
                    type="search"
                    id="csCustomerSearch"
                    class="cs-customer-search"
                    placeholder="Search by code, name, email or phone..."
                    autocomplete="off"
                >

                <select
                    id="csCustomerStatus"
                    class="cs-filter-select"
                >
                    <option value="">All statuses</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>

                <select
                    id="csCustomerCompany"
                    class="cs-filter-select"
                >
                    <option value="">All companies</option>

                    <?php if ($csCustomerJson === ''): foreach ($companies as $company): ?>

                        <option
                            value="<?= esc($company['id']) ?>"
                        >
                            <?= esc($company['name']) ?>
                        </option>

                    <?php endforeach; endif; ?>

                </select>

            </div>


            <div
                class="cs-results-count"
                id="csCustomerResultCount"
            >
                <?= $csCustomerJson !== '' ? '…' : (count($customers) . ' customers') ?>
            </div>

        </div>


        <div class="cs-table-wrap">

            <table class="cs-customer-table" data-cs-module="customers">

                <thead>

                    <tr>
                        <th data-cs-col="name">Customer</th>
                        <th data-cs-col="company">Company</th>
                        <th data-cs-col="email">Email</th>
                        <th data-cs-col="phone">Phone</th>
                        <th data-cs-col="status">Status</th>
                        <th data-cs-lock="1">Actions</th>
                    </tr>

                </thead>

                <tbody id="csCustomerTableBody">

                    <?php if ($csCustomerJson !== ''): ?>
                        <tr><td colspan="6">Loading customers…</td></tr>
                    <?php elseif (empty($customers)): ?>

                        <tr>
                            <td colspan="6">

                                <div class="cs-empty">

                                    <div class="cs-empty-icon">
                                        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9.5" cy="8" r="3.4"/><path d="M3.6 20v-.9a4.6 4.6 0 0 1 4.6-4.6h2.6a4.6 4.6 0 0 1 4.6 4.6v.9"/><path d="M16.4 5.4a3.2 3.2 0 0 1 0 5.6"/><path d="M20.4 20v-.9a4.4 4.4 0 0 0-2.6-4"/></svg>
                                    </div>

                                    <h3>
                                        No customers yet
                                    </h3>

                                    <p>
                                        Create your first customer
                                        for this tenant.
                                    </p>

                                    <?php if ($canCustomerCreate): ?>
                                        <button
                                            type="button"
                                            class="cs-primary-button"
                                            onclick="CSCustomers.openCreate()"
                                        >
                                            Create Customer
                                        </button>
                                    <?php endif; ?>

                                </div>

                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($customers as $customer): ?>

                            <?php

                            $customerId =
                                isset($customer['id'])
                                    ? (int) $customer['id']
                                    : 0;

                            $companyId =
                                isset(
                                    $customer[
                                        'customer_company_id'
                                    ]
                                )
                                    ? (string)
                                        $customer[
                                            'customer_company_id'
                                        ]
                                    : '';

                            $companyName =
                                isset(
                                    $companyMap[$companyId]
                                )
                                    ? $companyMap[$companyId]
                                    : '—';

                            $status =
                                isset($customer['status'])
                                    ? trim(
                                        (string)
                                        $customer['status']
                                    )
                                    : 'Active';

                            $statusClass =
                                strtolower($status) === 'active'
                                    ? 'active'
                                    : 'inactive';

                            ?>

                            <tr
                                class="cs-customer-row"
                                data-id="<?= esc($customerId) ?>"
                                data-code="<?= esc(
                                    strtolower(
                                        (string)
                                        (
                                            isset(
                                                $customer['customer_code']
                                            )
                                                ? $customer['customer_code']
                                                : ''
                                        )
                                    )
                                ) ?>"
                                data-name="<?= esc(
                                    strtolower(
                                        (string)
                                        (
                                            isset(
                                                $customer['name']
                                            )
                                                ? $customer['name']
                                                : ''
                                        )
                                    )
                                ) ?>"
                                data-email="<?= esc(
                                    strtolower(
                                        (string)
                                        (
                                            isset(
                                                $customer['email']
                                            )
                                                ? $customer['email']
                                                : ''
                                        )
                                    )
                                ) ?>"
                                data-phone="<?= esc(
                                    strtolower(
                                        (string)
                                        (
                                            isset(
                                                $customer['phone']
                                            )
                                                ? $customer['phone']
                                                : ''
                                        )
                                    )
                                ) ?>"
                                data-status="<?= esc(
                                    $status
                                ) ?>"
                                data-company="<?= esc(
                                    $companyId
                                ) ?>"
                            >

                                <td>

                                    <div class="cs-customer-name">
                                        <?= esc(
                                            isset(
                                                $customer['name']
                                            )
                                                ? $customer['name']
                                                : 'Unnamed Customer'
                                        ) ?>
                                    </div>

                                    <div class="cs-customer-code">
                                        <?= esc(
                                            isset(
                                                $customer['customer_code']
                                            )
                                                ? $customer['customer_code']
                                                : '—'
                                        ) ?>
                                    </div>

                                </td>


                                <td>
                                    <span class="cs-company-name">
                                        <?= esc($companyName) ?>
                                    </span>
                                </td>


                                <td>
                                    <?php if (
                                        !empty(
                                            $customer['email']
                                        )
                                    ): ?>

                                        <?= esc(
                                            $customer['email']
                                        ) ?>

                                    <?php else: ?>

                                        <span class="cs-muted">
                                            —
                                        </span>

                                    <?php endif; ?>
                                </td>


                                <td>
                                    <?php if (
                                        !empty(
                                            $customer['phone']
                                        )
                                    ): ?>

                                        <?= esc(
                                            $customer['phone']
                                        ) ?>

                                    <?php else: ?>

                                        <span class="cs-muted">
                                            —
                                        </span>

                                    <?php endif; ?>
                                </td>


                                <td>

                                    <span
                                        class="cs-status <?= esc(
                                            $statusClass
                                        ) ?>"
                                    >

                                        <span
                                            class="cs-status-dot"
                                        ></span>

                                        <?= esc($status) ?>

                                    </span>

                                </td>


                                <td>

                                    <div class="cs-row-actions">

                                        <button
                                            type="button"
                                            class="cs-action-button"
                                            onclick="CSCustomers.view(<?= esc($customerId) ?>)"
                                        >
                                            View
                                        </button>

                                        <?php if ($canCustomerEdit): ?>
                                            <button
                                                type="button"
                                                class="cs-action-button"
                                                onclick="CSCustomers.edit(<?= esc($customerId) ?>)"
                                            >
                                                Edit
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($canCustomerDelete): ?>
                                            <button
                                                type="button"
                                                class="cs-action-button danger"
                                                onclick="CSCustomers.remove(<?= esc($customerId) ?>)"
                                            >
                                                Delete
                                            </button>
                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<div
    class="cs-modal-backdrop"
    id="csCustomerModal"
>

    <div class="cs-modal">

        <div class="cs-modal-header">

            <h2 id="csCustomerModalTitle">
                New Customer
            </h2>

            <button
                type="button"
                class="cs-modal-close"
                onclick="CSCustomers.closeModal()"
            >
                ×
            </button>

        </div>


        <form
            id="csCustomerForm"
            onsubmit="return CSCustomers.submit(event)"
        >
            <?= csrf_field() ?>

            <div class="cs-modal-body">

                <div
                    id="csCustomerMessage"
                    class="cs-modal-message"
                ></div>


                <input
                    type="hidden"
                    id="csCustomerId"
                    value=""
                >


                <div class="cs-form-grid">

                    <div class="cs-form-group">

                        <label class="cs-form-label">
                            Customer Code
                            <span class="cs-required">*</span>
                        </label>

                        <input
                            type="text"
                            name="customer_code"
                            id="csCustomerCode"
                            class="cs-form-input"
                            maxlength="100"
                            required
                        >

                    </div>


                    <div class="cs-form-group">

                        <label class="cs-form-label">
                            Name
                            <span class="cs-required">*</span>
                        </label>

                        <input
                            type="text"
                            name="name"
                            id="csCustomerName"
                            class="cs-form-input"
                            maxlength="255"
                            required
                        >

                    </div>


                    <div class="cs-form-group">

                        <label class="cs-form-label">
                            Customer Company
                        </label>

                        <select
                            name="customer_company_id"
                            id="csCustomerCompany"
                            class="cs-form-select"
                        >

                            <option value="">
                                No company
                            </option>

                            <?php foreach ($companies as $company): ?>

                                <option
                                    value="<?= esc($company['id']) ?>"
                                >
                                    <?= esc($company['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="cs-form-group">

                        <label class="cs-form-label">
                            Status
                        </label>

                        <select
                            name="status"
                            id="csCustomerFormStatus"
                            class="cs-form-select"
                        >
                            <option value="Active">
                                Active
                            </option>

                            <option value="Inactive">
                                Inactive
                            </option>
                        </select>

                    </div>


                    <div class="cs-form-group">

                        <label class="cs-form-label">
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            id="csCustomerEmail"
                            class="cs-form-input"
                            maxlength="255"
                        >

                    </div>


                    <div class="cs-form-group">

                        <label class="cs-form-label">
                            Phone
                        </label>

                        <input
                            type="text"
                            name="phone"
                            id="csCustomerPhone"
                            class="cs-form-input"
                            maxlength="50"
                        >

                    </div>

                </div>

            </div>


            <div class="cs-modal-footer">

                <button
                    type="button"
                    class="cs-secondary-button"
                    onclick="CSCustomers.closeModal()"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="cs-primary-button"
                    id="csCustomerSubmit"
                >
                    Create Customer
                </button>

            </div>

        </form>

    </div>

</div>


<script>

(function () {

    var customers =
        <?= $csCustomerJson !== '' ? '[]' : json_encode(
            $customers,
            JSON_HEX_TAG |
            JSON_HEX_APOS |
            JSON_HEX_QUOT |
            JSON_HEX_AMP
        ) ?>;

    var companies =
        <?= $csCustomerJson !== '' ? '[]' : json_encode(
            $companies,
            JSON_HEX_TAG |
            JSON_HEX_APOS |
            JSON_HEX_QUOT |
            JSON_HEX_AMP
        ) ?>;

    var csCustomerEndpoint = <?= json_encode($csCustomerJson) ?>;
    var canCustomerEdit = <?= $canCustomerEdit ? 'true' : 'false' ?>;
    var canCustomerDelete = <?= $canCustomerDelete ? 'true' : 'false' ?>;
    var canCustomerCreate = <?= $canCustomerCreate ? 'true' : 'false' ?>;


    var baseUrl =
        <?= json_encode(
            site_url('customer-support/customers')
        ) ?>;


    var customerMap = {};


    customers.forEach(
        function (customer) {

            customerMap[
                String(customer.id)
            ] = customer;

        }
    );


    function escapeHtml(value)
    {
        return String(
            value === null ||
            value === undefined
                ? ''
                : value
        )
        .replace(
            /&/g,
            '&amp;'
        )
        .replace(
            /</g,
            '&lt;'
        )
        .replace(
            />/g,
            '&gt;'
        )
        .replace(
            /"/g,
            '&quot;'
        )
        .replace(
            /'/g,
            '&#039;'
        );
    }


    function companyName(id)
    {
        if (
            id === null ||
            id === undefined ||
            id === ''
        ) {
            return '—';
        }

        var found =
            companies.find(
                function (company) {
                    return String(
                        company.id
                    ) === String(id);
                }
            );

        return found
            ? found.name
            : '—';
    }


    function updateStats()
    {
        var active = 0;
        var inactive = 0;

        customers.forEach(
            function (customer) {

                if (
                    String(
                        customer.status || 'Active'
                    ).toLowerCase() === 'active'
                ) {
                    active++;
                } else {
                    inactive++;
                }

            }
        );

        document.getElementById(
            'csTotalCustomers'
        ).textContent =
            customers.length;

        document.getElementById(
            'csActiveCustomers'
        ).textContent =
            active;

        document.getElementById(
            'csInactiveCustomers'
        ).textContent =
            inactive;
    }


    function filterRows()
    {
        var search =
            (
                document.getElementById(
                    'csCustomerSearch'
                ).value || ''
            )
            .toLowerCase()
            .trim();

        var status =
            document.getElementById(
                'csCustomerStatus'
            ).value;

        var company =
            document.getElementById(
                'csCustomerCompany'
            ).value;

        var rows =
            document.querySelectorAll(
                '.cs-customer-row'
            );

        var visible = 0;


        rows.forEach(
            function (row) {

                var matchesSearch =
                    !search ||
                    row.dataset.code.indexOf(search) !== -1 ||
                    row.dataset.name.indexOf(search) !== -1 ||
                    row.dataset.email.indexOf(search) !== -1 ||
                    row.dataset.phone.indexOf(search) !== -1;

                var matchesStatus =
                    !status ||
                    row.dataset.status === status;

                var matchesCompany =
                    !company ||
                    row.dataset.company === company;

                var show =
                    matchesSearch &&
                    matchesStatus &&
                    matchesCompany;

                row.style.display =
                    show
                        ? ''
                        : 'none';

                if (show) {
                    visible++;
                }

            }
        );


        document.getElementById(
            'csCustomerResultCount'
        ).textContent =
            visible +
            (
                visible === 1
                    ? ' customer'
                    : ' customers'
            );
    }


    function showMessage(
        message,
        type
    )
    {
        var box =
            document.getElementById(
                'csCustomerMessage'
            );

        box.textContent =
            message;

        box.className =
            'cs-modal-message ' +
            type;
    }


    function clearMessage()
    {
        var box =
            document.getElementById(
                'csCustomerMessage'
            );

        box.textContent =
            '';

        box.className =
            'cs-modal-message';
    }


    function resetForm()
    {
        document.getElementById(
            'csCustomerForm'
        ).reset();

        document.getElementById(
            'csCustomerId'
        ).value =
            '';

        document.getElementById(
            'csCustomerFormStatus'
        ).value =
            'Active';

        clearMessage();
    }


    window.CSCustomers = {

        openCreate:
            function ()
            {
                resetForm();

                document.getElementById(
                    'csCustomerModalTitle'
                ).textContent =
                    'New Customer';

                document.getElementById(
                    'csCustomerSubmit'
                ).textContent =
                    'Create Customer';

                document.getElementById(
                    'csCustomerModal'
                ).classList.add(
                    'open'
                );
            },


        closeModal:
            function ()
            {
                document.getElementById(
                    'csCustomerModal'
                ).classList.remove(
                    'open'
                );
            },


        view:
            function (id)
            {
                window.location.href =
                    baseUrl +
                    '/view/' +
                    encodeURIComponent(id);
            },


        edit:
            function (id)
            {
                var customer =
                    customerMap[
                        String(id)
                    ];

                if (!customer) {

                    alert(
                        'Customer could not be loaded.'
                    );

                    return;
                }


                clearMessage();

                document.getElementById(
                    'csCustomerModalTitle'
                ).textContent =
                    'Edit Customer';

                document.getElementById(
                    'csCustomerSubmit'
                ).textContent =
                    'Save Changes';

                document.getElementById(
                    'csCustomerId'
                ).value =
                    customer.id || '';

                document.getElementById(
                    'csCustomerCode'
                ).value =
                    customer.customer_code || '';

                document.getElementById(
                    'csCustomerName'
                ).value =
                    customer.name || '';

                document.getElementById(
                    'csCustomerCompany'
                ).value =
                    customer.customer_company_id || '';

                document.getElementById(
                    'csCustomerEmail'
                ).value =
                    customer.email || '';

                document.getElementById(
                    'csCustomerPhone'
                ).value =
                    customer.phone || '';

                document.getElementById(
                    'csCustomerFormStatus'
                ).value =
                    customer.status || 'Active';

                document.getElementById(
                    'csCustomerModal'
                ).classList.add(
                    'open'
                );
            },


        submit:
            async function (event)
            {
                event.preventDefault();

                var id =
                    document.getElementById(
                        'csCustomerId'
                    ).value;

                var form =
                    document.getElementById(
                        'csCustomerForm'
                    );

                var submit =
                    document.getElementById(
                        'csCustomerSubmit'
                    );

                var formData =
                    new FormData(form);

                var url =
                    id
                        ? baseUrl +
                          '/' +
                          encodeURIComponent(id) +
                          '/update'
                        : baseUrl +
                          '/create';

                submit.disabled =
                    true;

                submit.textContent =
                    id
                        ? 'Saving...'
                        : 'Creating...';

                clearMessage();


                try {

                    var response =
                        await fetch(
                            url,
                            {
                                method:
                                    'POST',

                                body:
                                    new URLSearchParams(
                                        formData
                                    ),

                                headers:
                                    {
                                        'X-Requested-With':
                                            'XMLHttpRequest'
                                    }
                            }
                        );


                    var result =
                        await response.json();


                    if (!result.success) {

                        throw new Error(
                            result.message ||
                            'Unable to save customer.'
                        );

                    }


                    showMessage(
                        result.message ||
                        'Customer saved successfully.',
                        'success'
                    );


                    setTimeout(
                        function () {
                            window.location.reload();
                        },
                        650
                    );


                } catch (error) {

                    showMessage(
                        error.message ||
                        'Unable to save customer.',
                        'error'
                    );

                } finally {

                    submit.disabled =
                        false;

                    submit.textContent =
                        id
                            ? 'Save Changes'
                            : 'Create Customer';

                }

                return false;
            },


        remove:
            async function (id)
            {
                var customer =
                    customerMap[
                        String(id)
                    ];

                var name =
                    customer &&
                    customer.name
                        ? customer.name
                        : 'this customer';

                if (
                    !window.confirm(
                        'Delete ' +
                        name +
                        '? This will deactivate the customer.'
                    )
                ) {
                    return;
                }


                try {

                    var response =
                        await fetch(
                            baseUrl +
                            '/' +
                            encodeURIComponent(id) +
                            '/delete',
                            {
                                method:
                                    'POST',

                                headers:
                                    {
                                        'X-Requested-With':
                                            'XMLHttpRequest',
                                        'X-CSRF-TOKEN':
                                            <?= json_encode(csrf_hash()) ?>
                                    }
                            }
                        );


                    var result =
                        await response.json();


                    if (!result.success) {

                        throw new Error(
                            result.message ||
                            'Unable to delete customer.'
                        );

                    }


                    window.location.reload();


                } catch (error) {

                    alert(
                        error.message ||
                        'Unable to delete customer.'
                    );

                }
            }

    };


    document.getElementById(
        'csCustomerSearch'
    ).addEventListener(
        'input',
        filterRows
    );


    document.getElementById(
        'csCustomerStatus'
    ).addEventListener(
        'change',
        filterRows
    );


    document.getElementById(
        'csCustomerCompany'
    ).addEventListener(
        'change',
        filterRows
    );


    document.getElementById(
        'csCustomerModal'
    ).addEventListener(
        'click',
        function (event) {

            if (
                event.target === this
            ) {
                CSCustomers.closeModal();
            }

        }
    );


    function renderCustomerRows() {
        var body = document.getElementById('csCustomerTableBody');
        if (!body) return;
        customerMap = {};
        customers.forEach(function (customer) {
            customerMap[String(customer.id)] = customer;
        });
        var companyNodes = document.querySelectorAll('[id="csCustomerCompany"]');
        for (var s = 0; s < companyNodes.length; s++) {
            var select = companyNodes[s];
            var first = select.options.length ? select.options[0].outerHTML : '<option value="">All companies</option>';
            if (select.className.indexOf('cs-form-select') !== -1) {
                first = '<option value="">No company</option>';
            }
            var options = first;
            companies.forEach(function (company) {
                options += '<option value="' + escapeHtml(company.id) + '">' + escapeHtml(company.name || '') + '</option>';
            });
            select.innerHTML = options;
        }
        var companyCount = document.getElementById('csCustomerCompanyCount');
        if (companyCount) companyCount.textContent = String(companies.length);
        if (!customers.length) {
            var create = canCustomerCreate ? '<button type="button" class="cs-primary-button" onclick="CSCustomers.openCreate()">Create Customer</button>' : '';
            body.innerHTML = '<tr><td colspan="6"><div class="cs-empty"><h3>No customers yet</h3><p>Create your first customer for this tenant.</p>' + create + '</div></td></tr>';
            return;
        }
        body.innerHTML = customers.map(function (customer) {
            var id = parseInt(customer.id, 10) || 0;
            var status = customer.status || 'Active';
            var active = String(status).toLowerCase() === 'active';
            var companyId = customer.customer_company_id == null ? '' : String(customer.customer_company_id);
            var actions = '<button type="button" class="cs-action-button" onclick="CSCustomers.view(' + id + ')">View</button>';
            if (canCustomerEdit) actions += '<button type="button" class="cs-action-button" onclick="CSCustomers.edit(' + id + ')">Edit</button>';
            if (canCustomerDelete) actions += '<button type="button" class="cs-action-button danger" onclick="CSCustomers.remove(' + id + ')">Delete</button>';
            return '<tr class="cs-customer-row" data-id="' + id + '" data-code="' + escapeHtml(String(customer.customer_code || '').toLowerCase()) + '" data-name="' + escapeHtml(String(customer.name || '').toLowerCase()) + '" data-email="' + escapeHtml(String(customer.email || '').toLowerCase()) + '" data-phone="' + escapeHtml(String(customer.phone || '').toLowerCase()) + '" data-status="' + escapeHtml(status) + '" data-company="' + escapeHtml(companyId) + '"><td><div class="cs-customer-name">' + escapeHtml(customer.name || 'Unnamed Customer') + '</div><div class="cs-customer-code">' + escapeHtml(customer.customer_code || '—') + '</div></td><td><span class="cs-company-name">' + escapeHtml(companyName(companyId)) + '</span></td><td>' + (customer.email ? escapeHtml(customer.email) : '<span class="cs-muted">—</span>') + '</td><td>' + (customer.phone ? escapeHtml(customer.phone) : '<span class="cs-muted">—</span>') + '</td><td><span class="cs-status ' + (active ? 'active' : 'inactive') + '"><span class="cs-status-dot"></span>' + escapeHtml(status) + '</span></td><td><div class="cs-row-actions">' + actions + '</div></td></tr>';
        }).join('');
    }

    if (csCustomerEndpoint) {
        fetch(csCustomerEndpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                if (!payload || payload.success !== true || !payload.data) {
                    document.getElementById('csCustomerTableBody').innerHTML = '';
                    document.getElementById('csCustomerResultCount').textContent = '—';
                    document.getElementById('csTotalCustomers').textContent = '—';
                    document.getElementById('csActiveCustomers').textContent = '—';
                    document.getElementById('csInactiveCustomers').textContent = '—';
                    var companyCount = document.getElementById('csCustomerCompanyCount');
                    if (companyCount) companyCount.textContent = '—';
                    return;
                }
                customers = payload.data.customers || [];
                companies = payload.data.companies || [];
                renderCustomerRows();
                updateStats();
                filterRows();
            })
            .catch(function () {
                document.getElementById('csCustomerTableBody').innerHTML = '';
                document.getElementById('csCustomerResultCount').textContent = '—';
            });
    } else {
        updateStats();
    }

})();

</script>