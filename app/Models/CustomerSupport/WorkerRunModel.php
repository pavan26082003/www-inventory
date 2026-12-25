<?php

namespace App\Models\CustomerSupport;

/**
 * Worker heartbeat / run history.
 * PHP 7.4.33 compatible.
 */
class WorkerRunModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_worker_runs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    public function insertRun(array $row)
    {
        $this->db->table($this->table)->insert($row);
        return (int) $this->db->insertID();
    }

    public function updateRun($id, array $row)
    {
        return $this->db->table($this->table)
            ->where('id', (int) $id)
            ->update($row);
    }

    public function latest($workerKey)
    {
        if (!$this->isReady()) {
            return null;
        }

        return $this->db->table($this->table)
            ->where('worker_key', (string) $workerKey)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    public function latestSuccess($workerKey)
    {
        if (!$this->isReady()) {
            return null;
        }

        return $this->db->table($this->table)
            ->where('worker_key', (string) $workerKey)
            ->whereIn('status', array('SUCCESS', 'WARNING'))
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    public function listRecent($workerKey = '', $limit = 25)
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = max(1, min(100, (int) $limit));
        $builder = $this->db->table($this->table)->orderBy('id', 'DESC')->limit($limit);
        if ($workerKey !== '') {
            $builder->where('worker_key', $workerKey);
        }

        return $builder->get()->getResultArray();
    }
}
