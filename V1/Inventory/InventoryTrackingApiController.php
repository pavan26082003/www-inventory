<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;
use App\Models\Inventory\InventoryTrackingModel;

class InventoryTrackingApiController extends InventoryBaseController
{
    protected function model(): InventoryTrackingModel
    {
        return new InventoryTrackingModel();
    }

    protected function requireInventoryAccess()
    {
        $context = $this->getInventoryContext();

        if (isset($context['can_access']) && !$context['can_access']) {
            return $this->inventoryJsonError('You do not have access to Inventory.', 403);
        }

        return null;
    }

    protected function filters(): array
    {
        return array(
            'search' => (string) $this->request->getGet('search'),
            'warehouse_id' => (int) ($this->request->getGet('warehouse_id') ?: 0),
            'stock_branch_id' => (int) ($this->request->getGet('stock_branch_id') ?: 0),
            'item_id' => (int) ($this->request->getGet('item_id') ?: 0),
            'batch_id' => (int) ($this->request->getGet('batch_id') ?: 0),
            'status' => (string) $this->request->getGet('status'),
            'type' => (string) $this->request->getGet('type'),
            'code' => (string) $this->request->getGet('code'),
            'ageing' => (string) $this->request->getGet('ageing'),
        );
    }

    protected function payload(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    public function bootstrap()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getBootstrap($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function dropdowns()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess($this->model()->getDropdowns($this->getInventoryContext()));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function batches()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $model = $this->model();
            $context = $this->getInventoryContext();
            $filters = $this->filters();

            return $this->inventoryJsonSuccess(array(
                'meta' => array(
                    'tracking_version' => 'batches_v6_ageing_lifecycle',
                    'brand_id' => isset($context['brand_id']) ? (int) $context['brand_id'] : 1,
                    'branch_id' => isset($context['branch_id']) ? (int) $context['branch_id'] : 0,
                    'note' => 'Rows are always brand-scoped. Branch filter can show all branches of the same brand or one selected branch.',
                ),
                'summary' => $model->getBatchSummary($context, $filters),
                'dropdowns' => $model->getDropdowns($context),
                'rows' => $model->getBatches($context, $filters),
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveBatch()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveBatch($this->getInventoryContext(), $this->payload()),
                'Batch saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function toggleBatch()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->toggleBatch($this->getInventoryContext(), $this->payload()),
                'Batch status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function serialNumbers()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $model = $this->model();
            $context = $this->getInventoryContext();
            $filters = $this->filters();

            return $this->inventoryJsonSuccess(array(
                'meta' => array(
                    'tracking_version' => 'serial_numbers_v1_brand_safe_branch_filter',
                    'brand_id' => isset($context['brand_id']) ? (int) $context['brand_id'] : 1,
                    'branch_id' => isset($context['branch_id']) ? (int) $context['branch_id'] : 0,
                    'note' => 'Serial rows are always brand-scoped. Branch filter uses stock balance linkage when available.',
                ),
                'summary' => $model->getSerialSummary($context, $filters),
                'dropdowns' => $model->getDropdowns($context),
                'rows' => $model->getSerials($context, $filters),
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }


    public function expiryWarranty()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $model = $this->model();
            $context = $this->getInventoryContext();
            $filters = $this->filters();

            return $this->inventoryJsonSuccess(array(
                'meta' => array(
                    'tracking_version' => 'expiry_warranty_v2_ageing_lifecycle_brand_safe_branch_filter',
                    'brand_id' => isset($context['brand_id']) ? (int) $context['brand_id'] : 1,
                    'branch_id' => isset($context['branch_id']) ? (int) $context['branch_id'] : 0,
                    'note' => 'Expiry and warranty rows include lifecycle ageing risk, movement age and branch-safe traceability.',
                ),
                'summary' => $model->getExpiryWarrantySummary($context, $filters),
                'dropdowns' => $model->getDropdowns($context),
                'rows' => $model->getExpiryWarrantyRows($context, $filters),
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }


    public function barcodeLabels()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $model = $this->model();
            $context = $this->getInventoryContext();
            $filters = $this->filters();

            return $this->inventoryJsonSuccess(array(
                'meta' => array(
                    'tracking_version' => 'barcode_labels_v1_brand_safe_branch_filter',
                    'brand_id' => isset($context['brand_id']) ? (int) $context['brand_id'] : 1,
                    'branch_id' => isset($context['branch_id']) ? (int) $context['branch_id'] : 0,
                    'note' => 'Barcode rows are always brand-scoped. Branch filter can show all branches of the same brand or one selected branch.',
                ),
                'summary' => $model->getBarcodeSummary($context, $filters),
                'dropdowns' => $model->getDropdowns($context),
                'rows' => $model->getBarcodeLabels($context, $filters),
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveBarcodeLabel()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveBarcodeLabel($this->getInventoryContext(), $this->payload()),
                'Barcode label saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function toggleBarcodeLabel()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->toggleBarcodeLabel($this->getInventoryContext(), $this->payload()),
                'Barcode status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function printBarcodeLabel()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->markBarcodePrinted($this->getInventoryContext(), $this->payload()),
                'Barcode print count updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }


    public function rfidTags()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            $model = $this->model();
            $context = $this->getInventoryContext();
            $filters = $this->filters();

            return $this->inventoryJsonSuccess(array(
                'meta' => array(
                    'tracking_version' => 'rfid_tags_v1_brand_safe_branch_filter',
                    'brand_id' => isset($context['brand_id']) ? (int) $context['brand_id'] : 1,
                    'branch_id' => isset($context['branch_id']) ? (int) $context['branch_id'] : 0,
                    'note' => 'RFID rows are always brand-scoped. Branch filter can show all branches of the same brand or one selected branch.',
                ),
                'summary' => $model->getRfidSummary($context, $filters),
                'dropdowns' => $model->getDropdowns($context),
                'rows' => $model->getRfidTags($context, $filters),
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveRfidTag()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveRfidTag($this->getInventoryContext(), $this->payload()),
                'RFID tag saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function toggleRfidTag()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->toggleRfidTag($this->getInventoryContext(), $this->payload()),
                'RFID status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function scanLookup()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }
        $error = $this->requireInventoryPermission(
            array('inventory.item_lookup.view', 'inventory.tracking.view'),
            'Item Lookup permission is required.'
        );
        if ($error) {
            return $error;
        }

        try {
            $model = $this->model();
            $context = $this->getInventoryContext();
            $filters = $this->filters();

            return $this->inventoryJsonSuccess(array(
                'meta' => array(
                    'tracking_version' => 'scan_lookup_v1_brand_safe_scanner_ready',
                    'brand_id' => isset($context['brand_id']) ? (int) $context['brand_id'] : 1,
                    'branch_id' => isset($context['branch_id']) ? (int) $context['branch_id'] : 0,
                    'note' => 'Scan lookup is brand-scoped. Branch filter limits stock location results inside the same brand.',
                ),
                'summary' => $model->getScanLookupSummary($context, $filters),
                'dropdowns' => $model->getDropdowns($context),
                'result' => $model->lookupScanCode($context, $filters),
                'rows' => $model->getScanLookupRecent($context, $filters),
            ));
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 500);
        }
    }

    public function saveSerial()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->saveSerial($this->getInventoryContext(), $this->payload()),
                'Serial number saved.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

    public function toggleSerial()
    {
        $error = $this->requireInventoryAccess();
        if ($error) {
            return $error;
        }

        try {
            return $this->inventoryJsonSuccess(
                $this->model()->toggleSerial($this->getInventoryContext(), $this->payload()),
                'Serial status updated.'
            );
        } catch (\Throwable $e) {
            return $this->inventoryJsonError($e->getMessage(), 400);
        }
    }

}
