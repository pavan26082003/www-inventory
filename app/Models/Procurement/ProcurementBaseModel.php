<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;
use Config\Database;
use Config\Procurement_Database;

/** Base model for Procurement DB. */
class ProcurementBaseModel extends Model
{
    public function __construct()
    {
        $cfg = new Procurement_Database();
        if ((string) $cfg->lastConnectError !== '') {
            throw new \RuntimeException(
                'Unable to connect to Procurement database. ' . $cfg->lastConnectError
                . ' Create procrument_db (or procurement_db) on this MySQL server, or set PROCUREMENT_DB_* in the server .env.'
            );
        }

        $db = Database::connect($cfg->procurement, false);

        if (empty($db) || empty($db->connID)) {
            try {
                if ($db) {
                    $db->initialize();
                }
            } catch (\Throwable $e) {
                throw new \RuntimeException(
                    'Unable to connect to Procurement database (' . (string) ($cfg->procurement['database'] ?? 'procrument_db') . '). ' . $e->getMessage()
                );
            }
        }

        if (empty($db) || empty($db->connID)) {
            throw new \RuntimeException(
                'Unable to connect to Procurement database (' . (string) ($cfg->procurement['database'] ?? 'procrument_db') . '). Check PROCUREMENT_DB_* settings for MySQL.'
            );
        }

        parent::__construct($db);
    }

    protected function brandId($user = null)
    {
        $numeric = 0;
        $factorBrand = '';
        $candidates = array();
        if (is_array($user)) {
            foreach (array('brand_id', 'brandId', 'current_brand_id', 'factor_brand_id') as $key) {
                if (isset($user[$key])) {
                    $candidates[] = (string) $user[$key];
                }
            }
        }
        try {
            $session = session();
            if ($session) {
                foreach (array('procurement_brand_id', 'brand_id', 'current_brand_id') as $key) {
                    if ($session->has($key)) {
                        $candidates[] = (string) $session->get($key);
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        foreach ($candidates as $raw) {
            $raw = strtoupper(trim($raw));
            if ($raw !== '' && preg_match('/^BR[A-Z0-9]+$/', $raw)) {
                $factorBrand = $raw;
                break;
            }
            if ((int) $raw > 0 && $numeric <= 0) {
                $numeric = (int) $raw;
            }
        }
        if ($factorBrand !== '') {
            $local = $this->localCompanyForFactorBrand($factorBrand);
            if ($local > 0) {
                return $local;
            }
        }

        return $numeric;
    }

    /**
     * Purchase orders and vendors are stored under the local company id.
     * The signed-in brand is the Factor brand code.
     *
     * @param string $factorBrand
     * @return int
     */
    protected function localCompanyForFactorBrand($factorBrand)
    {
        try {
            if (!$this->db->tableExists('procurement_tenant_factor_map')) {
                return 0;
            }
            $fields = array_map('strtolower', $this->db->getFieldNames('procurement_tenant_factor_map'));
            $column = in_array('factor_brand_id', $fields, true) ? 'factor_brand_id' : 'brand_id';
            if (!in_array($column, $fields, true)) {
                return 0;
            }
            $row = $this->db->table('procurement_tenant_factor_map')
                ->where($column, $factorBrand)
                ->where('status', 'active')
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            $companyId = (int) ($row['company_id'] ?? 0);
            if ($companyId > 0) {
                return $companyId;
            }
            if ($column !== 'brand_id') {
                return (int) ($row['brand_id'] ?? 0);
            }
        } catch (\Throwable $e) {
        }

        return 0;
    }

    protected function branchId($user = null)
    {
        if (is_array($user) && isset($user['branch_id']) && (int) $user['branch_id'] > 0) {
            return (int) $user['branch_id'];
        }

        try {
            $session = session();
            if ($session && $session->has('branch_id') && (int) $session->get('branch_id') > 0) {
                return (int) $session->get('branch_id');
            }
        } catch (\Throwable $e) {
        }

        return 0;
    }
}
