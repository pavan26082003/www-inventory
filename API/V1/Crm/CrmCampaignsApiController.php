<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\Campaigns\CampaignAudienceService;
use App\Services\Crm\Campaigns\CampaignChannelRegistry;
use App\Services\Crm\Campaigns\CampaignDispatchService;
use App\Services\Crm\CrmCampaignAnalyticsService;
use App\Services\Crm\CrmCampaignService;
use App\Services\Crm\Social\CrmInstagramPosterMediaService;

class CrmCampaignsApiController extends CrmBaseController
{
    public function index()
    {
        try {
            return $this->crmJsonSuccess((new CrmCampaignService())->list($this->getSalesContext(), $this->crmFilters()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = '')
    {
        try {
            return $this->crmJsonSuccess((new CrmCampaignService())->get($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $dto = (new CrmCampaignService())->create($this->getSalesContext(), $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Campaign created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function update($id = '')
    {
        try {
            $dto = (new CrmCampaignService())->update($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Campaign updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function status($id = '')
    {
        try {
            $payload = $this->crmPayload();
            $to = (string) ($payload['status'] ?? $payload['to'] ?? '');
            if ($to === '') {
                return $this->crmJsonError('status is required.', 422);
            }
            $dto = (new CrmCampaignService())->setStatus($this->getSalesContext(), $id, $to, $payload);
            return $this->crmJsonSuccess($dto, 'Campaign status updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function cloneCampaign($id = '')
    {
        try {
            $dto = (new CrmCampaignService())->cloneCampaign($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Campaign cloned.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function leads($id = '')
    {
        try {
            $row = (new CrmCampaignService())->resolve($this->getSalesContext(), $id);
            if (!$row) {
                return $this->crmJsonError('Campaign not found.', 404);
            }
            return $this->crmJsonSuccess(
                (new CrmCampaignAnalyticsService())->leads($this->getSalesContext(), (int) $row['id'], $this->crmFilters())
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function funnel($id = '')
    {
        try {
            $row = (new CrmCampaignService())->resolve($this->getSalesContext(), $id);
            if (!$row) {
                return $this->crmJsonError('Campaign not found.', 404);
            }
            return $this->crmJsonSuccess(
                (new CrmCampaignAnalyticsService())->funnel($this->getSalesContext(), (int) $row['id'])
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function revenue($id = '')
    {
        try {
            $row = (new CrmCampaignService())->resolve($this->getSalesContext(), $id);
            if (!$row) {
                return $this->crmJsonError('Campaign not found.', 404);
            }
            return $this->crmJsonSuccess(
                (new CrmCampaignAnalyticsService())->revenue($this->getSalesContext(), (int) $row['id'])
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function attribution($id = '')
    {
        try {
            $row = (new CrmCampaignService())->resolve($this->getSalesContext(), $id);
            if (!$row) {
                return $this->crmJsonError('Campaign not found.', 404);
            }
            return $this->crmJsonSuccess(
                (new CrmCampaignAnalyticsService())->attribution($this->getSalesContext(), (int) $row['id'])
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function summary()
    {
        try {
            return $this->crmJsonSuccess((new CampaignDispatchService())->board($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function channels()
    {
        try {
            $audience = new CampaignAudienceService();
            return $this->crmJsonSuccess(array(
                'channels' => (new CampaignChannelRegistry())->list($this->getSalesContext()),
                'variable_sources' => $audience->variableSources(),
                'fields' => $audience->conditionFields(),
            ));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function templates()
    {
        try {
            return $this->crmJsonSuccess((new CampaignDispatchService())->templates($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function saveTemplate()
    {
        try {
            $dto = (new CampaignDispatchService())->saveTemplate($this->getSalesContext(), $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Template saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function segments()
    {
        try {
            return $this->crmJsonSuccess((new CampaignAudienceService())->listSegments($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function saveSegment()
    {
        try {
            $dto = (new CampaignAudienceService())->saveSegment($this->getSalesContext(), $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Segment saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function audiencePreview()
    {
        try {
            $payload = $this->crmPayload();
            $audience = isset($payload['audience']) && is_array($payload['audience']) ? $payload['audience'] : $payload;
            return $this->crmJsonSuccess((new CampaignAudienceService())->preview($this->getSalesContext(), $audience));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function instagramPoster($id = '')
    {
        try {
            $payload = $this->crmPayload();
            $image = (string) ($payload['image'] ?? '');
            if ($image === '') {
                throw new \InvalidArgumentException('The rendered poster was empty.');
            }
            $dto = (new CrmInstagramPosterMediaService())->storeForCampaign($this->getSalesContext(), $id, $image);
            return $this->crmJsonSuccess($dto, 'Poster image is ready.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function launch($id = '')
    {
        try {
            $dto = (new CampaignDispatchService())->launch($this->getSalesContext(), $id);
            return $this->crmJsonSuccess($dto, 'Campaign sent.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function schedule($id = '')
    {
        try {
            $dto = (new CampaignDispatchService())->schedule($this->getSalesContext(), $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Campaign scheduled.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function retryFailed($id = '')
    {
        try {
            $dto = (new CampaignDispatchService())->retryFailed($this->getSalesContext(), $id);
            return $this->crmJsonSuccess($dto, 'Failed recipients retried.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function stop($id = '')
    {
        try {
            $dto = (new CampaignDispatchService())->stop($this->getSalesContext(), $id);
            return $this->crmJsonSuccess($dto, 'Campaign stopped.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function recipients($id = '')
    {
        try {
            return $this->crmJsonSuccess((new CampaignDispatchService())->recipients($this->getSalesContext(), $id));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function delete($id = '')
    {
        try {
            return $this->crmJsonSuccess((new CrmCampaignService())->deleteCampaign($this->getSalesContext(), $id), 'Campaign deleted.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function performance($id = '')
    {
        try {
            $row = (new CrmCampaignService())->resolve($this->getSalesContext(), $id);
            if (!$row) {
                return $this->crmJsonError('Campaign not found.', 404);
            }
            return $this->crmJsonSuccess(
                (new CrmCampaignAnalyticsService())->performance($this->getSalesContext(), (int) $row['id'])
            );
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
