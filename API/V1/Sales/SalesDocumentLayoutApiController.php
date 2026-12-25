<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesDocumentLayoutService;

class SalesDocumentLayoutApiController extends SalesBaseController
{
    public function themes()
    {
        try {
            return $this->salesJsonSuccess((new SalesDocumentLayoutService())->listThemes($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveTheme()
    {
        try {
            return $this->salesJsonSuccess((new SalesDocumentLayoutService())->saveTheme($this->getSalesContext(), $this->salesPayload()), 'Theme saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function templates()
    {
        try {
            $entity = (string) ($this->request->getGet('entity') ?? '');
            return $this->salesJsonSuccess((new SalesDocumentLayoutService())->listTemplates($this->getSalesContext(), $entity));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function saveTemplate()
    {
        try {
            return $this->salesJsonSuccess((new SalesDocumentLayoutService())->saveTemplate($this->getSalesContext(), $this->salesPayload()), 'Template saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function apply()
    {
        try {
            return $this->salesJsonSuccess((new SalesDocumentLayoutService())->apply($this->getSalesContext(), $this->salesPayload()), 'Document look applied.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function preview()
    {
        try {
            $payload = $this->salesPayload();
            if ($this->request->getGet('entity')) {
                $payload['entity_type'] = (string) $this->request->getGet('entity');
            }
            if ($this->request->getGet('template_id')) {
                $payload['template_id'] = (int) $this->request->getGet('template_id');
            }
            if ($this->request->getGet('theme_id')) {
                $payload['theme_id'] = (int) $this->request->getGet('theme_id');
            }
            return $this->salesJsonSuccess((new SalesDocumentLayoutService())->preview($this->getSalesContext(), $payload));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
