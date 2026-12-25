<?php

namespace App\Services\Factor;

use App\Models\Factor\FactorStatutoryIdentifierModel;

/**
 * Person-level PAN / UAN / ESIC identifiers owned by Factor.
 * Employment PF/ESI applicability stays in HRMS.
 * PHP 7.4.33 compatible.
 */
class FactorStatutoryIdentityService
{
    /** @var FactorStatutoryIdentifierModel */
    protected $model;
    /** @var object */
    protected $auth;

    public function __construct(FactorStatutoryIdentifierModel $model = null, $auth = null)
    {
        $this->model = $model ?: new FactorStatutoryIdentifierModel();
        $this->auth = $auth ?: new FactorBankService();
    }

    public function getForUser($userId, $actorUserId, $brandId, $reveal = false)
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'statutory.read');
        if (empty($auth['ok'])) {
            return $auth;
        }
        if (!$this->model->tableReady()) {
            return array('ok' => false, 'message' => 'Factor statutory identity storage is not installed.', 'denial_reason' => 'storage_missing');
        }
        $row = $this->model->findByUserId((int) $userId);
        if (!$row) {
            return array(
                'ok' => true,
                'user_id' => (int) $userId,
                'identifiers' => $this->emptyIdentifiers(),
                'configured' => false,
            );
        }
        return array(
            'ok' => true,
            'user_id' => (int) $userId,
            'identifiers' => $this->present($row, (bool) $reveal),
            'configured' => true,
        );
    }

    public function saveForUser($userId, $actorUserId, $brandId, array $data)
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'statutory.manage');
        if (empty($auth['ok'])) {
            return $auth;
        }
        if (!$this->model->tableReady()) {
            return array('ok' => false, 'message' => 'Factor statutory identity storage is not installed.');
        }

        $existing = $this->model->findByUserId((int) $userId);
        $sets = array(
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by_user_id' => (int) $actorUserId,
            'created_by_user_id' => (int) $actorUserId,
        );

        if (array_key_exists('pan', $data)) {
            $packed = $this->packIdentifier((string) $data['pan'], 'pan');
            if (!empty($packed['error'])) {
                return array('ok' => false, 'message' => $packed['error']);
            }
            $sets = array_merge($sets, $packed['sets']);
        }
        if (array_key_exists('uan', $data)) {
            $packed = $this->packIdentifier((string) $data['uan'], 'uan');
            if (!empty($packed['error'])) {
                return array('ok' => false, 'message' => $packed['error']);
            }
            $sets = array_merge($sets, $packed['sets']);
        }
        if (array_key_exists('esi_number', $data) || array_key_exists('esi', $data)) {
            $raw = array_key_exists('esi_number', $data) ? $data['esi_number'] : $data['esi'];
            $packed = $this->packIdentifier((string) $raw, 'esi');
            if (!empty($packed['error'])) {
                return array('ok' => false, 'message' => $packed['error']);
            }
            $sets = array_merge($sets, $packed['sets']);
        }

        if (count($sets) <= 3 && empty($existing)) {
            return array('ok' => false, 'message' => 'No statutory identifiers were provided.');
        }

        $id = $this->model->upsert((int) $userId, $sets);
        if ($id <= 0) {
            return array('ok' => false, 'message' => 'Unable to save statutory identifiers.');
        }
        $fresh = $this->model->findByUserId((int) $userId);
        return array(
            'ok' => true,
            'user_id' => (int) $userId,
            'identifiers' => $this->present($fresh, false),
            'configured' => true,
        );
    }

    private function packIdentifier($value, $kind)
    {
        $value = trim((string) $value);
        $prefix = $kind === 'esi' ? 'esi' : $kind;
        if ($value === '') {
            return array(
                'sets' => array(
                    $prefix . '_encrypted' => null,
                    $prefix . '_hash' => null,
                    $prefix . '_last4' => null,
                ),
            );
        }
        if ($kind === 'pan') {
            $value = strtoupper($value);
            if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $value)) {
                return array('error' => 'PAN format is invalid.');
            }
        } elseif ($kind === 'uan') {
            if (!preg_match('/^[0-9]{12}$/', $value)) {
                return array('error' => 'UAN must be 12 digits.');
            }
        } else {
            $value = strtoupper($value);
            if (strlen($value) < 4 || strlen($value) > 30) {
                return array('error' => 'ESIC insurance number length is invalid.');
            }
        }
        $encrypted = FactorSensitiveCipher::encrypt($value);
        if ($encrypted === null) {
            return array('error' => 'Unable to protect the statutory identifier. Encryption is not configured.');
        }
        return array(
            'sets' => array(
                $prefix . '_encrypted' => $encrypted,
                $prefix . '_hash' => hash('sha256', $value),
                $prefix . '_last4' => substr($value, -4),
            ),
        );
    }

    private function present(array $row, $reveal)
    {
        $out = $this->emptyIdentifiers();
        foreach (array('pan', 'uan', 'esi') as $kind) {
            $last4 = (string) ($row[$kind . '_last4'] ?? '');
            $blob = $row[$kind . '_encrypted'] ?? null;
            $out[$kind . '_last4'] = $last4;
            $out[$kind . '_masked'] = $last4 !== '' ? (str_repeat('X', max(0, 8)) . $last4) : '';
            $out[$kind . '_present'] = ($blob !== null && $blob !== '') || $last4 !== '';
            if ($reveal && is_string($blob) && $blob !== '') {
                $plain = FactorSensitiveCipher::decrypt($blob);
                if ($plain !== null && $plain !== '') {
                    $out[$kind] = $plain;
                    if ($kind === 'esi') {
                        $out['esi_number'] = $plain;
                    }
                }
            }
        }
        if ($reveal && !empty($out['esi'])) {
            $out['esi_number'] = $out['esi'];
        }
        $out['sensitive_masked'] = $reveal ? 0 : 1;
        return $out;
    }

    private function emptyIdentifiers()
    {
        return array(
            'pan' => '',
            'uan' => '',
            'esi' => '',
            'esi_number' => '',
            'pan_last4' => '',
            'uan_last4' => '',
            'esi_last4' => '',
            'pan_masked' => '',
            'uan_masked' => '',
            'esi_masked' => '',
            'pan_present' => false,
            'uan_present' => false,
            'esi_present' => false,
            'sensitive_masked' => 1,
        );
    }
}
