<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementSourcingModel;

class ProcurementSourcingController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementSourcingModel();
    }

    public function create()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            $input = $this->request->getPost();
            if (!is_array($input)) {
                $input = array();
            }

            // Support JSON body fallback
            $raw = $this->request->getBody();
            if ((empty($input['title']) || empty($input['items_json'])) && is_string($raw) && $raw !== '') {
                $json = json_decode($raw, true);
                if (is_array($json)) {
                    $input = array_merge($input, $json);
                }
            }

            return $this->jsonResult($this->model()->createSourcingRequest($this->procurementUser, $input));
        } catch (\Throwable $e) {
            return $this->jsonResult(array(
                'success' => false,
                'message' => 'Unable to create sourcing request: ' . $e->getMessage(),
            ));
        }
    }
}
