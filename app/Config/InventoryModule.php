<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Inventory module settings.
 * PHP 7.4 compatible.
 */
class InventoryModule extends BaseConfig
{
    /** @var bool */
    public $developmentMode = false;

    /** @var int */
    public $developmentExternalUserId = 177;

    /** @var string */
    public $developmentEmail = 'prafulsshah@yahoo.com';

    public function __construct()
    {
        parent::__construct();

        $configured = getenv('INVENTORY_DEVELOPMENT_MODE');
        if ($configured !== false && trim((string) $configured) !== '') {
            $this->developmentMode = filter_var($configured, FILTER_VALIDATE_BOOLEAN);
        } else {
            $this->developmentMode = defined('ENVIRONMENT') && ENVIRONMENT === 'development';
        }

        $externalUserId = getenv('INVENTORY_DEVELOPMENT_EXTERNAL_USER_ID');
        if ($externalUserId !== false && filter_var($externalUserId, FILTER_VALIDATE_INT) !== false) {
            $this->developmentExternalUserId = (int) $externalUserId;
        }

        $email = getenv('INVENTORY_DEVELOPMENT_EMAIL');
        if ($email !== false && trim((string) $email) !== '') {
            $this->developmentEmail = trim((string) $email);
        }
    }
}
