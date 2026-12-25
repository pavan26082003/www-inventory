<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\IntegrationClientModel;
use Config\CustomerSupportIntegrationModules;

/**
 * Resolves whether a source_module / application code is valid for a workspace.
 * Preserves the E-Factor catalog and accepts registered application clients.
 * PHP 7.4.33 compatible.
 */
class IntegrationSourceRegistry
{
    const KIND_CATALOG = 'catalog_module';
    const KIND_REGISTERED = 'registered_application';

    /**
     * @return array
     */
    public static function integrationTypes()
    {
        return array(
            'web_backend' => 'Web Application Backend',
            'mobile_backend' => 'Mobile Application Backend',
            'software_module' => 'Software Module',
            'external_other' => 'External System / Other Backend'
        );
    }

    /**
     * @param string $type
     * @return string
     */
    public static function normalizeIntegrationType($type)
    {
        $type = strtolower(trim((string) $type));
        $types = self::integrationTypes();
        if ($type !== '' && isset($types[$type])) {
            return $type;
        }

        return 'software_module';
    }

    /**
     * @param string $code
     * @return string
     */
    public static function normalizeCode($code)
    {
        return CustomerSupportIntegrationModules::normalize($code);
    }

    /**
     * Catalog OR an active/disabled registered client source in this brand.
     *
     * @param string $code
     * @param int|null $brandId
     * @return bool
     */
    public static function isValidSource($code, $brandId = null)
    {
        $code = self::normalizeCode($code);
        if ($code === '') {
            return false;
        }

        if (CustomerSupportIntegrationModules::isKnown($code)) {
            return true;
        }

        $brandId = $brandId !== null
            ? (int) $brandId
            : (int) BrandContext::current()->getBrandId();

        if ($brandId <= 0) {
            return false;
        }

        return self::findRegisteredSource($code, $brandId) !== null;
    }

    /**
     * @param string $code
     * @param int $brandId
     * @return array|null
     */
    public static function findRegisteredSource($code, $brandId)
    {
        $code = self::normalizeCode($code);
        $brandId = (int) $brandId;
        if ($code === '' || $brandId <= 0) {
            return null;
        }

        $model = new IntegrationClientModel();
        if (!$model->isReady()) {
            return null;
        }

        return $model->findRegisteredSource($code, $brandId);
    }

    /**
     * Build a unique application source code for a registered integration.
     *
     * @param string $name
     * @param int $brandId
     * @return string
     */
    public static function allocateApplicationCode($name, $brandId)
    {
        $base = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', trim((string) $name)));
        $base = trim($base, '_');
        if ($base === '') {
            $base = 'APP';
        }
        if (strlen($base) > 24) {
            $base = substr($base, 0, 24);
        }
        if (CustomerSupportIntegrationModules::isKnown($base)) {
            $base = 'APP_' . $base;
        }

        $candidate = $base;
        $n = 0;
        while (
            CustomerSupportIntegrationModules::isKnown($candidate)
            || self::findRegisteredSource($candidate, (int) $brandId) !== null
        ) {
            $n++;
            $suffix = '_' . $n;
            $candidate = substr($base, 0, max(1, 36 - strlen($suffix))) . $suffix;
            if ($n > 50) {
                $candidate = 'APP_' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
                break;
            }
        }

        return self::normalizeCode($candidate);
    }

    /**
     * Approved UI scopes (sensitive scopes stay unchecked by default).
     *
     * @return array
     */
    public static function approvedUiScopes()
    {
        return array(
            'tickets:create' => 'Create Ticket',
            'tickets:read' => 'Read Authorized Tickets',
            'tickets:reply' => 'Add Public Reply',
            'tickets:attachments' => 'Upload Attachments'
        );
    }

    /**
     * Sensitive scopes that remain explicitly restricted in the Add form.
     *
     * @return array
     */
    public static function restrictedScopes()
    {
        return array(
            'tickets:internal_note',
            'tickets:internal_requester',
            'help_links:issue',
            'help_links:revoke'
        );
    }
}
