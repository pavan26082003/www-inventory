<?php
$appId = isset($app_id) ? (string) $app_id : '';
$scopes = isset($scopes) && is_array($scopes) ? $scopes : array();
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Choose organization</title>
</head>
<body style="font-family:Arial,sans-serif;background:#f6f8fc;color:#172033">
<main style="max-width:640px;margin:10vh auto;padding:28px;background:#fff;border:1px solid #dfe5ef;border-radius:10px">
    <h1 style="margin:0 0 8px;font-size:24px">Choose a brand and branch</h1>
    <p>This application is granted for more than one organization. Open the scope you want to use.</p>
    <?php foreach ($scopes as $scope) {
        $label = trim((string) ($scope['brand_name'] ?? ''));
        if ($label === '') {
            $label = (string) ($scope['brand_id'] ?? '');
        }
        $branch = trim((string) ($scope['branch_name'] ?? ''));
        if ($branch === '') {
            $branch = (string) ($scope['branch_id'] ?? '');
        }
        ?>
        <form method="post" action="<?php echo site_url('dashboard/launch/choose'); ?>" style="margin:12px 0">
            <?php echo function_exists('csrf_field') ? csrf_field() : ''; ?>
            <input type="hidden" name="app_id" value="<?php echo htmlspecialchars($appId, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="brand_id" value="<?php echo htmlspecialchars((string) ($scope['brand_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="branch_id" value="<?php echo htmlspecialchars((string) ($scope['branch_id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit"><?php echo htmlspecialchars($label . ' — ' . $branch, ENT_QUOTES, 'UTF-8'); ?></button>
        </form>
    <?php } ?>
    <p><a href="<?php echo site_url('dashboard/applications'); ?>">Return to applications</a></p>
</main>
</body>
</html>
