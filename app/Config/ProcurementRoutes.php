<?php

/**
 * Procurement module routes.
 * Loaded from app/Config/Routes.php — $routes is in scope.
 *
 * PHP 7.4 compatible.
 *
 * This file safely supports both controller layouts:
 * 1) app/Controllers/ProcurementController.php
 *    namespace App\Controllers;
 *
 * 2) app/Controllers/Procurement/ProcurementController.php
 *    namespace App\Controllers\Procurement;
 *
 * The resolver below prefers the folder namespace only when that class
 * and method actually exist. Otherwise it falls back to the legacy root
 * controller route target.
 */

if (! function_exists('procurement_controller_target')) {
    function procurement_controller_target($controller, $method)
    {
        $controller = trim((string) $controller, '\\');
        $method = (string) $method;

        $folderClass = 'App\\Controllers\\Procurement\\' . $controller;

        if (class_exists($folderClass) && method_exists($folderClass, $method)) {
            return 'Procurement\\' . $controller . '::' . $method;
        }

        return $controller . '::' . $method;
    }
}

$routes->get('procurement/ping', static function () {
    return 'procurement-ready-ok';
});

$routes->get('procurement', procurement_controller_target('ProcurementController', 'admin'));
$routes->get('procurement/admin', procurement_controller_target('ProcurementController', 'admin'));
$routes->get('procurement/admin/page/(:segment)', procurement_controller_target('ProcurementController', 'page') . '/$1');
$routes->get('procurement/test-db', procurement_controller_target('ProcurementController', 'testDb'));

$routes->post('procurement/incoming/accept/(:num)', procurement_controller_target('ProcurementIncomingController', 'accept') . '/$1');
$routes->post('procurement/incoming/reject/(:num)', procurement_controller_target('ProcurementIncomingController', 'reject') . '/$1');

$routes->post('procurement/sourcing/create', procurement_controller_target('ProcurementSourcingController', 'create'));

$routes->post('procurement/vendors/save', procurement_controller_target('ProcurementVendorController', 'save'));
$routes->post('procurement/vendors/update', procurement_controller_target('ProcurementVendorController', 'update'));
$routes->post('procurement/vendors/submit-to-finance/(:num)', procurement_controller_target('ProcurementVendorController', 'submitToFinance') . '/$1');
$routes->get('procurement/vendors/finance-status/(:num)', procurement_controller_target('ProcurementVendorController', 'financeStatus') . '/$1');
$routes->post('procurement/vendors/delete', procurement_controller_target('ProcurementVendorController', 'delete'));
$routes->post('procurement/vendors/delete/(:num)', procurement_controller_target('ProcurementVendorController', 'delete') . '/$1');
$routes->post('procurement/vendors/batch-status', procurement_controller_target('ProcurementVendorController', 'batchStatus'));
$routes->get('procurement/vendors/purchase-history/(:num)', procurement_controller_target('ProcurementVendorController', 'purchaseHistory') . '/$1');
$routes->post('procurement/vendors/purchase-history/(:num)', procurement_controller_target('ProcurementVendorController', 'purchaseHistory') . '/$1');

$routes->post('procurement/rfq/create', procurement_controller_target('ProcurementRfqController', 'create'));
$routes->post('procurement/rfq/resend-vendor-mail/(:num)', procurement_controller_target('ProcurementRfqController', 'resendVendorMail') . '/$1');
$routes->post('procurement/settings/save', procurement_controller_target('ProcurementSettingsController', 'save') . '');
$routes->post('procurement/settings/test-email', procurement_controller_target('ProcurementSettingsController', 'testEmail') . '');
$routes->get('procurement/notifications/feed', procurement_controller_target('ProcurementNotificationController', 'feed'));
$routes->post('procurement/notifications/mark-read/(:num)', procurement_controller_target('ProcurementNotificationController', 'markRead') . '/$1');
$routes->post('procurement/notifications/mark-all-read', procurement_controller_target('ProcurementNotificationController', 'markAllRead'));

$routes->get('procurement/quotation/public/(:segment)', procurement_controller_target('ProcurementPublicQuotationController', 'form') . '/$1');
$routes->post('procurement/quotation/public/(:segment)', procurement_controller_target('ProcurementPublicQuotationController', 'submit') . '/$1');
$routes->post('procurement/quotation/submit/(:segment)', procurement_controller_target('ProcurementPublicQuotationController', 'submit') . '/$1');

$routes->post('procurement/quotations/recommend', procurement_controller_target('ProcurementQuotationController', 'recommend'));
$routes->post('procurement/quotations/auto-choose', procurement_controller_target('ProcurementQuotationController', 'autoChoose'));
$routes->post('procurement/quotations/choose', procurement_controller_target('ProcurementQuotationController', 'choose'));
$routes->post('procurement/quotations/award-lines', procurement_controller_target('ProcurementQuotationController', 'awardLines'));
$routes->post('procurement/quotations/send-finance', procurement_controller_target('ProcurementQuotationController', 'sendToFinance'));

$routes->post('procurement/finance/sync', procurement_controller_target('ProcurementFinanceController', 'sync'));
$routes->post('procurement/finance/approve/(:num)', procurement_controller_target('ProcurementFinanceController', 'approve') . '/$1');
$routes->post('procurement/finance/reject/(:num)', procurement_controller_target('ProcurementFinanceController', 'reject') . '/$1');
$routes->get('procurement/po/vendor/portal/(:segment)', procurement_controller_target('ProcurementPublicPoController', 'portal') . '/$1');
$routes->post('procurement/po/vendor/portal/(:segment)', procurement_controller_target('ProcurementPublicPoController', 'submit') . '/$1');
$routes->get('procurement/po/vendor/accept/(:segment)', procurement_controller_target('ProcurementFinanceController', 'vendorAcceptPo') . '/$1');
$routes->get('procurement/po/vendor/reject/(:segment)', procurement_controller_target('ProcurementFinanceController', 'vendorRejectPo') . '/$1');

$routes->post('procurement/purchase-orders/create/(:num)', procurement_controller_target('ProcurementPurchaseOrderController', 'create') . '/$1');
$routes->post('procurement/purchase-orders/resend-email/(:num)', procurement_controller_target('ProcurementPurchaseOrderController', 'resendEmail') . '/$1');
$routes->post('procurement/purchase-orders/advance-payment/(:num)', procurement_controller_target('ProcurementPurchaseOrderController', 'requestAdvancePayment') . '/$1');
$routes->get('procurement/advance/list', procurement_controller_target('ProcurementAdvanceController', 'listAdvances'));
$routes->get('procurement/advance/detail/(:num)', procurement_controller_target('ProcurementAdvanceController', 'detail') . '/$1');
$routes->post('procurement/advance/request/(:num)', procurement_controller_target('ProcurementAdvanceController', 'requestForPo') . '/$1');
$routes->post('procurement/advance/proforma/(:num)', procurement_controller_target('ProcurementAdvanceController', 'attachProforma') . '/$1');
$routes->post('procurement/advance/review/(:num)', procurement_controller_target('ProcurementAdvanceController', 'markUnderReview') . '/$1');
$routes->post('procurement/advance/submit/(:num)', procurement_controller_target('ProcurementAdvanceController', 'submitForPayment') . '/$1');
$routes->post('procurement/advance/record-payment/(:num)', procurement_controller_target('ProcurementAdvanceController', 'recordPayment') . '/$1');
$routes->post('procurement/advance/send-proof/(:num)', procurement_controller_target('ProcurementAdvanceController', 'sendProof') . '/$1');
$routes->get('procurement/advance/receipt/(:num)', procurement_controller_target('ProcurementAdvanceController', 'receipt') . '/$1');
$routes->get('procurement/advance/vendor/ack/(:segment)', procurement_controller_target('ProcurementAdvanceController', 'vendorAckPublic') . '/$1');
$routes->post('procurement/advance/vendor/ack/(:segment)', procurement_controller_target('ProcurementAdvanceController', 'vendorAckPublic') . '/$1');
$routes->post('procurement/advance/vendor-ack/(:num)', procurement_controller_target('ProcurementAdvanceController', 'vendorAck') . '/$1');
$routes->post('procurement/advance/final-invoice/(:num)', procurement_controller_target('ProcurementAdvanceController', 'attachFinal') . '/$1');
$routes->post('procurement/advance/request-final-invoice/(:num)', procurement_controller_target('ProcurementAdvanceController', 'requestFinalInvoice') . '/$1');
$routes->post('procurement/advance/adjust/(:num)', procurement_controller_target('ProcurementAdvanceController', 'adjust') . '/$1');
$routes->post('procurement/advance/reject/(:num)', procurement_controller_target('ProcurementAdvanceController', 'reject') . '/$1');
$routes->post('procurement/purchase-orders/record-grn/(:num)', procurement_controller_target('ProcurementPurchaseOrderController', 'recordGrn') . '/$1');
$routes->match(array('get', 'post'), 'procurement/purchase-orders/email/(:num)', procurement_controller_target('ProcurementPurchaseOrderController', 'email') . '/$1');
$routes->get('procurement/purchase-orders/document/(:num)', procurement_controller_target('ProcurementPurchaseOrderController', 'document') . '/$1');

$routes->post('procurement/goods-received/create/(:num)', procurement_controller_target('ProcurementGoodsReceivedController', 'create') . '/$1');
$routes->post('procurement/goods-received/resend-email/(:num)', procurement_controller_target('ProcurementGoodsReceivedController', 'resendEmail') . '/$1');

$routes->post('procurement/invoices/request-advance/(:num)', procurement_controller_target('ProcurementInvoiceController', 'requestAdvance') . '/$1');
$routes->get('procurement/invoices/document/(:num)', procurement_controller_target('ProcurementInvoiceController', 'document') . '/$1');
$routes->get('procurement/vendor-invoices/document/(:num)', procurement_controller_target('ProcurementInvoiceController', 'document') . '/$1');
$routes->post('procurement/invoices/request-final/(:num)', procurement_controller_target('ProcurementInvoiceController', 'requestFinal') . '/$1');
$routes->post('procurement/invoices/receive', procurement_controller_target('ProcurementInvoiceController', 'receive'));
$routes->post('procurement/invoices/verify/(:num)', procurement_controller_target('ProcurementInvoiceController', 'verify') . '/$1');
$routes->post('procurement/invoices/send-finance/(:num)', procurement_controller_target('ProcurementInvoiceController', 'sendFinance') . '/$1');
$routes->post('procurement/invoices/sync-finance', procurement_controller_target('ProcurementInvoiceController', 'syncFinancePayments'));
$routes->post('procurement/invoices/request-correction/(:num)', procurement_controller_target('ProcurementInvoiceController', 'requestCorrection') . '/$1');
$routes->get('procurement/invoices/payment-email-preview/(:num)', procurement_controller_target('ProcurementInvoiceController', 'paymentEmailPreview') . '/$1');
$routes->get('procurement/vendor-invoices/payment-email-preview/(:num)', procurement_controller_target('ProcurementInvoiceController', 'paymentEmailPreview') . '/$1');
$routes->post('procurement/invoices/send-payment-receipt/(:num)', procurement_controller_target('ProcurementInvoiceController', 'sendPaymentReceipt') . '/$1');
$routes->post('procurement/vendor-invoices/send-payment-receipt/(:num)', procurement_controller_target('ProcurementInvoiceController', 'sendPaymentReceipt') . '/$1');
$routes->post('procurement/invoices/resend-payment-receipt/(:num)', procurement_controller_target('ProcurementInvoiceController', 'resendPaymentReceipt') . '/$1');
$routes->post('procurement/vendor-invoices/resend-payment-receipt/(:num)', procurement_controller_target('ProcurementInvoiceController', 'resendPaymentReceipt') . '/$1');
$routes->get('procurement/invoices/payment-mail-log/(:num)', procurement_controller_target('ProcurementInvoiceController', 'paymentMailLog') . '/$1');
$routes->get('procurement/vendor-invoices/payment-mail-log/(:num)', procurement_controller_target('ProcurementInvoiceController', 'paymentMailLog') . '/$1');
$routes->post('procurement/invoices/toggle-auto-payment-advice/(:num)', procurement_controller_target('ProcurementInvoiceController', 'toggleAutoPaymentAdvice') . '/$1');
$routes->post('procurement/vendor-invoices/toggle-auto-payment-advice/(:num)', procurement_controller_target('ProcurementInvoiceController', 'toggleAutoPaymentAdvice') . '/$1');
$routes->get('procurement/invoice/public/(:segment)', procurement_controller_target('ProcurementPublicInvoiceController', 'form') . '/$1');
$routes->post('procurement/invoice/public/(:segment)', procurement_controller_target('ProcurementPublicInvoiceController', 'submit') . '/$1');
$routes->post('procurement/invoice/public/submit/(:segment)', procurement_controller_target('ProcurementPublicInvoiceController', 'submit') . '/$1');

$routes->post('procurement/returns/sync', procurement_controller_target('ProcurementReturnController', 'sync'));
$routes->post('procurement/returns/review-prn/(:num)', procurement_controller_target('ProcurementReturnController', 'reviewFromInventory') . '/$1');
$routes->post('procurement/returns/reject-prn/(:num)', procurement_controller_target('ProcurementReturnController', 'rejectFromInventory') . '/$1');
$routes->post('procurement/returns/approve/(:num)', procurement_controller_target('ProcurementReturnController', 'approve') . '/$1');
$routes->post('procurement/returns/reject-local/(:num)', procurement_controller_target('ProcurementReturnController', 'rejectLocal') . '/$1');
$routes->post('procurement/returns/send-back/(:num)', procurement_controller_target('ProcurementReturnController', 'sendBack') . '/$1');
$routes->post('procurement/returns/create-local', procurement_controller_target('ProcurementReturnController', 'createLocal'));
$routes->get('procurement/returns/po-items/(:num)', procurement_controller_target('ProcurementReturnController', 'poItems') . '/$1');
$routes->post('procurement/returns/po-items/(:num)', procurement_controller_target('ProcurementReturnController', 'poItems') . '/$1');
$routes->get('procurement/returns/prior-history/(:num)', procurement_controller_target('ProcurementReturnController', 'priorHistory') . '/$1');
$routes->post('procurement/returns/send-vendor/(:num)', procurement_controller_target('ProcurementReturnController', 'sendVendor') . '/$1');
$routes->post('procurement/returns/send-inventory/(:num)', procurement_controller_target('ProcurementReturnController', 'sendInventory') . '/$1');
$routes->post('procurement/returns/send-finance/(:num)', procurement_controller_target('ProcurementReturnController', 'sendFinance') . '/$1');
$routes->post('procurement/returns/vendor-response/(:num)', procurement_controller_target('ProcurementReturnController', 'vendorResponse') . '/$1');
$routes->get('procurement/returns/dispute/list', procurement_controller_target('ProcurementReturnController', 'disputeList'));
$routes->get('procurement/returns/dispute/thread/(:num)', procurement_controller_target('ProcurementReturnController', 'disputeThread') . '/$1');
$routes->post('procurement/returns/dispute/accept-rejection/(:num)', procurement_controller_target('ProcurementReturnController', 'disputeAcceptRejection') . '/$1');
$routes->post('procurement/returns/dispute/request-clarification/(:num)', procurement_controller_target('ProcurementReturnController', 'disputeRequestClarification') . '/$1');
$routes->post('procurement/returns/dispute/dispute-rejection/(:num)', procurement_controller_target('ProcurementReturnController', 'disputeRejection') . '/$1');
$routes->post('procurement/returns/dispute/negotiate-partial/(:num)', procurement_controller_target('ProcurementReturnController', 'disputeNegotiatePartial') . '/$1');
$routes->post('procurement/returns/dispute/escalate/(:num)', procurement_controller_target('ProcurementReturnController', 'disputeEscalate') . '/$1');
$routes->post('procurement/returns/dispute/classify/(:num)', procurement_controller_target('ProcurementReturnController', 'disputeClassify') . '/$1');
$routes->post('procurement/returns/dispute/vendor-clarification/(:num)', procurement_controller_target('ProcurementReturnController', 'disputeVendorClarification') . '/$1');
$routes->post('procurement/returns/record-dispatch/(:num)', procurement_controller_target('ProcurementReturnController', 'recordDispatch') . '/$1');
$routes->post('procurement/returns/record-vendor-receipt/(:num)', procurement_controller_target('ProcurementReturnController', 'recordVendorReceipt') . '/$1');
$routes->post('procurement/returns/credit-note/save/(:num)', procurement_controller_target('ProcurementReturnController', 'saveCreditNote') . '/$1');
$routes->post('procurement/returns/credit-note/verify/(:num)', procurement_controller_target('ProcurementReturnController', 'verifyCreditNote') . '/$1');
$routes->get('procurement/returns/credit-note/list/(:num)', procurement_controller_target('ProcurementReturnController', 'listCreditNotes') . '/$1');
$routes->post('procurement/returns/external-finance/(:num)', procurement_controller_target('ProcurementReturnController', 'externalFinance') . '/$1');
$routes->post('procurement/returns/replacement-ack/(:num)', procurement_controller_target('ProcurementReturnController', 'replacementAck') . '/$1');
$routes->post('procurement/returns/replacement-dispatch/(:num)', procurement_controller_target('ProcurementReturnController', 'replacementDispatch') . '/$1');
$routes->post('procurement/returns/replacement-receive/(:num)', procurement_controller_target('ProcurementReturnController', 'replacementReceive') . '/$1');
$routes->post('procurement/returns/create-replacement-inbound/(:num)', procurement_controller_target('ProcurementReturnController', 'createReplacementInbound') . '/$1');
$routes->post('procurement/returns/mark-vendor-received/(:num)', procurement_controller_target('ProcurementReturnController', 'markVendorReceived') . '/$1');
$routes->post('procurement/returns/close/(:num)', procurement_controller_target('ProcurementReturnController', 'close') . '/$1');
$routes->get('procurement/returns/timeline/(:num)', procurement_controller_target('ProcurementReturnController', 'timeline') . '/$1');
$routes->get('procurement/returns/pdf/(:num)', procurement_controller_target('ProcurementReturnController', 'pdf') . '/$1');
$routes->post('procurement/returns/documents/upload', procurement_controller_target('ProcurementReturnController', 'uploadDocument'));
$routes->get('procurement/returns/documents/list/(:segment)/(:num)', procurement_controller_target('ProcurementReturnController', 'listDocuments') . '/$1/$2');
$routes->get('procurement/returns/documents/download/(:num)', procurement_controller_target('ProcurementReturnController', 'downloadDocument') . '/$1');
$routes->get('procurement/returns/documents/view/(:num)', procurement_controller_target('ProcurementReturnController', 'viewDocument') . '/$1');

// Centralized secure file access (brand-scoped; no direct /files URL)
$routes->get('procurement/files/download/(:num)', procurement_controller_target('ProcurementFileController', 'download') . '/$1');
$routes->get('procurement/files/preview/(:num)', procurement_controller_target('ProcurementFileController', 'preview') . '/$1');
$routes->get('procurement/files/meta/(:num)', procurement_controller_target('ProcurementFileController', 'meta') . '/$1');
$routes->get('procurement/files/list', procurement_controller_target('ProcurementFileController', 'listDocuments'));
$routes->post('procurement/address-snapshots/correct/(:num)', procurement_controller_target('ProcurementAddressController', 'correct') . '/$1');
$routes->post('procurement/address-snapshots/create', procurement_controller_target('ProcurementAddressController', 'create'));

// Delayed delivery monitoring (flag-gated in controller)
$routes->get('procurement/delivery/cases', procurement_controller_target('ProcurementDeliveryController', 'listCases'));
$routes->get('procurement/delivery/cases/(:num)', procurement_controller_target('ProcurementDeliveryController', 'detail') . '/$1');
$routes->post('procurement/delivery/revisions/(:num)/decide', procurement_controller_target('ProcurementDeliveryController', 'decideRevision') . '/$1');
$routes->post('procurement/delivery/cases/(:num)/clear-backfill-review', procurement_controller_target('ProcurementDeliveryController', 'clearBackfillReview') . '/$1');
$routes->post('procurement/delivery/cases/(:num)/propose-rating', procurement_controller_target('ProcurementDeliveryController', 'proposeRating') . '/$1');
$routes->post('procurement/delivery/rating-events/(:num)/apply', procurement_controller_target('ProcurementDeliveryController', 'applyRating') . '/$1');
$routes->post('procurement/delivery/run-reminders', procurement_controller_target('ProcurementDeliveryController', 'runReminders'));
$routes->post('procurement/scheduler/run', procurement_controller_target('ProcurementSchedulerController', 'run'));
$routes->get('procurement/scheduler/rating-events', procurement_controller_target('ProcurementSchedulerController', 'ratingEvents'));
$routes->post('procurement/backfill/run', procurement_controller_target('ProcurementSchedulerController', 'runBackfill'));
$routes->get('procurement/returns/vendor/accept/(:segment)', procurement_controller_target('ProcurementReturnController', 'vendorAccept') . '/$1');
$routes->post('procurement/returns/vendor/accept/(:segment)', procurement_controller_target('ProcurementReturnController', 'vendorAccept') . '/$1');
$routes->get('procurement/returns/vendor/reject/(:segment)', procurement_controller_target('ProcurementReturnController', 'vendorReject') . '/$1');
$routes->post('procurement/returns/vendor/reject/(:segment)', procurement_controller_target('ProcurementReturnController', 'vendorReject') . '/$1');
$routes->get('procurement/returns/vendor/clarify/(:segment)', procurement_controller_target('ProcurementReturnController', 'vendorClarify') . '/$1');
$routes->post('procurement/returns/vendor/clarify/(:segment)', procurement_controller_target('ProcurementReturnController', 'vendorClarify') . '/$1');

$routes->get('procurement/vendors/return-history/(:num)', procurement_controller_target('ProcurementVendorController', 'returnHistory') . '/$1');
$routes->get('procurement/vendors/return-kpis/(:num)', procurement_controller_target('ProcurementVendorController', 'returnKpis') . '/$1');
$routes->get('procurement/vendors/documents/(:num)', procurement_controller_target('ProcurementVendorController', 'documents') . '/$1');
$routes->get('procurement/vendors/recent-activity', procurement_controller_target('ProcurementVendorController', 'recentActivity'));

$routes->group('api/v1/procurement', array('namespace' => 'Api\V1\Procurement'), static function ($routes) {
    $routes->get('incoming', 'IncomingController::index');
    $routes->get('finance-handoff', 'FinanceHandoffController::index');
    $routes->post('finance-handoff', 'FinanceHandoffController::create');
    $routes->get('returns/incoming', 'ReturnsController::incoming');

    // Vendor ↔ Finance sync + payment callbacks (API-only)
    $routes->post('vendors/(:num)/submit-to-finance', 'VendorFinanceApiController::submitToFinance/$1');
    $routes->get('vendors/(:num)/finance-status', 'VendorFinanceApiController::financeStatus/$1');
    $routes->get('vendors/(:num)/payment-profile', 'VendorFinanceApiController::paymentProfile/$1');
    $routes->post('vendors/(:num)/bank-change', 'VendorFinanceApiController::bankChange/$1');
    $routes->post('vendors/finance-status-callback', 'VendorFinanceApiController::financeStatusCallback');
    $routes->post('finance/payment-status-callback', 'VendorFinanceApiController::paymentStatusCallback');
    $routes->post('finance/payment-requests', 'VendorFinanceApiController::createPaymentRequest');
    $routes->post('purchase-orders/(:num)/freeze-payment-schedule', 'VendorFinanceApiController::freezePoSchedule/$1');
});
