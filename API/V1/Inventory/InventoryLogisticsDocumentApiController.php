<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Libraries\Pdf;
use App\Services\Inventory\InventoryLogisticsAccess;
use App\Models\Inventory\InventoryLogisticsDocumentModel;
use App\Models\Inventory\InventoryLogisticsHandoverModel;

/** Challan, gate pass and return documents. Stock posts only on gate exit or an accepted return. */
class InventoryLogisticsDocumentApiController extends InventoryBaseController
{
    private function model(): InventoryLogisticsDocumentModel
    {
        return new InventoryLogisticsDocumentModel();
    }

    private function context(): array
    {
        $context = $this->getInventoryContext();
        $context['authorized_branch_ids'] = $this->authorizedInventoryBranchIds($context);
        $scope = strtolower(trim((string) ($this->request->getGet('branch_scope') ?? '')));
        $json = $this->request->getJSON(true);
        if ($scope === '' && is_array($json)) {
            $scope = strtolower(trim((string) ($json['branch_scope'] ?? '')));
        }
        if ($scope === 'authorized' && in_array('inventory.*', (array) ($context['permissions'] ?? array()), true)) {
            $context['branch_scope'] = 'authorized';
        }
        if (!in_array('inventory.*', (array) ($context['permissions'] ?? array()), true)) {
            $context['branch_scope'] = 'current';
            $selected = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
            $context['authorized_branch_ids'] = in_array($selected, $context['authorized_branch_ids'], true) ? array($selected) : array();
        }
        return $context;
    }

    private function guard(array $permissions)
    {
        $context = $this->getInventoryContext();
        if (empty($context['can_access'])) {
            return $this->inventoryJsonError('Inventory access denied by Factor.', 403);
        }
        if (!in_array('inventory.*', (array) ($context['permissions'] ?? array()), true)) {
            $selected = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
            if ($selected === '' || !in_array($selected, $this->authorizedInventoryBranchIds($context), true)) {
                return $this->inventoryJsonError('Select an authorized physical branch.', 403);
            }
        }
        return $this->requireInventoryPermission($permissions);
    }

    private function attempt(callable $fn, string $message = 'Success.')
    {
        try {
            $data = $fn();
            return $this->inventoryJsonSuccess(is_array($data) ? $data : array(), $message);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
    }

    public function overview()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('overview'))) {
            return $denied;
        }
        return $this->attempt(function () { return $this->model()->overview($this->context()); });
    }

    public function challans()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('challans'))) {
            return $denied;
        }
        return $this->attempt(function () {
            return $this->model()->listChallans($this->context(), array(
                'status' => (string) $this->request->getGet('status'),
                'search' => (string) $this->request->getGet('search'),
            ));
        });
    }

    public function challan($id = 0)
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('challans'))) {
            return $denied;
        }
        return $this->attempt(function () use ($id) { return $this->model()->showChallan($this->context(), (int) $id); });
    }

    public function warehouses()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('prepare'))) {
            return $denied;
        }
        return $this->attempt(function () { return $this->model()->warehouses($this->context()); });
    }

    public function ready()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('prepare'))) {
            return $denied;
        }
        return $this->attempt(function () { return array('rows' => (new InventoryLogisticsHandoverModel())->readyOutwards($this->context())); });
    }

    public function outwardLines($id = 0)
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('prepare'))) {
            return $denied;
        }
        return $this->attempt(function () use ($id) { return (new InventoryLogisticsHandoverModel())->outwardLines($this->context(), (int) $id); });
    }

    public function receivers()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('prepare'))) {
            return $denied;
        }
        return $this->attempt(function () { return (new InventoryLogisticsHandoverModel())->searchReceivers($this->context(), (string) $this->request->getGet('q')); });
    }

    public function saveChallan()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('prepare'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->saveChallan($this->context(), is_array($payload) ? $payload : array());
        }, 'Challan saved. Stock was not posted.');
    }

    public function generateDocuments()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('prepare'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->generateDocuments($this->context(), is_array($payload) ? $payload : array());
        }, 'Documents prepared. Stock was not posted.');
    }

    public function approveChallan()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('approve'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->approveChallan($this->context(), (int) ($payload['id'] ?? 0));
        }, 'Challan approved. Stock was not posted.');
    }

    public function cancelChallan()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('cancel'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->cancelChallan($this->context(), (int) ($payload['id'] ?? 0));
        });
    }

    public function passes()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('passes'))) {
            return $denied;
        }
        return $this->attempt(function () {
            return $this->model()->listPasses($this->context(), array(
                'status' => (string) $this->request->getGet('status'),
                'search' => (string) $this->request->getGet('search'),
            ));
        });
    }

    public function pass($id = 0)
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('passes'))) {
            return $denied;
        }
        return $this->attempt(function () use ($id) { return $this->model()->showPass($this->context(), (int) $id); });
    }

    public function createPass()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('prepare'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->createPass($this->context(), is_array($payload) ? $payload : array());
        }, 'Gate pass generated. Stock was not posted.');
    }

    public function approvePass()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('approve'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->approvePass($this->context(), (int) ($payload['id'] ?? 0));
        }, 'Gate pass approved. Stock was not posted.');
    }

    public function exitPass()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('exit'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->exitPass($this->context(), (int) ($payload['id'] ?? 0), (string) ($payload['note'] ?? ''), is_array($payload['verification'] ?? null) ? $payload['verification'] : array());
        });
    }

    public function returns()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('returns'))) {
            return $denied;
        }
        return $this->attempt(function () {
            return $this->model()->listReturns($this->context(), array(
                'search' => (string) $this->request->getGet('search'),
                'return_status' => (string) $this->request->getGet('return_status'),
            ));
        });
    }

    public function returnDetail($id = 0)
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('returns'))) { return $denied; }
        return $this->attempt(function () use ($id) { return $this->model()->showReturn($this->context(), (int) $id); });
    }

    public function recordReturn()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('record_return'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->recordReturn($this->context(), is_array($payload) ? $payload : array());
        }, 'Return recorded. Warehouse stock was not increased.');
    }

    public function acceptReturn()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('accept_return'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->acceptReturn($this->context(), (int) ($payload['id'] ?? 0));
        });
    }

    public function extendReturn()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('accept_return'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->extendReturn($this->context(), (int) ($payload['id'] ?? 0), (string) ($payload['expected_return_on'] ?? ''), (string) ($payload['reason'] ?? ''));
        });
    }

    public function writeOff()
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('accept_return'))) {
            return $denied;
        }
        $payload = $this->request->getJSON(true);
        return $this->attempt(function () use ($payload) {
            return $this->model()->writeOff($this->context(), (int) ($payload['id'] ?? 0));
        });
    }

    public function printChallan($id = 0)
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('challans'))) {
            return $denied;
        }
        try {
            $detail = $this->model()->markPrinted($this->context(), 'challan', (int) $id);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
        return $this->response->setContentType('text/html')->setBody($this->challanHtml($detail));
    }

    public function pdfChallan($id = 0)
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('challans'))) {
            return $denied;
        }
        try {
            $detail = $this->model()->markPrinted($this->context(), 'challan', (int) $id);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
        return $this->pdfResponse($this->challanText($detail), 'A4', (string) $detail['challan']['challan_no'] . '.pdf');
    }

    public function printPass($id = 0)
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('passes'))) {
            return $denied;
        }
        try {
            $detail = $this->model()->markPrinted($this->context(), 'pass', (int) $id);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
        return $this->response->setContentType('text/html')->setBody($this->passHtml($detail));
    }

    public function pdfPass($id = 0)
    {
        if ($denied = $this->guard(InventoryLogisticsAccess::keys('passes'))) {
            return $denied;
        }
        try {
            $detail = $this->model()->markPrinted($this->context(), 'pass', (int) $id);
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 422);
        }
        return $this->pdfResponse($this->passText($detail), 'A5', (string) $detail['pass']['pass_no'] . '.pdf');
    }

    private function pdfResponse(string $text, string $paper, string $name)
    {
        $pdf = new Pdf();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(12, 12, 12);
        $pdf->AddPage('P', $paper);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->MultiCell(0, 4.5, $text, 0, 'L');
        return $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')->setContentType('application/pdf')->setBody($pdf->Output($name, 'S'));
    }

    private function challanText(array $detail): string
    {
        $c = $detail['challan'];
        $m = $detail['movement'];
        $lines = "Item | Code | Qty\n";
        foreach ($detail['lines'] as $line) {
            $lines .= $line['item_name'] . ' | ' . $line['item_code'] . ' | ' . $line['handed_qty'] . "\n";
        }
        return "INTERNAL MATERIAL CHALLAN\nNot a tax invoice and not an e-way bill.\n\n"
            . $c['challan_no'] . '  Date ' . $c['challan_date'] . "\n"
            . 'Outward ' . ($m['outward_no'] ?? '') . "\n"
            . 'Issued to ' . ($m['receiver_name'] ?? '') . "\n"
            . 'Purpose ' . $c['business_purpose'] . '  ' . ((int) $c['returnable'] === 1 ? 'Returnable' : 'Non-returnable') . "\n"
            . ($c['expected_return_on'] ? 'Expected return ' . $c['expected_return_on'] . "\n" : '')
            . 'Transport ' . $c['transport_mode'] . ' ' . $c['carrier_name'] . ' ' . $c['vehicle_no'] . "\n"
            . 'Invoice ref ' . $c['invoice_ref'] . '  Statutory challan ' . $c['statutory_challan_ref'] . '  E-way ' . $c['eway_bill_ref'] . "\n\n"
            . $lines . "\nRemarks " . $c['remarks'] . "\n\nPrepared by ________    Authorized by ________    Received by ________\n"
            . 'Reprint count ' . (int) $c['print_count'] . ". Printing does not post stock.\n";
    }

    private function passText(array $detail): string
    {
        $p = $detail['pass'];
        $c = $detail['challan'];
        $lines = '';
        foreach ($detail['lines'] as $line) {
            $lines .= $line['item_name'] . '  ' . $line['handed_qty'] . "\n";
        }
        return "GATE PASS " . $p['pass_type'] . "\n" . $p['pass_no'] . "\n"
            . "Challan " . $c['challan_no'] . "\n"
            . "Carrier " . $p['carrier_name'] . "  Vehicle " . $p['vehicle_no'] . "\n"
            . "Status " . $p['status'] . "  Exit " . (string) $p['exited_at'] . "\n\n" . $lines
            . "\nAuthorized ________  Carrier ________  Security ________\nPrinting does not post stock.\n";
    }

    private function challanHtml(array $detail): string
    {
        return '<!doctype html><html><head><meta charset="utf-8"><title>' . htmlspecialchars((string) $detail['challan']['challan_no']) . '</title><style>body{font-family:Outfit,Arial,sans-serif;margin:24px;color:#111}h1{font-size:20px}table{width:100%;border-collapse:collapse}td,th{border:1px solid #ccc;padding:6px;font-size:12px}.note{font-size:12px;color:#555}@media print{.no-print{display:none}}</style></head><body>'
            . '<p class="note">Internal material challan. This is not a tax invoice or an e-way bill.</p><h1>' . htmlspecialchars((string) $detail['challan']['challan_no']) . '</h1><pre>'
            . htmlspecialchars($this->challanText($detail)) . '</pre><button class="no-print" onclick="window.print()">Print</button></body></html>';
    }

    private function passHtml(array $detail): string
    {
        return '<!doctype html><html><head><meta charset="utf-8"><title>' . htmlspecialchars((string) $detail['pass']['pass_no']) . '</title><style>body{font-family:Outfit,Arial,sans-serif;margin:16px;color:#111}pre{font-family:inherit;font-size:12px}@media print{.no-print{display:none}}</style></head><body><h1>Gate pass</h1><pre>'
            . htmlspecialchars($this->passText($detail)) . '</pre><button class="no-print" onclick="window.print()">Print</button></body></html>';
    }
}
