<?php

namespace App\Models\Dms;

/**
 * Dedicated Settings model.
 * PHP 7.4.33 compatible.
 */
class DmsSettingsModel extends DmsBaseModel
{
    public function getPageData(array $filters = array())
    {
        return array(
            'group' => 'settings',
            'page_slug' => 'settings',
            'title' => 'Settings',
            'stats' => $this->getStatsOnly($filters),
            'settings' => $this->getSettings($filters),
            'document_types' => $this->getTableRows('dms_document_types', 100),
            'metadata_fields' => $this->getTableRows('dms_metadata_fields', 150, 'sort_order'),
            'ai_rules' => $this->getTableRows('dms_ai_rules', 100),
            'approval_rules' => $this->getTableRows('dms_approval_rules', 100),
            'permission_rules' => $this->getTableRows('dms_permission_rules', 100),
            'permission_matrix' => class_exists('\App\Models\Dms\DmsPermissionModel') ? (new \App\Models\Dms\DmsPermissionModel())->getPermissionBootstrap($filters) : array(),
            'required_document_rules' => $this->getTableRows('dms_required_document_rules', 100),
            'retention_rules' => $this->getRetentionRules(),
            'esign_settings' => $this->getSettingGroup('esign'),
            'storage_summary' => $this->storageSummary(),
            'filters' => $filters,
            'data_source' => 'database',
        );
    }

    public function getStatsOnly(array $filters = array())
    {
        return array(
            'document_types' => $this->countRows('dms_document_types'),
            'metadata_fields' => $this->countRows('dms_metadata_fields'),
            'ai_rules' => $this->countRows('dms_ai_rules'),
            'approval_rules' => $this->countRows('dms_approval_rules'),
            'permission_rules' => $this->countRows('dms_permission_rules'),
            'permission_roles' => $this->countRows('dms_roles'),
            'permission_actions' => $this->countRows('dms_permission_actions'),
            'permission_denied_24h' => class_exists('\App\Models\Dms\DmsPermissionModel') ? (int) ((new \App\Models\Dms\DmsPermissionModel())->getStatsOnly()['denied_24h'] ?? 0) : 0,
            'required_rules' => $this->countRows('dms_required_document_rules'),
        );
    }

    protected function getSettings(array $filters = array())
    {
        if (!$this->tableExists('dms_settings')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_settings');
            if (!empty($filters['search']) && $this->hasColumn('dms_settings', 'setting_key')) { $builder->like('setting_key', $filters['search']); }
            if (!empty($filters['scope']) && $this->hasColumn('dms_settings', 'setting_group')) { $builder->where('setting_group', $filters['scope']); }
            return $builder->orderBy($this->hasColumn('dms_settings', 'setting_group') ? 'setting_group' : 'id', 'ASC')->limit(200)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    protected function getSettingGroup($group)
    {
        if (!$this->tableExists('dms_settings')) { return array(); }
        try {
            $builder = $this->dmsDb()->table('dms_settings');
            if ($this->hasColumn('dms_settings', 'setting_group')) { $builder->where('setting_group', (string) $group); }
            else { $builder->like('setting_key', (string) $group); }
            return $builder->orderBy('id', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    protected function getRetentionRules()
    {
        foreach (array('dms_retention_rules', 'dms_archive_rules') as $table) {
            if ($this->tableExists($table)) { return $this->getTableRows($table, 100); }
        }
        return array();
    }

    protected function getTableRows($table, $limit = 100, $preferredOrder = 'id')
    {
        if (!$this->tableExists($table)) { return array(); }
        try {
            $order = $this->hasColumn($table, $preferredOrder) ? $preferredOrder : ($this->hasColumn($table, 'id') ? 'id' : null);
            $builder = $this->dmsDb()->table($table);
            if ($order !== null) { $builder->orderBy($order, $preferredOrder === 'id' ? 'DESC' : 'ASC'); }
            return $builder->limit((int) $limit)->get()->getResultArray();
        } catch (\Throwable $e) { return array(); }
    }

    protected function storageSummary()
    {
        $summary = array('documents' => 0, 'versions' => 0, 'total_size_bytes' => 0, 'total_size_label' => '0 MB');
        if ($this->tableExists('dms_documents')) {
            try {
                $summary['documents'] = (int) $this->dmsDb()->table('dms_documents')->countAllResults();
                if ($this->hasColumn('dms_documents', 'file_size')) {
                    $row = $this->dmsDb()->table('dms_documents')->selectSum('file_size', 'total_size')->get()->getRowArray();
                    $summary['total_size_bytes'] = (int) ($row['total_size'] ?? 0);
                }
            } catch (\Throwable $e) { /* keep defaults */ }
        }
        if ($this->tableExists('dms_document_versions')) {
            try { $summary['versions'] = (int) $this->dmsDb()->table('dms_document_versions')->countAllResults(); }
            catch (\Throwable $e) { /* keep default */ }
        }
        $summary['total_size_label'] = $this->formatBytes($summary['total_size_bytes']);
        return $summary;
    }

    protected function formatBytes($bytes)
    {
        $bytes = (float) $bytes;
        if ($bytes >= 1073741824) { return round($bytes / 1073741824, 2) . ' GB'; }
        if ($bytes >= 1048576) { return round($bytes / 1048576, 2) . ' MB'; }
        if ($bytes >= 1024) { return round($bytes / 1024, 2) . ' KB'; }
        return (int) $bytes . ' B';
    }

    protected function countRows($table)
    {
        if (!$this->tableExists($table)) { return 0; }
        try { return (int) $this->dmsDb()->table($table)->countAllResults(); } catch (\Throwable $e) { return 0; }
    }

    protected function hasColumn($table, $column)
    {
        try { return in_array($column, $this->dmsDb()->getFieldNames($table), true); } catch (\Throwable $e) { return false; }
    }
}
