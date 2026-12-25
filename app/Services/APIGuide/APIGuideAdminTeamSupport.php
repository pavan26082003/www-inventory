<?php
namespace App\Services\APIGuide;

/**
 * Admin team software catalogue helper (full API Guide modules).
 * PHP 7.4.33 compatible.
 */
class APIGuideAdminTeamSupport
{
    /** @var APIGuideAccessService */
    protected $access;
    /** @var APIGuideCatalogService */
    protected $catalog;

    public function __construct()
    {
        $this->access = new APIGuideAccessService();
        $this->catalog = new APIGuideCatalogService();
    }

    public function assignableSoftware(array $context)
    {
        if (!$this->access->canManageAdminTeam($context)) {
            return array();
        }
        $leadScoped = $this->access->isLeadDeveloperContext($context)
            && strtolower((string) ($context['api_guide_access_type'] ?? '')) !== 'admin'
            && strtolower((string) ($context['developer_catalogue_scope'] ?? '')) !== 'all';
        $allowedIds = array();
        if ($leadScoped) {
            foreach ((array) ($context['developer_module_ids'] ?? array()) as $moduleId) {
                $moduleId = (int) $moduleId;
                if ($moduleId > 0) {
                    $allowedIds[$moduleId] = true;
                }
            }
        }
        $software = array();
        $modules = $this->catalog->allModules();
        foreach ($modules as $module) {
            if (!is_array($module) || !empty($module['is_platform'])) {
                continue;
            }
            $slug = strtolower(trim((string) ($module['slug'] ?? '')));
            $id = (int) ($module['id'] ?? 0);
            if ($id <= 0 || $slug === '' || $slug === 'users') {
                continue;
            }
            if ($leadScoped && !isset($allowedIds[$id])) {
                continue;
            }
            $software[] = array(
                'id' => $id,
                'name' => trim((string) ($module['name'] ?? 'Software')),
                'slug' => $slug,
            );
        }
        usort($software, function ($a, $b) {
            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });
        return $software;
    }

    /**
     * @param array $postedIds
     * @return array ok, message, module_ids
     */
    public function validateSoftwareSelection(array $context, array $postedIds)
    {
        $allowed = array();
        foreach ($this->assignableSoftware($context) as $software) {
            $allowed[(int) $software['id']] = true;
        }

        $chosen = array();
        foreach ($postedIds as $id) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            if (!isset($allowed[$id])) {
                return array(
                    'ok' => false,
                    'message' => 'Software access is outside the Admin catalogue.',
                    'module_ids' => array(),
                );
            }
            $chosen[$id] = $id;
        }

        return array(
            'ok' => true,
            'message' => '',
            'module_ids' => array_values($chosen),
        );
    }

    public function deleteEmployee(array $context, $memberId)
    {
        $memberId = (int) $memberId;
        if ($memberId <= 0 || !$this->access->canManageAdminTeam($context)) {
            return array('ok' => false, 'message' => 'You cannot delete that employee.');
        }
        $team = new \App\Models\APIGuide\APIGuideAdminTeamModel();
        $member = $team->findMemberForAdmin($memberId);
        if (empty($member)) {
            return array('ok' => false, 'message' => 'Employee not found.');
        }
        $childId = (int) ($member['child_ag_user_id'] ?? 0);
        $db = \Config\APIGuide_Database::ci();
        $db->transStart();
        $db->table('ag_admin_team_software')->where('team_member_id', $memberId)->delete();
        $db->table('ag_admin_team_members')->where('id', $memberId)->delete();
        if ($childId > 0) {
            $db->table('ag_admin_team_auth')->where('child_ag_user_id', $childId)->delete();
            $db->table('ag_admin_team_employee_profiles')->where('team_user_id', $childId)->delete();
            $db->table('ag_users')->where('id', $childId)->where('role', 'developer')->where('identity_source', 'api_guide')->delete();
        }
        $db->transComplete();
        return array('ok' => $db->transStatus() !== false, 'message' => $db->transStatus() === false ? 'Delete failed.' : 'OK');
    }
}
