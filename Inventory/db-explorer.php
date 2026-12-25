<?php
/**
 * Local Inventory database explorer.
 * Open: http://localhost/Inventory/db-explorer.php
 *
 * Click a database path to see tables and details.
 * Click a table path to see columns and records.
 *
 * Local Ampps use only. PHP 7.4 compatible.
 */

declare(strict_types=1);

$remote = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
if ($remote !== '' && !in_array($remote, array('127.0.0.1', '::1'), true)) {
    http_response_code(403);
    echo 'This explorer is available on localhost only.';
    exit;
}

$allowedDatabases = array(
    'inventory_db' => 'Warehouse tables used by the Inventory module',
    'erp_db' => 'Request tables used by Inventory requests',
    'factor_db2' => 'Factor identity, brand, branch, and module grants',
);

$sensitiveColumnPattern = '/(password|passwd|pwd|secret|token|otp|hash|salt|api_key|private_key)/i';
$pageSize = 50;

function explorerEnv(string $key, string $default): string
{
    $value = getenv($key);
    if ($value === false || trim((string) $value) === '') {
        return $default;
    }
    return trim((string) $value);
}

function explorerConnect(string $database): mysqli
{
    $host = explorerEnv('INVENTORY_DB_HOST', '127.0.0.1');
    $port = (int) explorerEnv('INVENTORY_DB_PORT', '3306');
    $user = explorerEnv('INVENTORY_DB_USERNAME', 'root');
    $pass = explorerEnv('INVENTORY_DB_PASSWORD', 'mysql');

    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli($host, $user, $pass, $database, $port);
    if ($db->connect_errno) {
        throw new RuntimeException('Could not connect to ' . $database . '.');
    }
    $db->set_charset('utf8mb4');
    return $db;
}

function explorerIdent(string $name): string
{
    if ($name === '' || strpos($name, '`') !== false || strpos($name, "\0") !== false) {
        throw new RuntimeException('Invalid name.');
    }
    return '`' . $name . '`';
}

function explorerH($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function explorerIsSensitive(string $column, string $pattern): bool
{
    return (bool) preg_match($pattern, $column);
}

$selectedDb = isset($_GET['db']) ? (string) $_GET['db'] : '';
$selectedTable = isset($_GET['table']) ? (string) $_GET['table'] : '';
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

$error = '';
$databaseDetails = array();
$tables = array();
$columns = array();
$rows = array();
$totalRows = 0;
$totalPages = 1;

try {
    if ($selectedDb !== '' && !isset($allowedDatabases[$selectedDb])) {
        throw new RuntimeException('Unknown database path.');
    }

    if ($selectedDb !== '') {
        $conn = explorerConnect($selectedDb);
        $dbIdent = explorerIdent($selectedDb);

        $status = $conn->query(
            'SELECT SCHEMA_NAME, DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
             FROM information_schema.SCHEMATA
             WHERE SCHEMA_NAME = \'' . $conn->real_escape_string($selectedDb) . '\'
             LIMIT 1'
        );
        $databaseDetails = $status ? ($status->fetch_assoc() ?: array()) : array();

        $tableResult = $conn->query('SHOW TABLE STATUS FROM ' . $dbIdent);
        if ($tableResult) {
            while ($tableRow = $tableResult->fetch_assoc()) {
                $tables[] = $tableRow;
            }
        }

        if ($selectedTable !== '') {
            $known = false;
            foreach ($tables as $tableRow) {
                if (($tableRow['Name'] ?? '') === $selectedTable) {
                    $known = true;
                    break;
                }
            }
            if (!$known) {
                throw new RuntimeException('Unknown table path.');
            }

            $tableIdent = explorerIdent($selectedTable);
            $columnResult = $conn->query('SHOW COLUMNS FROM ' . $tableIdent);
            if ($columnResult) {
                while ($columnRow = $columnResult->fetch_assoc()) {
                    $columns[] = $columnRow;
                }
            }

            $whereSql = '';
            if ($search !== '') {
                $parts = array();
                $like = '\'%' . $conn->real_escape_string($search) . '%\'';
                foreach ($columns as $columnRow) {
                    $field = (string) ($columnRow['Field'] ?? '');
                    if ($field === '' || explorerIsSensitive($field, $sensitiveColumnPattern)) {
                        continue;
                    }
                    $parts[] = 'CAST(' . explorerIdent($field) . ' AS CHAR) LIKE ' . $like;
                }
                if ($parts) {
                    $whereSql = ' WHERE ' . implode(' OR ', $parts);
                }
            }

            $countResult = $conn->query('SELECT COUNT(*) AS c FROM ' . $tableIdent . $whereSql);
            $countRow = $countResult ? $countResult->fetch_assoc() : array('c' => 0);
            $totalRows = (int) ($countRow['c'] ?? 0);
            $totalPages = max(1, (int) ceil($totalRows / $pageSize));
            if ($page > $totalPages) {
                $page = $totalPages;
            }
            $offset = ($page - 1) * $pageSize;

            $dataResult = $conn->query(
                'SELECT * FROM ' . $tableIdent . $whereSql . ' LIMIT ' . (int) $pageSize . ' OFFSET ' . (int) $offset
            );
            if ($dataResult) {
                while ($dataRow = $dataResult->fetch_assoc()) {
                    $rows[] = $dataRow;
                }
            }
        }

        $conn->close();
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

function explorerUrl(array $params): string
{
    return 'db-explorer.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inventory database explorer</title>
    <style>
        :root {
            --bg: #f4f6f8;
            --panel: #ffffff;
            --line: #d9e0e7;
            --text: #1f2933;
            --muted: #5f6b76;
            --accent: #1d4ed8;
            --accent-soft: #e8eefc;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Segoe UI, Arial, sans-serif;
            color: var(--text);
            background: var(--bg);
        }
        .layout {
            display: grid;
            grid-template-columns: 320px 1fr;
            min-height: 100vh;
        }
        aside {
            background: var(--panel);
            border-right: 1px solid var(--line);
            padding: 20px 16px;
            overflow: auto;
        }
        main { padding: 24px; overflow: auto; }
        h1, h2, h3 { margin: 0 0 12px; }
        h1 { font-size: 22px; }
        h2 { font-size: 18px; }
        p, .muted { color: var(--muted); }
        a { color: var(--accent); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .db-link, .table-link {
            display: block;
            padding: 8px 10px;
            border-radius: 6px;
            margin-bottom: 4px;
            color: var(--text);
        }
        .db-link.active, .table-link.active, .db-link:hover, .table-link:hover {
            background: var(--accent-soft);
            text-decoration: none;
        }
        .path {
            font-family: Consolas, monospace;
            font-size: 13px;
        }
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin: 16px 0 24px;
        }
        .card {
            background: var(--panel);
            border: 1px solid var(--line);
            padding: 14px;
        }
        .card strong { display: block; font-size: 20px; margin-top: 4px; }
        table {
            width: 100%;
            border-collapse: collapse;
            background: var(--panel);
            font-size: 13px;
        }
        th, td {
            border: 1px solid var(--line);
            padding: 7px 8px;
            text-align: left;
            vertical-align: top;
        }
        th { background: #eef2f6; }
        .toolbar {
            display: flex;
            gap: 8px;
            align-items: center;
            margin: 12px 0;
            flex-wrap: wrap;
        }
        input[type="search"] {
            min-width: 240px;
            padding: 8px 10px;
            border: 1px solid var(--line);
        }
        button, .btn {
            padding: 8px 12px;
            border: 1px solid var(--line);
            background: var(--panel);
            cursor: pointer;
        }
        .error {
            background: #fdecec;
            border: 1px solid #f0b4b4;
            padding: 12px;
            margin-bottom: 16px;
        }
        .crumb { margin-bottom: 16px; }
        @media (max-width: 700px) {
            .layout { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="layout">
    <aside>
        <h1>Inventory databases</h1>
        <p>Click a database path, then a table path.</p>
        <?php foreach ($allowedDatabases as $dbName => $dbHelp): ?>
            <a class="db-link <?php echo $selectedDb === $dbName ? 'active' : ''; ?>"
               href="<?php echo explorerH(explorerUrl(array('db' => $dbName))); ?>">
                <span class="path"><?php echo explorerH($dbName); ?></span><br>
                <span class="muted"><?php echo explorerH($dbHelp); ?></span>
            </a>
        <?php endforeach; ?>

        <?php if ($selectedDb !== '' && $tables): ?>
            <h3 style="margin-top:20px;">Tables in <?php echo explorerH($selectedDb); ?></h3>
            <?php foreach ($tables as $tableRow): ?>
                <?php $tableName = (string) ($tableRow['Name'] ?? ''); ?>
                <a class="table-link <?php echo $selectedTable === $tableName ? 'active' : ''; ?>"
                   href="<?php echo explorerH(explorerUrl(array('db' => $selectedDb, 'table' => $tableName))); ?>">
                    <span class="path"><?php echo explorerH($selectedDb . '.' . $tableName); ?></span>
                    <span class="muted"> · <?php echo explorerH((string) ($tableRow['Rows'] ?? '0')); ?> rows</span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </aside>

    <main>
        <?php if ($error !== ''): ?>
            <div class="error"><?php echo explorerH($error); ?></div>
        <?php endif; ?>

        <?php if ($selectedDb === ''): ?>
            <h2>Choose a database path</h2>
            <p>Click <span class="path">inventory_db</span>, <span class="path">erp_db</span>, or <span class="path">factor_db2</span> on the left. The database details and table list will appear here.</p>
        <?php elseif ($selectedTable === ''): ?>
            <div class="crumb path">
                <a href="db-explorer.php">databases</a> /
                <?php echo explorerH($selectedDb); ?>
            </div>
            <h2><?php echo explorerH($selectedDb); ?></h2>
            <p><?php echo explorerH($allowedDatabases[$selectedDb]); ?></p>
            <div class="cards">
                <div class="card">Tables<strong><?php echo count($tables); ?></strong></div>
                <div class="card">Charset<strong><?php echo explorerH($databaseDetails['DEFAULT_CHARACTER_SET_NAME'] ?? ''); ?></strong></div>
                <div class="card">Collation<strong><?php echo explorerH($databaseDetails['DEFAULT_COLLATION_NAME'] ?? ''); ?></strong></div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Table path</th>
                        <th>Engine</th>
                        <th>Rows</th>
                        <th>Collation</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($tables as $tableRow): ?>
                    <?php $tableName = (string) ($tableRow['Name'] ?? ''); ?>
                    <tr>
                        <td class="path">
                            <a href="<?php echo explorerH(explorerUrl(array('db' => $selectedDb, 'table' => $tableName))); ?>">
                                <?php echo explorerH($selectedDb . '.' . $tableName); ?>
                            </a>
                        </td>
                        <td><?php echo explorerH($tableRow['Engine'] ?? ''); ?></td>
                        <td><?php echo explorerH((string) ($tableRow['Rows'] ?? '0')); ?></td>
                        <td><?php echo explorerH($tableRow['Collation'] ?? ''); ?></td>
                        <td><?php echo explorerH($tableRow['Create_time'] ?? ''); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="crumb path">
                <a href="db-explorer.php">databases</a> /
                <a href="<?php echo explorerH(explorerUrl(array('db' => $selectedDb))); ?>"><?php echo explorerH($selectedDb); ?></a> /
                <?php echo explorerH($selectedTable); ?>
            </div>
            <h2><?php echo explorerH($selectedDb . '.' . $selectedTable); ?></h2>
            <p>Columns and records for this table. Sensitive columns are hidden.</p>

            <h3>Columns</h3>
            <table>
                <thead>
                    <tr>
                        <th>Column</th>
                        <th>Type</th>
                        <th>Null</th>
                        <th>Key</th>
                        <th>Default</th>
                        <th>Extra</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($columns as $columnRow): ?>
                    <tr>
                        <td class="path"><?php echo explorerH($columnRow['Field'] ?? ''); ?></td>
                        <td><?php echo explorerH($columnRow['Type'] ?? ''); ?></td>
                        <td><?php echo explorerH($columnRow['Null'] ?? ''); ?></td>
                        <td><?php echo explorerH($columnRow['Key'] ?? ''); ?></td>
                        <td><?php echo explorerH((string) ($columnRow['Default'] ?? '')); ?></td>
                        <td><?php echo explorerH($columnRow['Extra'] ?? ''); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <h3 style="margin-top:24px;">Records</h3>
            <form class="toolbar" method="get">
                <input type="hidden" name="db" value="<?php echo explorerH($selectedDb); ?>">
                <input type="hidden" name="table" value="<?php echo explorerH($selectedTable); ?>">
                <input type="search" name="q" value="<?php echo explorerH($search); ?>" placeholder="Search records">
                <button type="submit">Search</button>
                <span class="muted"><?php echo (int) $totalRows; ?> matching rows · page <?php echo (int) $page; ?> of <?php echo (int) $totalPages; ?></span>
            </form>

            <?php if ($rows): ?>
                <div style="overflow:auto;">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach (array_keys($rows[0]) as $columnName): ?>
                                    <?php if (!explorerIsSensitive((string) $columnName, $sensitiveColumnPattern)): ?>
                                        <th><?php echo explorerH($columnName); ?></th>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $dataRow): ?>
                            <tr>
                                <?php foreach ($dataRow as $columnName => $value): ?>
                                    <?php if (!explorerIsSensitive((string) $columnName, $sensitiveColumnPattern)): ?>
                                        <td><?php echo explorerH($value === null ? 'NULL' : (string) $value); ?></td>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>This table has no records to show<?php echo $search !== '' ? ' for that search' : ''; ?>.</p>
            <?php endif; ?>

            <div class="toolbar">
                <?php if ($page > 1): ?>
                    <a class="btn" href="<?php echo explorerH(explorerUrl(array('db' => $selectedDb, 'table' => $selectedTable, 'q' => $search, 'page' => $page - 1))); ?>">Previous</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn" href="<?php echo explorerH(explorerUrl(array('db' => $selectedDb, 'table' => $selectedTable, 'q' => $search, 'page' => $page + 1))); ?>">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
