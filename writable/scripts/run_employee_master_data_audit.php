<?php
/**
 * Phase A — READ-ONLY Employee Master Data Audit
 * Run: php writable/scripts/run_employee_master_data_audit.php
 * Writes under writable/employee-master-reconciliation/<timestamp>/
 */
$root = dirname(__DIR__, 2);
chdir($root);

mysqli_report(MYSQLI_REPORT_OFF);
$hrms = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
$erp = @new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db');
$factor = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2');
if ($hrms->connect_errno) {
    fwrite(STDERR, "hrms connect failed\n");
    exit(1);
}

$ts = date('Ymd-His');
$outDir = $root . '/writable/employee-master-reconciliation/' . $ts;
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

function qall(mysqli $db, string $sql): array
{
    $res = $db->query($sql);
    if (!$res) {
        return array();
    }
    $rows = array();
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
    return $rows;
}

function qone(mysqli $db, string $sql): array
{
    $rows = qall($db, $sql);
    return $rows[0] ?? array();
}

function looksFixtureName(string $s): bool
{
    $s = strtolower($s);
    $needles = array('e2e', 'app-e2e', 'wrv1test', 'orgv1test', 'pwv1test', 'tm demo', 'test fixture', 'example.test');
    foreach ($needles as $n) {
        if (strpos($s, $n) !== false) {
            return true;
        }
    }
    // standalone demo/test tokens as word-ish
    if (preg_match('/\b(demo|test)\b/', $s)) {
        return true;
    }
    return false;
}

function classifyEmployeeRecord(array $u): string
{
    $blob = strtolower(implode(' ', array(
        (string) ($u['display_name'] ?? ''),
        (string) ($u['employee_code'] ?? ''),
        (string) ($u['work_email'] ?? ''),
        (string) ($u['first_name'] ?? ''),
        (string) ($u['last_name'] ?? ''),
    )));
    if (looksFixtureName($blob)) {
        return 'DEMO_TEST';
    }
    $status = strtolower((string) ($u['status'] ?? ''));
    $stage = strtolower((string) ($u['employment_stage'] ?? ''));
    if (in_array($status, array('resigned', 'terminated', 'exited'), true) || in_array($stage, array('exited', 'resigned'), true)) {
        return 'RESIGNED_HISTORICAL';
    }
    if (in_array($status, array('inactive', 'blocked'), true)) {
        return 'INACTIVE_REAL';
    }
    if ($status === 'active') {
        return 'ACTIVE_REAL';
    }
    return 'NEEDS_REVIEW';
}

function classifyMasterName(string $name, string $code = ''): string
{
    $blob = strtolower($name . ' ' . $code);
    if (looksFixtureName($blob)) {
        if (strpos($blob, 'e2e') !== false || strpos($blob, 'wrv1') !== false || strpos($blob, 'orgv1') !== false || strpos($blob, 'pwv1') !== false) {
            return 'TEST_FIXTURE';
        }
        return 'DEMO';
    }
    return 'REAL';
}

$brandId = 1;

// --- Load core tables ---
$users = qall($hrms, "SELECT * FROM hrms_users WHERE brand_id={$brandId} AND user_type='employee' ORDER BY id");
$branches = qall($hrms, "SELECT * FROM hrms_branches WHERE brand_id={$brandId} ORDER BY id");
$departments = qall($hrms, "SELECT * FROM hrms_departments WHERE brand_id={$brandId} ORDER BY id");
$designations = qall($hrms, "SELECT * FROM hrms_designations WHERE brand_id={$brandId} ORDER BY id");
$orgUnits = qall($hrms, "SELECT * FROM hrms_org_units WHERE brand_id={$brandId} ORDER BY id");
$positions = qall($hrms, "SELECT * FROM hrms_positions WHERE brand_id={$brandId} ORDER BY id");
$seats = qall($hrms, "SELECT * FROM hrms_position_seats WHERE brand_id={$brandId} ORDER BY id");
$assignments = qall($hrms, "SELECT * FROM hrms_employee_position_assignments WHERE brand_id={$brandId} ORDER BY id");
$reviews = qall($hrms, "SELECT * FROM hrms_position_bootstrap_reviews WHERE brand_id={$brandId} ORDER BY id");
$plans = qall($hrms, "SELECT * FROM hrms_headcount_plans WHERE brand_id={$brandId} ORDER BY id");
$authority = qone($hrms, "SELECT * FROM hrms_workforce_authority WHERE brand_id={$brandId}");
$exceptions = qall($hrms, "SELECT * FROM hrms_workforce_exceptions WHERE brand_id={$brandId} ORDER BY id");

$branchMap = array();
foreach ($branches as $b) {
    $branchMap[(int) $b['id']] = $b;
}
$deptMap = array();
foreach ($departments as $d) {
    $deptMap[(int) $d['id']] = $d;
}
$desigMap = array();
foreach ($designations as $d) {
    $desigMap[(int) $d['id']] = $d;
}
$ouMap = array();
foreach ($orgUnits as $o) {
    $ouMap[(int) $o['id']] = $o;
}
$posMap = array();
foreach ($positions as $p) {
    $posMap[(int) $p['id']] = $p;
}
$seatMap = array();
foreach ($seats as $s) {
    $seatMap[(int) $s['id']] = $s;
}

$activeAssignByEmp = array();
$activeAssignBySeat = array();
foreach ($assignments as $a) {
    if (($a['status'] ?? '') !== 'active' || (int) ($a['is_primary'] ?? 0) !== 1) {
        continue;
    }
    $eid = (int) $a['employee_id'];
    $sid = (int) $a['seat_id'];
    if (!isset($activeAssignByEmp[$eid])) {
        $activeAssignByEmp[$eid] = array();
    }
    $activeAssignByEmp[$eid][] = $a;
    if (!isset($activeAssignBySeat[$sid])) {
        $activeAssignBySeat[$sid] = array();
    }
    $activeAssignBySeat[$sid][] = $a;
}

$exceptionByEmp = array();
foreach ($exceptions as $ex) {
    if (($ex['status'] ?? '') === 'active') {
        $exceptionByEmp[(int) $ex['employee_id']] = $ex;
    }
}

// Org unit by legacy department
$ouByLegacyDept = array();
foreach ($orgUnits as $o) {
    $ld = (int) ($o['legacy_department_id'] ?? 0);
    if ($ld > 0) {
        if (!isset($ouByLegacyDept[$ld])) {
            $ouByLegacyDept[$ld] = array();
        }
        $ouByLegacyDept[$ld][] = $o;
    }
}

// Positions by org_unit + designation
$posByKey = array();
foreach ($positions as $p) {
    if (!in_array((string) ($p['status'] ?? ''), array('active', 'frozen'), true)) {
        continue;
    }
    $ou = $ouMap[(int) ($p['org_unit_id'] ?? 0)] ?? array();
    $legacyDept = (int) ($ou['legacy_department_id'] ?? 0);
    $desig = (int) ($p['designation_id'] ?? 0);
    if ($legacyDept > 0 && $desig > 0) {
        $k = $legacyDept . ':' . $desig;
        if (!isset($posByKey[$k])) {
            $posByKey[$k] = array();
        }
        $posByKey[$k][] = $p;
    }
}

// Seat occupancy
$filledByPos = array();
$vacantSeatsByPos = array();
$countableByPos = array();
foreach ($seats as $s) {
    $pid = (int) $s['position_id'];
    $ctrl = (string) ($s['control_status'] ?? '');
    if (in_array($ctrl, array('active', 'frozen', 'future'), true)) {
        if (!isset($countableByPos[$pid])) {
            $countableByPos[$pid] = 0;
        }
        $countableByPos[$pid]++;
        $sid = (int) $s['id'];
        $occupied = !empty($activeAssignBySeat[$sid]);
        if ($occupied) {
            if (!isset($filledByPos[$pid])) {
                $filledByPos[$pid] = 0;
            }
            $filledByPos[$pid]++;
        } elseif (in_array($ctrl, array('active', 'future'), true)) {
            if (!isset($vacantSeatsByPos[$pid])) {
                $vacantSeatsByPos[$pid] = array();
            }
            $vacantSeatsByPos[$pid][] = $s;
        }
    }
}

// Known identity anomalies
$knownConflicts = array(9, 41, 94);
$knownOrphans = array(52, 56);

$employeeAudit = array();
$mappingProposals = array();
$classCounts = array(
    'FULLY_MAPPED' => 0,
    'LEGACY_ONLY' => 0,
    'AUTO_MAPPABLE' => 0,
    'AMBIGUOUS' => 0,
    'NO_ORG_MATCH' => 0,
    'NO_POSITION_MATCH' => 0,
    'OVER_CAPACITY' => 0,
    'MULTIPLE_ACTIVE_ASSIGNMENTS' => 0,
    'INVALID_SEAT' => 0,
    'CROSS_BRAND_REFERENCE' => 0,
    'HISTORICAL_NO_ACTIVE_ASSIGNMENT' => 0,
    'APPROVED_EXCEPTION' => 0,
);
$empClassCounts = array(
    'ACTIVE_REAL' => 0,
    'INACTIVE_REAL' => 0,
    'RESIGNED_HISTORICAL' => 0,
    'DEMO_TEST' => 0,
    'NEEDS_REVIEW' => 0,
);

foreach ($users as $u) {
    $eid = (int) $u['id'];
    $empClass = classifyEmployeeRecord($u);
    $empClassCounts[$empClass] = ($empClassCounts[$empClass] ?? 0) + 1;

    $bid = (int) ($u['branch_id'] ?? 0);
    $did = (int) ($u['department_id'] ?? 0);
    $gid = (int) ($u['designation_id'] ?? 0);
    $branch = $branchMap[$bid] ?? array();
    $dept = $deptMap[$did] ?? array();
    $desig = $desigMap[$gid] ?? array();

    $assigns = $activeAssignByEmp[$eid] ?? array();
    $primary = count($assigns) === 1 ? $assigns[0] : (count($assigns) > 0 ? $assigns[0] : array());
    $positionId = (int) ($primary['position_id'] ?? 0);
    $seatId = (int) ($primary['seat_id'] ?? 0);
    $position = $posMap[$positionId] ?? array();
    $seat = $seatMap[$seatId] ?? array();
    $mappedOuId = (int) ($position['org_unit_id'] ?? 0);
    if ($mappedOuId <= 0 && $did > 0 && isset($ouByLegacyDept[$did]) && count($ouByLegacyDept[$did]) === 1) {
        $mappedOuId = (int) $ouByLegacyDept[$did][0]['id'];
    }
    $mappedOu = $ouMap[$mappedOuId] ?? array();

    $erpId = (int) ($u['external_user_id'] ?? 0);
    $factorId = (int) ($u['factor_user_id'] ?? 0);

    $structural = 'LEGACY_ONLY';
    $recommended = 'REQUIRES_HR_REVIEW';
    $confidence = 'LOW';
    $reasons = array();

    if (in_array($eid, $knownConflicts, true)) {
        $reasons[] = 'KNOWN_IDENTITY_CONFLICT';
    }
    if (in_array($eid, $knownOrphans, true)) {
        $reasons[] = 'KNOWN_ORPHAN_ERP_FACTOR';
    }

    if (count($assigns) > 1) {
        $structural = 'MULTIPLE_ACTIVE_ASSIGNMENTS';
        $recommended = 'DO_NOT_CHANGE';
        $confidence = 'HIGH';
        $reasons[] = 'Multiple active primary assignments';
    } elseif (!empty($assigns)) {
        $ok = true;
        if (empty($position['id'])) {
            $structural = 'INVALID_SEAT';
            $ok = false;
            $reasons[] = 'Assignment position missing';
        }
        if (empty($seat['id'])) {
            $structural = 'INVALID_SEAT';
            $ok = false;
            $reasons[] = 'Assignment seat missing';
        }
        if (!empty($position['id']) && (int) ($position['brand_id'] ?? 0) !== $brandId) {
            $structural = 'CROSS_BRAND_REFERENCE';
            $ok = false;
        }
        if (!empty($seat['id']) && (int) ($seat['brand_id'] ?? 0) !== $brandId) {
            $structural = 'CROSS_BRAND_REFERENCE';
            $ok = false;
        }
        if (!empty($seat['id']) && (int) ($seat['position_id'] ?? 0) !== $positionId) {
            $structural = 'INVALID_SEAT';
            $ok = false;
            $reasons[] = 'Seat does not belong to position';
        }
        if ($ok) {
            $structural = 'FULLY_MAPPED';
            $recommended = 'DO_NOT_CHANGE';
            $confidence = 'HIGH';
            $reasons[] = 'Valid active primary assignment';
        }
    } elseif (isset($exceptionByEmp[$eid])) {
        $structural = 'APPROVED_EXCEPTION';
        $recommended = 'DO_NOT_CHANGE';
        $confidence = 'HIGH';
        $reasons[] = 'Approved workforce exception';
    } elseif (in_array($empClass, array('RESIGNED_HISTORICAL', 'INACTIVE_REAL'), true)) {
        $structural = 'HISTORICAL_NO_ACTIVE_ASSIGNMENT';
        $recommended = 'DO_NOT_CHANGE';
        $confidence = 'HIGH';
        $reasons[] = 'Historical/inactive — no forced active assignment';
    } elseif ($empClass === 'DEMO_TEST') {
        $structural = 'LEGACY_ONLY';
        $recommended = 'REQUIRES_HR_REVIEW';
        $confidence = 'MEDIUM';
        $reasons[] = 'Suspected demo/test employee';
    } else {
        // Active real without assignment — propose mapping
        if ($did <= 0 || !isset($ouByLegacyDept[$did]) || count($ouByLegacyDept[$did]) === 0) {
            $structural = 'NO_ORG_MATCH';
            $recommended = 'REQUIRES_HR_REVIEW';
            $confidence = 'MEDIUM';
            $reasons[] = 'No org unit mapped for department_id=' . $did;
        } elseif (count($ouByLegacyDept[$did]) > 1) {
            $structural = 'AMBIGUOUS';
            $recommended = 'REQUIRES_HR_REVIEW';
            $confidence = 'MEDIUM';
            $reasons[] = 'Multiple org units for legacy department';
        } elseif ($gid <= 0) {
            $structural = 'NO_POSITION_MATCH';
            $recommended = 'REQUIRES_HR_REVIEW';
            $confidence = 'MEDIUM';
            $reasons[] = 'Missing designation';
        } else {
            $key = $did . ':' . $gid;
            $matches = $posByKey[$key] ?? array();
            if (count($matches) === 0) {
                $structural = 'NO_POSITION_MATCH';
                $recommended = 'REQUIRES_HR_REVIEW';
                $confidence = 'MEDIUM';
                $reasons[] = 'No position for department+designation';
            } elseif (count($matches) > 1) {
                $structural = 'AMBIGUOUS';
                $recommended = 'REQUIRES_HR_REVIEW';
                $confidence = 'HIGH';
                $reasons[] = 'Multiple positions match department+designation (' . count($matches) . ')';
            } else {
                $p = $matches[0];
                $pid = (int) $p['id'];
                $vacancies = $vacantSeatsByPos[$pid] ?? array();
                if (empty($vacancies)) {
                    $structural = 'OVER_CAPACITY';
                    $recommended = 'REQUIRES_HR_REVIEW';
                    $confidence = 'HIGH';
                    $reasons[] = 'Unique position match but no vacant seat';
                } else {
                    $structural = 'AUTO_MAPPABLE';
                    $recommended = 'SAFE_AUTO_APPLY';
                    $confidence = 'HIGH';
                    $reasons[] = 'Exactly one position + vacant seat';
                }
            }
        }
    }

    $classCounts[$structural] = ($classCounts[$structural] ?? 0) + 1;

    $proposedOu = null;
    $proposedPos = null;
    $proposedSeat = null;
    if ($structural === 'AUTO_MAPPABLE' && $did > 0 && $gid > 0) {
        $ouCand = $ouByLegacyDept[$did][0];
        $pCand = $posByKey[$did . ':' . $gid][0];
        $sCand = ($vacantSeatsByPos[(int) $pCand['id']] ?? array())[0] ?? null;
        $proposedOu = array(
            'id' => (int) $ouCand['id'],
            'code' => $ouCand['code'] ?? '',
            'name' => $ouCand['name'] ?? '',
        );
        $proposedPos = array(
            'id' => (int) $pCand['id'],
            'code' => $pCand['position_code'] ?? '',
            'name' => $pCand['position_name'] ?? '',
        );
        if ($sCand) {
            $proposedSeat = array(
                'id' => (int) $sCand['id'],
                'code' => $sCand['seat_code'] ?? '',
            );
        }
    } elseif ($structural === 'FULLY_MAPPED') {
        $proposedOu = array('id' => $mappedOuId, 'code' => $mappedOu['code'] ?? '', 'name' => $mappedOu['name'] ?? '');
        $proposedPos = array('id' => $positionId, 'code' => $position['position_code'] ?? '', 'name' => $position['position_name'] ?? '');
        $proposedSeat = array('id' => $seatId, 'code' => $seat['seat_code'] ?? '');
    }

    $row = array(
        'employee_id' => $eid,
        'brand_id' => (int) ($u['brand_id'] ?? 0),
        'employee_code' => (string) ($u['employee_code'] ?? ''),
        'name' => (string) ($u['display_name'] ?? ''),
        'employment_status' => (string) ($u['status'] ?? ''),
        'employment_stage' => (string) ($u['employment_stage'] ?? ''),
        'employee_class' => $empClass,
        'erp_user_id' => $erpId,
        'factor_user_id' => $factorId,
        'branch_id' => $bid ?: null,
        'branch_name' => (string) ($branch['branch_name'] ?? ''),
        'department_id' => $did ?: null,
        'department_name' => (string) ($dept['department_name'] ?? ''),
        'designation_id' => $gid ?: null,
        'designation_name' => (string) ($desig['designation_name'] ?? ''),
        'mapped_org_unit_id' => $mappedOuId ?: null,
        'mapped_org_unit_name' => (string) ($mappedOu['name'] ?? ''),
        'position_id' => $positionId ?: null,
        'seat_id' => $seatId ?: null,
        'active_primary_assignment_id' => (int) ($primary['id'] ?? 0) ?: null,
        'active_primary_count' => count($assigns),
        'has_exception' => isset($exceptionByEmp[$eid]),
        'classification' => $structural,
        'recommended_action' => $recommended,
        'confidence' => $confidence,
        'reasons' => $reasons,
        'identity_notes' => array_values(array_filter(array(
            in_array($eid, $knownConflicts, true) ? 'CONFLICT_CLUSTER' : null,
            in_array($eid, $knownOrphans, true) ? 'ORPHAN_ERP_FACTOR' : null,
        ))),
    );
    $employeeAudit[] = $row;

    if ($empClass === 'ACTIVE_REAL' || $structural === 'AUTO_MAPPABLE') {
        $mappingProposals[] = array(
            'employee_id' => $eid,
            'name' => $row['name'],
            'employee_class' => $empClass,
            'current' => array(
                'branch' => $row['branch_name'],
                'department' => $row['department_name'],
                'designation' => $row['designation_name'],
            ),
            'proposed_org_unit' => $proposedOu,
            'proposed_position' => $proposedPos,
            'proposed_seat' => $proposedSeat,
            'mapping_rule' => $structural === 'AUTO_MAPPABLE'
                ? 'unique_legacy_dept+designation_position_with_vacant_seat'
                : ($structural === 'FULLY_MAPPED' ? 'existing_valid_assignment' : 'none'),
            'classification' => $structural,
            'confidence' => $confidence,
            'recommended_action' => $recommended,
            'reasons' => $reasons,
        );
    }
}

// --- Org structure current ---
$roots = array();
$children = array();
foreach ($orgUnits as $o) {
    $pid = (int) ($o['parent_id'] ?? 0);
    if ($pid <= 0) {
        $roots[] = $o;
    } else {
        if (!isset($children[$pid])) {
            $children[$pid] = array();
        }
        $children[$pid][] = $o;
    }
}

function buildTree(array $node, array $children, array $ouMap, int $depth = 0): array
{
    $id = (int) $node['id'];
    $kids = array();
    foreach ($children[$id] ?? array() as $c) {
        $kids[] = buildTree($c, $children, $ouMap, $depth + 1);
    }
    return array(
        'id' => $id,
        'code' => $node['code'] ?? '',
        'name' => $node['name'] ?? '',
        'status' => $node['status'] ?? '',
        'legacy_department_id' => isset($node['legacy_department_id']) ? (int) $node['legacy_department_id'] : null,
        'branch_id' => isset($node['branch_id']) ? (int) $node['branch_id'] : null,
        'head_employee_id' => isset($node['head_employee_id']) ? (int) $node['head_employee_id'] : null,
        'classification' => classifyMasterName((string) ($node['name'] ?? ''), (string) ($node['code'] ?? '')),
        'depth' => $depth,
        'children' => $kids,
    );
}

$currentTree = array();
foreach ($roots as $r) {
    $currentTree[] = buildTree($r, $children, $ouMap, 0);
}

$maxDepth = 0;
foreach ($orgUnits as $o) {
    // compute depth
    $d = 0;
    $cur = $o;
    $guard = 0;
    while (!empty($cur['parent_id']) && $guard++ < 50) {
        $d++;
        $cur = $ouMap[(int) $cur['parent_id']] ?? array();
        if (empty($cur)) {
            break;
        }
    }
    if ($d > $maxDepth) {
        $maxDepth = $d;
    }
}

$circular = array();
foreach ($orgUnits as $o) {
    $seen = array();
    $curId = (int) $o['id'];
    $guard = 0;
    while ($curId > 0 && $guard++ < 100) {
        if (isset($seen[$curId])) {
            $circular[] = (int) $o['id'];
            break;
        }
        $seen[$curId] = true;
        $curId = (int) (($ouMap[$curId]['parent_id'] ?? 0));
    }
}

$orphanParents = array();
foreach ($orgUnits as $o) {
    $pid = (int) ($o['parent_id'] ?? 0);
    if ($pid > 0 && !isset($ouMap[$pid])) {
        $orphanParents[] = (int) $o['id'];
    }
}

$unmappedDepts = array();
$mappedDepts = array();
foreach ($departments as $d) {
    $did = (int) $d['id'];
    $cls = classifyMasterName((string) ($d['department_name'] ?? ''), (string) ($d['department_code'] ?? ''));
    if (isset($ouByLegacyDept[$did])) {
        $mappedDepts[] = array('department_id' => $did, 'name' => $d['department_name'], 'org_units' => count($ouByLegacyDept[$did]), 'class' => $cls);
    } else {
        $unmappedDepts[] = array('department_id' => $did, 'name' => $d['department_name'], 'status' => $d['status'] ?? '', 'class' => $cls);
    }
}

$orgCurrent = array(
    'brand_id' => $brandId,
    'org_unit_count' => count($orgUnits),
    'root_count' => count($roots),
    'max_depth' => $maxDepth,
    'is_flat' => $maxDepth === 0 && count($roots) > 1,
    'flat_reason' => ($maxDepth === 0 && count($roots) > 1)
        ? 'Bootstrap mapped each legacy department as an independent root; no parent_id relationships were applied.'
        : null,
    'circular_unit_ids' => $circular,
    'orphan_parent_unit_ids' => $orphanParents,
    'mapped_legacy_departments' => $mappedDepts,
    'unmapped_legacy_departments' => $unmappedDepts,
    'tree' => $currentTree,
);

// --- Proposed org structure (evidence-based, conservative) ---
// Evidence: branch distribution of employees, department names, managers, existing units.
$empByBranchDept = array();
foreach ($users as $u) {
    if (strtolower((string) ($u['status'] ?? '')) !== 'active') {
        continue;
    }
    if (classifyEmployeeRecord($u) === 'DEMO_TEST') {
        continue;
    }
    $bid = (int) ($u['branch_id'] ?? 0);
    $did = (int) ($u['department_id'] ?? 0);
    $k = $bid . ':' . $did;
    if (!isset($empByBranchDept[$k])) {
        $empByBranchDept[$k] = 0;
    }
    $empByBranchDept[$k]++;
}

$proposedNodes = array();
$proposedDecisions = array();
foreach ($orgUnits as $o) {
    $cls = classifyMasterName((string) ($o['name'] ?? ''), (string) ($o['code'] ?? ''));
    if ($cls !== 'REAL') {
        $proposedDecisions[] = array(
            'org_unit_id' => (int) $o['id'],
            'name' => $o['name'],
            'decision' => 'DO_NOT_CHANGE',
            'confidence' => 'HIGH',
            'note' => 'Non-REAL unit (' . $cls . ') — leave pending cleanup review',
        );
        continue;
    }
    // No automatic parent inference — insufficient evidence unless already parented
    $parentId = (int) ($o['parent_id'] ?? 0);
    $confidence = $parentId > 0 ? 'CONFIDENT' : 'NEEDS_HR_REVIEW';
    $proposedNodes[] = array(
        'org_unit_id' => (int) $o['id'],
        'code' => $o['code'] ?? '',
        'name' => $o['name'] ?? '',
        'current_parent_id' => $parentId ?: null,
        'proposed_parent_id' => $parentId ?: null,
        'legacy_department_id' => isset($o['legacy_department_id']) ? (int) $o['legacy_department_id'] : null,
        'branch_id' => isset($o['branch_id']) ? (int) $o['branch_id'] : null,
        'confidence' => $confidence,
        'action' => $parentId > 0 ? 'KEEP' : 'REQUIRES_HR_REVIEW',
        'evidence' => $parentId > 0
            ? array('existing_parent_already_set')
            : array('flat_root_from_legacy_department_bootstrap', 'no_deterministic_parent_evidence'),
    );
    $proposedDecisions[] = array(
        'org_unit_id' => (int) $o['id'],
        'name' => $o['name'],
        'decision' => $parentId > 0 ? 'DO_NOT_CHANGE' : 'REQUIRES_HR_REVIEW',
        'confidence' => $confidence,
        'note' => $parentId > 0 ? 'Hierarchy already set' : 'Do not invent company root/parent without HR confirmation',
    );
}

// Company root proposal — only as review item, not auto-apply
$companyRootProposal = array(
    'action' => 'REQUIRES_HR_REVIEW',
    'confidence' => 'LIKELY',
    'proposal' => 'Optional single company root (e.g. brand legal name) above current flat department roots',
    'evidence' => array(
        'multiple_root_org_units=' . count($roots),
        'is_flat=' . ($orgCurrent['is_flat'] ? 'yes' : 'no'),
        'brand_id=' . $brandId,
    ),
    'do_not_auto_apply' => true,
);

$orgProposed = array(
    'brand_id' => $brandId,
    'principle' => 'No fabricated hierarchy. Preserve flat roots until HR confirms parent relationships.',
    'company_root' => $companyRootProposal,
    'nodes' => $proposedNodes,
    'decisions' => $proposedDecisions,
    'proposed_tree_note' => 'Proposed tree equals current tree for REAL units until HR review. Non-REAL units flagged separately.',
    'proposed_tree' => $currentTree,
);

// --- Test/demo classification ---
$testDemo = array(
    'departments' => array(),
    'org_units' => array(),
    'positions' => array(),
    'employees' => array(),
    'bootstrap_reviews_stale' => array(),
);

foreach ($departments as $d) {
    $c = classifyMasterName((string) $d['department_name'], (string) ($d['department_code'] ?? ''));
    if ($c !== 'REAL') {
        $testDemo['departments'][] = array('id' => (int) $d['id'], 'name' => $d['department_name'], 'class' => $c);
    }
}
foreach ($orgUnits as $o) {
    $c = classifyMasterName((string) $o['name'], (string) ($o['code'] ?? ''));
    if ($c !== 'REAL') {
        $refs = qone($hrms, 'SELECT COUNT(*) c FROM hrms_positions WHERE brand_id=' . $brandId . ' AND org_unit_id=' . (int) $o['id']);
        $testDemo['org_units'][] = array(
            'id' => (int) $o['id'],
            'name' => $o['name'],
            'code' => $o['code'] ?? '',
            'class' => $c,
            'position_refs' => (int) ($refs['c'] ?? 0),
            'safe_to_archive' => ((int) ($refs['c'] ?? 0) === 0),
        );
    }
}
foreach ($positions as $p) {
    $c = classifyMasterName((string) $p['position_name'], (string) ($p['position_code'] ?? ''));
    if ($c !== 'REAL') {
        $testDemo['positions'][] = array('id' => (int) $p['id'], 'code' => $p['position_code'], 'name' => $p['position_name'], 'class' => $c);
    }
}
foreach ($employeeAudit as $ea) {
    if ($ea['employee_class'] === 'DEMO_TEST') {
        $testDemo['employees'][] = array(
            'employee_id' => $ea['employee_id'],
            'name' => $ea['name'],
            'code' => $ea['employee_code'],
            'status' => $ea['employment_status'],
        );
    }
}

// Stale bootstrap reviews referencing missing employees/positions
foreach ($reviews as $rv) {
    $eid = (int) ($rv['employee_id'] ?? 0);
    $pid = (int) ($rv['position_id'] ?? 0);
    $stale = false;
    $why = array();
    if ($eid > 0) {
        $exists = false;
        foreach ($users as $u) {
            if ((int) $u['id'] === $eid) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $stale = true;
            $why[] = 'employee_missing';
        }
    }
    if ($pid > 0 && !isset($posMap[$pid])) {
        $stale = true;
        $why[] = 'position_missing';
    }
    $msg = strtolower((string) ($rv['message'] ?? '') . ' ' . (string) ($rv['classification'] ?? ''));
    $payload = strtolower((string) ($rv['payload_json'] ?? ''));
    if (looksFixtureName($msg . ' ' . $payload)) {
        $why[] = 'fixture_text';
    }
    if ($stale || in_array('fixture_text', $why, true)) {
        $testDemo['bootstrap_reviews_stale'][] = array(
            'id' => (int) $rv['id'],
            'classification' => $rv['classification'] ?? '',
            'employee_id' => $eid ?: null,
            'position_id' => $pid ?: null,
            'why' => $why,
            'safe_auto_clean' => $stale,
        );
    }
}

// --- Headcount parity ---
$parityRows = array();
$planIndex = array();
foreach ($plans as $plan) {
    $deptId = (int) ($plan['department_id'] ?? 0);
    $desigId = (int) ($plan['designation_id'] ?? 0);
    if ($deptId <= 0 || $desigId <= 0) {
        continue;
    }
    $k = $deptId . ':' . $desigId;
    if (!isset($planIndex[$k])) {
        $planIndex[$k] = array('legacy_planned' => 0, 'department_id' => $deptId, 'designation_id' => $desigId);
    }
    $planIndex[$k]['legacy_planned'] += (int) ($plan['planned_headcount'] ?? ($plan['required_headcount'] ?? 0));
    $planIndex[$k]['department_name'] = (string) (($deptMap[$deptId]['department_name'] ?? ''));
    $planIndex[$k]['designation_name'] = (string) (($desigMap[$desigId]['designation_name'] ?? ''));
}

$allKeys = array_unique(array_merge(array_keys($planIndex), array_keys($posByKey)));
foreach ($allKeys as $k) {
    $parts = explode(':', $k);
    $deptId = (int) $parts[0];
    $desigId = (int) $parts[1];
    $legacy = isset($planIndex[$k]) ? (int) $planIndex[$k]['legacy_planned'] : null;
    $posGroup = $posByKey[$k] ?? array();
    $approved = 0;
    $countable = 0;
    $filled = 0;
    foreach ($posGroup as $p) {
        $pid = (int) $p['id'];
        $approved += (int) ($p['approved_headcount'] ?? 0);
        $countable += (int) ($countableByPos[$pid] ?? 0);
        $filled += (int) ($filledByPos[$pid] ?? 0);
    }
    $activeEmp = 0;
    $mapped = 0;
    $unmapped = 0;
    foreach ($users as $u) {
        if ((int) ($u['department_id'] ?? 0) !== $deptId || (int) ($u['designation_id'] ?? 0) !== $desigId) {
            continue;
        }
        if (strtolower((string) ($u['status'] ?? '')) !== 'active') {
            continue;
        }
        if (classifyEmployeeRecord($u) === 'DEMO_TEST') {
            continue;
        }
        $activeEmp++;
        $eid = (int) $u['id'];
        if (!empty($activeAssignByEmp[$eid])) {
            $mapped++;
        } elseif (isset($exceptionByEmp[$eid])) {
            // excluded
        } else {
            $unmapped++;
        }
    }
    $status = 'RECONCILED';
    if ($legacy === null && !empty($posGroup)) {
        $status = 'NO_LEGACY_PLAN';
    } elseif ($legacy !== null && empty($posGroup)) {
        $status = 'NO_NEW_POSITION';
    } elseif ($filled > $approved) {
        $status = 'OVER_CAPACITY';
    } elseif ($unmapped > 0) {
        $status = 'EMPLOYEE_UNMAPPED';
    } elseif ($legacy !== null && $legacy !== $approved) {
        $status = 'HEADCOUNT_MISMATCH';
    }
    $parityRows[] = array(
        'group_key' => $k,
        'label' => trim(($planIndex[$k]['designation_name'] ?? ($desigMap[$desigId]['designation_name'] ?? '')) . ' — ' . ($planIndex[$k]['department_name'] ?? ($deptMap[$deptId]['department_name'] ?? ''))),
        'legacy_plan' => $legacy,
        'new_approved' => $approved,
        'countable_seats' => $countable,
        'filled' => $filled,
        'vacant' => max(0, $countable - $filled),
        'active_employees' => $activeEmp,
        'mapped' => $mapped,
        'unmapped' => $unmapped,
        'difference' => $legacy === null ? null : ($approved - $legacy),
        'status' => $status,
    );
}

$authoritySource = (string) (($authority['authority_source'] ?? '') !== '' ? $authority['authority_source'] : 'legacy_headcount');

// Seat integrity issues (safe repairs)
$seatIssues = array();
foreach ($positions as $p) {
    if (!in_array((string) ($p['status'] ?? ''), array('active', 'frozen'), true)) {
        continue;
    }
    $pid = (int) $p['id'];
    $approved = (int) ($p['approved_headcount'] ?? 0);
    $countable = (int) ($countableByPos[$pid] ?? 0);
    if ($approved !== $countable) {
        $seatIssues[] = array(
            'position_id' => $pid,
            'code' => $p['position_code'],
            'approved' => $approved,
            'countable' => $countable,
            'action' => ($approved > $countable) ? 'SAFE_AUTO_APPLY_create_missing_seats_via_service' : 'REQUIRES_HR_REVIEW_reduce_or_abolish_vacant',
        );
    }
}

$summary = array(
    'generated_at' => date('c'),
    'brand_id' => $brandId,
    'workforce_authority' => $authoritySource,
    'counts' => array(
        'employees_total' => count($users),
        'employee_classes' => $empClassCounts,
        'structural_classes' => $classCounts,
        'branches' => count($branches),
        'departments' => count($departments),
        'designations' => count($designations),
        'org_units' => count($orgUnits),
        'root_org_units' => count($roots),
        'positions' => count($positions),
        'seats' => count($seats),
        'assignments' => count($assignments),
        'active_primary_assignments' => array_sum(array_map('count', $activeAssignByEmp)),
        'bootstrap_reviews' => count($reviews),
        'headcount_plans' => count($plans),
        'exceptions_active' => count($exceptionByEmp),
    ),
    'safe_auto_apply_candidates' => array(
        'auto_mappable_employees' => array_values(array_filter($mappingProposals, function ($m) {
            return ($m['recommended_action'] ?? '') === 'SAFE_AUTO_APPLY';
        })),
        'stale_bootstrap_reviews' => array_values(array_filter($testDemo['bootstrap_reviews_stale'], function ($r) {
            return !empty($r['safe_auto_clean']);
        })),
        'seat_integrity' => array_values(array_filter($seatIssues, function ($s) {
            return strpos($s['action'], 'SAFE_AUTO_APPLY') === 0;
        })),
    ),
    'requires_hr_review' => array(
        'org_hierarchy_parenting' => true,
        'company_root' => true,
        'ambiguous_or_over_capacity_mappings' => true,
        'identity_conflicts' => $knownConflicts,
        'orphan_identities' => $knownOrphans,
    ),
);

// Write outputs
file_put_contents($outDir . '/summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outDir . '/employee_audit.json', json_encode($employeeAudit, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outDir . '/org_structure_current.json', json_encode($orgCurrent, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outDir . '/org_structure_proposed.json', json_encode($orgProposed, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outDir . '/employee_mapping_proposals.json', json_encode($mappingProposals, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outDir . '/test_demo_classification.json', json_encode($testDemo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
file_put_contents($outDir . '/headcount_parity.json', json_encode(array(
    'authority' => $authoritySource,
    'note' => 'Do not switch workforce authority in this task.',
    'rows' => $parityRows,
    'seat_issues' => $seatIssues,
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Read-only SQL pack
$sqlPack = "-- READ-ONLY validation queries for Employee Master Data Reconciliation\n"
    . "-- Brand scoped to {$brandId}\n\n"
    . "SELECT status, employment_stage, COUNT(*) c FROM hrms_users WHERE brand_id={$brandId} AND user_type='employee' GROUP BY status, employment_stage;\n"
    . "SELECT COUNT(*) roots FROM hrms_org_units WHERE brand_id={$brandId} AND (parent_id IS NULL OR parent_id=0);\n"
    . "SELECT p.id, p.position_code, p.approved_headcount,\n"
    . " (SELECT COUNT(*) FROM hrms_position_seats s WHERE s.position_id=p.id AND s.control_status IN ('active','frozen','future')) countable\n"
    . "FROM hrms_positions p WHERE p.brand_id={$brandId};\n"
    . "SELECT employee_id, COUNT(*) c FROM hrms_employee_position_assignments\n"
    . " WHERE brand_id={$brandId} AND status='active' AND is_primary=1 GROUP BY employee_id HAVING c>1;\n"
    . "SELECT authority_source FROM hrms_workforce_authority WHERE brand_id={$brandId};\n";
file_put_contents($outDir . '/readonly_validation.sql', $sqlPack);

echo "OUT={$outDir}\n";
echo "employees=" . count($users) . " auto_mappable=" . count($summary['safe_auto_apply_candidates']['auto_mappable_employees']) . "\n";
echo "authority={$authoritySource}\n";
echo json_encode($summary['counts'], JSON_PRETTY_PRINT) . "\n";
