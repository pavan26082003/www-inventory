<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 15 CSAT workspace settings.
 *
 * PHP 7.4.33 compatible.
 */
class CsatModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_csat_settings';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    const TRIGGER_RESOLVED = 'RESOLVED';
    const TRIGGER_CLOSED = 'CLOSED';
    const TRIGGER_RESOLVED_OR_CLOSED = 'RESOLVED_OR_CLOSED';

    public function __construct()
    {
        parent::__construct();
    }

    public static function triggerRules()
    {
        return array(
            self::TRIGGER_RESOLVED,
            self::TRIGGER_CLOSED,
            self::TRIGGER_RESOLVED_OR_CLOSED
        );
    }

    public static function defaultRatingLabels()
    {
        return array(
            1 => 'Very Dissatisfied',
            2 => 'Dissatisfied',
            3 => 'Neutral',
            4 => 'Satisfied',
            5 => 'Very Satisfied'
        );
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        return $this->db->tableExists('cs_csat_settings')
            && $this->db->tableExists('cs_csat_surveys')
            && $this->db->tableExists('cs_csat_responses')
            && $this->db->tableExists('cs_csat_events');
    }

    public function getSettings()
    {
        if (!$this->isReady()) {
            return $this->defaultSettings();
        }

        $row = $this->db->table('cs_csat_settings')
            ->where('workspace_id', $this->brandId())
            ->get()
            ->getRowArray();

        if (!$row) {
            return $this->defaultSettings();
        }

        return $this->normalizeSettings($row);
    }

    public function saveSettings(array $data, $actorId = null)
    {
        if (!$this->isReady()) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $payload = array(
            'support_brand_id' => $this->brandId(),
            'enabled' => !empty($data['enabled']) ? 1 : 0,
            'trigger_rule' => $this->normalizeTrigger(
                isset($data['trigger_rule']) ? $data['trigger_rule'] : self::TRIGGER_RESOLVED_OR_CLOSED
            ),
            'send_delay_minutes' => max(0, min(10080, (int) (isset($data['send_delay_minutes']) ? $data['send_delay_minutes'] : 0))),
            'expires_after_days' => max(1, min(90, (int) (isset($data['expires_after_days']) ? $data['expires_after_days'] : 7))),
            'low_rating_threshold' => max(1, min(5, (int) (isset($data['low_rating_threshold']) ? $data['low_rating_threshold'] : 2))),
            'happy_min_rating' => max(3, min(5, (int) (isset($data['happy_min_rating']) ? $data['happy_min_rating'] : 4))),
            'comment_enabled' => !empty($data['comment_enabled']) ? 1 : 0,
            'thank_you_message' => $this->clip(
                isset($data['thank_you_message']) ? $data['thank_you_message'] : 'Thank you for your feedback.',
                500
            ),
            'email_delivery_enabled' => !empty($data['email_delivery_enabled']) ? 1 : 0,
            'portal_delivery_enabled' => !empty($data['portal_delivery_enabled']) ? 1 : 0,
            'updated_by' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if (!empty($data['rating_labels']) && is_array($data['rating_labels'])) {
            $payload['rating_labels_json'] = json_encode(
                $this->normalizeLabels($data['rating_labels']),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        $existing = $this->db->table('cs_csat_settings')
            ->where('workspace_id', $this->brandId())
            ->get()
            ->getRowArray();

        if ($existing) {
            return (bool) $this->db->table('cs_csat_settings')
                ->where('id', (int) $existing['id'])
                ->update($payload);
        }

        $payload['created_by'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_csat_settings')->insert($payload);

        return (int) $this->db->insertID() > 0;
    }

    public function defaultSettings()
    {
        return $this->normalizeSettings(array(
            'id' => 0,
            'support_brand_id' => $this->brandId(),
            'enabled' => 0,
            'trigger_rule' => self::TRIGGER_RESOLVED_OR_CLOSED,
            'send_delay_minutes' => 0,
            'expires_after_days' => 7,
            'low_rating_threshold' => 2,
            'happy_min_rating' => 4,
            'comment_enabled' => 1,
            'thank_you_message' => 'Thank you for your feedback.',
            'email_delivery_enabled' => 0,
            'portal_delivery_enabled' => 1,
            'rating_labels_json' => null
        ));
    }

    public function normalizeSettings(array $row)
    {
        $labels = self::defaultRatingLabels();

        if (!empty($row['rating_labels_json'])) {
            $decoded = json_decode((string) $row['rating_labels_json'], true);
            if (is_array($decoded)) {
                $labels = $this->normalizeLabels($decoded);
            }
        }

        return array(
            'id' => isset($row['id']) ? (int) $row['id'] : 0,
            'support_brand_id' => isset($row['workspace_id']) ? (int) $row['workspace_id'] : $this->brandId(),
            'enabled' => !empty($row['enabled']) ? 1 : 0,
            'trigger_rule' => $this->normalizeTrigger(
                isset($row['trigger_rule']) ? $row['trigger_rule'] : self::TRIGGER_RESOLVED_OR_CLOSED
            ),
            'send_delay_minutes' => (int) (isset($row['send_delay_minutes']) ? $row['send_delay_minutes'] : 0),
            'expires_after_days' => (int) (isset($row['expires_after_days']) ? $row['expires_after_days'] : 7),
            'low_rating_threshold' => (int) (isset($row['low_rating_threshold']) ? $row['low_rating_threshold'] : 2),
            'happy_min_rating' => (int) (isset($row['happy_min_rating']) ? $row['happy_min_rating'] : 4),
            'comment_enabled' => !empty($row['comment_enabled']) ? 1 : 0,
            'thank_you_message' => isset($row['thank_you_message']) && trim((string) $row['thank_you_message']) !== ''
                ? (string) $row['thank_you_message']
                : 'Thank you for your feedback.',
            'email_delivery_enabled' => !empty($row['email_delivery_enabled']) ? 1 : 0,
            'portal_delivery_enabled' => !empty($row['portal_delivery_enabled']) ? 1 : 0,
            'rating_labels' => $labels
        );
    }

    protected function normalizeTrigger($value)
    {
        $value = strtoupper(trim((string) $value));

        if (!in_array($value, self::triggerRules(), true)) {
            return self::TRIGGER_RESOLVED_OR_CLOSED;
        }

        return $value;
    }

    protected function normalizeLabels(array $input)
    {
        $labels = self::defaultRatingLabels();

        foreach ($labels as $rating => $default) {
            if (isset($input[$rating]) || isset($input[(string) $rating])) {
                $text = trim((string) (isset($input[$rating]) ? $input[$rating] : $input[(string) $rating]));
                if ($text !== '') {
                    $labels[$rating] = $this->clip($text, 40);
                }
            }
        }

        return $labels;
    }

    protected function clip($value, $max)
    {
        $value = trim((string) $value);

        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, (int) $max);
        }

        return substr($value, 0, (int) $max);
    }
}
