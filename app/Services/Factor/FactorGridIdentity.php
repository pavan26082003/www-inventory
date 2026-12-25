<?php

namespace App\Services\Factor;

use App\Models\Factor\FactorUserModel;

/**
 * Resolves a Factor account from its GRID ID.
 * GRID is mandatory. A numeric user id is not an identity and cannot open access.
 * PHP 7.4.33 compatible.
 */
class FactorGridIdentity
{
    /** @var FactorUserModel */
    protected $users;

    public function __construct(FactorUserModel $users = null)
    {
        $this->users = $users ?: new FactorUserModel();
    }

    /**
     * @param mixed $value
     * @return string
     */
    public static function clean($value)
    {
        $parsed = self::supplied($value);
        return !empty($parsed['valid']) ? (string) $parsed['value'] : '';
    }

    /**
     * A nonempty malformed GRID stays present and invalid.
     * It must not be treated as an omitted optional value.
     *
     * @param mixed $value
     * @return array{present:bool,valid:bool,value:string,error:string}
     */
    public static function supplied($value)
    {
        if ($value === null) {
            return array('present' => false, 'valid' => true, 'value' => '', 'error' => '');
        }
        if (is_array($value) || is_object($value)) {
            return array('present' => true, 'valid' => false, 'value' => '', 'error' => 'MALFORMED_GRID');
        }
        $grid = trim((string) $value);
        if ($grid === '' || strcasecmp($grid, 'null') === 0) {
            return array('present' => false, 'valid' => true, 'value' => '', 'error' => '');
        }
        if (strlen($grid) > 100 || preg_match('/[\x00-\x1F\x7F]/', $grid)) {
            return array('present' => true, 'valid' => false, 'value' => '', 'error' => 'MALFORMED_GRID');
        }
        return array('present' => true, 'valid' => true, 'value' => $grid, 'error' => '');
    }

    /**
     * @param int $userId
     * @param string $gridId
     * @param int $actorUserId signed actor, 0 when the caller is a service key
     * @param string|null $actorGrid signed GRID claim; null when the proof has no GRID claim
     * @param bool $allowHistorical include inactive and deleted accounts
     * @return array<string,mixed>
     */
    public function resolve($userId, $gridId, $actorUserId = 0, $actorGrid = null, $allowHistorical = false)
    {
        $userId = (int) $userId;
        $actorUserId = (int) $actorUserId;
        $parsed = self::supplied($gridId);
        $failed = array(
            'ok' => false,
            'user_id' => 0,
            'grid_id' => null,
            'error_code' => 'GRID_REQUIRED',
            'message' => 'GRID ID is required. Access is blocked.',
            'row' => array(),
        );
        if (!empty($parsed['present']) && empty($parsed['valid'])) {
            $failed['error_code'] = 'MALFORMED_GRID';
            $failed['message'] = 'GRID ID is malformed.';
            return $failed;
        }
        $gridId = (string) $parsed['value'];
        if ($gridId === '') {
            return $failed;
        }
        $matches = $this->users->findByGridId($gridId, $allowHistorical);
        if (count($matches) > 1) {
            $failed['error_code'] = 'GRID_CONFLICT';
            $failed['message'] = 'GRID ID matches more than one Factor account.';
            return $failed;
        }
        if ($userId <= 0) {
            if (count($matches) !== 1) {
                $failed['error_code'] = 'UNKNOWN_GRID';
                $failed['message'] = 'Unknown GRID ID.';
                return $failed;
            }
            return $this->accept($matches[0], $actorUserId, $actorGrid);
        }
        $row = $this->users->findIdentityById($userId, $allowHistorical);
        if (empty($row['id'])) {
            $failed['error_code'] = 'UNKNOWN_USER';
            $failed['message'] = 'Unknown Factor user id.';
            return $failed;
        }
        $stored = self::clean($row['grid_id'] ?? '');
        if ($stored === '' || count($matches) !== 1 || (int) $matches[0]['id'] !== (int) $row['id'] || strcmp($stored, $gridId) !== 0) {
            $failed['error_code'] = 'GRID_MISMATCH';
            $failed['message'] = 'The numeric user id and GRID ID do not refer to the same Factor account.';
            $failed['user_id'] = (int) $row['id'];
            return $failed;
        }
        return $this->accept($row, $actorUserId, $actorGrid);
    }

    /**
     * @param array<int,int|string> $ids
     * @return array<int,array<string,mixed>>
     */
    public function mapIds(array $ids)
    {
        return $this->users->gridMap($ids);
    }

    /**
     * @param array<string,mixed> $row
     * @param int $actorUserId
     * @param string|null $actorGrid
     * @return array<string,mixed>
     */
    private function accept(array $row, $actorUserId, $actorGrid)
    {
        $id = (int) ($row['id'] ?? 0);
        $grid = self::clean($row['grid_id'] ?? '');
        if ($grid === '') {
            return array(
                'ok' => false,
                'user_id' => $id,
                'grid_id' => null,
                'error_code' => 'GRID_REQUIRED',
                'message' => 'This account has no GRID ID. Access is blocked.',
                'row' => array(),
            );
        }
        if ($actorUserId > 0 && $actorUserId !== $id) {
            return array(
                'ok' => false,
                'user_id' => $id,
                'grid_id' => $grid === '' ? null : $grid,
                'error_code' => 'ACTOR_MISMATCH',
                'message' => 'The caller cannot act as a different user.',
                'row' => array(),
            );
        }
        if ($actorGrid !== null && strcmp(self::clean($actorGrid), $grid) !== 0) {
            return array(
                'ok' => false,
                'user_id' => $id,
                'grid_id' => $grid === '' ? null : $grid,
                'error_code' => 'ACTOR_MISMATCH',
                'message' => 'The signed GRID claim does not match this Factor account.',
                'row' => array(),
            );
        }
        return array(
            'ok' => true,
            'user_id' => $id,
            'grid_id' => $grid === '' ? null : $grid,
            'error_code' => '',
            'message' => 'Factor identity resolved.',
            'row' => $row,
        );
    }
}
