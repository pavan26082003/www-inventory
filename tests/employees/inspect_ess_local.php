<?php
/** Read-only local ESS state check for the two reported eFactor identities. */
if (PHP_SAPI !== 'cli') { exit(2); }
foreach (array('HRMS_DB_HOST', 'ERP_DB_HOST') as $key) {
    $host = getenv($key);
    if ($host !== false && $host !== '' && !in_array($host, array('localhost', '127.0.0.1', '::1'), true)) {
        fwrite(STDERR, "Refusing non-local database.\n"); exit(2);
    }
}
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$db = Config\HRMS_Database::connect();
$erp = Config\ERP_Database::connect();
$links = $db->query("SELECT hrms_brand_id,erp_brand_id FROM hrms_erp_brand_links WHERE status='active' ORDER BY hrms_brand_id")->fetch_all(MYSQLI_ASSOC);
echo 'Active HRMS/ERP company mappings: ' . implode(', ', array_map(function ($row) {
    return (int) $row['hrms_brand_id'] . '>' . (int) $row['erp_brand_id'];
}, $links)) . PHP_EOL;
$actors = $db->query("SELECT id,brand_id,factor_user_id,can_login,status FROM hrms_users WHERE brand_id=1 AND factor_user_id=177 LIMIT 3")->fetch_all(MYSQLI_ASSOC);
foreach ($actors as $actor) {
    echo 'Candidate admin actor: HRMS ' . (int) $actor['id'] . ' / Factor ' . (int) $actor['factor_user_id']
        . ' / login ' . (int) $actor['can_login'] . ' / ' . (string) $actor['status'] . PHP_EOL;
}
$rows = $db->query("SELECT u.id,u.brand_id,u.branch_id,u.factor_user_id,u.external_user_id,u.factor_verified_at,u.status,u.can_login,b.brand_name
    FROM hrms_users u LEFT JOIN hrms_brands b ON b.id=u.brand_id
    WHERE u.factor_user_id IN (185,280) ORDER BY u.factor_user_id,u.id")->fetch_all(MYSQLI_ASSOC);
foreach ($rows as $row) {
    $brand = strtolower((string) ($row['brand_name'] ?? ''));
    if (strpos($brand, 'arctic') === false) { continue; }
    echo 'Factor ' . (int) $row['factor_user_id'] . ' / HRMS employee ' . (int) $row['id']
        . ' / HRMS company ' . (int) $row['brand_id'] . ' / branch ' . (int) $row['branch_id']
        . ' / stored ERP id ' . (int) $row['external_user_id']
        . ' / verified ' . (!empty($row['factor_verified_at']) ? 'yes' : 'no')
        . ' / login flag ' . (int) $row['can_login'] . PHP_EOL;
    $localRoles = $db->query('SELECT r.role_key FROM hrms_user_roles ur JOIN hrms_roles r ON r.id=ur.role_id WHERE ur.brand_id=' . (int) $row['brand_id']
        . ' AND ur.user_id=' . (int) $row['id'] . " AND ur.status='active'")->fetch_all(MYSQLI_ASSOC);
    echo '  Local roles: ' . implode(',', array_column($localRoles, 'role_key')) . PHP_EOL;
    $mapped = 0;
    foreach ($links as $link) { if ((int) $link['hrms_brand_id'] === (int) $row['brand_id']) { $mapped = (int) $link['erp_brand_id']; } }
    $erpRoles = $erp->query('SELECT r.role_key FROM erp_user_roles ur JOIN erp_roles r ON r.id=ur.role_id WHERE ur.brand_id=' . $mapped
        . ' AND ur.user_id=' . (int) $row['external_user_id'] . " AND ur.module_key='hrms' AND ur.status='active'")->fetch_all(MYSQLI_ASSOC);
    echo '  ERP HRMS roles: ' . implode(',', array_column($erpRoles, 'role_key')) . PHP_EOL;
    if ((int) $row['factor_user_id'] === 280) {
        foreach (array(
            'membership' => "SELECT branch_id,access_status AS state FROM erp_user_brand_access WHERE user_id=? AND brand_id=?",
            'hrms_grant' => "SELECT branch_id,access_status AS state FROM erp_user_module_access WHERE user_id=? AND brand_id=? AND module_key='hrms'"
        ) as $kind => $sql) {
            $stmt = $erp->prepare($sql);
            $erpId = (int) $row['external_user_id'];
            $stmt->bind_param('ii', $erpId, $mapped);
            $stmt->execute();
            $scopeRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();
            foreach ($scopeRows as $scope) {
                echo '  ERP ' . $kind . ': branch ' . (int) $scope['branch_id'] . ' / ' . (string) $scope['state'] . PHP_EOL;
            }
        }
    }
    try {
        $check = (new App\Services\HRMS\Employees\EmployeeAccessReverificationService())->inspect((int) $row['brand_id'], (int) $row['id']);
        foreach (array('state', 'identity_verified', 'login_enabled', 'membership_state', 'grant_state', 'scope_conflict', 'can_enable', 'can_restore', 'review_reason') as $field) {
            $value = $check[$field] ?? null;
            echo '  ' . $field . ': ' . (is_bool($value) ? ($value ? 'yes' : 'no') : (string) $value) . PHP_EOL;
        }
    } catch (Throwable $e) {
        echo '  inspection unavailable: ' . get_class($e) . PHP_EOL;
    }
}
if (!$rows) { echo "No reported identities found locally.\n"; }
