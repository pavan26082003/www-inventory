$ErrorActionPreference = 'Stop'
$Version = '3.2.6'
$Target = Join-Path $PSScriptRoot "..\..\public\Shared_Assets\rich-text\vendor\suneditor\$Version"
$Target = [System.IO.Path]::GetFullPath($Target)
New-Item -ItemType Directory -Force -Path $Target | Out-Null
$Base = "https://cdn.jsdelivr.net/npm/suneditor@$Version"
$Files = @(
    @{ Source = "$Base/dist/suneditor.min.js"; Name = 'suneditor.min.js' },
    @{ Source = "$Base/dist/suneditor.min.css"; Name = 'suneditor.min.css' },
    @{ Source = "$Base/dist/suneditor-contents.min.css"; Name = 'suneditor-contents.min.css' },
    @{ Source = "$Base/LICENSE"; Name = 'LICENSE' }
)
foreach ($File in $Files) {
    Invoke-WebRequest -Uri $File.Source -OutFile (Join-Path $Target $File.Name) -UseBasicParsing
}
Write-Host "SunEditor $Version installed at $Target"
