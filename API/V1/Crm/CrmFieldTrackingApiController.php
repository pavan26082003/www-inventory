<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmFieldTrackingService;
use App\Services\Sales\SalesFieldTrackingPolicyService;

class CrmFieldTrackingApiController extends CrmBaseController
{
    public function current()
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->current($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function start()
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->start($this->getSalesContext(), $this->crmPayload()), 'Field tracking started.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function stop()
    {
        try {
            $payload = $this->crmPayload();
            $id = (int) ($payload['session_id'] ?? 0);
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->stop($this->getSalesContext(), $id), 'Field tracking stopped.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function ping()
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->ping($this->getSalesContext(), $this->crmPayload()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function alerts()
    {
        try {
            return $this->crmJsonSuccess((new SalesFieldTrackingPolicyService())->listAlerts($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function acknowledgeAlert($id = 0)
    {
        try {
            $payload = $this->crmPayload();
            $note = (string) ($payload['note'] ?? $payload['reason'] ?? '');
            return $this->crmJsonSuccess(
                (new SalesFieldTrackingPolicyService())->acknowledge($this->getSalesContext(), (int) $id, $note),
                'Stationary notice acknowledged.'
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function reviewAlert($id = 0)
    {
        try {
            $payload = $this->crmPayload();
            $note = (string) ($payload['note'] ?? '');
            return $this->crmJsonSuccess(
                (new SalesFieldTrackingPolicyService())->review($this->getSalesContext(), (int) $id, $note),
                'Stationary notice reviewed.'
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function deleteProof($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->deleteProof($this->getSalesContext(), (int) $id), 'Proof removed.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function proof()
    {
        try {
            $file = $this->request->getFile('proof') ?: $this->request->getFile('file');
            $payload = $this->crmPayload();
            if (!$payload) {
                $payload = $this->request->getPost() ?: array();
            }
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->uploadProof($this->getSalesContext(), $payload, $file), 'Proof uploaded.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function createLead()
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->createFieldLead($this->getSalesContext(), $this->crmPayload()), 'Field lead created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function report()
    {
        try {
            $filters = $this->crmFilters();
            $filters['from'] = trim((string) ($this->request->getGet('from') ?: ''));
            $filters['to'] = trim((string) ($this->request->getGet('to') ?: ''));
            $filters['user_id'] = (int) ($this->request->getGet('user_id') ?: 0);
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->report($this->getSalesContext(), $filters));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->get($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function proofFile($id = 0)
    {
        try {
            $row = (new CrmFieldTrackingService())->proofFile($this->getSalesContext(), (int) $id);
            $path = (string) $row['file_path'];
            $mime = (string) ($row['mime'] ?: 'application/octet-stream');
            return $this->response->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . basename((string) $row['file_name']) . '"')
                ->setBody(file_get_contents($path));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function createJob()
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->createJob($this->getSalesContext(), $this->crmPayload()), 'Field work assigned.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function createClaim()
    {
        try {
            $svc = new CrmFieldTrackingService();
            $context = $this->getSalesContext();
            $payload = $this->crmPayload();
            if (!$payload) {
                $payload = $this->request->getPost() ?: array();
            }
            $dto = $svc->createClaim($context, $payload);
            $files = $this->request->getFileMultiple('files');
            if (!$files) {
                $single = $this->request->getFile('files');
                $files = ($single && $single->isValid()) ? array($single) : array();
            }
            $saved = array();
            foreach ($files as $file) {
                if ($file && is_object($file) && $file->isValid()) {
                    $saved[] = $svc->addClaimFile($context, (int) $dto['id'], $file);
                }
            }
            $dto['files'] = $saved;
            return $this->crmJsonSuccess($dto, 'Expense claim submitted.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function claimFile($id = 0)
    {
        try {
            $row = (new CrmFieldTrackingService())->claimFile($this->getSalesContext(), (int) $id);
            $path = (string) $row['file_path'];
            $mime = (string) ($row['mime'] ?: 'application/octet-stream');
            $name = basename((string) ($row['original_name'] ?? $row['file_name'] ?? 'document'));
            $name = str_replace(array('"', "\r", "\n"), '', $name);
            return $this->response->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
                ->setBody(file_get_contents($path));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function updateClaim($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->updateClaim($this->getSalesContext(), (int) $id, $this->crmPayload()), 'Expense claim updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function reviewJob($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->reviewJob($this->getSalesContext(), (int) $id, $this->crmPayload()), 'Field work review saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function completeJob($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->completeJob($this->getSalesContext(), (int) $id), 'Visit marked done.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function startTravel($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->startTravel($this->getSalesContext(), (int) $id, $this->crmPayload()), 'Travel started. Maps opened to the site.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function checkIn($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->checkIn($this->getSalesContext(), (int) $id, $this->crmPayload()), 'Checked in at site.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function jobShow($id = 0)
    {
        try {
            return $this->crmJsonSuccess((new CrmFieldTrackingService())->jobWorkspaceItem($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function places()
    {
        try {
            $q = trim((string) ($this->request->getGet('q') ?: ''));
            $lat = $this->request->getGet('lat');
            $lng = $this->request->getGet('lng');
            $rows = (new CrmFieldTrackingService())->searchPlaces($this->getSalesContext(), $q, $lat, $lng);
            return $this->crmJsonSuccess(array('results' => $rows));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
