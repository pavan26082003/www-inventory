<?php
$historyRows = isset($historyRows) && is_array($historyRows)
    ? $historyRows
    : array();
?>
<section>
    <p class="ag-eyebrow">ADMIN / DEVELOPER</p>
    <h1>History</h1>
    <p class="ag-lead">
        Recent API Guide activity for the current organization.
    </p>

    <?php if (empty($historyRows)): ?>
        <div class="ag-note">No history records were found.</div>
    <?php else: ?>
        <div class="ag-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Actor</th>
                        <th>Action</th>
                        <th>Resource</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historyRows as $row): ?>
                    <tr>
                        <td><?= esc($row['created_at'] ?? '') ?></td>
                        <td><?= esc($row['actor_name'] ?? $row['actor_email'] ?? '') ?></td>
                        <td><?= esc($row['action'] ?? '') ?></td>
                        <td>
                            <?= esc($row['module_slug'] ?? '') ?>
                            <?php if (!empty($row['endpoint_slug'])): ?>
                                / <?= esc($row['endpoint_slug']) ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
