<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php   ?>
<?php
$folders = isset($demo['folders']) && is_array($demo['folders']) ? $demo['folders'] : array();
$documents = isset($demo['documents']) && is_array($demo['documents']) ? $demo['documents'] : array();
$selectedFolder = !empty($folders) ? $folders[0] : array(
    'id' => 'f0',
    'name' => 'Documents',
    'dept' => 'General',
    'folder_key' => 'General',
    'visibility' => 'Department',
    'owner' => 'ERP User',
    'count' => 0,
    'total_size' => '—',
);
$folderDocs = $dmsUi->folderDocuments($documents, $selectedFolder);
?>
<section class="dms-page" data-dms-page="folders-categories">
<?= $dmsUi->pageHeader('Workspace', 'Folders & Categories', 'Organize documents into folders and manage category taxonomy with retention rules.', '<button type="button" class="dms-btn dms-btn-primary" data-dms-toast="New folder dialog (demo)" data-dms-modal-open="folder">New folder</button><button type="button" class="dms-btn dms-btn-ghost" data-dms-toast="New category dialog (demo)">New category</button>'); ?>

<div class="dms-split">
    <div class="dms-section-card">
        <div class="dms-section-card-head">
            <h3 class="dms-section-card-title">Folder tree</h3>
        </div>
        <div class="dms-section-card-body is-scroll" data-dms-folder-tree>
            <?php if (empty($folders)): ?>
            <p class="dms-empty-state-text" style="padding:12px;">No folders yet. Upload documents to populate folders by department.</p>
            <?php else: ?>
            <?php foreach ($folders as $i => $folder): ?>
            <?php
                $folderId = (string) ($folder['id'] ?? ('f' . ($i + 1)));
                $folderName = (string) ($folder['name'] ?? 'Folder');
                $folderKey = (string) ($folder['folder_key'] ?? $folder['dept'] ?? $folderName);
                $folderDept = (string) ($folder['dept'] ?? $folderKey);
            ?>
            <button type="button" class="dms-btn dms-btn-ghost" style="width:100%;justify-content:flex-start;margin-bottom:4px;<?= $i === 0 ? 'background:var(--dms-primary-soft);color:var(--dms-primary);' : ''; ?>" data-dms-folder-select="<?= $dmsUi->escape($folderId); ?>" data-folder-name="<?= $dmsUi->escape($folderName); ?>" data-folder-key="<?= $dmsUi->escape($folderKey); ?>" data-folder-dept="<?= $dmsUi->escape($folderDept); ?>" data-folder-owner="<?= $dmsUi->escape((string) ($folder['owner'] ?? '')); ?>" data-folder-visibility="<?= $dmsUi->escape((string) ($folder['visibility'] ?? 'Department')); ?>" data-folder-size="<?= $dmsUi->escape((string) ($folder['total_size'] ?? '—')); ?>">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right:8px;flex-shrink:0;"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
                <span style="flex:1;text-align:left;"><?= $dmsUi->escape($folderName); ?></span>
                <span style="font-size:11px;opacity:0.7;"><?= (int) ($folder['count'] ?? 0); ?></span>
            </button>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div>
        <div class="dms-section-card" data-dms-folder-detail>
            <div class="dms-section-card-head">
                <div>
                    <h3 class="dms-section-card-title" data-dms-folder-title><?= $dmsUi->escape($selectedFolder['name']); ?></h3>
                    <p class="dms-section-card-desc" data-dms-folder-meta><?= $dmsUi->escape($selectedFolder['dept'] ?? ''); ?> · <?= $dmsUi->escape($selectedFolder['visibility'] ?? 'Department'); ?> · Owner: <?= $dmsUi->escape($selectedFolder['owner'] ?? 'ERP User'); ?></p>
                </div>
                <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-toast="Folder settings (demo)">Settings</button>
            </div>
            <div class="dms-section-card-body">
                <div class="dms-kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:16px;">
                    <div class="dms-kpi-card">
                        <div class="dms-kpi-card-label">Documents</div>
                        <div class="dms-kpi-card-value" data-dms-folder-doc-count><?= $dmsUi->escape((string) count($folderDocs)); ?></div>
                    </div>
                    <div class="dms-kpi-card">
                        <div class="dms-kpi-card-label">Subfolders</div>
                        <div class="dms-kpi-card-value">0</div>
                    </div>
                    <div class="dms-kpi-card">
                        <div class="dms-kpi-card-label">Total size</div>
                        <div class="dms-kpi-card-value" data-dms-folder-size><?= $dmsUi->escape($selectedFolder['total_size'] ?? '—'); ?></div>
                    </div>
                </div>
                <div class="dms-table-wrap">
                    <table class="dms-table dms-table-stack" data-dms-table="documents">
                        <thead>
                            <tr><th>Title</th><th>Type</th><th>Owner</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody data-dms-folder-docs>
                            <?php foreach ($folderDocs as $doc): ?>
                            <tr data-dms-doc-row data-doc-id="<?= $dmsUi->escape($doc['id']); ?>">
                                <td data-label="Title"><strong><?= $dmsUi->escape($doc['title']); ?></strong><br><span class="dms-text-muted-sm"><?= $dmsUi->escape($doc['document_no'] ?? ''); ?></span></td>
                                <td data-label="Type"><?= $dmsUi->escape($doc['type']); ?></td>
                                <td data-label="Owner"><?= $dmsUi->escape($doc['owner']); ?></td>
                                <td data-label="Status"><?= $dmsUi->chip($doc['status']); ?></td>
                                <td><?= $dmsUi->documentActions($doc['id']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($folderDocs)): ?>
                            <tr><td colspan="5"><div class="dms-empty-state" style="padding:24px;"><p class="dms-empty-state-text">No documents in this folder.</p></div></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="dms-section-card">
            <div class="dms-section-card-head">
                <div>
                    <h3 class="dms-section-card-title">Categories</h3>
                    <p class="dms-section-card-desc">Retention and approval rules by category</p>
                </div>
            </div>
            <div class="dms-section-card-body is-flush">
                <div class="dms-table-wrap">
                    <table class="dms-table dms-table-stack">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Documents</th>
                                <th>Department</th>
                                <th>Approval</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $categoryCounts = array();
                            foreach ($documents as $doc) {
                                $cat = (string) ($doc['category'] ?? $doc['type'] ?? 'General');
                                if (!isset($categoryCounts[$cat])) {
                                    $categoryCounts[$cat] = array('count' => 0, 'dept' => (string) ($doc['department'] ?? '—'), 'pending' => 0);
                                }
                                $categoryCounts[$cat]['count']++;
                                if ($dmsUi->isPendingApproval($doc['approval_status'] ?? '')) {
                                    $categoryCounts[$cat]['pending']++;
                                }
                            }
                            ksort($categoryCounts);
                            ?>
                            <?php if (empty($categoryCounts)): ?>
                            <?php foreach (($demo['categories'] ?? array()) as $cat): ?>
                            <tr>
                                <td data-label="Category"><strong><?= $dmsUi->escape($cat['name']); ?></strong></td>
                                <td data-label="Documents">—</td>
                                <td data-label="Department"><?= $dmsUi->escape($cat['dept']); ?></td>
                                <td data-label="Approval"><?= !empty($cat['approval']) ? $dmsUi->chip('Required') : $dmsUi->chip('Optional'); ?></td>
                                <td data-label="Status"><?= $dmsUi->chip($cat['status']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <?php foreach ($categoryCounts as $catName => $info): ?>
                            <tr>
                                <td data-label="Category"><strong><?= $dmsUi->escape($catName); ?></strong></td>
                                <td data-label="Documents"><?= (int) $info['count']; ?><?= $info['pending'] > 0 ? ' · ' . (int) $info['pending'] . ' pending' : ''; ?></td>
                                <td data-label="Department"><?= $dmsUi->escape($info['dept']); ?></td>
                                <td data-label="Approval"><?= $info['pending'] > 0 ? $dmsUi->chip('Required') : $dmsUi->chip('Optional'); ?></td>
                                <td data-label="Status"><?= $dmsUi->chip('Active'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</section>
