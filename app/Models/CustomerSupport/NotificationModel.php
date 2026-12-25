<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 17 in-app notifications, deliveries and preferences.
 *
 * PHP 7.4.33 compatible.
 */
class NotificationModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_notifications';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function __construct()
    {
        parent::__construct();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_notifications')
            && $this->db->tableExists('cs_notification_deliveries')
            && $this->db->tableExists('cs_notification_preferences');
    }

    public function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function findByCorrelation($correlationKey)
    {
        if ($correlationKey === '' || !$this->isReady()) {
            return null;
        }

        return $this->db->table('cs_notifications')
            ->where('correlation_key', $correlationKey)
            ->get()
            ->getRowArray();
    }

    public function insertNotification(array $row)
    {
        $inserted = $this->db->table('cs_notifications')->insert($row);
        $error = $this->db->error();
        $code = isset($error['code']) ? (int) $error['code'] : 0;
        if ($inserted === false || $code !== 0) {
            $message = isset($error['message']) && $error['message'] !== ''
                ? (string) $error['message']
                : 'Unable to store the notification.';
            throw new \RuntimeException($message, $code);
        }

        return (int) $this->db->insertID();
    }

    public function insertDelivery(array $row)
    {
        $this->db->table('cs_notification_deliveries')->insert($row);
        return (int) $this->db->insertID();
    }

    public function updateDelivery($id, array $fields)
    {
        $this->db->table('cs_notification_deliveries')
            ->where('id', (int) $id)
            ->update($fields);
    }

    public function unreadCount($personId)
    {
        if (!$this->isReady() || (int) $personId <= 0) {
            return 0;
        }

        $row = $this->db->table('cs_notifications')
            ->select('COUNT(*) AS total')
            ->where('recipient_person_id', (int) $personId)
            ->where('is_read', 0)
            ->get()
            ->getRowArray();

        return $row ? (int) $row['total'] : 0;
    }

    public function listForRecipient($personId, array $filters, $limit = 30, $offset = 0)
    {
        if (!$this->isReady() || (int) $personId <= 0) {
            return array();
        }

        $builder = $this->db->table('cs_notifications')
            ->where('recipient_person_id', (int) $personId);

        if (!empty($filters['unread_only'])) {
            $builder->where('is_read', 0);
        }

        if (!empty($filters['category'])) {
            $builder->where('category', (string) $filters['category']);
        }

        if (!empty($filters['type'])) {
            $builder->where('type', (string) $filters['type']);
        }

        if (!empty($filters['q'])) {
            $q = (string) $filters['q'];
            $builder->groupStart()
                ->like('title', $q)
                ->orLike('message', $q)
                ->orLike('ticket_number', $q)
                ->groupEnd();
        }

        return $builder->orderBy('created_at', 'DESC')
            ->limit((int) $limit, (int) $offset)
            ->get()
            ->getResultArray();
    }

    public function getOwned($id, $personId)
    {
        if (!$this->isReady()) {
            return null;
        }

        return $this->db->table('cs_notifications')
            ->where('id', (int) $id)
            ->where('recipient_person_id', (int) $personId)
            ->get()
            ->getRowArray();
    }

    public function markRead($id, $personId, $isRead)
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('cs_notifications')
            ->where('id', (int) $id)
            ->where('recipient_person_id', (int) $personId)
            ->update(array(
                'is_read' => $isRead ? 1 : 0,
                'read_at' => $isRead ? $now : null
            ));
    }

    public function markAllRead($personId)
    {
        $this->db->table('cs_notifications')
            ->where('recipient_person_id', (int) $personId)
            ->where('is_read', 0)
            ->update(array(
                'is_read' => 1,
                'read_at' => date('Y-m-d H:i:s')
            ));
    }

    public function getPreference($personId, $eventKey)
    {
        if (!$this->isReady()) {
            return null;
        }

        return $this->db->table('cs_notification_preferences')
            ->where('person_id', (int) $personId)
            ->where('event_key', (string) $eventKey)
            ->get()
            ->getRowArray();
    }

    public function listPreferences($personId)
    {
        if (!$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_notification_preferences')
            ->where('person_id', (int) $personId)
            ->get()
            ->getResultArray();
    }

    public function upsertPreference(array $row)
    {
        $existing = $this->getPreference($row['person_id'], $row['event_key']);
        if ($existing) {
            $this->db->table('cs_notification_preferences')
                ->where('id', (int) $existing['id'])
                ->update($row);
            return (int) $existing['id'];
        }

        $this->db->table('cs_notification_preferences')->insert($row);
        return (int) $this->db->insertID();
    }

    public function countFailedSince($since)
    {
        if (!$this->isReady() || !$this->db->tableExists('cs_notification_deliveries')) {
            return null;
        }

        $builder = $this->db->table('cs_notification_deliveries')
            ->where('status', 'FAILED')
            ->where('failed_at >=', (string) $since);

        $brandId = $this->brandId();
        if ($brandId > 0) {
            $builder->where('workspace_id', $this->resolveWorkspaceId($brandId));
        }

        return (int) $builder->countAllResults();
    }


    public function listDeliveries($limit = 80, array $filters = array())
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_notification_deliveries d')
            ->select(
                'd.id, d.channel, d.status, d.queued_at, d.sent_at, d.failed_at,'
                . ' d.attempt_count, d.last_error, d.created_at,'
                . ' n.title, n.type, n.ticket_number, n.recipient_person_id'
            )
            ->join('cs_notifications n', 'n.id = d.notification_id', 'left');

        $channel = isset($filters['channel']) ? strtolower(trim((string) $filters['channel'])) : '';
        if (in_array($channel, array('in_app', 'email'), true)) {
            $builder->where('d.channel', $channel);
        }

        $status = isset($filters['status']) ? strtoupper(trim((string) $filters['status'])) : '';
        if (in_array($status, array('DELIVERED', 'QUEUED', 'PENDING', 'FAILED', 'SKIPPED'), true)) {
            $builder->where('d.status', $status);
        }

        $event = isset($filters['event']) ? trim((string) $filters['event']) : '';
        if ($event !== '' && preg_match('/^[A-Za-z0-9._-]{1,80}$/', $event)) {
            $builder->where('n.type', $event);
        }

        $recipient = isset($filters['recipient']) ? (int) $filters['recipient'] : 0;
        if ($recipient > 0) {
            $builder->where('n.recipient_person_id', $recipient);
        }

        $from = isset($filters['date_from']) ? trim((string) $filters['date_from']) : '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $builder->where('d.created_at >=', $from . ' 00:00:00');
        }

        $to = isset($filters['date_to']) ? trim((string) $filters['date_to']) : '';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $builder->where('d.created_at <=', $to . ' 23:59:59');
        }

        $q = isset($filters['q']) ? trim((string) $filters['q']) : '';
        if ($q !== '') {
            $builder->groupStart()
                ->like('n.title', $q)
                ->orLike('n.ticket_number', $q)
                ->orLike('d.last_error', $q)
                ->groupEnd();
        }

        return $builder->orderBy('d.id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->getResultArray();
    }

    public function findPerson($personId)
    {
        if (!$this->db->tableExists('cs_people') || (int) $personId <= 0) {
            return null;
        }

        $builder = $this->db->table('cs_people')
            ->where('id', (int) $personId)
            ->where('deleted_at IS NULL', null, false)
            ->where('status', 'Active');

        $brandId = $this->brandId();
        if ($brandId > 0) {
            $builder->groupStart()
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->orWhere('workspace_id', null)
                ->groupEnd();
        }

        return $builder->get()->getRowArray();
    }

    public function findPersonByFactorUserId($factorUserId)
    {
        $factorUserId = trim((string) $factorUserId);
        if ($factorUserId === '' || !$this->db->tableExists('cs_people')) {
            return null;
        }

        $brandId = $this->brandId();
        if ($brandId > 0) {
            $person = $this->db->table('cs_people')
                ->where('factor_user_id', $factorUserId)
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getRowArray();
            if ($person) {
                return $person;
            }
        }

        return $this->db->table('cs_people')
            ->where('factor_user_id', $factorUserId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();
    }

    public function listInternalPeople($limit = 40, $q = '')
    {
        if (!$this->db->tableExists('cs_people')) {
            return array();
        }

        $builder = $this->db->table('cs_people')
            ->select('id, display_name, work_email, factor_user_id, designation_name')
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('display_name', 'ASC')
            ->limit((int) $limit);

        $brandId = $this->brandId();
        if ($brandId > 0) {
            $builder->groupStart()
                ->where('workspace_id', $this->resolveWorkspaceId($brandId))
                ->orWhere('workspace_id IS NULL', null, false)
                ->groupEnd();
        }

        $q = trim((string) $q);
        if ($q !== '') {
            $builder->groupStart()
                ->like('display_name', $q)
                ->orLike('work_email', $q)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }

    public function peopleWithPermission($permissionKey, $limit = 25)
    {
        if (
            !$this->db->tableExists('cs_people')
            || !$this->db->tableExists('cs_user_roles')
            || !$this->db->tableExists('cs_role_permissions')
            || !$this->db->tableExists('cs_permissions')
        ) {
            return array();
        }

        $brandId = $this->brandId();

        $builder = $this->db->table('cs_people p')
            ->select('p.id, p.display_name, p.work_email, p.factor_user_id')
            ->join('cs_user_roles ur', 'ur.person_id = p.id', 'inner')
            ->join('cs_role_permissions rp', 'rp.role_id = ur.role_id', 'inner')
            ->join('cs_permissions perm', 'perm.id = rp.permission_id', 'inner')
            ->where('perm.permission_key', (string) $permissionKey)
            ->where('p.deleted_at IS NULL', null, false)
            ->groupBy('p.id, p.display_name, p.work_email, p.factor_user_id')
            ->limit((int) $limit);

        if ($brandId > 0) {
            $builder->groupStart()
                ->where('ur.workspace_id', $brandId)
                ->orWhere('ur.workspace_id IS NULL', null, false)
                ->groupEnd();
        }

        return $builder->get()->getResultArray();
    }
}
