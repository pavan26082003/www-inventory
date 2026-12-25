<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AgentRoutingModel;

/**
 * AgentRoutingService
 *
 * Build 10E routing profile layer:
 * - presence
 * - capacity
 * - primary/additional team marker
 * - product/category/module/issue-type skills
 * - routing readiness
 *
 * PHP 7.4.33 compatible.
 */
class AgentRoutingService
{
    protected $model;
    protected $brandId;

    public function __construct($brandId = null)
    {
        $this->model = new AgentRoutingModel();
        $this->brandId = $brandId !== null && $brandId !== ''
            ? (int) $brandId
            : (int) session()->get('cs_brand_id');
    }

    public function getPresenceStatuses()
    {
        return array('Available', 'Busy', 'Away', 'Offline');
    }

    public function legacyStatusForPresence($presence)
    {
        $presence = trim((string) $presence);

        if ($presence === 'Away') {
            return 'Busy';
        }

        if (in_array($presence, array('Available', 'Busy', 'Offline'), true)) {
            return $presence;
        }

        return 'Offline';
    }

    public function getSkillOptions()
    {
        $products = $this->model->getActiveProducts($this->brandId);

        return array(
            'types' => array(
                'product' => 'Product',
                'module' => 'Module',
                'category' => 'Category',
                'issue_type' => 'Issue Type'
            ),
            'levels' => array(
                1 => 'Foundation',
                2 => 'Working',
                3 => 'Proficient',
                4 => 'Advanced',
                5 => 'Expert'
            ),
            'products' => $products
        );
    }

    public function decorateMembers(array $members)
    {
        if (empty($members)) {
            return $members;
        }

        $personIds = array();
        foreach ($members as $member) {
            if (!empty($member['person_id'])) {
                $personIds[] = (int) $member['person_id'];
            }
        }

        $workloads = $this->model->getWorkloadMap($personIds, $this->brandId);
        $skillsMap = $this->model->getSkillsMap($personIds, $this->brandId);

        foreach ($members as $index => $member) {
            $personId = !empty($member['person_id']) ? (int) $member['person_id'] : 0;
            $workload = isset($workloads[$personId])
                ? $workloads[$personId]
                : array('open_tickets' => 0, 'assigned_tickets' => 0);

            $presence = $this->resolvePresence($member);
            $maxActive = $this->resolveMaxActiveTickets($member);
            $openTickets = isset($workload['open_tickets']) ? (int) $workload['open_tickets'] : 0;
            $assignedTickets = isset($workload['assigned_tickets']) ? (int) $workload['assigned_tickets'] : 0;
            $capacityUnlimited = $maxActive === 0;
            $capacityFull = !$capacityUnlimited && $openTickets >= $maxActive;
            $remaining = $capacityUnlimited ? null : max(0, $maxActive - $openTickets);
            $capacityPercent = $capacityUnlimited || $maxActive <= 0
                ? 0
                : min(100, (int) round(($openTickets / $maxActive) * 100));

            $personActive = !isset($member['person_status'])
                || strcasecmp((string) $member['person_status'], 'Active') === 0;
            $eligible = !empty($member['eligible_for_assignment']);

            $routingReady = $personActive
                && $eligible
                && $presence === 'Available'
                && !$capacityFull;

            $manualAllowed = $personActive
                && $eligible
                && in_array($presence, array('Available', 'Busy'), true)
                && !$capacityFull;

            $skills = isset($skillsMap[$personId]) ? $skillsMap[$personId] : array();
            $expertise = $this->buildExpertiseSummary($skills, $member);

            $members[$index]['presence_status'] = $presence;
            $members[$index]['status'] = $presence;
            $members[$index]['max_active_tickets'] = $maxActive;
            $members[$index]['open_tickets'] = $openTickets;
            $members[$index]['assigned_tickets'] = $assignedTickets;
            $members[$index]['capacity_unlimited'] = $capacityUnlimited;
            $members[$index]['capacity_full'] = $capacityFull;
            $members[$index]['capacity_remaining'] = $remaining;
            $members[$index]['capacity_percent'] = $capacityPercent;
            $members[$index]['is_primary_team'] = !empty($member['is_primary_team']);
            $members[$index]['skills'] = $skills;
            $members[$index]['skill_count'] = count($skills);
            $members[$index]['expertise'] = $expertise;
            $members[$index]['routing_ready'] = $routingReady;
            $members[$index]['manual_assignment_allowed'] = $manualAllowed;
            $members[$index]['routing_block_reason'] = $this->routingBlockReason(
                $personActive,
                $eligible,
                $presence,
                $capacityFull
            );
        }

        return $members;
    }

    public function initializeMember($teamId, $memberId, $personId, array $data, $actorId = null)
    {
        $presence = isset($data['presence_status'])
            ? $this->normalizePresence($data['presence_status'])
            : 'Available';
        $maxActive = $this->normalizeCapacity(
            isset($data['max_active_tickets']) ? $data['max_active_tickets'] : 10
        );

        $isPrimary = !empty($data['is_primary_team']);
        if (!$isPrimary && !$this->model->hasPrimaryTeam($personId, $this->brandId)) {
            $isPrimary = true;
        }

        $profile = array(
            'presence_status' => $presence,
            'max_active_tickets' => $maxActive,
            'is_primary_team' => $isPrimary ? 1 : 0,
            'updated_by_id' => $actorId
        );

        $this->model->updateMemberRoutingFields($memberId, $this->brandId, $profile);

        if ($isPrimary) {
            $this->model->clearOtherPrimaryTeams($personId, $memberId, $this->brandId, $actorId);
        }

        $skills = isset($data['skills']) && is_array($data['skills'])
            ? $this->normalizeSkills($data['skills'])
            : array();

        if (!empty($skills)) {
            $this->model->replaceSkills($personId, $this->brandId, $skills, $actorId);
        }

        $this->model->logAudit(
            $this->brandId,
            $teamId,
            $memberId,
            $personId,
            'MEMBER_ROUTING_INITIALIZED',
            array(),
            array(
                'presence_status' => $presence,
                'max_active_tickets' => $maxActive,
                'is_primary_team' => $isPrimary,
                'skills' => $skills
            ),
            $actorId
        );

        return true;
    }

    public function updateMemberProfile($teamId, array $member, array $data, $actorId = null)
    {
        $memberId = isset($member['id']) ? (int) $member['id'] : 0;
        $personId = isset($member['person_id']) ? (int) $member['person_id'] : 0;

        if ($memberId <= 0 || $personId <= 0) {
            return false;
        }

        $before = array(
            'presence_status' => $this->resolvePresence($member),
            'max_active_tickets' => $this->resolveMaxActiveTickets($member),
            'is_primary_team' => !empty($member['is_primary_team'])
        );

        $update = array('updated_by_id' => $actorId);

        if (array_key_exists('presence_status', $data)) {
            $update['presence_status'] = $this->normalizePresence($data['presence_status']);
        }

        if (array_key_exists('max_active_tickets', $data)) {
            $update['max_active_tickets'] = $this->normalizeCapacity($data['max_active_tickets']);
        }

        if (array_key_exists('is_primary_team', $data)) {
            $update['is_primary_team'] = !empty($data['is_primary_team']) ? 1 : 0;
        }

        if (!$this->model->updateMemberRoutingFields($memberId, $this->brandId, $update)) {
            return false;
        }

        if (!empty($update['is_primary_team'])) {
            $this->model->clearOtherPrimaryTeams($personId, $memberId, $this->brandId, $actorId);
        }

        $skills = null;
        if (array_key_exists('skills', $data)) {
            $skills = $this->normalizeSkills(is_array($data['skills']) ? $data['skills'] : array());
            if (!$this->model->replaceSkills($personId, $this->brandId, $skills, $actorId)) {
                return false;
            }
        }

        $after = $before;
        foreach (array('presence_status', 'max_active_tickets', 'is_primary_team') as $key) {
            if (array_key_exists($key, $update)) {
                $after[$key] = $update[$key];
            }
        }
        if ($skills !== null) {
            $after['skills'] = $skills;
        }

        $this->model->logAudit(
            $this->brandId,
            $teamId,
            $memberId,
            $personId,
            'MEMBER_ROUTING_UPDATED',
            $before,
            $after,
            $actorId
        );

        return true;
    }

    public function normalizePresence($value)
    {
        $value = trim((string) $value);
        return in_array($value, $this->getPresenceStatuses(), true)
            ? $value
            : 'Offline';
    }

    public function normalizeCapacity($value)
    {
        $value = (int) $value;
        if ($value < 0) {
            return 0;
        }
        if ($value > 500) {
            return 500;
        }
        return $value;
    }

    protected function resolvePresence(array $member)
    {
        if (!empty($member['presence_status'])) {
            return $this->normalizePresence($member['presence_status']);
        }

        $legacy = isset($member['status']) ? trim((string) $member['status']) : '';
        if (in_array($legacy, $this->getPresenceStatuses(), true)) {
            return $legacy;
        }

        if ($legacy === 'Inactive') {
            return 'Offline';
        }

        return 'Available';
    }

    protected function resolveMaxActiveTickets(array $member)
    {
        if (isset($member['max_active_tickets']) && $member['max_active_tickets'] !== '') {
            return $this->normalizeCapacity($member['max_active_tickets']);
        }

        return 10;
    }

    protected function routingBlockReason($personActive, $eligible, $presence, $capacityFull)
    {
        if (!$personActive) {
            return 'Employee inactive';
        }
        if (!$eligible) {
            return 'Assignment disabled for member';
        }
        if ($presence !== 'Available') {
            return 'Presence is ' . $presence;
        }
        if ($capacityFull) {
            return 'Capacity full';
        }
        return '';
    }

    protected function buildExpertiseSummary(array $skills, array $member)
    {
        $labels = array();

        foreach ($skills as $skill) {
            $label = isset($skill['label']) ? trim((string) $skill['label']) : '';
            if ($label !== '' && !in_array($label, $labels, true)) {
                $labels[] = $label;
            }
            if (count($labels) >= 3) {
                break;
            }
        }

        if (!empty($labels)) {
            return implode(', ', $labels);
        }

        if (!empty($member['expertise'])) {
            return (string) $member['expertise'];
        }

        if (!empty($member['department'])) {
            return (string) $member['department'];
        }

        return 'General';
    }

    protected function normalizeSkills(array $skills)
    {
        $options = $this->getSkillOptions();
        $products = array();

        foreach ($options['products'] as $product) {
            if (!empty($product['id'])) {
                $products[(int) $product['id']] = $product;
            }
        }

        $allowedTypes = array('product', 'module', 'category', 'issue_type');
        $normalized = array();
        $seen = array();

        foreach ($skills as $skill) {
            if (!is_array($skill)) {
                continue;
            }

            $type = isset($skill['type']) ? strtolower(trim((string) $skill['type'])) : '';
            if (!in_array($type, $allowedTypes, true)) {
                continue;
            }

            $level = isset($skill['level']) ? (int) $skill['level'] : 3;
            $level = max(1, min(5, $level));
            $primary = !empty($skill['primary']);
            $productId = null;
            $label = '';
            $key = '';

            if ($type === 'product') {
                $productId = isset($skill['product_id']) ? (int) $skill['product_id'] : 0;
                if ($productId <= 0 || !isset($products[$productId])) {
                    continue;
                }

                $product = $products[$productId];
                $label = !empty($product['product_name'])
                    ? (string) $product['product_name']
                    : (string) $product['product_code'];
                $key = 'product:' . $productId;
            } else {
                $label = isset($skill['value']) ? trim((string) $skill['value']) : '';
                if ($label === '') {
                    continue;
                }
                if (strlen($label) > 120) {
                    $label = substr($label, 0, 120);
                }

                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $label));
                $slug = trim($slug, '-');
                if ($slug === '') {
                    continue;
                }
                $key = $type . ':' . $slug;
            }

            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $normalized[] = array(
                'type' => $type,
                'key' => $key,
                'label' => $label,
                'product_id' => $productId,
                'level' => $level,
                'primary' => $primary
            );
        }

        return $normalized;
    }
}
