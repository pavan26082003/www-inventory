<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesEmailTemplateService;

class SalesEmailTemplateApiController extends SalesBaseController
{
    public function index()
    {
        try {
            $event = (string) ($this->request->getGet('event') ?? '');
            return $this->salesJsonSuccess((new SalesEmailTemplateService())->list($this->getSalesContext(), $event));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function save()
    {
        try {
            return $this->salesJsonSuccess((new SalesEmailTemplateService())->save($this->getSalesContext(), $this->salesPayload()), 'Email template saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function import()
    {
        try {
            return $this->salesJsonSuccess((new SalesEmailTemplateService())->importBulk($this->getSalesContext(), $this->salesPayload()), 'Email templates imported.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function apply()
    {
        try {
            $payload = $this->salesPayload();
            $id = (int) ($payload['id'] ?? ($payload['template_id'] ?? 0));
            return $this->salesJsonSuccess((new SalesEmailTemplateService())->applyDefault($this->getSalesContext(), $id), 'This template is now used for that email.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function preview()
    {
        try {
            return $this->salesJsonSuccess((new SalesEmailTemplateService())->preview($this->getSalesContext(), $this->salesPayload()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function attach($id = 0)
    {
        try {
            $files = (new SalesEmailTemplateService())->attachUpload(
                $this->getSalesContext(),
                (int) $id,
                $this->request->getFile('file')
            );
            return $this->salesJsonSuccess(array('files' => $files), 'File attached.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function detach($id = 0, $fileId = 0)
    {
        try {
            $files = (new SalesEmailTemplateService())->removeFile($this->getSalesContext(), (int) $id, (int) $fileId);
            return $this->salesJsonSuccess(array('files' => $files), 'Attachment removed.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
