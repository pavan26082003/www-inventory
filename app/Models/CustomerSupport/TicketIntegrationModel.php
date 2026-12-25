<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Additive ticket-to-module context links.
 * PHP 7.4.33 compatible.
 */
class TicketIntegrationModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_ticket_integrations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function __construct()
    {
        parent::__construct();
    }

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    public function listForTicket($ticketPk)
    {
        if (!$this->isReady() || (int) $ticketPk <= 0) {
            return array();
        }

        return $this->db->table($this->table)
            ->where('ticket_id', (int) $ticketPk)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getPrimaryForTicket($ticketPk)
    {
        if (!$this->isReady() || (int) $ticketPk <= 0) {
            return null;
        }

        $row = $this->db->table($this->table)
            ->where('ticket_id', (int) $ticketPk)
            ->where('is_primary', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        if ($row) {
            return $row;
        }

        return $this->db->table($this->table)
            ->where('ticket_id', (int) $ticketPk)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();
    }

    public function listForTickets(array $ticketPks)
    {
        $ids = array();
        foreach ($ticketPks as $id) {
            if ((int) $id > 0) {
                $ids[] = (int) $id;
            }
        }
        $ids = array_values(array_unique($ids));
        if (!$this->isReady() || empty($ids)) {
            return array();
        }

        return $this->db->table($this->table)
            ->whereIn('ticket_id', $ids)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function listTicketsForRecord($sourceModule, $recordType, $recordId, $limit = 25, $offset = 0, $sort = 'updated_at', $direction = 'DESC')
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);
        $sortMap = array(
            'created_at' => 't.created_at',
            'updated_at' => 't.updated_at',
            'priority' => 't.priority'
        );
        $sortColumn = isset($sortMap[$sort]) ? $sortMap[$sort] : 't.updated_at';
        $direction = strtoupper((string) $direction) === 'ASC' ? 'ASC' : 'DESC';

        $builder = $this->recordLookupBuilder($sourceModule, $recordType, $recordId)
            ->select('i.*, t.ticket_number, t.subject, t.status, t.priority, t.source, t.created_at, t.updated_at, t.resolved_at');

        if ($sort === 'priority') {
            $builder->orderBy("FIELD(t.priority, 'Low', 'Medium', 'High', 'Critical')", $direction, false);
        } else {
            $builder->orderBy($sortColumn, $direction);
        }

        return $builder
            ->orderBy('t.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }

    public function countTicketsForRecord($sourceModule, $recordType, $recordId)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $row = $this->recordLookupBuilder($sourceModule, $recordType, $recordId)
            ->select('COUNT(*) AS total', false)
            ->get()
            ->getRowArray();

        return $row ? (int) $row['total'] : 0;
    }

    /**
     * @param string $sourceModule
     * @param string $recordType
     * @param string $recordId
     * @return \CodeIgniter\Database\BaseBuilder
     */
    protected function recordLookupBuilder($sourceModule, $recordType, $recordId)
    {
        $brandId = (int) BrandContext::current()->getBrandId();

        $builder = $this->db->table($this->table . ' i')
            ->join('cs_tickets t', 't.id = i.ticket_id', 'inner')
            ->where('i.source_module', (string) $sourceModule)
            ->where('i.record_type', (string) $recordType)
            ->where('i.record_id', (string) $recordId)
            ->where('t.deleted_at IS NULL', null, false);

        if ($brandId > 0) {
            $builder->where('i.workspace_id', $this->resolveWorkspaceId($brandId));
            $builder->where('t.workspace_id', $brandId);
        }

        return $builder;
    }

    public function insertContext(array $row)
    {
        try {
            $this->db->table($this->table)->insert($row);
            return (int) $this->db->insertID();
        } catch (\Throwable $e) {
            $existing = $this->findExistingLink(
                isset($row['ticket_id']) ? (int) $row['ticket_id'] : 0,
                isset($row['source_module']) ? (string) $row['source_module'] : '',
                isset($row['record_type']) ? (string) $row['record_type'] : '',
                isset($row['record_id']) ? (string) $row['record_id'] : ''
            );
            if ($existing) {
                return (int) $existing['id'];
            }
            throw $e;
        }
    }

    public function findExistingLink($ticketPk, $sourceModule, $recordType, $recordId)
    {
        if (!$this->isReady() || (int) $ticketPk <= 0) {
            return null;
        }

        return $this->db->table($this->table)
            ->where('ticket_id', (int) $ticketPk)
            ->where('source_module', (string) $sourceModule)
            ->where('record_type', (string) $recordType)
            ->where('record_id', (string) $recordId)
            ->get()
            ->getRowArray();
    }

    public function listSourceModules($brandId)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table($this->table)
            ->select('DISTINCT source_module', false)
            ->where('source_module !=', '')
            ->orderBy('source_module', 'ASC');

        if ((int) $brandId > 0) {
            $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        }

        $out = array();
        foreach ($builder->get()->getResultArray() as $row) {
            if (!empty($row['source_module'])) {
                $out[] = (string) $row['source_module'];
            }
        }

        return $out;
    }

    /**
     * Paginated integration-linked tickets for the module API list.
     * Filters are caller-whitelisted in the service layer.
     *
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function listApiTickets(array $filters, $limit = 25, $offset = 0)
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);

        $builder = $this->apiTicketBuilder($filters);
        return $builder
            ->orderBy('t.updated_at', 'DESC')
            ->orderBy('t.id', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }

    /**
     * @param array $filters
     * @return int
     */
    public function countApiTickets(array $filters)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $row = $this->apiTicketBuilder($filters, true)
            ->get()
            ->getRowArray();

        return $row ? (int) $row['total'] : 0;
    }

    /**
     * @param array $filters
     * @return \CodeIgniter\Database\BaseBuilder
     */
    protected function apiTicketBuilder(array $filters, $forCount = false)
    {
        $brandId = (int) BrandContext::current()->getBrandId();

        $builder = $this->db->table($this->table . ' i')
            ->join('cs_tickets t', 't.id = i.ticket_id', 'inner')
            ->where('t.deleted_at IS NULL', null, false)
            ->where('i.is_primary', 1);

        if ($forCount) {
            $builder->select('COUNT(DISTINCT t.id) AS total', false);
        } else {
            $builder->select(
                'i.source_module, i.record_type, i.record_id, i.record_reference,'
                . ' t.ticket_number, t.subject, t.status, t.priority, t.source,'
                . ' t.product_id, t.created_at, t.updated_at, t.resolved_at'
            );
        }

        if ($brandId > 0) {
            $builder->where('i.workspace_id', $this->resolveWorkspaceId($brandId));
            $builder->where('t.workspace_id', $brandId);
        }

        if (!empty($filters['source_module'])) {
            $builder->where('i.source_module', (string) $filters['source_module']);
        }
        if (!empty($filters['record_type'])) {
            $builder->where('i.record_type', (string) $filters['record_type']);
        }
        if (!empty($filters['status'])) {
            $builder->where('t.status', (string) $filters['status']);
        }
        if (!empty($filters['priority'])) {
            $builder->where('t.priority', (string) $filters['priority']);
        }
        if (!empty($filters['product_id'])) {
            $builder->where('t.product_id', (int) $filters['product_id']);
        }

        return $builder;
    }
}
