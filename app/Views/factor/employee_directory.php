<?php
$appId = (string) ($app_id ?? '');
$brandId = (string) ($brand_id ?? '');
$branchId = (string) ($branch_id ?? '');
$message = (string) ($message ?? '');
$result = is_array($result ?? null) ? $result : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars(ucwords(str_replace('-', ' ', $appId)), ENT_QUOTES, 'UTF-8'); ?> employee directory</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 24px; color: #1c2430; }
        form { display: grid; gap: 8px; max-width: 520px; margin-bottom: 20px; }
        label { display: grid; gap: 4px; font-size: 14px; }
        input, select, button { padding: 8px; }
        .note { background: #f4f7fb; padding: 12px; }
    </style>
</head>
<body>
    <h1><?php echo htmlspecialchars(ucwords(str_replace('-', ' ', $appId)), ENT_QUOTES, 'UTF-8'); ?> employee directory</h1>
    <p class="note">Factor stays the identity source. A person stays pending until Factor verifies them and an authorized grant is stored. The owner role is reserved for the current brand owner.</p>
    <?php if ($message !== '') { ?>
        <p><strong><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></strong></p>
    <?php } ?>
    <form method="post">
        <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
        <input type="hidden" name="directory_action" value="search">
        <input type="hidden" name="brand_id" value="<?php echo htmlspecialchars($brandId, ENT_QUOTES, 'UTF-8'); ?>">
        <label>Search Factor users<input name="query" type="text" required></label>
        <button type="submit">Search</button>
    </form>
    <?php if (!empty($result['users']) && is_array($result['users'])) { ?>
        <ul>
            <?php foreach ($result['users'] as $user) { ?>
                <li><?php echo htmlspecialchars((string) ($user['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars((string) ($user['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> (<?php echo (int) ($user['user_id'] ?? 0); ?>) · GRID <?php echo htmlspecialchars((string) (($user['grid_id'] ?? '') !== '' ? $user['grid_id'] : 'Not assigned in Factor'), ENT_QUOTES, 'UTF-8'); ?></li>
            <?php } ?>
        </ul>
    <?php } ?>
    <form method="post">
        <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
        <input type="hidden" name="directory_action" value="save">
        <label>Brand<input name="brand_id" value="<?php echo htmlspecialchars($brandId, ENT_QUOTES, 'UTF-8'); ?>" required></label>
        <label>Branch<input name="branch_id" value="<?php echo htmlspecialchars($branchId, ENT_QUOTES, 'UTF-8'); ?>" required></label>
        <label>Name<input name="display_name" required></label>
        <label>Email<input name="email" type="email" required></label>
        <label>Role
            <select name="role_key">
                <option value="employee">Employee</option>
                <option value="manager">Manager</option>
                <option value="admin">Admin</option>
                <option value="viewer">Viewer</option>
            </select>
        </label>
        <button type="submit">Save as pending</button>
    </form>
    <form method="post">
        <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
        <input type="hidden" name="directory_action" value="invite">
        <label>Pending record id<input name="directory_id" type="number" min="1" required></label>
        <button type="submit">Send invitation</button>
    </form>
    <form method="post">
        <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
        <input type="hidden" name="directory_action" value="activate">
        <label>Pending record id<input name="directory_id" type="number" min="1" required></label>
        <button type="submit">Activate after Factor verification</button>
    </form>
    <form method="post">
        <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
        <input type="hidden" name="directory_action" value="sync_grid">
        <input type="hidden" name="brand_id" value="<?php echo htmlspecialchars($brandId, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="branch_id" value="<?php echo htmlspecialchars($branchId, ENT_QUOTES, 'UTF-8'); ?>">
        <button type="submit">Sync GRID IDs</button>
    </form>
</body>
</html>
