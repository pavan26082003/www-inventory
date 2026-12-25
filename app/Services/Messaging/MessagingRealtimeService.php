<?php

namespace App\Services\Messaging;

use Config\Messaging\Realtime;

/**
 * Server-side holder for realtime client configuration.
 * Browser publishing stays persistence-first: REST commit, then protocol-v1 WS.
 *
 * PHP 7.4 compatible.
 */
class MessagingRealtimeService
{
    public function clientConfig(int $factorUserId): array
    {
        $config = Realtime::clientConfig($factorUserId);
        $columnReady = false;
        $directory = $this->gridDirectory($columnReady);
        $gridId = ($factorUserId > 0 && isset($directory[$factorUserId])) ? (string) $directory[$factorUserId] : '';
        $byGrid = array();
        foreach ($directory as $userId => $value) {
            $value = trim((string) $value);
            if ($value === '') {
                continue;
            }
            $byGrid[$value] = (int) $userId;
        }
        $config['gridId'] = $gridId;
        $config['gridDirectory'] = $byGrid;
        $config['realtimeDisabledReason'] = '';
        if (!empty($config['realtimeEnabled']) && $gridId === '') {
            $config['realtimeEnabled'] = false;
            $config['realtimeDisabledReason'] = $columnReady
                ? 'Realtime is off because this user has no grid_id on the default users table.'
                : 'Realtime is off because the default users table has no grid_id column.';
        }
        return $config;
    }

    /**
     * factor user id => grid id, from the default application database.
     *
     * @return array<int,string>
     */
    private function gridDirectory(&$columnReady): array
    {
        $columnReady = false;
        try {
            $db = \Config\Database::connect('default', false);
            $column = $db->query(
                'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
                array('users', 'grid_id')
            )->getRowArray();
            if (empty($column)) {
                return array();
            }
            $columnReady = true;
            $rows = $db->query(
                "SELECT id, grid_id FROM users WHERE grid_id IS NOT NULL AND TRIM(grid_id) <> ''"
            )->getResultArray();
            $directory = array();
            foreach ($rows as $row) {
                $userId = (int) ($row['id'] ?? 0);
                $gridId = trim((string) ($row['grid_id'] ?? ''));
                if ($userId > 0 && $gridId !== '') {
                    $directory[$userId] = $gridId;
                }
            }
            return $directory;
        } catch (\Throwable $e) {
            log_message('error', 'Messaging grid id lookup failed: ' . $e->getMessage());
            return array();
        }
    }
}
