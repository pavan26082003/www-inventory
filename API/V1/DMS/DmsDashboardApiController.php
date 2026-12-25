<?php
namespace APIs\V1\dms;

/**
 * Dashboard stats / recent documents via API only.
 * PHP 7.4 compatible.
 */
class DmsDashboardApiController extends DmsBaseApiController
{
    public function stats()
    {
        return $this->safeJson(function () {
            if ($denied = $this->guardPage('dashboard')) {
                return $denied;
            }
            $filters = $this->actorFilters(array(
                'page_slug' => 'dashboard',
                'exclude_vault' => 1,
            ));
            $stats = (new \App\Models\Dms\DmsWorkspaceModel())->getStatsOnly('dashboard', $filters);
            $stats['confidential'] = count($this->listConfidentialDocumentsForActor(100));
            return $this->jsonSuccess($stats, 200, 'Dashboard stats loaded.');
        });
    }

    public function recentDocuments()
    {
        return $this->safeJson(function () {
            if ($denied = $this->guardPage('dashboard')) {
                return $denied;
            }
            // Prefer UI mapper so security_level / document_scope are consistent.
            $items = array_slice($this->databaseDocumentsForUi(true), 0, 10);
            return $this->jsonSuccess(array('items' => $items, 'documents' => $items), 200, 'Recent documents loaded.');
        });
    }

    public function bootstrap()
    {
        return $this->safeJson(function () {
            if ($denied = $this->guardPage('dashboard')) {
                return $denied;
            }
            $docs = $this->databaseDocumentsForUi(true);
            $filters = $this->actorFilters(array(
                'page_slug' => 'dashboard',
                'exclude_vault' => 1,
            ));
            $stats = (new \App\Models\Dms\DmsWorkspaceModel())->getStatsOnly('dashboard', $filters);
            $stats['confidential'] = count($this->listConfidentialDocumentsForActor(100));
            return $this->jsonSuccess(array(
                'stats' => $stats,
                'documents' => array_slice($docs, 0, 20),
                'recent_documents' => array_slice($docs, 0, 10),
            ), 200, 'Dashboard bootstrap loaded.');
        });
    }
}
