<?php

namespace App\Services\CustomerSupport;

use Config\CustomerSupport_Database;

/**
 * Deletes only approved operational/audit logs.
 * Never touches tickets, messages, attachments, customers, CSAT responses or KB.
 * PHP 7.4.33 compatible.
 */
class RetentionService
{
    const BATCH = 500;

    /**
     * Hard whitelist. Never accept table names from request input.
     * Tables without a reliable company ownership column stay listed for
     * reporting only and are never deleted.
     */
    protected function targets()
    {
        $settings = new SettingsService();
        return array(
            array(
                'key' => 'notification_deliveries',
                'table' => 'cs_notification_deliveries',
                'column' => 'created_at',
                'days' => (int) $settings->get('retention', 'notification_deliveries_days', 180),
                'requires_ownership' => true
            ),
            array(
                'key' => 'worker_runs',
                'table' => 'cs_worker_runs',
                'column' => 'created_at',
                'days' => (int) $settings->get('retention', 'worker_runs_days', 90),
                'requires_ownership' => true
            ),
            array(
                'key' => 'integration_requests',
                'table' => 'cs_integration_requests',
                'column' => 'created_at',
                'days' => (int) $settings->get('retention', 'integration_requests_days', 90),
                'requires_ownership' => true
            ),
            array(
                'key' => 'automation_runs',
                'table' => 'cs_automation_runs',
                'column' => 'created_at',
                'days' => (int) $settings->get('retention', 'automation_runs_days', 180),
                'requires_ownership' => true
            ),
            array(
                'key' => 'report_runs',
                'table' => 'cs_report_runs',
                'column' => 'created_at',
                'days' => (int) $settings->get('retention', 'report_runs_days', 90),
                'requires_ownership' => true
            )
        );
    }

    public function preview()
    {
        return $this->execute(true);
    }

    public function purge()
    {
        return $this->execute(false);
    }

    /**
     * Describes retention scope without deleting rows.
     *
     * @return array
     */
    public function describe()
    {
        $workspaces = $this->eligibleWorkspaces();
        $held = array();
        $scoped = array();
        foreach ($this->targets() as $target) {
            if ($this->scopeColumn($target['table']) === '') {
                $held[] = $target['table'];
            } else {
                $scoped[] = $target['table'];
            }
        }

        return array(
            'eligible_workspaces' => count($workspaces),
            'mode' => 'ownership_required',
            'shared_tables_held' => $held,
            'brand_scoped_tables' => $scoped,
            'shared_purge_enabled' => false,
            'shared_purge_reason' => 'cs_integration_requests and cs_automation_runs have no company ownership column. Historical rows stay until ownership evidence exists.',
            'deletes' => false
        );
    }

    /**
     * @param bool $dryRun
     * @return array
     */
    protected function execute($dryRun)
    {
        $workspaces = $this->eligibleWorkspaces();
        if (empty($workspaces)) {
            return array(
                'dry_run' => $dryRun ? true : false,
                'mode' => 'no_eligible_workspace',
                'items' => array(),
                'total' => 0
            );
        }

        return $this->runCompanyScoped($dryRun, $workspaces);
    }

    /**
     * @return array
     */
    protected function eligibleWorkspaces()
    {
        return (new SupportWorkspaceService())->listEligibleWorkerWorkspaces();
    }

    /**
     * @param string $table
     * @return string
     */
    protected function scopeColumn($table)
    {
        $db = CustomerSupport_Database::ci();
        if ($db->fieldExists('support_brand_id', $table)) {
            return 'support_brand_id';
        }
        if ($table === 'cs_notification_deliveries' && $db->fieldExists('notification_id', $table) && $db->tableExists('cs_notifications') && $db->fieldExists('support_brand_id', 'cs_notifications')) {
            return 'notification_brand';
        }

        return '';
    }

    /**
     * @param bool $dryRun
     * @param array $workspaces
     * @return array
     */
    protected function runCompanyScoped($dryRun, array $workspaces)
    {
        $db = CustomerSupport_Database::ci();
        $result = array(
            'dry_run' => $dryRun ? true : false,
            'mode' => 'company_scoped',
            'items' => array(),
            'total' => 0
        );

        foreach ($workspaces as $workspace) {
            BrandContext::current()->activate($workspace);
            $brandId = (int) BrandContext::current()->getBrandId();
            foreach ($this->targets() as $target) {
                $item = array(
                    'key' => $target['key'],
                    'table' => $target['table'],
                    'days' => $target['days'],
                    'support_brand_id' => $brandId,
                    'count' => 0,
                    'deleted' => 0,
                    'skipped' => false
                );
                $scope = $this->scopeColumn($target['table']);
                if ($scope === '' || $brandId <= 0 || !$db->tableExists($target['table'])) {
                    $item['skipped'] = true;
                    $item['reason'] = 'No reliable company ownership column. Historical rows are preserved until ownership evidence exists.';
                    $result['items'][] = $item;
                    continue;
                }

                $cutoff = date('Y-m-d H:i:s', time() - ($target['days'] * 86400));
                $countBuilder = $db->table($target['table'])->where($target['column'] . ' <', $cutoff);
                $this->applyScope($countBuilder, $scope, $brandId);
                $row = $countBuilder->select('COUNT(*) AS total', false)->get()->getRowArray();
                $item['count'] = $row ? (int) $row['total'] : 0;
                $result['total'] += $item['count'];

                if (!$dryRun && $item['count'] > 0) {
                    $deleted = 0;
                    while ($deleted < $item['count']) {
                        $idBuilder = $db->table($target['table'])
                            ->select($target['table'] . '.id')
                            ->where($target['column'] . ' <', $cutoff)
                            ->orderBy($target['table'] . '.id', 'ASC')
                            ->limit(self::BATCH);
                        $this->applyScope($idBuilder, $scope, $brandId);
                        $ids = $idBuilder->get()->getResultArray();
                        if (empty($ids)) {
                            break;
                        }
                        $idList = array();
                        foreach ($ids as $idRow) {
                            $idList[] = (int) $idRow['id'];
                        }
                        $db->table($target['table'])->whereIn('id', $idList)->delete();
                        $deleted += count($idList);
                        if (count($idList) < self::BATCH) {
                            break;
                        }
                    }
                    $item['deleted'] = $deleted;
                }

                $result['items'][] = $item;
            }
        }

        return $result;
    }

    /**
     * @param object $builder
     * @param string $scope
     * @param int $brandId
     * @return void
     */
    protected function applyScope($builder, $scope, $brandId)
    {
        if ($scope === 'notification_brand') {
            $builder->where(
                'notification_id IN (SELECT id FROM cs_notifications WHERE brand_id = ' . (int) $brandId . ')',
                null,
                false
            );
            return;
        }

        $builder->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId));
    }

}
