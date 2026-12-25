<?php

namespace App\Models\CustomerSupport;

/**
 * Hashed customer help links. The raw token is never stored.
 * PHP 7.4.33 compatible.
 */
class CustomerHelpLinkModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_customer_help_links';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table) && $this->db->tableExists('cs_customer_help_events');
    }

    public function findByHash($hash)
    {
        $hash = strtolower(trim((string) $hash));
        if ($hash === '' || !$this->isReady()) {
            return array();
        }
        $row = $this->db->table($this->table)->where('token_hash', $hash)->get()->getRowArray();
        return $row ? $row : array();
    }

    public function findById($id)
    {
        if (!$this->isReady() || (int) $id <= 0) {
            return array();
        }
        $row = $this->db->table($this->table)->where('id', (int) $id)->get()->getRowArray();
        return $row ? $row : array();
    }

    public function findActiveForRecipient(array $scope)
    {
        if (!$this->isReady()) {
            return array();
        }
        $builder = $this->db->table($this->table)
            ->where('workspace_id', (int) (isset($scope['workspace_id']) ? $scope['workspace_id'] : (isset($scope['support_brand_id']) ? \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($scope['support_brand_id']) : 0)))
            ->where('source_module', (string) $scope['source_module'])
            ->where('record_type', (string) $scope['record_type'])
            ->where('record_id', (string) $scope['record_id'])
            ->where('purpose', (string) $scope['purpose'])
            ->where('status', 'ACTIVE');
        $userId = (int) (isset($scope['factor_user_id']) ? $scope['factor_user_id'] : 0);
        if ($userId > 0) {
            $builder->where('factor_user_id', $userId);
        } else {
            $builder->where('customer_email', (string) $scope['customer_email']);
        }
        return $builder->get()->getResultArray();
    }

    public function insertLink(array $row)
    {
        $this->db->table($this->table)->insert($row);
        return (int) $this->db->insertID();
    }

    public function markStatus($id, $status)
    {
        $update = array('status' => $status, 'updated_at' => date('Y-m-d H:i:s'));
        if ($status === 'REVOKED') {
            $update['revoked_at'] = date('Y-m-d H:i:s');
        }
        $this->db->table($this->table)->where('id', (int) $id)->update($update);
    }

    public function touch($id)
    {
        $this->db->table($this->table)->where('id', (int) $id)->update(array(
            'last_used_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ));
    }

    public function revokeForSource($brandId, $module, $recordType, $recordId)
    {
        $rows = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('source_module', (string) $module)
            ->where('record_type', (string) $recordType)
            ->where('record_id', (string) $recordId)
            ->where('status', 'ACTIVE')
            ->get()->getResultArray();
        foreach ($rows as $row) {
            $this->markStatus((int) $row['id'], 'REVOKED');
        }
        return count($rows);
    }

    public function recordEvent($linkId, $type, $tokenHash, $ipHash, $detail)
    {
        if (!$this->isReady()) {
            return;
        }
        $json = '';
        if (is_array($detail) && $detail) {
            $json = (string) json_encode($detail);
            if (strlen($json) > 500) {
                $json = substr($json, 0, 500);
            }
        }
        $this->db->table('cs_customer_help_events')->insert(array(
            'help_link_id' => $linkId > 0 ? (int) $linkId : null,
            'event_type' => (string) $type,
            'token_hash' => $tokenHash !== '' ? (string) $tokenHash : null,
            'ip_hash' => $ipHash !== '' ? (string) $ipHash : null,
            'detail_json' => $json !== '' ? $json : null,
            'created_at' => date('Y-m-d H:i:s')
        ));
    }

    public function countEvents($ipHash, $type, $since, $linkId = 0)
    {
        if (!$this->isReady()) {
            return 0;
        }
        $builder = $this->db->table('cs_customer_help_events')
            ->where('event_type', (string) $type)
            ->where('created_at >=', $since);
        if ($ipHash !== '') {
            $builder->where('ip_hash', $ipHash);
        }
        if ($linkId > 0) {
            $builder->where('help_link_id', (int) $linkId);
        }
        return (int) $builder->countAllResults();
    }

    public function findTicketEvent($linkId, $submissionKey)
    {
        if (!$this->isReady() || $submissionKey === '') {
            return array();
        }
        $rows = $this->db->table('cs_customer_help_events')
            ->where('help_link_id', (int) $linkId)
            ->where('event_type', 'TICKET_CREATED')
            ->orderBy('id', 'DESC')
            ->limit(30)
            ->get()->getResultArray();
        foreach ($rows as $row) {
            $detail = json_decode((string) $row['detail_json'], true);
            if (is_array($detail) && isset($detail['submission_key']) && $detail['submission_key'] === $submissionKey) {
                return $detail;
            }
        }
        return array();
    }
}
