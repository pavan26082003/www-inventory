<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Models\Sales\SalesEntityService;

/**
 * Generic modules CRUD API — powers every Sales list/create/edit screen.
 */
class SalesModulesApiController extends SalesBaseController
{
    protected function service(): SalesEntityService
    {
        return new SalesEntityService();
    }

    public function catalog()
    {
        try {
            return $this->salesJsonSuccess(array(
                'modules' => $this->service()->catalogMeta(),
            ));
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function index($resource = '')
    {
        try {
            $resource = $this->normalizeResource($resource);
            $query = array(
                'q' => (string) ($this->request->getGet('q') ?? ''),
                'status' => (string) ($this->request->getGet('status') ?? ''),
            );
            return $this->salesJsonSuccess($this->service()->list($resource, $query));
        } catch (\InvalidArgumentException $e) {
            return $this->salesJsonError($e->getMessage(), 404);
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function show($resource = '', $id = 0)
    {
        try {
            $resource = $this->normalizeResource($resource);
            return $this->salesJsonSuccess($this->service()->get($resource, (int) $id));
        } catch (\InvalidArgumentException $e) {
            return $this->salesJsonError($e->getMessage(), 404);
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function create($resource = '')
    {
        try {
            $resource = $this->normalizeResource($resource);
            $payload = $this->payload();
            $item = $this->service()->create($resource, $payload);
            return $this->salesJsonSuccess($item, 'Record created.');
        } catch (\InvalidArgumentException $e) {
            return $this->salesJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function update($resource = '', $id = 0)
    {
        try {
            $resource = $this->normalizeResource($resource);
            $payload = $this->payload();
            $item = $this->service()->update($resource, (int) $id, $payload);
            return $this->salesJsonSuccess($item, 'Record updated.');
        } catch (\InvalidArgumentException $e) {
            return $this->salesJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function delete($resource = '', $id = 0)
    {
        try {
            $resource = $this->normalizeResource($resource);
            $result = $this->service()->delete($resource, (int) $id);
            return $this->salesJsonSuccess($result, 'Record deleted.');
        } catch (\InvalidArgumentException $e) {
            return $this->salesJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function getSettings($key = 'general')
    {
        try {
            return $this->salesJsonSuccess($this->service()->getSettings((string) $key));
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function saveSettings($key = 'general')
    {
        try {
            $payload = $this->payload();
            $values = isset($payload['values']) && is_array($payload['values']) ? $payload['values'] : $payload;
            return $this->salesJsonSuccess($this->service()->saveSettings((string) $key, $values), 'Settings saved.');
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    private function normalizeResource($resource): string
    {
        $resource = strtolower(trim((string) $resource));
        $resource = str_replace('_', '-', $resource);
        if ($resource === '') {
            throw new \InvalidArgumentException('Resource is required.');
        }
        return $resource;
    }

    private function payload(): array
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        return is_array($payload) ? $payload : array();
    }
}
