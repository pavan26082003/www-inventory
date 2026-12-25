<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementFinanceModel;

class ProcurementFinanceController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementFinanceModel();
    }

    public function sync()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            return $this->jsonResult($this->model()->syncFinanceStatusesFromErp($this->procurementUser));
        } catch (\Throwable $e) {
            return $this->jsonResult(array(
                'success' => false,
                'message' => 'Unable to sync Finance status. Please verify the ERP database connection and try again.'
            ));
        }
    }

    public function approve($handoffId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult($this->model()->financeDecision(
            $this->procurementUser,
            (int)$handoffId,
            'approve',
            $this->request->getPost('note')
        ));
    }

    public function reject($handoffId)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult($this->model()->financeDecision(
            $this->procurementUser,
            (int)$handoffId,
            'reject',
            $this->request->getPost('note')
        ));
    }

    public function vendorAcceptPo($token)
    {
        return redirect()->to(site_url('procurement/po/vendor/portal/' . rawurlencode(trim((string) $token))));
    }

    public function vendorRejectPo($token)
    {
        $result = $this->model()->vendorPoDecision($token, 'reject');
        return $this->poDecisionPage($result, 'rejected');
    }

    private function poDecisionPage($result, $status)
    {
        $ok = !empty($result['success']);
        $title = $ok ? 'Purchase Order ' . ucfirst($status) : 'Purchase Order Link Error';
        $message = isset($result['message']) ? $result['message'] : ($ok ? 'Updated successfully.' : 'Unable to update purchase order.');
        $poNo = isset($result['data']['po_no']) ? $result['data']['po_no'] : '';

        $color = $status === 'accepted' ? '#16a34a' : '#dc2626';
        if (!$ok) {
            $color = '#334155';
        }

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title></head>' .
            '<body style="margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f7fb;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">' .
            '<div style="width:min(520px,calc(100% - 28px));background:#fff;border:1px solid #e5e7eb;border-radius:22px;box-shadow:0 18px 42px rgba(15,23,42,.1);padding:26px;text-align:center;">' .
            '<div style="width:54px;height:54px;border-radius:18px;background:' . $color . ';margin:0 auto 14px;"></div>' .
            '<h1 style="margin:0;font-size:24px;line-height:1.2;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>' .
            ($poNo !== '' ? '<p style="margin:8px 0 0;color:#64748b;font-weight:700;">PO: ' . htmlspecialchars($poNo, ENT_QUOTES, 'UTF-8') . '</p>' : '') .
            '<p style="margin:14px 0 0;color:#475569;line-height:1.7;font-weight:600;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>' .
            '<p style="margin:18px 0 0;color:#94a3b8;font-size:12px;line-height:1.6;">You can close this window.</p>' .
            '</div></body></html>';
    }
}
