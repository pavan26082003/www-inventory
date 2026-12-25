param([Parameter(Mandatory=$true)][string]$Stage, [string]$CheckedZip)
$ErrorActionPreference='Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$root=(Resolve-Path -LiteralPath (Join-Path $PSScriptRoot '..')).ProviderPath.TrimEnd('\')
$inventory=[Collections.Generic.Dictionary[string,string]]::new([StringComparer]::OrdinalIgnoreCase)
$missing=[Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
$preserve=[Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
$excludedPattern='(?i)(^|/)(?:\.git[^/]*|node_modules|__tests__|tests?|fixtures?|coverage|writable|uploads|docs?|cache|backups?|database_dumps)(?:/|$)|^logs?/|(^|/)\.env(?:\.|$)|\.local\.(?:php|env)(?:\.example)?$|\.(?:sql|txt|md|rst|pdf|docx?|xlsx?|zip|tar|gz|7z|log|env|key|pem|pfx|bat|sh|ps1|bak[^/]*|old)$|(?:^|/)(?:test[_-]|debug[_-]|tmp[_-]|_test|phpinfo)[^/]*\.php$'
$preservePattern='(?i)^app/Config/(?:.*Database.*\.php|App\.php|Routes\.php|Filters\.php|Autoload\.php|Constants\.php|Services\.php|Rise\.php|Encryption\.php|Email\.php|AttendanceExternalApi\.php|FinanceIdentity\.php)$|^app/Config/Messaging/Database\.php$|^API/V1/Factor/config\.php$|^app/Services/Factor/FactorSharedCredentials\.php$|^Attendance-System-final/config/database\.php$'

function Add-File([string]$relative) {
    $relative=$relative.Replace('\','/').TrimStart('/')
    if($relative -match '(?:^|/)\.\.(?:/|$)|:' -or $relative -match $excludedPattern){return}
    if($relative -match $preservePattern){[void]$preserve.Add($relative);return}
    if($relative -match '^Attendance-System-final/' -and $relative -match '[_-](?:20\d\d-\d\d-\d\d|\d\d-\d\d-\d\d)[^/]*$|/(?:check_models|download_models)\.php$'){return}
    if($relative -match '(?i)(?:[_-](?:old|legacy-backup|backup|bak)\.|\/~|topbar - \d{1,2} [a-z]+\.php$)'){return}
    if($inventory.ContainsKey($relative)){return}
    $absolute=Join-Path $root $relative
    if(Test-Path -LiteralPath $absolute -PathType Leaf){$inventory.Add($relative,$absolute)}
}
function Add-Tree([string]$dir) {
    $absolute=Join-Path $root $dir
    if(!(Test-Path -LiteralPath $absolute -PathType Container)){return}
    Get-ChildItem -LiteralPath $absolute -File -Force -Recurse | Where-Object {-not ($_.Attributes -band [IO.FileAttributes]::ReparsePoint)} | ForEach-Object {Add-File $_.FullName.Substring($root.Length+1)}
}

$trees=@(
 'API/V1/HRMS','API/V1/Inventory','API/V1/Tracking','API/V1/Messaging','API/V1/Factor','V1/Tracking','V1/Inventory',
 'app/Controllers/HRMS','app/Controllers/Inventory','app/Controllers/Tracking','app/Controllers/Messaging','app/Controllers/Factor',
 'app/Models/HRMS','app/Models/Inventory','app/Models/Tracking','app/Models/Messaging','app/Models/Factor','app/Models/ERP',
 'app/Services/HRMS','app/Services/Inventory','app/Services/Tracking','app/Services/Messaging','app/Services/Factor','app/Services/ERP','app/Services/Grid',
 'app/Views/Hrms','app/Views/Inventory','app/Views/tracking','app/Views/messages','app/Views/attendance','app/Views/factor',
 'app/Views/layout','app/Views/includes','app/Views/common','app/Views/shared','app/Views/errors',
 'app/Libraries/ERPTracking','app/Config/Messaging','app/Language','app/ThirdParty/php-excel-reader',
 'HRMS_Assets','Inventory_Assets','TrackingAssets','Messaging_Assets','Shared_Assets','Attendance-System-final'
)
foreach($dir in $trees){Add-Tree $dir}
foreach($dir in @('app/Helpers','app/Config')){
  Get-ChildItem -LiteralPath (Join-Path $root $dir) -File | Where-Object {
    if ($dir -eq 'app/Helpers') { $_.Name -match '^[a-z_]+_helper\.php$' -and $_.Name -notmatch '^dev_tools' }
    else {$_.Name -match '^(?:HRMS|Hrms|Attendance|Inventory|Factor|Tracking|PMS_Storage|ErpFactorUserProvisionBootstrap|EfactorIdentityClient|Organization)'}
  } | ForEach-Object {Add-File $_.FullName.Substring($root.Length+1)}
}
foreach($path in @('app/Filters/GridIdentitySyncFilter.php','app/Filters/AttendanceExternalAuthFilter.php','app/Libraries/Pdf.php','app/Libraries/Template.php',
    'app/Libraries/Left_menu.php','app/Libraries/RequestTrace.php','app/Libraries/ControlCenter/RequestTrace.php','app/Config/Filters.php',
    'app/Config/Routes.php','app/Config/Database.php','API/V1/_app_autoload.php')){Add-File $path}

# Expand direct dependencies from primary code, then recursively from additions.
$seen=[Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
$viewRefs=[Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
$assetRefs=[Collections.Generic.HashSet[string]]::new([StringComparer]::OrdinalIgnoreCase)
do {
 $pending=@($inventory.Keys | Where-Object {$_ -match '\.php$' -and $_ -notmatch '^app/(?:ThirdParty|Language)/' -and !$seen.Contains($_)})
 foreach($rel in $pending){
    [void]$seen.Add($rel)
    $content=[IO.File]::ReadAllText($inventory[$rel])
    foreach($m in [regex]::Matches($content,'(?<![A-Za-z0-9_])App\\((?:Controllers|Models|Services|Libraries|Filters)\\[A-Za-z0-9_\\]+)')){
       $part=$m.Groups[1].Value.TrimEnd('\').Replace('\','/')
       $linked='app/'+$part+'.php'
       if($linked -notmatch '^(?:app/(?:Services|Controllers|Models)/)(?:Procurement|DMS|finance|Finance|AssetManagement|ControlCenter|ProjectManagement|Crm|Sales)/'){
           Add-File $linked
       } elseif(Test-Path -LiteralPath (Join-Path $root $linked) -PathType Leaf) {
           [void]$preserve.Add($linked)
       } else {[void]$missing.Add($rel+' -> '+$linked)}
    }
    foreach($m in [regex]::Matches($content,'(?<![A-Za-z0-9_])(?:view|extend|include)\(\s*[''"]([A-Za-z0-9_/-]+/[^''"\r\n]+)[''"]\s*(?=[,)])')){
       $part=$m.Groups[1].Value
       if($part -notmatch '^[a-zA-Z0-9_/.-]+$'){continue}
       $linked='app/Views/'+$part+$(if($part.EndsWith('.php')){''}else{'.php'})
       [void]$viewRefs.Add($rel+' -> '+$linked)
       if(Test-Path -LiteralPath (Join-Path $root $linked) -PathType Leaf){
           if($linked -match '(?i)^app/Views/(?:Hrms|Inventory|tracking|messages|attendance|factor|layout|includes|common|shared|errors|modal)/'){Add-File $linked}
           else{[void]$preserve.Add($linked)}
       }
       else{[void]$missing.Add($rel+' -> '+$linked)}
    }
    foreach($m in [regex]::Matches($content,'(?i)(?:base_url|baseUrl)\(\s*[''"]((?:assets|HRMS_Assets|Inventory_Assets|TrackingAssets|Messaging_Assets|Shared_Assets|dms_assets|ERP_Assets)/[A-Za-z0-9_./-]+\.(?:css|js|png|svg|gif|jpg|jpeg|webp|ico|woff2?|ttf))(?=[''"?])')){
       $linked=$m.Groups[1].Value
       [void]$assetRefs.Add($rel+' -> '+$linked)
       if(Test-Path -LiteralPath (Join-Path $root $linked) -PathType Leaf){Add-File $linked}
       else{[void]$missing.Add($rel+' -> '+$linked)}
    }
 }
}while($pending.Count)

$mandatory=@(
 'app/Views/Hrms/index.php','app/Views/Hrms/pages/dashboard.php','app/Views/Hrms/pages/employees/details.php','app/Views/Hrms/pages/messages.php',
 'app/Views/Hrms/pages/field-operations-overview.php','app/Views/Inventory/index.php','app/Views/Inventory/Pages/Inwards/inwards.php',
 'app/Views/Inventory/Pages/Outwards/outwards.php','app/Views/Inventory/Pages/DamageRecovery/workspace.php',
 'app/Views/Inventory/Pages/Settings/workspace.php','app/Views/tracking/live-map.php','app/Views/factor/employee_directory.php',
 'app/Models/Factor/FactorUserModel.php','app/Services/Factor/FactorGridIdentity.php','app/Services/Factor/FactorRequestIdentity.php',
 'app/Services/Factor/FactorActorProof.php','app/Services/Grid/FactorGridHttpClient.php','app/Services/Grid/GridColumnMap.php',
 'app/Services/Grid/GridCompanion.php','app/Services/Grid/GridIdentitySync.php','app/Services/Grid/GridIdentityConflictException.php',
 'app/Filters/GridIdentitySyncFilter.php','API/V1/Factor/FactorIdentityApiController.php','API/V1/Messaging/MessagingApiController.php',
 'app/Models/HRMS/HRMSBaseModel.php','app/Models/Inventory/InventoryBaseModel.php','app/Models/Tracking/TrackingBaseModel.php','app/Models/Messaging/MessagingBaseModel.php',
 'app/Config/HRMS_Routes.php','app/Config/Inventory_Routes.php','app/Config/TrackingRoutes.php','app/Config/Factor_Routes.php','app/Config/Messaging/Routes.php',
 'HRMS_Assets/js/hrms.js','Inventory_Assets/js/inventory.js','TrackingAssets/js/tracking-client.js','Messaging_Assets/js/messaging-client.js',
 'Attendance-System-final/index.php'
)
foreach($rel in $mandatory){if(!$inventory.ContainsKey($rel)){throw "Missing required runtime entry: $rel"}}
foreach($rel in $inventory.Keys){
   if($rel -match $excludedPattern -or $rel -match $preservePattern){throw "Excluded entry would leak into archive: $rel"}
   if($rel -match '\.php$'){
     $contents=[IO.File]::ReadAllText($inventory[$rel])
     if($contents -match '(?i)-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----|(?:API_KEY|PASSWORD|SECRET|TOKEN)\s*=\s*[''"][A-Za-z0-9_+=/-]{28,}[''"]|[''"][A-Fa-f0-9]{48,}[''"]'){
         throw "Potential embedded credential requires review: $rel"
     }
   }
}

$phpFiles=@($inventory.Keys | Where-Object {$_ -match '\.php$'} | Sort-Object)
$php='C:\Program Files\Ampps\php82\php.exe'
$lintIssues=[Collections.Generic.List[string]]::new()
$reuse=$null
$priorHash=[Security.Cryptography.SHA256]::Create()
$lintReused=0
try {
 if($CheckedZip){$reuse=[IO.Compression.ZipFile]::OpenRead($CheckedZip)}
 foreach($rel in $phpFiles){
   if($reuse){
     $earlier=$reuse.GetEntry($rel)
     if($earlier){
       $stream=$earlier.Open()
       try {$old=[BitConverter]::ToString($priorHash.ComputeHash($stream))}finally{$stream.Dispose()}
       if($old.Replace('-','') -eq (Get-FileHash -LiteralPath $inventory[$rel] -Algorithm SHA256).Hash){$lintReused++;continue}
     }
   }
   $phpResult=& $php -n -l $inventory[$rel] 2>&1
   if($LASTEXITCODE -ne 0){$lintIssues.Add($rel+': '+($phpResult -join ' '))}
 }
} finally {
 if($reuse){$reuse.Dispose()}
 $priorHash.Dispose()
}
if($lintIssues.Count){throw ("PHP lint failures: "+($lintIssues -join '; '))}

$zipPath=Join-Path $Stage 'HRMS_Inventory_Tracking_Messages_Factor_SERVER_FILES.zip'
$zip=[IO.Compression.ZipFile]::Open($zipPath,[IO.Compression.ZipArchiveMode]::Create)
try {
 foreach($relative in ($inventory.Keys | Sort-Object)){
   [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip,$inventory[$relative],$relative,[IO.Compression.CompressionLevel]::Optimal)
 }
} finally {$zip.Dispose()}
$sum=[long]0
$hash=[Security.Cryptography.SHA256]::Create()
$reader=[IO.Compression.ZipFile]::OpenRead($zipPath)
try {
 if($reader.Entries.Count -ne $inventory.Count){throw 'ZIP count mismatch.'}
 foreach($entry in $reader.Entries){
   if(!$inventory.ContainsKey($entry.FullName) -or $entry.FullName.Contains('\') -or $entry.FullName.StartsWith('./')){throw "Unexpected ZIP entry: $($entry.FullName)"}
   $stream=$entry.Open()
   $disk=[IO.File]::OpenRead($inventory[$entry.FullName])
   try {
     $zipHash=[BitConverter]::ToString($hash.ComputeHash($stream))
     $fileHash=[BitConverter]::ToString($hash.ComputeHash($disk))
     if ($zipHash -ne $fileHash) {throw "ZIP content mismatch: $($entry.FullName)"}
   } finally {$stream.Dispose();$disk.Dispose()}
   $sum+=$entry.Length
 }
} finally {$reader.Dispose();$hash.Dispose()}

$stats=[Collections.Generic.List[string]]::new()
$stats.Add("ZIP: $($inventory.Count) files, $sum uncompressed bytes, $((Get-Item -LiteralPath $zipPath).Length) compressed bytes. Every entry was streamed and hash-checked against current local source.")
$stats.Add("ZIP SHA-256: $((Get-FileHash -LiteralPath $zipPath -Algorithm SHA256).Hash)")
$stats.Add("PHP 8.2 CLI syntax: $($phpFiles.Count) files, zero failures ($lintReused byte-identical files already linted in this run).")
$stats.Add("Literal view references scanned: $($viewRefs.Count); literal asset references scanned: $($assetRefs.Count). Dynamic view/route rendering requires a server smoke test.")
foreach($p in @('app/Views','app/Views/Hrms','app/Views/Inventory','app/Views/tracking','app/Views/messages','app/Views/attendance','app/Views/factor','app/Controllers','app/Models','app/Services','app/Services/Grid','API/V1/HRMS','API/V1/Inventory','API/V1/Tracking','API/V1/Messaging','API/V1/Factor','Attendance-System-final')){
    $n=@($inventory.Keys | Where-Object {$_.StartsWith($p+'/',[StringComparison]::OrdinalIgnoreCase)}).Count
    $stats.Add("$p : $n")
}
$stats.Add('')
$stats.Add('Unresolved literal view/asset/optional references in the local tree (verify only if used on the server):')
foreach($item in ($missing | Sort-Object)){$stats.Add($item)}
$stats.Add('')
$stats.Add('Keep the following current server dependencies/configs in place (including cross-module adapters):')
foreach($item in ($preserve | Sort-Object)){$stats.Add($item)}
[IO.File]::WriteAllLines((Join-Path $Stage 'ARCHIVE_COMPARISON.txt'),$stats,[Text.UTF8Encoding]::new($false))
$stats | Select-Object -First 24
