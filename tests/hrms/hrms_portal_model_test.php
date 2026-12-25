<?php

/**
 * Offline workflow parity for the HRMS-owned portal model.
 * No ERP model/config class loads, real DB connections, uploads or network calls.
 * Run: php tests/hrms/hrms_portal_model_test.php
 */
$root = dirname(__DIR__, 2);
$blockedLoads = array();
spl_autoload_register(function ($class) use ($root, &$blockedLoads) {
    if (strpos($class, 'App\\Models\\ERP\\') === 0 || strpos($class, 'Config\\') === 0) {
        $blockedLoads[] = $class;
        throw new RuntimeException('Unexpected external model/database load');
    }
    if (strpos($class, 'App\\') === 0) {
        $path = $root . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($path)) { require_once $path; }
    }
});
function log_message($level, $message) {}
$checks = 0;
$failures = 0;
function portalCheck(bool $ok, string $name): void
{
    global $checks, $failures;
    $checks++;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
}
class PortalDouble extends App\Models\HRMS\HRMSPortalModel
{
    public $ones = array();
    public $alls = array();
    public $queries = array();
    public $writes = array();
    public function __construct() {}
    protected function fetchOne(string $sql, array $params = array()): array
    {
        $this->queries[] = array($sql, $params);
        if (!$this->ones) { throw new RuntimeException('Unexpected lookup'); }
        return array_shift($this->ones);
    }
    protected function fetchAll(string $sql, array $params = array()): array
    {
        $this->queries[] = array($sql, $params);
        if (!$this->alls) { throw new RuntimeException('Unexpected list'); }
        return array_shift($this->alls);
    }
    protected function updateRows(string $table, array $data, array $where): bool
    {
        $this->writes[] = array('update', $table, $data, $where);
        return true;
    }
    protected function insertRow(string $table, array $data): int
    {
        $this->writes[] = array('insert', $table, $data);
        return 701;
    }
    protected function now(): string { return '2026-09-10 12:00:00'; }
}
class ContextDouble extends App\Models\HRMS\HRMSBaseModel
{
    private $portal;
    public function __construct(PortalDouble $portal) { $this->portal = $portal; }
    protected function createPortalModel(): App\Models\HRMS\HRMSPortalModel { return $this->portal; }
    public function mapErpBrandToHrmsBrandId(int $id, string $code = '', string $name = ''): int
    {
        return in_array($id, array(1, 2), true) ? $id + 10 : 0;
    }
}
class EmployeeDouble extends App\Models\HRMS\HRMSEmployeeModel
{
    private $portal;
    public $factoryCalls = 0;
    public function __construct(PortalDouble $portal) { $this->portal = $portal; }
    protected function createPortalModel(): App\Models\HRMS\HRMSPortalModel
    {
        $this->factoryCalls++;
        return $this->portal;
    }
}

// Frozen pre-move method hashes. The test itself does not require the ERP file.
$methodHashes = array(
    '__construct' => '91d05407ecaa8ebe331197ae8399b46997ea472b0ade91ac0b82e50b9dec82f2',
    'tableName' => '1174204eebc44aa76c552d44d8dc98294cf8a20e58d6876395c9bd5a36c0bd98',
    'fetchAll' => '8d7776d61013c2794e7889a131395dcff753f2e0b5a3a62ad44355e11ae3bd9b',
    'fetchOne' => 'c13cdba46bf72e7af02fda850f45738910b3b7477fcd6dd6653e075336b67c99',
    'executeStatement' => '1d5216bad3b5e3c654c3978ac188075fea4a1033abda47a0692fae019991277b',
    'updateRows' => 'ccda19e1e00fd78140095d6d717eb9a5eaa4590fcd74e55706046b09f21accc1',
    'insertRow' => '387ee21ed862c329ee85d3d27a119a3f1c02cacf576a0f2afef262c28c221d5d',
    'prepareAndExecute' => '3afceef2be2c6b9091b6b53dbb6acc0967f9422ef8be6dee7bc5c393a25798c8',
    'getParamTypes' => '84673efa17572a90d36e51081abd0dca478eed5d8724e4e299852ee22d985ff6',
    'now' => '52dfe28da147f9ebabafe6fa0eaf6e9815e0fbd0f80b26a3279b74a878919f64',
    'getUserById' => 'b1054f3095534753dde49003099b25fb6380c5f1dc957487180d8e8d6de92298',
    'getUserByEmail' => 'a3d9d6870c52e8139b9b3c48a72e304aee32e5fa3a8817a773c63bb3cbdb1ab7',
    'getUserBrandAccess' => '88fcf44a1655825c04b2c28c3708a77080ac89c69df0db7abe82c123ad3ba9dc',
    'getModuleAccess' => '7f4d319136cfc9ce827112880052e94b6203dd40aff0f033716a91bdf7ef94cd',
    'getUserRoles' => 'a1d6220a7ca9044ca7faae3bcb2037c95d1c2df50c5058a1ef898a191876aa13',
    'getUserPermissions' => '26136ad9c4326848ef0b79f3b5e869cc624092b8baf84445b6ebd86b42cd0d05',
    'getBranchesByCode' => '0b867ce6012a34dc1773748ee72d942adcaecec3d1b0430cf2033cb65cb0364c',
    'getDepartmentsByCode' => 'e4b8e604e8022656ac4e568017959ac67b0821addd6e3e8381a32e3053c15125',
    'getDesignationsByCode' => '0308dd051b58e826da5b2137f6c155d83be7a3ae76f1cb929196036eec9dd363',
    'getUsersByIds' => '1a8068a0f14a1c67ae1d053b69e2c369ab62412929ecf828603f0de5649e1448',
    'getBranchByCode' => '0e5bc5160ae99b7dd71e8b9596417c14d9646816f796862d4d44b6ca9398c858',
    'getDepartmentByCode' => '8d1378f5c341e869eb0cd1a47f2a92c9d3b3f89acbc855647526ea5f59072139',
    'getDesignationByCode' => '99b984ecd2053caace7b5427f4d198b8859d5e0057b1a1055fd82b63d980ae6c',
    'saveDepartmentCommon' => '8e8d18b3354ea8d222ff88ea67186bc1958fbf92c001ee042877e50ca74e2c58',
    'saveDesignationCommon' => '186ebb8bb8a410268090925cfe2943c781b823e90f2ac2e6c34abea4d9933781',
    'setDepartmentCommonStatusByCode' => '8e35a8476af794449eba24d9530d900aee09f58456794e161790719ce7a96ebd',
    'setDesignationCommonStatusByCode' => '55db3a106f718eaaab0f7d0ea1a7395b4670f547bf7d863ffea9eb35a1a9ed35',
    'makeCommonCode' => 'b81f7c1732bc1598cf7014e68f85623720f62a8c6102e32abb12981c08d796e1',
    'cleanText' => 'b16d734babe3a6af74462e9e4fbe3122d0c4e2fe5da65daa794170c4ec105858',
    'cleanNullable' => 'eafd9610847bbbe926e493d64f0c5574689cc1a41b5ed46d1ed17ed36e3f1c1a',
    'normalizeErpStatus' => '2ccd7d25a21e1e04c0b050f49f08fd207ff1c572c010b7150c1901fe79b361fd',
);
$lines = file($root . '/app/Models/HRMS/HRMSPortalModel.php');
foreach ($methodHashes as $name => $expected) {
    $method = new ReflectionMethod(App\Models\HRMS\HRMSPortalModel::class, $name);
    $body = rtrim(str_replace("\r\n", "\n", implode('', array_slice($lines, $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1))), "\n");
    portalCheck(hash('sha256', $body) === $expected, $name . ' matches pre-move implementation');
}
portalCheck(!method_exists(App\Models\HRMS\HRMSPortalModel::class, 'buildInventoryContext')
    && !method_exists(App\Models\HRMS\HRMSPortalModel::class, 'getCurrentPeriodForDate'), 'Unrelated Inventory/Finance workflows not copied');

foreach (array(0 => 1, 2 => 2, 12 => 2, 999 => 1) as $hint => $expectedBrand) {
    $portal = new PortalDouble();
    $portal->ones = array(array('id' => 77, 'status' => 'active'), array('access_level' => 'view'));
    $portal->alls = array(
        array(array('brand_id' => 1, 'branch_id' => 3, 'brand_name' => 'One', 'brand_code' => 'ONE'),
            array('brand_id' => 2, 'branch_id' => 4, 'brand_name' => 'Two', 'brand_code' => 'TWO')),
        array(array('role_key' => 'employee')),
        array(array('permission_key' => 'hrms.users.view')), array()
    );
    $context = (new ContextDouble($portal))->buildHrmsErpContext(77, '', (int) $hint);
    portalCheck($context['erp_can_access'] && $context['main_user_id'] === 77
        && $context['brand_id'] === $expectedBrand && $context['hrms_brand_id'] === $expectedBrand + 10,
        'Context identity/accessible brand selection: hint ' . $hint);
    portalCheck($context['permissions'] === array('users.view') && count($context['accessible_brands']) === 2,
        'Permission normalization and context fields preserved: hint ' . $hint);
}
$portal = new PortalDouble();
$portal->ones = array(array());
$context = (new ContextDouble($portal))->buildHrmsErpContext(77);
portalCheck(!$context['erp_can_access'] && $context['message'] === 'ERP user not found or inactive.', 'Missing/inactive portal user remains denied');
$portal = new PortalDouble();
$portal->ones = array(array('id' => 77));
$portal->alls = array(array());
$context = (new ContextDouble($portal))->buildHrmsErpContext(77);
portalCheck(!$context['erp_can_access'] && $context['brand_id'] === 0, 'No active brand membership remains denied');
$portal = new PortalDouble();
$context = (new ContextDouble($portal))->buildHrmsErpContext(0);
portalCheck(!$context['erp_can_access'] && !$portal->queries, 'Missing identity cannot issue permission lookups');

$portal = new PortalDouble();
$portal->alls = array(array(array('permission_key' => 'hrms.users.view'), array('permission_key' => 'hrms.users.update')),
    array(array('permission_key' => 'hrms.users.update', 'allowed' => 0),
        array('permission_key' => 'hrms.users.update', 'allowed' => 1),
        array('permission_key' => 'hrms.documents.view', 'allowed' => 1)));
$permissions = $portal->getUserPermissions(77, 2, 4, 'hrms');
portalCheck($permissions === array('hrms.users.view', 'hrms.documents.view'), 'Newest/specific deny wins; allowed override preserved');
portalCheck($portal->queries[0][1] === array(77, 2, 4, 'hrms', 'hrms', 'hrms')
    && strpos($portal->queries[0][0], 'ur2.is_primary = 1') !== false, 'Permission lookup retains user/brand/branch/module and primary-role scope');
portalCheck($portal->queries[1][1] === array(77, 2, 4, 'hrms'), 'Override query retains brand and branch scope');

$portal = new PortalDouble();
$portal->alls = array(array(array('id' => 50, 'branch_code' => 'HQ', 'branch_name' => 'Governed label')), array(), array());
$employee = new EmployeeDouble($portal);
$enrich = new ReflectionMethod(App\Models\HRMS\HRMSEmployeeModel::class, 'enrichBranchRowsWithErpCommon');
$enrich->setAccessible(true);
$rows = $enrich->invoke($employee, array(array('id' => 9, 'branch_code' => 'HQ', 'branch_name' => 'Local label')), 2);
portalCheck($rows[0]['id'] === 9 && $rows[0]['erp_branch_id'] === 50
    && $rows[0]['branch_name'] === 'Governed label' && $rows[0]['common_source'] === 'erp', 'Directory enrichment retains local ID, mapped ID and source contract');
$cache = new ReflectionMethod(App\Models\HRMS\HRMSEmployeeModel::class, 'getErpCommonModel');
$cache->setAccessible(true);
portalCheck($cache->invoke($employee) === $portal && $employee->factoryCalls === 1, 'Employee model caches the HRMS-owned adapter');

foreach (array('Department' => 'department', 'Designation' => 'designation') as $suffix => $kind) {
    $portal = new PortalDouble();
    $portal->ones = array(array());
    $save = 'save' . $suffix . 'Common';
    $id = $portal->$save(2, array($kind . '_name' => 'Fixture', $kind . '_code' => 'FIX'), 77);
    portalCheck($id === 701 && $portal->writes[0][1] === 'erp_' . $kind . 's'
        && $portal->writes[0][2]['brand_id'] === 2 && $portal->writes[0][2]['created_by_user_id'] === 77,
        $suffix . ' create keeps existing mirror table, brand and audit actor');
    $portal->ones = array(array('id' => 701));
    $id = $portal->$save(2, array($kind . '_name' => 'Updated', $kind . '_code' => 'FIX'), 77);
    portalCheck($id === 701 && $portal->writes[1][3] === array('id' => 701, 'brand_id' => 2),
        $suffix . ' update retains brand-scoped existing ID');
    $portal->ones = array(array('id' => 701));
    $status = 'set' . $suffix . 'CommonStatusByCode';
    portalCheck($portal->$status(2, 'FIX', 'inactive', 77) && $portal->writes[2][2]['status'] === 'inactive'
        && $portal->writes[2][3]['brand_id'] === 2, $suffix . ' deactivation remains brand-scoped');
    portalCheck($portal->$save(0, array($kind . '_name' => 'Fixture')) === 0, $suffix . ' invalid brand remains rejected');
}
$hits = array();
foreach (array('app/Models/HRMS', 'app/Services/HRMS', 'app/Controllers/HRMS', 'API/V1/HRMS', 'app/Views/Hrms') as $directory) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            $text = file_get_contents($file->getPathname());
            if (strpos($text, 'App\\Models\\ERP\\') !== false || strpos($text, 'Models/ERP/') !== false || strpos($text, 'ERPBaseModel') !== false) {
                $hits[] = $file->getPathname();
            }
        }
    }
}
portalCheck(!$hits, 'Active HRMS runtime has no ERP model references');
portalCheck(!$blockedLoads, 'No ERP model or database config class was loaded during offline workflows');
echo 'RESULT checks=' . $checks . ' failures=' . $failures . ' real_db_writes=0 network_requests=0' . PHP_EOL;
exit($failures ? 1 : 0);
