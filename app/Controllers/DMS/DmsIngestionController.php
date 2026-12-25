<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsIngestionModel;

/**
 * DMS Step 10 email / scanner / API ingestion controller.
 * PHP 7.4.33 compatible.
 */
class DmsIngestionController extends DmsBaseController
{
    /** @var DmsIngestionModel */
    protected $ingestionModel;

    /**
     * @return DmsIngestionModel
     */
    protected function model()
    {
        if (!$this->ingestionModel) {
            $this->ingestionModel = new DmsIngestionModel();
        }
        return $this->ingestionModel;
    }

    /**
     * @return mixed
     */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.ingestion.view', 'ingestion_view');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess($this->model()->getBootstrap(), 200, 'Ingestion data loaded.');
        });
    }

    /**
     * @return mixed
     */
    public function channels()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.ingestion.view', 'ingestion_channels');
            if ($denied !== null) { return $denied; }
            return $this->jsonSuccess(array('channels' => $this->model()->getChannels()), 200, 'Ingestion channels loaded.');
        });
    }

    /**
     * Manual foundation run for email/scanner/mobile/API channels.
     *
     * @return mixed
     */
    public function run()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.ingestion.manage', 'ingestion_manage');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $channelKey = (string) ($payload['channel_key'] ?? $payload['channel'] ?? '');
            return $this->respondModelResult($this->model()->runChannel($channelKey));
        });
    }

    /**
     * Test a channel without external dependency by queuing review items.
     *
     * @return mixed
     */
    public function testChannel()
    {
        return $this->run();
    }

    /**
     * Secure API endpoint for ERP/mobile/external systems to push documents.
     * Accepts JSON metadata, form-data metadata + file, or base64 file payload.
     *
     * @return mixed
     */
    public function apiDocument()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.ingestion.manage', 'ingestion_manage');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            $file = null;
            try {
                $file = $this->request->getFile('file');
            } catch (\Throwable $e) {
                $file = null;
            }
            return $this->respondModelResult($this->model()->ingestApiDocument($payload, $file));
        });
    }

    /**
     * Alias for external documents registered by modules.
     *
     * @return mixed
     */
    public function externalDocument()
    {
        return $this->apiDocument();
    }

    /**
     * Return a failed/queued item to the review queue.
     *
     * @return mixed
     */
    public function retryItem()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.ingestion.manage', 'ingestion_manage');
            if ($denied !== null) { return $denied; }
            $payload = $this->collectPostPayload();
            return $this->respondModelResult($this->model()->retryItem((int) ($payload['item_id'] ?? 0)));
        });
    }
}
