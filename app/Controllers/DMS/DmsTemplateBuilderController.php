<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsTemplateBuilderModel;

/**
 * Step 17 — Template Builder / Placeholder Mapping APIs.
 * PHP 7.4.33 compatible.
 */
class DmsTemplateBuilderController extends DmsBaseController
{
    /** @var DmsTemplateBuilderModel */
    protected $builderModel;

    protected function model()
    {
        if (!$this->builderModel) {
            $this->builderModel = new DmsTemplateBuilderModel();
        }
        return $this->builderModel;
    }

    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.view', 'view_template_builder');
            if ($denied) { return $denied; }
            return $this->jsonSuccess($this->model()->data($this->filters()), 200, 'Template builder data loaded.');
        });
    }

    public function template($idOrKey = '')
    {
        return $this->safeJson(function () use ($idOrKey) {
            $denied = $this->requireDmsPermission('dms.templates.view', 'view_template');
            if ($denied) { return $denied; }
            $key = $idOrKey !== '' ? $idOrKey : (string) ($this->request->getGet('template_key') ?: $this->request->getGet('id'));
            $template = $this->model()->getTemplate($key);
            if (empty($template)) { return $this->jsonError('Template not found.', 404); }
            return $this->jsonSuccess(array('template' => $template), 200, 'Template loaded.');
        });
    }

    public function saveTemplate()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.manage', 'save_template');
            if ($denied) { return $denied; }
            $result = $this->model()->saveTemplate($this->collectPayload());
            return $this->respondModelResult($result);
        });
    }

    public function preview()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.view', 'preview_template');
            if ($denied) { return $denied; }
            $result = $this->model()->preview($this->collectPayload());
            return $this->respondModelResult($result);
        });
    }

    public function publish()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.publish', 'publish_template');
            if ($denied) { return $denied; }
            $payload = $this->collectPayload();
            $idOrKey = (string) ($payload['id'] ?? $payload['template_id'] ?? $payload['template_key'] ?? '');
            if ($idOrKey === '') { return $this->jsonError('Template id or key is required.'); }
            return $this->respondModelResult($this->model()->publish($idOrKey));
        });
    }

    public function duplicate()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.manage', 'duplicate_template');
            if ($denied) { return $denied; }
            $payload = $this->collectPayload();
            $idOrKey = (string) ($payload['id'] ?? $payload['template_id'] ?? $payload['template_key'] ?? '');
            if ($idOrKey === '') { return $this->jsonError('Template id or key is required.'); }
            return $this->respondModelResult($this->model()->duplicate($idOrKey));
        });
    }

    public function archive()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.manage', 'archive_template');
            if ($denied) { return $denied; }
            $payload = $this->collectPayload();
            $idOrKey = (string) ($payload['id'] ?? $payload['template_id'] ?? $payload['template_key'] ?? '');
            if ($idOrKey === '') { return $this->jsonError('Template id or key is required.'); }
            return $this->respondModelResult($this->model()->archive($idOrKey));
        });
    }

    public function saveMapping()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.mapping', 'save_template_placeholder_mapping');
            if ($denied) { return $denied; }
            return $this->respondModelResult($this->model()->saveMapping($this->collectPayload()));
        });
    }

    public function validateTemplate()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.manage', 'validate_template');
            if ($denied) { return $denied; }
            $payload = $this->collectPayload();
            $idOrKey = (string) ($payload['id'] ?? $payload['template_id'] ?? $payload['template_key'] ?? $this->request->getGet('template_key') ?? '');
            if ($idOrKey === '') { return $this->jsonError('Template id or key is required.'); }
            return $this->respondModelResult($this->model()->validateTemplate($idOrKey));
        });
    }

    public function history()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.view', 'view_template_history');
            if ($denied) { return $denied; }
            return $this->jsonSuccess(array('history' => $this->model()->generationHistory()), 200, 'HRMS document generation history loaded.');
        });
    }

    public function hrReadyData()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.generate', 'hr_ready_template_data');
            if ($denied) { return $denied; }
            return $this->jsonSuccess(array(
                'templates' => $this->model()->hrReadyTemplates(),
                'defaults' => $this->model()->hrReadyDefaults(),
            ), 200, 'HRMS templates loaded.');
        });
    }

    public function hrReadyPreview()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.generate', 'hr_ready_template_preview');
            if ($denied) { return $denied; }
            return $this->respondModelResult($this->model()->previewHrReady($this->collectPayload()));
        });
    }

    public function hrReadyGenerate()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.templates.generate', 'hr_ready_template_generate');
            if ($denied) { return $denied; }
            $payload = $this->collectPayload();
            $sourceModule = strtoupper(trim((string) ($payload['source_module'] ?? $payload['module_owner'] ?? 'HRMS')));
            if ($sourceModule !== 'HRMS') {
                return $this->jsonError('Only HRMS onboarding documents can be stored through this endpoint. DMS stores the final HRMS document, versions, access and audit trail.', 409);
            }
            return $this->respondModelResult($this->model()->generateHrReady($payload));
        });
    }

    protected function filters()
    {
        return array(
            'search' => trim((string) $this->request->getGet('search')),
            'module' => 'HRMS',
            'status' => trim((string) $this->request->getGet('status')),
            'document_type' => trim((string) $this->request->getGet('document_type')),
            'template_key' => trim((string) $this->request->getGet('template_key')),
        );
    }
}
