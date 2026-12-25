<?php
// Local packaging utility; not shipped to the server.
declare(strict_types=1);

require dirname(__DIR__) . '/app/Services/Grid/GridColumnMap.php';

use App\Services\Grid\GridColumnMap;

function runMysql(string $sql): string
{
    $cmd = array('C:\\Program Files\\Ampps\\mysql\\bin\\mysql.exe', '--host=127.0.0.1', '--user=root', '--batch', '--skip-column-names', '--raw', '--execute=' . $sql);
    $p = proc_open($cmd, array(0 => array('pipe','r'), 1 => array('pipe','w'), 2 => array('pipe','w')), $pipes, null, null, array('bypass_shell'=>true));
    if (!is_resource($p)) throw new RuntimeException('Local MySQL process unavailable.');
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    if (proc_close($p) !== 0) throw new RuntimeException('Local metadata or scratch SQL failed: ' . trim($err));
    return $output;
}

function q(string $value): string { return "'" . str_replace("'", "''", $value) . "'"; }
function ident(string $value): string {
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $value)) throw new RuntimeException('Invalid schema identifier.');
    return '`' . $value . '`';
}
function qualified(string $db, string $table): string { return ident($db) . '.' . ident($table); }
function rows(string $data): array {
    return $data === '' ? array() : array_map(function ($line) {return explode("\t", $line);}, preg_split('/\r?\n/', rtrim($data, "\r\n")));
}
function parseDump(string $file, string $db): array {
    $fp = fopen($file,'rb');
    if (!$fp) throw new RuntimeException('Cannot open supplied dump: ' . basename($file));
    $tables = array(); $table = null; $alter = null; $header = false;
    try {
        while (($line = fgets($fp)) !== false) {
            if (strpos($line, '-- Database: ' . ident($db)) === 0) $header = true;
            if (preg_match('/^CREATE TABLE (?:IF NOT EXISTS )?`([a-zA-Z0-9_]+)`\s*\(/i',$line,$m)) {
                if (isset($tables[$m[1]]) || $table !== null) throw new RuntimeException('Repeated or incomplete CREATE TABLE in ' . basename($file));
                $table=$m[1]; $alter=null; $tables[$table]=array('cols'=>array(),'indexes'=>array(),'ddl'=>$line);
                continue;
            }
            if ($table !== null) {
                $tables[$table]['ddl'] .= $line;
                if (preg_match('/^\s+`([a-zA-Z0-9_]+)`\s+(.+?)\s*,?\s*$/',$line,$m)) $tables[$table]['cols'][$m[1]]=$m[2];
                addIndex($tables[$table]['indexes'], $line);
                if (preg_match('/^\).*;\s*$/',$line)) $table=null;
                continue;
            }
            if (preg_match('/^ALTER TABLE `([a-zA-Z0-9_]+)`\s*(.*)$/i',$line,$m)) {
                $alter=isset($tables[$m[1]]) ? $m[1] : null;
                $line=$m[2];
            }
            if ($alter !== null) {
                addIndex($tables[$alter]['indexes'], $line);
                if (preg_match('/;\s*$/',$line)) $alter=null;
            }
        }
    } finally {fclose($fp);}
    if (!$header || !$tables || $table !== null) throw new RuntimeException('Unexpected SQL dump format: ' . basename($file));
    return $tables;
}
function addIndex(array &$indexes, string $line): void {
    if (preg_match('/^\s*(?:ADD\s+)?(UNIQUE\s+|FULLTEXT\s+|SPATIAL\s+)?(?:KEY|INDEX)\s+`([a-z0-9_]+)`\s*\(\s*`([a-z0-9_]+)`(\s*\(\d+\))?/i',$line,$m)) {
        $indexes[$m[2]]=array($m[3], $m[1] === '' && empty($m[4]));
    }
}
function missingCheck(string $db, array $colRows, array $idxRows): array {
    $s=q($db);
    $ddl=' VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL';
    $cols = array_map(function ($row) {return 'SELECT ' . q($row[0]) . ' AS tbl, ' . q($row[1]) . ' AS src, ' . q($row[2]) . ' AS dst';},$colRows);
    $idx = array_map(function ($row) {return 'SELECT ' . q($row[0]) . ' AS tbl, ' . q($row[1]) . ' AS dst, ' . q($row[2]) . ' AS idx';},$idxRows);
    $numeric="('tinyint','smallint','mediumint','int','bigint')";
    $sourceOk="(n.DATA_TYPE IN $numeric OR (e.tbl='hrms_rec_v2_onboarding_identity_links' AND e.src='factor_user_id' AND n.COLUMN_TYPE='varchar(96)'))";
    $valid="c.DATA_TYPE='varchar' AND c.CHARACTER_MAXIMUM_LENGTH>=100 AND c.IS_NULLABLE='YES' AND c.COLLATION_NAME IN ('utf8_unicode_ci','utf8mb3_unicode_ci')";
    $colSql="SELECT e.tbl, e.src, e.dst, c.COLUMN_TYPE, c.IS_NULLABLE, c.COLLATION_NAME,\n"
        . " CASE WHEN t.TABLE_NAME IS NULL THEN 'MISSING_TABLE' WHEN n.COLUMN_NAME IS NULL THEN 'MISSING_SOURCE' WHEN NOT $sourceOk THEN 'INCOMPATIBLE_SOURCE'\n"
        . " WHEN c.COLUMN_NAME IS NULL THEN 'MISSING_GRID_COLUMN' WHEN $valid THEN 'PRESENT' ELSE 'INCOMPATIBLE_GRID_COLUMN' END AS status,\n"
        . " CASE WHEN t.TABLE_NAME IS NOT NULL AND $sourceOk AND c.COLUMN_NAME IS NULL\n"
        . " THEN CONCAT('ALTER TABLE `$db`.`',e.tbl,'` ADD COLUMN `',e.dst,'`$ddl;') END AS review_sql\n"
        . 'FROM (' . implode("\nUNION ALL ",$cols) . ") e\n"
        . "LEFT JOIN information_schema.TABLES t ON t.TABLE_SCHEMA=$s AND t.TABLE_NAME=e.tbl AND t.TABLE_TYPE='BASE TABLE'\n"
        . "LEFT JOIN information_schema.COLUMNS n ON n.TABLE_SCHEMA=$s AND n.TABLE_NAME=e.tbl AND n.COLUMN_NAME=e.src\n"
        . "LEFT JOIN information_schema.COLUMNS c ON c.TABLE_SCHEMA=$s AND c.TABLE_NAME=e.tbl AND c.COLUMN_NAME=e.dst ORDER BY e.tbl,e.dst;";
    $indexSql="SELECT e.tbl, e.idx, e.dst,\n"
        . " CASE WHEN c.COLUMN_NAME IS NULL THEN 'WAIT_FOR_GRID_COLUMN' WHEN NOT ($valid) THEN 'INCOMPATIBLE_GRID_COLUMN'\n"
        . " WHEN good.INDEX_NAME IS NOT NULL THEN 'PRESENT' WHEN named.INDEX_NAME IS NOT NULL THEN 'INDEX_NAME_CONFLICT' ELSE 'MISSING_INDEX' END AS status,\n"
        . " CASE WHEN ($valid) AND good.INDEX_NAME IS NULL AND named.INDEX_NAME IS NULL\n"
        . " THEN CONCAT('ALTER TABLE `$db`.`',e.tbl,'` ADD INDEX `',e.idx,'` (`',e.dst,'`);') END AS review_sql\n"
        . 'FROM (' . implode("\nUNION ALL ",$idx) . ") e\n"
        . "LEFT JOIN information_schema.COLUMNS c ON c.TABLE_SCHEMA=$s AND c.TABLE_NAME=e.tbl AND c.COLUMN_NAME=e.dst\n"
        . "LEFT JOIN (SELECT TABLE_NAME,COLUMN_NAME,MIN(INDEX_NAME) AS INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=$s AND NON_UNIQUE=1 AND SEQ_IN_INDEX=1 AND SUB_PART IS NULL GROUP BY TABLE_NAME,COLUMN_NAME) good ON good.TABLE_NAME=e.tbl AND good.COLUMN_NAME=e.dst\n"
        . "LEFT JOIN information_schema.STATISTICS named ON named.TABLE_SCHEMA=$s AND named.TABLE_NAME=e.tbl AND named.INDEX_NAME=e.idx AND named.SEQ_IN_INDEX=1 ORDER BY e.tbl,e.idx;";
    return array($colSql,$indexSql);
}
function rewriteTarget(string $sql, string $old, string $new): string {
    return str_replace(array(ident($old), q($old)), array(ident($new), q($new)), $sql);
}
function auditResult(string $sql, int $statusCol, string $expect, int $count): void {
    $rows=rows(runMysql($sql));
    if (count($rows)!==$count) throw new RuntimeException('Unexpected scratch preflight row count.');
    foreach ($rows as $row) if ($row[$statusCol]!==$expect) throw new RuntimeException('Unexpected scratch preflight status: '.$row[$statusCol]);
}

if ($argc !== 3) throw new RuntimeException('Expected two arguments; argc=' . $argc);
if (!is_dir($argv[1])) throw new RuntimeException('Cannot access dump directory.');
if (!is_dir($argv[2])) throw new RuntimeException('Cannot access staging directory.');
$dumps=array('hrms_db'=>'hrms_db (26).sql','inventory_db'=>'inventory_db (7).sql','tracking_db'=>'tracking_db (2).sql','attendance_db'=>'attendance_db (10).sql');
$names=array('hrms_db'=>'01_HRMS_GRID_ID_UPDATE.sql','inventory_db'=>'02_INVENTORY_GRID_ID_UPDATE.sql','tracking_db'=>'03_TRACKING_GRID_ID_UPDATE.sql','attendance_db'=>'04_ATTENDANCE_GRID_ID_CHECK.sql');
$maps=GridColumnMap::databases();
$idxMap=GridColumnMap::secondaryIndexes();
$idxMap['hrms_db'] += $idxMap['messaging_db'];
$schemaList=implode(',',array_map('q',array_keys($dumps)));
$local=array();
foreach(rows(runMysql("SELECT TABLE_SCHEMA,TABLE_NAME,COLUMN_NAME,DATA_TYPE,COLUMN_TYPE,IS_NULLABLE,COALESCE(COLLATION_NAME,'') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA IN ($schemaList) ORDER BY TABLE_SCHEMA,TABLE_NAME,ORDINAL_POSITION")) as $r) {
    $local[$r[0]][$r[1]][$r[2]]=array_slice($r,3);
}
$summary=array('Source of migration: supplied server dump DDL compared with live local schema metadata and GridColumnMap.php. No dump rows imported.');
$scratchPlan=array();
foreach($dumps as $db=>$filename) {
    $file=$argv[1].DIRECTORY_SEPARATOR.$filename;
    $prod=parseDump($file,$db);
    $dbLocal=$local[$db] ?? array();
    if (!$dbLocal) throw new RuntimeException('Local database missing: '.$db);
    $onlyProd=array_keys(array_diff_key($prod,$dbLocal));
    $onlyLocal=array_keys(array_diff_key($dbLocal,$prod));
    $colsProd=array(); $colsLocal=array();
    foreach($prod as $t=>$def) if(isset($dbLocal[$t])) {
        foreach(array_diff_key($def['cols'],$dbLocal[$t]) as $c=>$v) $colsProd[]=$t.'.'.$c;
        foreach(array_diff_key($dbLocal[$t],$def['cols']) as $c=>$v) $colsLocal[]=$t.'.'.$c;
    }
    $head="-- {$names[$db]}\n-- Target: $db. Exact supplied server dump: $filename.\n-- Source SHA-256: ".hash_file('sha256',$file)."\n";
    $summary[]="\n$db: ".count($prod)." server tables, ".count($dbLocal)." local objects.";
    $summary[]='  Server-only tables (by name): '.(implode(', ',$onlyProd) ?: 'none');
    $summary[]='  Local-only tables (by name): '.(implode(', ',$onlyLocal) ?: 'none');
    $summary[]='  Server-only columns in common tables (by name): '.(implode(', ',$colsProd) ?: 'none');
    $other=array_values(array_filter($colsLocal,function($col){return !preg_match('/(?:\.|_)grid_id$/',$col);}));
    $summary[]='  Local-only non-GRID columns in common tables (not migrated): '.(implode(', ',$other) ?: 'none');
    if ($db==='attendance_db') {
        $check="SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA='attendance_db' ORDER BY TABLE_NAME;\n"
            ."SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='attendance_db' AND (COLUMN_NAME REGEXP '(^|_)grid_id$|(^|_)user_id$|employee_id$' OR COLUMN_NAME IN ('identity_source','external_user_id')) ORDER BY TABLE_NAME,ORDINAL_POSITION;\n"
            ."SELECT TABLE_NAME,INDEX_NAME,COLUMN_NAME,NON_UNIQUE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='attendance_db' AND COLUMN_NAME REGEXP '(^|_)grid_id$' ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX;\n";
        file_put_contents($argv[2].DIRECTORY_SEPARATOR.$names[$db],$head."-- Read only. Attendance retains local employee and external identity links; no GRID companion is required.\n".$check);
        $summary[]='  GRID column/index changes: 0; Attendance verification only.';
        $scratchPlan[$db]=array('ddl'=>array_map(function($def){return $def['ddl'];},$prod),'check'=>$check);
        continue;
    }
    $colRows=array(); $idxRows=array(); $added=0; $indexed=0; $apply=array(); $ddl=array();
    foreach ($maps[$db] as $t=>$pairs) {
        if (!isset($prod[$t],$dbLocal[$t])) throw new RuntimeException("Missing mapped table: $db.$t");
        $defs=$prod[$t]['cols'];
        $actions=array();
        foreach ($pairs as $source=>$grid) {
            if (!isset($defs[$source],$dbLocal[$t][$source],$dbLocal[$t][$grid])) throw new RuntimeException("Unverified mapping: $db.$t.$source -> $grid");
            $legacyText = $t==='hrms_rec_v2_onboarding_identity_links' && $source==='factor_user_id'
                && preg_match('/^varchar\(96\)/i',$defs[$source]) && $dbLocal[$t][$source][1]==='varchar(96)';
            if (!$legacyText && (!preg_match('/^(?:(?:tiny|small|medium|big)?int)\b/i',$defs[$source]) || !preg_match('/^(?:(?:tiny|small|medium|big)?int)$/',$dbLocal[$t][$source][0]))) throw new RuntimeException("Unverified identity source type: $db.$t.$source");
            $definition=$dbLocal[$t][$grid];
            if ($definition[0]!=='varchar' || $definition[1]!=='varchar(100)' || $definition[2]!=='YES' || !in_array($definition[3],array('utf8_unicode_ci','utf8mb3_unicode_ci'),true)) throw new RuntimeException("Local GRID definition does not match: $db.$t.$grid");
            $colRows[]=array($t,$source,$grid);
            if (isset($defs[$grid])) {
                if (!preg_match('/^varchar\((?:100|[1-9][0-9]{2,})\)/i',$defs[$grid]) || preg_match('/\bNOT NULL\b/i',$defs[$grid])) throw new RuntimeException("Incompatible existing dump GRID column: $db.$t.$grid");
                continue;
            }
            $actions[]='  ADD COLUMN '.ident($grid).' VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL DEFAULT NULL';
            $added++;
        }
        if (isset($idxMap[$db][$t])) {
            $grid=$idxMap[$db][$t];
            $idx='idx_'.$t.'_'.$grid;
            $idxRows[]=array($t,$grid,$idx);
            $good=in_array(array($grid,true),$prod[$t]['indexes'],true);
            if (!$good && isset($prod[$t]['indexes'][$idx])) throw new RuntimeException("Conflicting dump index: $db.$t.$idx");
            if (!$good) {
                $actions[]='  ADD INDEX '.ident($idx).' ('.ident($grid).')';
                $indexed++;
            }
        }
        if ($actions) $apply[]='ALTER TABLE '.qualified($db,$t)."\n".implode(",\n",$actions).';';
        $ddl[$t]=$prod[$t]['ddl'];
    }
    $checks=missingCheck($db,$colRows,$idxRows);
    $sql=$head."-- MySQL 5.7-compatible statements. No Factor database reads or writes. No data updates.\n"
        ."-- RUN ONLY PART A FIRST (select and run it in phpMyAdmin). It changes nothing.\n"
        ."-- Run Part B only if live metadata agrees with the supplied dump. Static ADD statements are NOT rerunnable.\n"
        ."-- After a partial attempt, do not run all of Part B: review/copy missing column statements from Part A,\n"
        ."-- apply them separately, rerun Part A, then review/copy missing index statements. Stop on any conflict.\n"
        ."-- A pending index is normally WAIT_FOR_GRID_COLUMN until its companion column has been added.\n"
        ."-- Post-check: rerun Part A; every required column and index should be PRESENT.\n\n"
        ."-- BEGIN PART A: READ-ONLY PREFLIGHT\n".implode("\n\n",$checks)."\n-- END PART A\n\n"
        ."-- BEGIN PART B: APPLY ONLY AFTER REVIEW ($added columns, $indexed non-unique indexes)\n".implode("\n\n",$apply)."\n-- END PART B\n";
    file_put_contents($argv[2].DIRECTORY_SEPARATOR.$names[$db],$sql);
    $summary[]="  GRID: ".count($colRows)." verified local pairs; $added missing columns, $indexed missing non-unique indexes in the exact server dump.";
    $scratchPlan[$db]=array('ddl'=>$ddl,'checks'=>$checks,'apply'=>$apply,'cols'=>count($colRows),'indexes'=>count($idxRows),'sentinel'=>$colRows[0]);
}

// Scratch tests use table definitions only, never employee or operational rows from the dumps.
// Keep scratch names random and drop only a schema created successfully by this process.
foreach($scratchPlan as $db=>$plan) {
    $scratch='griddeploy_'.bin2hex(random_bytes(7));
    runMysql('CREATE DATABASE '.ident($scratch));
    try {
        foreach ($plan['ddl'] as $t=>$ddl) {
            // Ignore quoted column comments/defaults when checking the SQL shape.
            $shape = preg_replace("~'(?:[^'\\\\]|\\\\.|'')*'~s", "''", $ddl);
            if (!is_string($shape) || preg_match('/\b(?:DATA DIRECTORY|INDEX DIRECTORY|TABLESPACE|SELECT|REFERENCES)\b/i',$shape)
                || substr_count(rtrim($shape),';')!==1 || !preg_match('/^CREATE TABLE (?:IF NOT EXISTS )?`[a-z0-9_]+`\s*\(/i',$shape)) {
                throw new RuntimeException("Unsafe or unsupported scratch DDL for $db.$t");
            }
            runMysql('USE '.ident($scratch).'; '.$ddl);
        }
        if ($db==='attendance_db') {
            runMysql(rewriteTarget($plan['check'],$db,$scratch));
            $summary[]='Attendance read-only queries executed on isolated tables using the supplied column DDL (no source data).';
            continue;
        }
        $checks=array_map(function($sql)use($db,$scratch){return rewriteTarget($sql,$db,$scratch);},$plan['checks']);
        auditResult($checks[0],6,'MISSING_GRID_COLUMN',$plan['cols']);
        auditResult($checks[1],3,'WAIT_FOR_GRID_COLUMN',$plan['indexes']);
        list($testTable,$testColumn,$testGrid)=$plan['sentinel'];
        $testTable=qualified($scratch,$testTable);
        // Schema-only fixture: permissive insert is scoped to this isolated CLI session.
        runMysql("SET SESSION sql_mode=''; INSERT INTO $testTable SET ".ident($testColumn).'=4321;');
        foreach($plan['apply'] as $statement) runMysql(rewriteTarget($statement,$db,$scratch));
        auditResult($checks[0],6,'PRESENT',$plan['cols']);
        auditResult($checks[1],3,'PRESENT',$plan['indexes']);
        $testRows = rows(runMysql('SELECT '.ident($testColumn).','.ident($testGrid).' FROM '.$testTable));
        if ($testRows!==array(array('4321','NULL'))) throw new RuntimeException('Synthetic identity row was not preserved.');
        $summary[]="$db: before/after preflight and all ALTER statements passed on scratch tables using production column DDL; a synthetic numeric identity stayed unchanged and its GRID companion was NULL.";
    } finally {runMysql('DROP DATABASE '.ident($scratch));}
}
$partial='griddeploy_'.bin2hex(random_bytes(7));
runMysql('CREATE DATABASE '.ident($partial));
try {
    $target=qualified($partial,'hrms_users');
    runMysql("CREATE TABLE $target (id INT PRIMARY KEY, factor_user_id INT, grid_id VARCHAR(100) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL);");
    $checks=array_map(function($sql)use($partial){return rewriteTarget($sql,'hrms_db',$partial);},$scratchPlan['hrms_db']['checks']);
    $findUser=function($sql){return array_values(array_filter(rows(runMysql($sql)),function($r){return $r[0]==='hrms_users';}))[0];};
    $c=$findUser($checks[0]); $i=$findUser($checks[1]);
    if ($c[6]!=='PRESENT' || $c[7]!=='NULL' || $i[3]!=='MISSING_INDEX' || !preg_match('/ADD INDEX/',$i[4])) throw new RuntimeException('Partial preflight did not isolate the remaining index.');
    runMysql("ALTER TABLE $target MODIFY grid_id VARCHAR(20) CHARACTER SET utf8 COLLATE utf8_unicode_ci NULL;");
    $c=$findUser($checks[0]); $i=$findUser($checks[1]);
    if ($c[6]!=='INCOMPATIBLE_GRID_COLUMN' || $i[3]!=='INCOMPATIBLE_GRID_COLUMN' || $c[7]!=='NULL' || $i[4]!=='NULL') throw new RuntimeException('Incompatible GRID definition was not blocked.');
    $summary[]='Partial preflight verified: an existing compatible column generates no ADD COLUMN; its missing index is reported. An incompatible existing column generates no ALTER.';
} finally {runMysql('DROP DATABASE '.ident($partial));}
$summary[]='The separate local messaging_db is not a SQL target. HRMS SQL covers message tables present in hrms_db. Confirm the server messaging connection resolves to hrms_db.';
$summary[]='No schema or data updates to the four source databases or Factor. Differences outside the verified GRID map are not deployment changes.';
file_put_contents($argv[2].DIRECTORY_SEPARATOR.'SQL_COMPARISON.txt',implode("\n",$summary)."\n");
echo implode("\n",$summary)."\n";
