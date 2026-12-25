<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * TicketAttachmentModel
 *
 * Database-backed attachment metadata for cs_ticket_attachments.
 *
 * Security rules:
 * - ticket must belong to current brand
 * - message must belong to the same ticket and brand
 * - soft-deleted tickets/messages/attachments are ignored
 *
 * PHP 7.4.33 compatible.
 */
class TicketAttachmentModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_ticket_attachments';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = array(
        'ticket_id',
        'message_id',
        'storage_provider',
        'storage_reference',
        'dms_document_id',
        'original_file_name',
        'file_name',
        'mime_type',
        'file_size',
        'checksum_sha256',
        'uploaded_by_id'
    );

    protected $useSoftDeletes = true;

    protected $deletedField = 'deleted_at';

    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Require the currently resolved brand.
     */
    protected function requireBrandId()
    {
        $brandId = BrandContext::current()->getBrandId();

        if (!$brandId) {
            throw new \RuntimeException(
                'No Customer Support brand is currently selected.'
            );
        }

        return (int) $brandId;
    }

    /**
     * Resolve a visible ticket in the current brand.
     */
    public function getTicketByNumber($ticketNumber)
    {
        $ticketNumber = trim((string) $ticketNumber);

        if ($ticketNumber === '') {
            return null;
        }

        $row = $this->db
            ->table('cs_tickets')
            ->select(
                'id, ticket_number, workspace_id, customer_id, team_id, assigned_person_id',
                false
            )
            ->where('ticket_number', $ticketNumber)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Verify a message belongs to the supplied ticket.
     */
    public function getTicketMessage($ticketNumber, $messageId)
    {
        $messageId = (int) $messageId;

        if ($messageId <= 0) {
            return null;
        }

        $ticket = $this->getTicketByNumber($ticketNumber);

        if (!$ticket) {
            return null;
        }

        $row = $this->db
            ->table('cs_ticket_messages')
            ->select(
                'id, workspace_id, ticket_id, sender_type, sender_person_id, message_type, is_internal, source, created_at',
                false
            )
            ->where('id', $messageId)
            ->where('ticket_id', (int) $ticket['id'])
            ->where('workspace_id', (int) $ticket['workspace_id'])
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Insert attachment metadata after the physical file is stored.
     */
    public function createAttachment(
        $ticketNumber,
        $messageId,
        array $data
    ) {
        $ticket = $this->getTicketByNumber($ticketNumber);

        if (!$ticket) {
            throw new \RuntimeException(
                'Ticket was not found for attachment upload.'
            );
        }

        $message = $this->getTicketMessage(
            $ticketNumber,
            $messageId
        );

        if (!$message) {
            throw new \RuntimeException(
                'The attachment message does not belong to this ticket.'
            );
        }

        $payload = array(
            'workspace_id' => (int) $ticket['workspace_id'],
            'ticket_id' => (int) $ticket['id'],
            'message_id' => (int) $message['id'],
            'storage_provider' => isset($data['storage_provider'])
                ? (string) $data['storage_provider']
                : 'LOCAL',
            'storage_reference' => isset($data['storage_reference'])
                ? (string) $data['storage_reference']
                : null,
            'dms_document_id' => isset($data['dms_document_id'])
                ? $data['dms_document_id']
                : null,
            'original_file_name' => isset($data['original_file_name'])
                ? (string) $data['original_file_name']
                : '',
            'file_name' => isset($data['file_name'])
                ? (string) $data['file_name']
                : null,
            'mime_type' => isset($data['mime_type'])
                ? (string) $data['mime_type']
                : null,
            'file_size' => isset($data['file_size'])
                ? (int) $data['file_size']
                : null,
            'checksum_sha256' => isset($data['checksum_sha256'])
                ? (string) $data['checksum_sha256']
                : null,
            'uploaded_by_id' => isset($data['uploaded_by_id'])
                ? (string) $data['uploaded_by_id']
                : null,
            'created_at' => date('Y-m-d H:i:s')
        );

        if ($payload['original_file_name'] === '') {
            throw new \InvalidArgumentException(
                'Attachment original file name is required.'
            );
        }

        $inserted = $this->db
            ->table('cs_ticket_attachments')
            ->insert($payload);

        if (!$inserted) {
            $error = $this->db->error();

            throw new \RuntimeException(
                'Unable to save attachment metadata. '
                . (
                    isset($error['message'])
                        ? $error['message']
                        : ''
                )
            );
        }

        return (int) $this->db->insertID();
    }

    /**
     * Read all non-deleted attachments for a ticket.
     */
    public function getTicketAttachments($ticketNumber)
    {
        $ticket = $this->getTicketByNumber($ticketNumber);

        if (!$ticket) {
            return array();
        }

        return $this->db
            ->table('cs_ticket_attachments a')
            ->select(
                '
                a.id,
                a.workspace_id,
                a.ticket_id,
                a.message_id,
                a.storage_provider,
                a.storage_reference,
                a.dms_document_id,
                a.original_file_name,
                a.file_name,
                a.mime_type,
                a.file_size,
                a.checksum_sha256,
                a.uploaded_by_id,
                a.created_at,
                m.is_internal,
                m.sender_type,
                m.message_type
                ',
                false
            )
            ->join(
                'cs_ticket_messages m',
                'm.id = a.message_id '
                . 'AND m.ticket_id = a.ticket_id '
                . 'AND m.workspace_id = a.workspace_id '
                . 'AND m.deleted_at IS NULL',
                'inner'
            )
            ->where('a.ticket_id', (int) $ticket['id'])
            ->where('a.workspace_id', (int) $ticket['workspace_id'])
            ->where('a.deleted_at IS NULL', null, false)
            ->orderBy('a.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Get a single attachment for a ticket.
     */
    public function getTicketAttachment(
        $ticketNumber,
        $attachmentId
    ) {
        $attachmentId = (int) $attachmentId;

        if ($attachmentId <= 0) {
            return null;
        }

        $ticket = $this->getTicketByNumber($ticketNumber);

        if (!$ticket) {
            return null;
        }

        $row = $this->db
            ->table('cs_ticket_attachments a')
            ->select(
                '
                a.id,
                a.workspace_id,
                a.ticket_id,
                a.message_id,
                a.storage_provider,
                a.storage_reference,
                a.dms_document_id,
                a.original_file_name,
                a.file_name,
                a.mime_type,
                a.file_size,
                a.checksum_sha256,
                a.uploaded_by_id,
                a.created_at,
                m.is_internal,
                m.sender_type,
                m.message_type
                ',
                false
            )
            ->join(
                'cs_ticket_messages m',
                'm.id = a.message_id '
                . 'AND m.ticket_id = a.ticket_id '
                . 'AND m.workspace_id = a.workspace_id '
                . 'AND m.deleted_at IS NULL',
                'inner'
            )
            ->where('a.id', $attachmentId)
            ->where('a.ticket_id', (int) $ticket['id'])
            ->where('a.workspace_id', (int) $ticket['workspace_id'])
            ->where('a.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Permanently remove metadata during a failed upload rollback.
     * This method is intentionally limited to rollback use.
     */
    public function hardDeleteAttachment($attachmentId)
    {
        $attachmentId = (int) $attachmentId;

        if ($attachmentId <= 0) {
            return false;
        }

        return (bool) $this->db
            ->table('cs_ticket_attachments')
            ->where('id', $attachmentId)
            ->where('workspace_id', $this->requireWorkspaceId())
            ->delete();
    }
}
