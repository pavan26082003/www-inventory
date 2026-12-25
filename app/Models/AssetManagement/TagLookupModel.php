<?php

namespace App\Models\AssetManagement;

/**
 * Lightweight employee tag helpers used by AMS assignment / employee lists.
 * Avoids legacy AssetModel / ErpTagRegistry dependencies.
 */
class TagLookupModel extends AssetManagementBaseModel
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function cleanTag($tag)
    {
        $tag = strtoupper(trim((string) $tag));
        $tag = preg_replace('/[^A-Z0-9\-_]/', '', $tag);
        return $tag !== null && $tag !== '' ? $tag : '';
    }

    public function tagForUser($brandId, $userId)
    {
        try {
            if (!$this->db->tableExists('amserp_employee_tags')) {
                return '';
            }
            $row = $this->db->table('amserp_employee_tags')
                ->where('brand_id', (int) $brandId)
                ->where('user_id', (int) $userId)
                ->where('status', 'active')
                ->get(1)->getRowArray();
            return $row ? (string) $row['tag_uid'] : '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function linkEmployeeTag($brandId, $userId, $tagUid, $displayName = '', $email = '')
    {
        $this->ensureSchema();
        $tagUid = $this->cleanTag($tagUid);
        $brandId = (int) $brandId;
        $userId = (int) $userId;
        if ($tagUid === '' || $userId <= 0 || !$this->db->tableExists('amserp_employee_tags')) {
            return false;
        }

        $existing = $this->db->table('amserp_employee_tags')
            ->where('brand_id', $brandId)
            ->groupStart()
            ->where('user_id', $userId)
            ->orWhere('tag_uid', $tagUid)
            ->groupEnd()
            ->get(1)->getRowArray();

        $row = array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'tag_uid' => $tagUid,
            'display_name' => (string) $displayName,
            'email' => (string) $email,
            'status' => 'active',
            'source_module' => 'AssetManagement',
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if ($existing) {
            $this->db->table('amserp_employee_tags')->where('id', (int) $existing['id'])->update($row);
        } else {
            $row['created_at'] = date('Y-m-d H:i:s');
            $this->db->table('amserp_employee_tags')->insert($row);
        }
        return true;
    }
}
