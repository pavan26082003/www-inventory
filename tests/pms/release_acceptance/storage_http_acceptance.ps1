# Prompt 6 - live HTTP storage/security acceptance against the running Apache.
# Read-only apart from two probe files that are created and removed here.

$base = "http://localhost"
$script:pass = 0
$script:fail = 0

function Code([string]$path) {
    return (curl.exe -s -o NUL -w "%{http_code}" --max-time 20 "$base$path" 2>&1)
}
function Body([string]$path) {
    return (curl.exe -s --max-time 20 "$base$path" 2>&1 | Out-String)
}
function Check([string]$id, [string]$what, [bool]$ok, [string]$note) {
    if ($ok) { $script:pass++ } else { $script:fail++ }
    "{0,-6} {1,-11} {2,-58} {3}" -f $(if($ok){"PASS"}else{"FAIL"}), $id, $what, $note
}

Write-Output "=== SEC-01  PMS uploader-owned storage is controller-only ==="

$pmsFiles = @(
  "/files/users/177/pms/settings/1/company-logo/company_20260827014129_2bbfbf26e35c.png",
  "/files/users/177/pms/settings/177/profile-photo/profile_20260827014141_91845aba0652.jpg",
  "/files/users/177/pms/",
  "/files/users/177/pms/settings/"
)
foreach ($p in $pmsFiles) {
    $c = Code $p
    Check "SEC-01a" "direct HTTP to PMS storage denied" ($c -eq "403" -or $c -eq "404") "$c  $p"
}

Write-Output ""
Write-Output "=== SEC-01  shared ERP assets must still serve ==="
$shared = @("/files/brand_logo/1775822053_happy-2.1.jpeg","/files/brand_logo/1775822083_template.png")
foreach ($p in $shared) {
    $c = Code $p
    Check "SEC-01b" "shared brand asset still reachable" ($c -eq "200") "$c  $p"
}

Write-Output ""
Write-Output "=== SEC-01  directory listing suppressed ==="
foreach ($p in @("/files/","/files/users/","/files/brand_logo/")) {
    $c = Code $p
    $b = Body $p
    $listed = $b -match "Index of|<title>Index"
    Check "SEC-01c" "no directory listing" (-not $listed) "$c  $p"
}

Write-Output ""
Write-Output "=== SEC-01  PHP cannot execute from upload roots ==="
$probes = @("files\general\pms_p6_probe.php", "files\users\177\pms\pms_p6_probe.php")
foreach ($rel in $probes) {
    $full = Join-Path (Get-Location) $rel
    $dir = Split-Path $full -Parent
    if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Force -Path $dir | Out-Null }
    Set-Content -Path $full -Value '<?php echo "PMS_P6_EXECUTED_" . "MARKER"; ?>' -Encoding ASCII
    $url = "/" + ($rel -replace '\\','/')
    $c = Code $url
    $b = Body $url
    $executed = $b -match "PMS_P6_EXECUTED_MARKER"
    $sourceLeak = $b -match "<\?php"
    Check "SEC-01d" "uploaded .php neither executes nor leaks source" ((-not $executed) -and (-not $sourceLeak)) "$c  $url"
    Remove-Item $full -Force -ErrorAction SilentlyContinue
}

Write-Output ""
Write-Output "=== SEC-01  path traversal ==="
$trav = @(
  "/files/users/177/pms/../../../app/Config/ProjectManagement_Database.php",
  "/files/users/177/pms/%2e%2e/%2e%2e/%2e%2e/app/Config/ProjectManagement_Database.php",
  "/files/../app/Config/ProjectManagement_Database.php"
)
foreach ($p in $trav) {
    $b = Body $p
    $leaked = $b -match "DEFAULT_PASSWORD|mysqli"
    $c = Code $p
    Check "SEC-01e" "traversal does not disclose config" (-not $leaked) "$c  $($p.Substring(0,[Math]::Min(52,$p.Length)))"
}

Write-Output ""
Write-Output "=== AUTH-01  anonymous access to PMS application ==="
# PMS API routes are registered without an /api/v1 prefix; the JSON endpoints
# sit directly under project-management/.
$appPaths = @(
  "/index.php/project-management",
  "/index.php/project-management/page/settings",
  "/index.php/project-management/readiness",
  "/index.php/project-management/dashboard/data",
  "/index.php/project-management/projects/data",
  "/index.php/project-management/settings/data",
  "/index.php/project-management/roles-permissions/data",
  "/index.php/project-management/reports/data",
  "/index.php/project-management/people/data",
  "/index.php/project-management/lookups"
)
foreach ($p in $appPaths) {
    $c = Code $p
    $b = Body $p
    # Must not return application data to an anonymous caller.
    $leaked = $b -match '"success"\s*:\s*true'
    Check "AUTH-01a" "anonymous denied (redirect/deny, no data)" (($c -eq "302" -or $c -eq "401" -or $c -eq "403") -and (-not $leaked)) "$c  $($p -replace '/index.php','')"
}

Write-Output ""
Write-Output "=== DEPLOY-01  application source tree exposure ==="
$srcPaths = @(
  "/Databases/Patches/PMS_Approved_Actual_Effort_Reconciliation_Patch.sql",
  "/Databases/",
  "/app/",
  "/app/Config/ProjectManagement_Database.php",
  "/app/Models/ProjectManagement/ProjectManagementModel.php",
  "/tests/pms/release_acceptance/data_inventory.php",
  "/tests/pms/ui_erp_integration/run_ui_erp_integration_finalization.php",
  "/PMS_UI_ERP_INTEGRATION_FINALIZATION_REPORT.md",
  "/PMS_END_TO_END_FINAL_AUDIT.md"
)
foreach ($p in $srcPaths) {
    $c = Code $p
    $b = Body $p
    $served = ($c -eq "200") -and ($b.Trim().Length -gt 0) -and ($b -notmatch "No direct script access")
    Check "DEPLOY-01a" "source/internal path not served" (-not $served) "$c  $p"
}

Write-Output ""
Write-Output "=== DEPLOY-01  paths that must keep working ==="
$mustWork = @(
  "/index.php/signin",
  "/files/brand_logo/1775822053_happy-2.1.jpeg",
  "/ProjectManagementAssets/css/project-management.css",
  "/ProjectManagementAssets/js/project-management.js"
)
foreach ($p in $mustWork) {
    $c = Code $p
    Check "DEPLOY-01b" "legitimate asset/page still served" ($c -eq "200") "$c  $p"
}

Write-Output ""
Write-Output ("=" * 92)
Write-Output "STORAGE/HTTP ACCEPTANCE   PASS: $script:pass   FAIL: $script:fail"
