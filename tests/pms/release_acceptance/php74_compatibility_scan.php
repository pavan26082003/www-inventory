<?php
/**
 * PHP74-01 — token-level PHP 7.4 compatibility scan of the PMS source.
 *
 * Runs under PHP 8.x and uses the real tokenizer, so it does not repeat the
 * false positives a text search produces on JavaScript inside view files
 * (String.match, HTML readonly attributes, and so on).
 *
 * This proves the SOURCE contains no 8.0+ only construct. It is NOT a
 * substitute for executing the application on PHP 7.4.33.
 */

$roots = array(
    'app/Controllers/ProjectManagement',
    'app/Models/ProjectManagement',
    'app/Services/ProjectManagement',
    'app/Commands/ProjectManagement',
    'app/Views/ProjectManagement',
    'app/Views/ProjectManagement/pages',
    'API/V1/ProjectManagement',
);
$singles = array(
    'app/Config/ProjectManagementRoutes.php',
    'app/Config/ProjectManagement_Database.php',
    'app/Models/ERP/ERPProfileModel.php',
);

$base = dirname(dirname(dirname(__DIR__)));
$files = array();
foreach ($roots as $r) {
    foreach (glob($base . '/' . $r . '/*.php') as $f) {
        $files[realpath($f)] = true;
    }
}
foreach ($singles as $s) {
    if (is_file($base . '/' . $s)) {
        $files[realpath($base . '/' . $s)] = true;
    }
}
$files = array_keys($files);
sort($files);

// Tokens that exist only in PHP 8.0+.
$forbiddenTokens = array();
foreach (array(
    'T_NULLSAFE_OBJECT_OPERATOR' => 'nullsafe operator ?->            (8.0)',
    'T_MATCH'                    => 'match expression                 (8.0)',
    'T_ATTRIBUTE'                => 'attribute #[...]                 (8.0)',
    'T_ENUM'                     => 'enum declaration                 (8.1)',
    'T_READONLY'                 => 'readonly property                (8.1)',
) as $const => $label) {
    if (defined($const)) {
        $forbiddenTokens[constant($const)] = $label;
    }
}

// Functions introduced in PHP 8.0+ that silently fatal on 7.4.
$php8Functions = array(
    'str_contains' => '8.0', 'str_starts_with' => '8.0', 'str_ends_with' => '8.0',
    'fdiv' => '8.0', 'get_debug_type' => '8.0', 'preg_last_error_msg' => '8.0',
    'array_is_list' => '8.1', 'enum_exists' => '8.1', 'fsync' => '8.1',
    'never_return' => '8.1', 'array_find' => '8.4', 'json_validate' => '8.3',
    'mb_str_split' => '7.4-ok',
);
unset($php8Functions['mb_str_split'], $php8Functions['never_return']);

$findings = array();
$polyfilled = array();
$stats = array('files' => 0, 'tokens' => 0);

// Detect project-provided polyfills so a guarded shim is not reported.
$allSource = '';
foreach ($files as $f) {
    $allSource .= file_get_contents($f);
}
foreach (array_keys($php8Functions) as $fn) {
    if (preg_match('/function\s+' . preg_quote($fn, '/') . '\s*\(/i', $allSource)) {
        $polyfilled[$fn] = true;
    }
}

foreach ($files as $file) {
    $src = file_get_contents($file);
    $tokens = @token_get_all($src);
    if ($tokens === false) {
        $findings[] = array($file, 0, 'TOKENIZE FAILED');
        continue;
    }
    $stats['files']++;
    $stats['tokens'] += count($tokens);

    $rel = str_replace($base . DIRECTORY_SEPARATOR, '', $file);
    $depth = 0;
    $inParams = false;
    $paramDepth = 0;

    for ($i = 0, $n = count($tokens); $i < $n; $i++) {
        $t = $tokens[$i];

        if (is_array($t)) {
            // 8.0+ only tokens
            if (isset($forbiddenTokens[$t[0]])) {
                // `match` used as a method/property name is T_STRING, not T_MATCH,
                // so a T_MATCH here is genuinely a match expression.
                $findings[] = array($rel, $t[2], $forbiddenTokens[$t[0]]);
            }

            // PHP 8 function calls
            if ($t[0] === T_STRING) {
                $name = strtolower($t[1]);
                if (isset($php8Functions[$name]) && !isset($polyfilled[$name])) {
                    // Ignore method calls ($x->str_contains) and declarations.
                    $prev = $i > 0 ? $tokens[$i - 1] : null;
                    $isMethod = is_array($prev) && in_array($prev[0], array(T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION), true);
                    $next = $i + 1 < $n ? $tokens[$i + 1] : null;
                    $isCall = ($next === '(') || (is_array($next) && $next[0] === T_WHITESPACE && isset($tokens[$i + 2]) && $tokens[$i + 2] === '(');
                    if (!$isMethod && $isCall) {
                        $findings[] = array($rel, $t[2], 'PHP ' . $php8Functions[$name] . ' function ' . $t[1] . '()');
                    }
                }
            }

            // Constructor property promotion + union types live inside parameter lists.
            if ($t[0] === T_FUNCTION) {
                // Walk to the opening paren of the parameter list.
                for ($j = $i + 1; $j < $n; $j++) {
                    if ($tokens[$j] === '(') {
                        break;
                    }
                    if ($tokens[$j] === '{' || $tokens[$j] === ';') {
                        $j = $n;
                        break;
                    }
                }
                if ($j < $n) {
                    $d = 0;
                    for ($k = $j; $k < $n; $k++) {
                        if ($tokens[$k] === '(') {
                            $d++;
                        } elseif ($tokens[$k] === ')') {
                            $d--;
                            if ($d === 0) {
                                break;
                            }
                        } elseif (is_array($tokens[$k]) && $d === 1) {
                            if (in_array($tokens[$k][0], array(T_PUBLIC, T_PRIVATE, T_PROTECTED), true)) {
                                $findings[] = array($rel, $tokens[$k][2], 'constructor property promotion (8.0)');
                            }
                        } elseif ($tokens[$k] === '|' && $d === 1) {
                            // A `|` at parameter-list depth is a union type, not a bitwise op:
                            // bitwise or in a default value would sit inside its own parens.
                            $prevTok = $tokens[$k - 1];
                            $nextTok = $tokens[$k + 1];
                            $prevIsType = is_array($prevTok) && in_array($prevTok[0], array(T_STRING, T_ARRAY, T_CALLABLE), true);
                            $nextIsType = is_array($nextTok) && in_array($nextTok[0], array(T_STRING, T_ARRAY, T_CALLABLE, T_WHITESPACE), true);
                            if ($prevIsType && $nextIsType) {
                                $findings[] = array($rel, $tokens[$k][2] ?? 0, 'union type in signature (8.0)');
                            }
                        }
                    }
                }
            }
        }
    }

    // Union return types: `): int|string`
    if (preg_match_all('/\)\s*:\s*\??[A-Za-z_\\\\]+\s*\|/', $src, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) {
            $line = substr_count(substr($src, 0, $hit[1]), "\n") + 1;
            $findings[] = array($rel, $line, 'union return type (8.0)');
        }
    }
    // First-class callable syntax foo(...)
    if (preg_match_all('/[A-Za-z_\\]]\s*\(\s*\.\.\.\s*\)/', $src, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $hit) {
            $line = substr_count(substr($src, 0, $hit[1]), "\n") + 1;
            $findings[] = array($rel, $line, 'first-class callable syntax (8.1)');
        }
    }
}

echo "=== PHP74-01  PHP 7.4 COMPATIBILITY SCAN (token level) ===\n";
echo "  scanner runtime : PHP " . PHP_VERSION . " (a 7.4 binary is NOT present in this environment)\n";
printf("  files scanned   : %d\n", $stats['files']);
printf("  tokens examined : %s\n", number_format($stats['tokens']));
echo "\n";

if ($findings === array()) {
    echo "  No PHP 8.0+ only construct found in the PMS source.\n";
} else {
    echo "  " . count($findings) . " FINDING(S):\n";
    foreach ($findings as $f) {
        printf("    %-58s line %-6s %s\n", $f[0], $f[1], $f[2]);
    }
}

// 7.4 features actually relied upon (these are fine, recorded for completeness).
echo "\n=== 7.4 features in use (valid on the target) ===\n";
$sevenFour = array(
    'typed properties'     => '/(?:private|protected|public)\s+(?:static\s+)?\??(?:int|string|bool|float|array|self|mysqli|BaseConnection)\s+\$/',
    'arrow functions fn()' => '/\bfn\s*\(/',
    'null coalescing ??='  => '/\?\?=/',
    'spread in arrays'     => '/\[\s*\.\.\.\$/',
);
foreach ($sevenFour as $label => $re) {
    $count = 0;
    foreach ($files as $f) {
        $count += preg_match_all($re, file_get_contents($f));
    }
    printf("  %-24s %d occurrence(s)\n", $label, $count);
}

echo "\n" . str_repeat('=', 78) . "\n";
echo $findings === array()
    ? "PHP74-01 SOURCE SCAN: CLEAN  (verdict must remain LIVE TARGET RUNTIME REQUIRED)\n"
    : "PHP74-01 SOURCE SCAN: " . count($findings) . " FINDING(S) — must be fixed before release\n";
exit($findings === array() ? 0 : 1);
