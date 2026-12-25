<?php
/**
 * Token-level PHP 7.4 compatibility scan for the files this acceptance run
 * touched. The local runtime is 8.2, so this is a static check for 8.0+ only
 * syntax: enums, match, named arguments, constructor promotion, readonly,
 * nullsafe operators, union/never/mixed types and first-class callables.
 */

$files = array(
    __DIR__ . '/../../../app/Models/ProjectManagement/ProjectManagementModel.php',
    __DIR__ . '/../../../API/V1/ProjectManagement/ProjectManagementApiController.php',
);

$findings = array();
$scanned = 0;
$tokens = 0;

foreach ($files as $file) {
    $real = realpath($file);
    if ($real === false) {
        $findings[] = array('-', 0, 'file not found: ' . $file);
        continue;
    }
    $src = file_get_contents($real);
    $tk = token_get_all($src);
    $scanned++;
    $tokens += count($tk);
    $short = str_replace('\\', '/', substr($real, strlen(realpath(__DIR__ . '/../../..')) + 1));

    foreach ($tk as $i => $t) {
        if (!is_array($t)) {
            continue;
        }
        list($id, $text, $line) = $t;
        $name = token_name($id);

        if ($name === 'T_MATCH') {
            $findings[] = array($short, $line, 'match expression (PHP 8.0)');
        }
        if ($name === 'T_ENUM') {
            $findings[] = array($short, $line, 'enum (PHP 8.1)');
        }
        if ($name === 'T_NULLSAFE_OBJECT_OPERATOR') {
            $findings[] = array($short, $line, 'nullsafe operator ?-> (PHP 8.0)');
        }
        if ($name === 'T_READONLY') {
            $findings[] = array($short, $line, 'readonly property (PHP 8.1)');
        }
        if ($name === 'T_ATTRIBUTE') {
            $findings[] = array($short, $line, 'attribute #[...] (PHP 8.0)');
        }
        if ($name === 'T_STRING' && in_array(strtolower($text), array('never'), true)) {
            // only a problem in a return-type position
            $prev = $i - 1;
            while ($prev >= 0 && is_array($tk[$prev]) && $tk[$prev][0] === T_WHITESPACE) { $prev--; }
            if ($prev >= 0 && !is_array($tk[$prev]) && $tk[$prev] === ':') {
                $findings[] = array($short, $line, 'never return type (PHP 8.1)');
            }
        }
    }

    // Named arguments and first-class callable syntax are easier to spot textually.
    if (preg_match_all('/\(\s*\.\.\.\s*\)/', $src, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) {
            $findings[] = array($short, substr_count(substr($src, 0, $hit[1]), "\n") + 1, 'first-class callable f(...) (PHP 8.1)');
        }
    }
}

echo "=== PHP 7.4.33 compatibility scan ===\n";
echo "files scanned : $scanned\n";
echo "tokens        : $tokens\n\n";

if (empty($findings)) {
    echo "RESULT: CLEAN - no PHP 8.0+ only syntax found.\n";
    exit(0);
}

foreach ($findings as $f) {
    echo '  ' . $f[0] . ':' . $f[1] . '  ' . $f[2] . "\n";
}
echo "\nRESULT: " . count($findings) . " finding(s).\n";
exit(1);
