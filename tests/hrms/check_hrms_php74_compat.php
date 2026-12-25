<?php

/**
 * Static PHP 7.4 compatibility scan for the active HRMS runtime tree.
 *
 * This deliberately avoids loading application classes or connecting to a
 * database. Run with a modern PHP tokenizer to detect syntax/API constructs
 * which are unavailable on PHP 7.4. PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 2);
$directories = array(
    'API/V1/HRMS',
    'app/Controllers/HRMS',
    'app/Models/HRMS',
    'app/Services/HRMS',
    'app/Views/Hrms',
);
$individualFiles = array(
    'app/Config/HRMS_Database.php',
    'app/Config/HRMS_Routes.php',
    'app/Config/HRMS_Storage.php',
    'app/Config/HrmsFinance.php',
    'app/Config/HRMSRecruitmentEmail.php',
);

$files = array();
foreach ($directories as $relativeDirectory) {
    $directory = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);
    if (!is_dir($directory)) {
        fwrite(STDERR, 'Missing scan directory: ' . $relativeDirectory . PHP_EOL);
        exit(1);
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            $files[$file->getPathname()] = true;
        }
    }
}
foreach ($individualFiles as $relativeFile) {
    $file = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeFile);
    if (!is_file($file)) {
        fwrite(STDERR, 'Missing scan file: ' . $relativeFile . PHP_EOL);
        exit(1);
    }
    $files[$file] = true;
}

$unsupportedTokenNames = array(
    'T_NULLSAFE_OBJECT_OPERATOR',
    'T_MATCH',
    'T_ATTRIBUTE',
    'T_READONLY',
    'T_ENUM',
);
$unsupportedTokens = array();
foreach ($unsupportedTokenNames as $tokenName) {
    if (defined($tokenName)) {
        $unsupportedTokens[constant($tokenName)] = $tokenName;
    }
}
$unsupportedFunctions = array(
    'array_is_list',
    'get_debug_type',
    'str_contains',
    'str_ends_with',
    'str_starts_with',
);

$issues = array();
ksort($files);
foreach (array_keys($files) as $file) {
    $source = file_get_contents($file);
    if ($source === false) {
        $issues[] = $file . ': unreadable';
        continue;
    }

    foreach (token_get_all($source) as $token) {
        if (!is_array($token)) {
            continue;
        }
        if (isset($unsupportedTokens[$token[0]])) {
            $issues[] = $file . ':' . $token[2] . ' ' . $unsupportedTokens[$token[0]];
        }
        if ($token[0] === T_STRING && in_array(strtolower($token[1]), $unsupportedFunctions, true)) {
            $issues[] = $file . ':' . $token[2] . ' PHP 8-only core function ' . $token[1];
        }
    }
}

echo 'PHP_FILES_SCANNED=' . count($files) . PHP_EOL;
echo 'PHP74_COMPAT_ISSUES=' . count($issues) . PHP_EOL;
foreach ($issues as $issue) {
    echo 'FAIL ' . str_replace($root . DIRECTORY_SEPARATOR, '', $issue) . PHP_EOL;
}

exit(empty($issues) ? 0 : 1);

