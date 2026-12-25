$ErrorActionPreference = 'Stop'
$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$root = 'C:\Program Files\Ampps\www'
$base = Join-Path $root "writable\attendance-hardening-$stamp"
New-Item -ItemType Directory -Force -Path @(
  (Join-Path $base 'patch'),
  (Join-Path $base 'full_staging'),
  (Join-Path $base 'sql'),
  (Join-Path $base 'docs')
) | Out-Null

$files = @(
  'app\Models\HRMS\HRMSAttendanceModel.php',
  'app\Models\HRMS\HRMSAttendanceWorkbenchModel.php',
  'app\Models\HRMS\HRMSRequestModel.php',
  'app\Models\HRMS\HRMSOrganizationModel.php',
  'app\Models\HRMS\HRMSPayrollModel.php',
  'app\Services\HRMS\Payroll\PayrollAttendanceMoneyHelper.php',
  'app\Services\HRMS\ExitManagementV2\ExitSettlementV2Service.php',
  'app\Services\HRMS\ExitManagementV2\ExitPayrollEligibility.php',
  'API\V1\HRMS\HRMSAttendanceApiController.php',
  'app\Config\HRMS_Routes.php',
  'app\Views\Hrms\pages\requests.php',
  'app\Views\Hrms\pages\attendance\monthly.php',
  'app\Views\Hrms\pages\attendance\workbench.php',
  'Databases\performance_pms_v2\DEV_Attendance_HalfDay_Leave_Schema.sql'
)

foreach ($rel in $files) {
  $src = Join-Path $root $rel
  if (-not (Test-Path $src)) { Write-Host "MISSING $rel"; continue }
  $dest = Join-Path (Join-Path $base 'patch') $rel
  New-Item -ItemType Directory -Force -Path (Split-Path $dest) | Out-Null
  Copy-Item $src $dest -Force
}

Copy-Item (Join-Path $root 'Databases\performance_pms_v2\DEV_Attendance_HalfDay_Leave_Schema.sql') (Join-Path $base 'sql\') -Force

# Focused FULL staging: HRMS attendance/leave/ot/payroll/exit settlement surface only
$fullDirs = @(
  'app\Models\HRMS',
  'app\Services\HRMS\Payroll',
  'app\Services\HRMS\ExitManagementV2',
  'app\Views\Hrms\pages\attendance',
  'app\Views\Hrms\pages\requests.php',
  'API\V1\HRMS',
  'app\Config\HRMS_Routes.php',
  'Databases\performance_pms_v2\DEV_Attendance_HalfDay_Leave_Schema.sql',
  'docs\attendance'
)
foreach ($item in $fullDirs) {
  $src = Join-Path $root $item
  if (-not (Test-Path $src)) { continue }
  $dest = Join-Path (Join-Path $base 'full_staging') $item
  if (Test-Path $src -PathType Container) {
    New-Item -ItemType Directory -Force -Path $dest | Out-Null
    Copy-Item $src\* $dest -Recurse -Force
  } else {
    New-Item -ItemType Directory -Force -Path (Split-Path $dest) | Out-Null
    Copy-Item $src $dest -Force
  }
}

$patchZip = Join-Path $base "HRMS_Attendance_Leave_OT_Payroll_Hardening_PATCH_$stamp.zip"
$fullZip = Join-Path $base "HRMS_Attendance_Leave_OT_Payroll_Hardening_FULL_$stamp.zip"
if (Test-Path $patchZip) { Remove-Item $patchZip -Force }
if (Test-Path $fullZip) { Remove-Item $fullZip -Force }
Compress-Archive -Path (Join-Path $base 'patch\*') -DestinationPath $patchZip -Force
Compress-Archive -Path (Join-Path $base 'full_staging\*') -DestinationPath $fullZip -Force

Write-Output "BASE=$base"
Write-Output "PATCH=$patchZip"
Write-Output "FULL=$fullZip"
Get-ChildItem $patchZip,$fullZip | Select-Object Name,Length,FullName | Format-List
