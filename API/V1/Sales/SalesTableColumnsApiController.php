<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\TableColumnService;

/**
 * Shared table-column configuration for Sales and CRM lists.
 * PHP 7.4 compatible.
 */
class SalesTableColumnsApiController extends SalesBaseController
{
    public function index()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->board($context);
        });
    }

    public function saveAdmin()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->saveAdmin($context, $this->salesPayload());
        }, 'Table configuration saved.');
    }

    public function resetAdmin()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->resetAdmin($context, $this->salesPayload());
        }, 'Table configuration reset.');
    }

    public function savePreference()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->savePreference($context, $this->salesPayload());
        }, 'Your columns were saved.');
    }

    public function resetPreference()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->resetPreference($context, $this->salesPayload());
        }, 'Columns reset to the organisation default.');
    }

    public function addCustom()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->addCustomColumn($context, $this->salesPayload());
        }, 'Column added.');
    }

    public function removeCustom()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->removeCustomColumn($context, $this->salesPayload());
        }, 'Column removed.');
    }

    public function values()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->values($context, (string) $this->request->getGet('table'));
        });
    }

    public function saveValue()
    {
        return $this->respond(function (TableColumnService $service, array $context) {
            return $service->saveValue($context, $this->salesPayload());
        }, 'Saved.');
    }

    protected function respond(callable $work, string $message = 'Success')
    {
        try {
            $data = $work(new TableColumnService(), $this->getSalesContext());
            return $this->salesJsonSuccess($data, $message);
        } catch (\InvalidArgumentException $e) {
            return $this->salesJsonError($e->getMessage(), 400);
        } catch (\RuntimeException $e) {
            $code = (int) $e->getCode();
            if ($code < 400 || $code > 599) {
                $code = 400;
            }
            return $this->salesJsonError($e->getMessage(), $code);
        }
    }
}
