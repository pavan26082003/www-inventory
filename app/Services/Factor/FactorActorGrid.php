<?php

namespace App\Services\Factor;

/**
 * Resolve Factor GRID ids for audit columns on access / user_module_access.
 * PHP 7.4 compatible.
 */
class FactorActorGrid
{
    /**
     * @param int $userId
     * @return string|null
     */
    public static function forUserId($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return null;
        }
        $db = FactorConnection::mysqli();
        $stmt = $db->prepare('SELECT grid_id FROM users WHERE id = ? AND deleted = 0 LIMIT 1');
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        if (empty($row)) {
            return null;
        }
        $grid = strtoupper(trim((string) ($row['grid_id'] ?? '')));
        return $grid !== '' ? $grid : null;
    }

    /**
     * @param \mysqli|null $db
     * @return array{created:string,updated:string,uses_grid:bool}
     */
    public static function umaAuditColumns($db = null)
    {
        static $cache = null;
        if (is_array($cache)) {
            return $cache;
        }
        $db = $db ?: FactorConnection::mysqli();
        $schema = getenv('database.default.database') ?: 'factor_db2';
        $stmt = $db->prepare(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME IN (?, ?, ?, ?, ?)'
        );
        $table = 'user_module_access';
        $cols = array('created_by_grid_id', 'updated_by_grid_id', 'created_by_user_id', 'updated_by_user_id', 'grid_id');
        if (!$stmt) {
            return $cache = array(
                'created' => 'created_by_user_id',
                'updated' => 'updated_by_user_id',
                'uses_grid' => false,
                'has_row_grid' => false,
            );
        }
        $c1 = $cols[0];
        $c2 = $cols[1];
        $c3 = $cols[2];
        $c4 = $cols[3];
        $c5 = $cols[4];
        $stmt->bind_param('sssssss', $schema, $table, $c1, $c2, $c3, $c4, $c5);
        $stmt->execute();
        $res = $stmt->get_result();
        $present = array();
        while ($res && ($row = $res->fetch_assoc())) {
            $present[(string) $row['COLUMN_NAME']] = true;
        }
        $stmt->close();
        $usesGrid = !empty($present['created_by_grid_id']) && !empty($present['updated_by_grid_id']);
        return $cache = array(
            'created' => $usesGrid ? 'created_by_grid_id' : 'created_by_user_id',
            'updated' => $usesGrid ? 'updated_by_grid_id' : 'updated_by_user_id',
            'uses_grid' => $usesGrid,
            'has_row_grid' => !empty($present['grid_id']),
        );
    }
}