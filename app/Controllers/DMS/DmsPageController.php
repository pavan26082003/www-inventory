<?php

namespace App\Controllers\Dms;

use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Legacy DMS page loader kept for backward-compatible URLs.
 * Authentication, page visibility and data scope are enforced by DmsBaseController.
 * PHP 7.4.33 compatible.
 */
class DmsPageController extends DmsBaseController
{
    /** @var array Legacy slug to current page slug. */
    private static $legacyMap = array(
        'document-vault' => 'document-library',
        'upload-documents' => 'upload-center',
        'approvals-esign' => 'approvals',
        'sharing-access' => 'shared-documents',
        'settings-logs' => 'settings',
    );

    public function show($slug = null)
    {
        $slug = strtolower(trim((string) $slug));
        if ($slug === '') { $slug = 'dashboard'; }
        if (isset(self::$legacyMap[$slug])) { $slug = self::$legacyMap[$slug]; }

        $denied = $this->requireDmsPageAccess($slug);
        if ($denied !== null) { return $denied; }

        $viewSlug = str_replace('-', '_', $slug);
        $viewPath = APPPATH . 'Views/dms/pages/' . $viewSlug . '.php';
        if (!is_file($viewPath)) {
            throw PageNotFoundException::forPageNotFound('DMS page not found: ' . $slug);
        }

        return $this->renderPagePartial('dms/pages/' . $viewSlug, array(
            'page_slug' => $slug,
        ));
    }
}
