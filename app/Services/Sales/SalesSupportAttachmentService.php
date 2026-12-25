<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Private files for native Sales support tickets.
 * Downloads go through a controller. Paths are never returned to the browser.
 */
class SalesSupportAttachmentService
{
    const MAX_FILES = 5;
    const MAX_BYTES = 10485760;

    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function ensure(): void
    {
        $this->model->db()->query("CREATE TABLE IF NOT EXISTS sales_support_attachments (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id INT UNSIGNED NOT NULL,
            message_id INT UNSIGNED NULL,
            uploaded_by_type VARCHAR(20) NOT NULL DEFAULT 'customer',
            uploaded_by_id INT UNSIGNED NULL,
            original_name VARCHAR(255) NOT NULL,
            stored_name VARCHAR(80) NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            mime_type VARCHAR(120) NOT NULL,
            file_size INT UNSIGNED NOT NULL DEFAULT 0,
            visibility VARCHAR(20) NOT NULL DEFAULT 'public',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY ticket_id (ticket_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function store(int $ticketId, ?int $messageId, string $visibility, string $byType, int $byId, $files): array
    {
        $this->ensure();
        $files = $this->actualFiles($files);
        if (!$files) {
            return array();
        }
        if (count($files) > self::MAX_FILES) {
            throw new \InvalidArgumentException('Attach up to ' . self::MAX_FILES . ' files.');
        }
        $saved = array();
        foreach ($files as $file) {
            $saved[] = $this->storeOne($ticketId, $messageId, $visibility, $byType, $byId, $file);
        }
        return $saved;
    }

    public function forTicket(int $ticketId, bool $publicOnly): array
    {
        $this->ensure();
        $b = $this->model->db()->table('sales_support_attachments')->where('ticket_id', $ticketId)->orderBy('id', 'ASC');
        if ($publicOnly) {
            $b->where('visibility', 'public');
        }
        $out = array();
        foreach ($b->get()->getResultArray() as $row) {
            $out[] = $this->dto($row);
        }
        return $out;
    }

    public function staffFile(array $ticket, int $attachmentId): array
    {
        $row = $this->requireRow($attachmentId, (int) $ticket['id']);
        return $this->readable($row);
    }

    public function customerFile(array $ticket, int $attachmentId): array
    {
        $row = $this->requireRow($attachmentId, (int) $ticket['id']);
        if ((string) $row['visibility'] !== 'public') {
            throw new \InvalidArgumentException('That file is not available.');
        }
        return $this->readable($row);
    }

    protected function requireRow(int $attachmentId, int $ticketId): array
    {
        $this->ensure();
        $row = $this->model->db()->table('sales_support_attachments')
            ->where('id', $attachmentId)
            ->where('ticket_id', $ticketId)
            ->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Attachment not found.');
        }
        return $row;
    }

    protected function dto(array $row): array
    {
        return array(
            'id' => (int) $row['id'],
            'message_id' => (int) ($row['message_id'] ?? 0),
            'name' => (string) $row['original_name'],
            'mime' => (string) $row['mime_type'],
            'size' => $this->sizeLabel((int) $row['file_size']),
            'bytes' => (int) $row['file_size'],
            'visibility' => (string) $row['visibility'] === 'internal' ? 'Internal' : 'Public',
            'at' => (string) $row['created_at'],
        );
    }

    protected function storeOne(int $ticketId, ?int $messageId, string $visibility, string $byType, int $byId, $file): array
    {
        $error = method_exists($file, 'getError') ? (int) $file->getError() : 0;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new \InvalidArgumentException('Each file must be 10 MB or smaller.');
        }
        if ($error !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('The file could not be uploaded.');
        }
        $size = method_exists($file, 'getSize') ? (int) $file->getSize() : 0;
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Each file must be 10 MB or smaller.');
        }
        $original = $this->safeName(method_exists($file, 'getClientName') ? (string) $file->getClientName() : 'file');
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $allowed = $this->allowed();
        if ($ext === '' || !isset($allowed[$ext])) {
            throw new \InvalidArgumentException('This file type is not allowed.');
        }
        $tmp = method_exists($file, 'getTempName') ? (string) $file->getTempName() : '';
        $mime = $tmp !== '' && is_file($tmp) ? (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) : '';
        if (!in_array($mime, $allowed[$ext], true)) {
            throw new \InvalidArgumentException('This file type is not allowed.');
        }
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        $relative = 'sales-support/' . $ticketId . '/' . $stored;
        $dir = WRITEPATH . 'sales-support' . DIRECTORY_SEPARATOR . $ticketId;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Support files could not be stored.');
        }
        $target = $dir . DIRECTORY_SEPARATOR . $stored;
        if (method_exists($file, 'move') && !$file->move($dir, $stored)) {
            throw new \RuntimeException('Support files could not be stored.');
        }
        if (!is_file($target)) {
            throw new \RuntimeException('Support files could not be stored.');
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_support_attachments')->insert(array(
            'ticket_id' => $ticketId,
            'message_id' => $messageId ?: null,
            'uploaded_by_type' => $byType === 'agent' ? 'agent' : 'customer',
            'uploaded_by_id' => $byId > 0 ? $byId : null,
            'original_name' => $original,
            'stored_name' => $stored,
            'file_path' => $relative,
            'mime_type' => $mime,
            'file_size' => $size,
            'visibility' => $visibility === 'internal' ? 'internal' : 'public',
            'created_at' => $now,
        ));
        $id = (int) $this->model->db()->insertID();
        return $this->dto(array(
            'id' => $id,
            'message_id' => (int) $messageId,
            'original_name' => $original,
            'mime_type' => $mime,
            'file_size' => $size,
            'visibility' => $visibility,
            'created_at' => $now,
        ));
    }

    protected function readable(array $row): array
    {
        $relative = str_replace('\\', '/', (string) $row['file_path']);
        if ($relative === '' || strpos($relative, '..') !== false || strpos($relative, 'sales-support/') !== 0) {
            throw new \RuntimeException('Attachment is not available.');
        }
        $full = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $root = realpath(WRITEPATH . 'sales-support');
        $real = realpath($full);
        $prefix = $root ? $root . DIRECTORY_SEPARATOR : '';
        if (!$root || !$real || !is_file($real) || strpos($real, $prefix) !== 0) {
            throw new \RuntimeException('Attachment is not available.');
        }
        return array(
            'path' => $real,
            'name' => $this->safeName((string) $row['original_name']),
            'mime' => (string) $row['mime_type'],
        );
    }

    protected function actualFiles($files): array
    {
        if (!is_array($files)) {
            $files = $files ? array($files) : array();
        }
        $out = array();
        foreach ($files as $file) {
            if (!is_object($file) || !method_exists($file, 'getError')) {
                continue;
            }
            if ((int) $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = $file;
        }
        return $out;
    }

    protected function allowed(): array
    {
        return array(
            'jpg' => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'png' => array('image/png'),
            'webp' => array('image/webp'),
            'gif' => array('image/gif'),
            'pdf' => array('application/pdf'),
            'txt' => array('text/plain'),
            'log' => array('text/plain', 'application/octet-stream'),
            'csv' => array('text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'),
        );
    }

    protected function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^A-Za-z0-9._ -]/', '', $name);
        $name = trim((string) $name);
        return $name !== '' ? substr($name, 0, 180) : 'file';
    }

    protected function sizeLabel(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024) . ' KB';
        }
        return $bytes . ' B';
    }
}
