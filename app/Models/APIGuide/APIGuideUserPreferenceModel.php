<?php

namespace App\Models\APIGuide;

/**
 * Personal API Guide preferences keyed by ag_users.id.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideUserPreferenceModel extends APIGuideBaseModel
{
    public function tableReady()
    {
        if (!method_exists($this->db, 'tableExists')) {
            return true;
        }

        return (bool) $this->db->tableExists('ag_user_preferences');
    }

    public function ensureTable()
    {
        if ($this->tableReady()) {
            return true;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `ag_user_preferences` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` BIGINT UNSIGNED NOT NULL,
            `preference_key` VARCHAR(64) NOT NULL,
            `preference_value` VARCHAR(64) NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ag_user_preferences` (`user_id`, `preference_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

        try {
            $this->db->query($sql);
        } catch (\Throwable $e) {
            return false;
        }

        return $this->tableReady();
    }

    /**
     * @param int    $userId ag_users.id resolved on the server
     * @param string $key
     * @return string
     */
    public function getValue($userId, $key)
    {
        $userId = (int) $userId;
        $key = $this->cleanKey($key);

        if ($userId <= 0 || $key === '' || !$this->tableReady()) {
            return '';
        }

        $row = $this->db->table('ag_user_preferences')
            ->select('preference_value')
            ->where('user_id', $userId)
            ->where('preference_key', $key)
            ->get()
            ->getRowArray();

        if (!is_array($row)) {
            return '';
        }

        return trim((string) ($row['preference_value'] ?? ''));
    }

    /**
     * @param int    $userId
     * @param string $key
     * @param string $value
     * @return bool
     */
    public function setValue($userId, $key, $value)
    {
        $userId = (int) $userId;
        $key = $this->cleanKey($key);
        $value = trim((string) $value);

        if (
            $userId <= 0
            || $key === ''
            || $value === ''
            || strlen($value) > 64
            || !$this->ensureTable()
        ) {
            return false;
        }

        $existing = $this->db->table('ag_user_preferences')
            ->select('id')
            ->where('user_id', $userId)
            ->where('preference_key', $key)
            ->get()
            ->getRowArray();

        if (is_array($existing) && !empty($existing['id'])) {
            return (bool) $this->db->table('ag_user_preferences')
                ->where('id', (int) $existing['id'])
                ->where('user_id', $userId)
                ->update(array(
                    'preference_value' => $value,
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
        }

        return (bool) $this->db->table('ag_user_preferences')->insert(array(
            'user_id' => $userId,
            'preference_key' => $key,
            'preference_value' => $value,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    /**
     * @param int    $userId
     * @param string $key
     * @return bool
     */
    public function deleteValue($userId, $key)
    {
        $userId = (int) $userId;
        $key = $this->cleanKey($key);

        if ($userId <= 0 || $key === '' || !$this->tableReady()) {
            return $userId > 0 && $key !== '';
        }

        $this->db->table('ag_user_preferences')
            ->where('user_id', $userId)
            ->where('preference_key', $key)
            ->delete();

        return true;
    }

    /**
     * @param string $key
     * @return string
     */
    private function cleanKey($key)
    {
        $key = strtolower(trim((string) $key));

        if (!preg_match('/^[a-z0-9_]{1,64}$/', $key)) {
            return '';
        }

        return $key;
    }
}
