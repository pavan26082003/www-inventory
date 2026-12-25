<?php

namespace App\Models\CustomerSupport;

/**
 * Sanitized integration request audit.
 * PHP 7.4.33 compatible.
 */
class IntegrationRequestModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_integration_requests';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    public function insertRequest(array $row)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $this->db->table($this->table)->insert($row);
        return (int) $this->db->insertID();
    }

    public function listRecent($limit = 50, $moduleCode = '')
    {
        if (!$this->isReady()) {
            return array();
        }

        $limit = max(1, min(200, (int) $limit));
        $builder = $this->db->table($this->table)
            ->orderBy('id', 'DESC')
            ->limit($limit);

        if ($moduleCode !== '') {
            $builder->where('module_code', $moduleCode);
        }

        return $builder->get()->getResultArray();
    }

    public function countSince($clientId, $since)
    {
        if (!$this->isReady() || (int) $clientId <= 0) {
            return 0;
        }

        $row = $this->db->table($this->table)
            ->select('COUNT(*) AS total', false)
            ->where('client_id', (int) $clientId)
            ->where('created_at >=', (string) $since)
            ->get()
            ->getRowArray();

        return $row ? (int) $row['total'] : 0;
    }

    /**
     * Connection health derived from stored request logs only.
     *
     * @param int $clientId
     * @return array
     */
    public function connectionStats($clientId)
    {
        $empty = array(
            'last_success_at' => null,
            'last_failed_at' => null,
            'latest_error' => null
        );
        if (!$this->isReady() || (int) $clientId <= 0) {
            return $empty;
        }

        $success = $this->db->table($this->table)
            ->where('client_id', (int) $clientId)
            ->where('http_status >=', 200)
            ->where('http_status <', 400)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $failed = $this->db->table($this->table)
            ->where('client_id', (int) $clientId)
            ->groupStart()
                ->where('http_status <', 200)
                ->orWhere('http_status >=', 400)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $latestError = null;
        if ($failed) {
            $parts = array();
            if (!empty($failed['action'])) {
                $parts[] = (string) $failed['action'];
            }
            if (!empty($failed['http_status'])) {
                $parts[] = 'HTTP ' . (int) $failed['http_status'];
            }
            if (!empty($failed['endpoint'])) {
                $parts[] = (string) $failed['endpoint'];
            }
            $latestError = !empty($parts) ? implode(' · ', $parts) : 'Request failed';
        }

        return array(
            'last_success_at' => $success && !empty($success['created_at'])
                ? (string) $success['created_at']
                : null,
            'last_failed_at' => $failed && !empty($failed['created_at'])
                ? (string) $failed['created_at']
                : null,
            'latest_error' => $latestError
        );
    }

    /**
     * @param int $clientId
     * @param int $limit
     * @return array
     */
    public function listForClient($clientId, $limit = 50)
    {
        if (!$this->isReady() || (int) $clientId <= 0) {
            return array();
        }

        $limit = max(1, min(200, (int) $limit));
        return $this->db->table($this->table)
            ->where('client_id', (int) $clientId)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /**
     * Daily request counts for workspace clients over N days.
     *
     * @param int $brandId
     * @param int $days
     * @return array
     */
    public function dailyActivityForBrand($brandId, $days = 30)
    {
        $days = max(1, min(90, (int) $days));
        $out = array();
        $start = new \DateTime('today');
        $start->modify('-' . ($days - 1) . ' days');
        for ($i = 0; $i < $days; $i++) {
            $key = $start->format('Y-m-d');
            $out[$key] = array(
                'date' => $key,
                'label' => $start->format('M d'),
                'count' => 0
            );
            $start->modify('+1 day');
        }

        if (!$this->isReady() || (int) $brandId <= 0) {
            return array_values($out);
        }

        $since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $sql = 'SELECT DATE(r.created_at) AS day_key, COUNT(*) AS total
                  FROM cs_integration_requests r
                  INNER JOIN cs_integration_clients c ON c.id = r.client_id
                 WHERE c.workspace_id = ?
                   AND r.client_id IS NOT NULL
                   AND r.created_at >= ?
                 GROUP BY DATE(r.created_at)
                 ORDER BY day_key ASC';
        try {
            $rows = $this->db->query($sql, array((int) $brandId, $since))->getResultArray();
        } catch (\Throwable $e) {
            return array_values($out);
        }

        foreach ($rows as $row) {
            $key = isset($row['day_key']) ? (string) $row['day_key'] : '';
            if ($key !== '' && isset($out[$key])) {
                $out[$key]['count'] = isset($row['total']) ? (int) $row['total'] : 0;
            }
        }

        return array_values($out);
    }

    /**
     * Request counts by linked product for workspace clients.
     *
     * @param int $brandId
     * @param int $days
     * @return array{total:int,items:array}
     */
    public function requestsByProductForBrand($brandId, $days = 30)
    {
        $empty = array('total' => 0, 'items' => array());
        if (!$this->isReady() || (int) $brandId <= 0) {
            return $empty;
        }

        $days = max(1, min(90, (int) $days));
        $since = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));

        $sql = 'SELECT COALESCE(p.product_name, c.name, c.module_code, \'Other\') AS product_label,
                       COALESCE(p.id, 0) AS product_id,
                       COUNT(*) AS total
                  FROM cs_integration_requests r
                  INNER JOIN cs_integration_clients c ON c.id = r.client_id
                  LEFT JOIN cs_integration_client_products icp
                         ON icp.client_id = c.id
                        AND icp.workspace_id = c.workspace_id
                        AND icp.status = \'active\'
                        AND icp.deleted_at IS NULL
                  LEFT JOIN cs_products p
                         ON p.id = COALESCE(c.origin_product_id, icp.product_id)
                        AND p.deleted_at IS NULL
                 WHERE c.workspace_id = ?
                   AND r.client_id IS NOT NULL
                   AND r.created_at >= ?
                 GROUP BY product_label, product_id
                 ORDER BY total DESC
                 LIMIT 12';
        try {
            $rows = $this->db->query($sql, array((int) $brandId, $since))->getResultArray();
        } catch (\Throwable $e) {
            // origin_product_id may be absent before Build 44 — fall back without it.
            $sql2 = 'SELECT COALESCE(p.product_name, c.name, c.module_code, \'Other\') AS product_label,
                            COALESCE(p.id, 0) AS product_id,
                            COUNT(*) AS total
                       FROM cs_integration_requests r
                       INNER JOIN cs_integration_clients c ON c.id = r.client_id
                       LEFT JOIN cs_integration_client_products icp
                              ON icp.client_id = c.id
                             AND icp.workspace_id = c.workspace_id
                             AND icp.status = \'active\'
                             AND icp.deleted_at IS NULL
                       LEFT JOIN cs_products p ON p.id = icp.product_id AND p.deleted_at IS NULL
                      WHERE c.workspace_id = ?
                        AND r.client_id IS NOT NULL
                        AND r.created_at >= ?
                      GROUP BY product_label, product_id
                      ORDER BY total DESC
                      LIMIT 12';
            try {
                $rows = $this->db->query($sql2, array((int) $brandId, $since))->getResultArray();
            } catch (\Throwable $e2) {
                return $empty;
            }
        }

        $total = 0;
        $items = array();
        foreach ($rows as $row) {
            $count = isset($row['total']) ? (int) $row['total'] : 0;
            $total += $count;
            $items[] = array(
                'product_id' => isset($row['product_id']) ? (int) $row['product_id'] : 0,
                'label' => isset($row['product_label']) ? (string) $row['product_label'] : 'Other',
                'count' => $count
            );
        }

        foreach ($items as &$item) {
            $item['percent'] = $total > 0
                ? (int) round(($item['count'] / $total) * 100)
                : 0;
        }
        unset($item);

        return array('total' => $total, 'items' => $items);
    }

    /**
     * Workspace-scoped recent requests (legacy compatibility feed).
     *
     * @param int $brandId
     * @param int $limit
     * @return array
     */
    public function listRecentForBrand($brandId, $limit = 50)
    {
        if (!$this->isReady() || (int) $brandId <= 0) {
            return array();
        }

        $limit = max(1, min(200, (int) $limit));
        $sql = 'SELECT r.*
                  FROM cs_integration_requests r
                  INNER JOIN cs_integration_clients c ON c.id = r.client_id
                 WHERE c.workspace_id = ?
                 ORDER BY r.id DESC
                 LIMIT ' . (int) $limit;
        try {
            return $this->db->query($sql, array((int) $brandId))->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }
}
