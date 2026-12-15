# Installe (ou désinstalle) l'extension Givre dans le VS Code de Windows.
#   powershell -ExecutionPolicy Bypass -File tools\vscode-givre\install.ps1
#   powershell -ExecutionPolicy Bypass -File tools\vscode-givre\install.ps1 -Uninstall
# Puis, dans VS Code : « Developer: Reload Window ».
param(
    [switch]$Uninstall,
    [string]$ExtensionsDir = (Join-Path $env:USERPROFILE '.vscode\extensions')
)

$ErrorActionPreference = 'Stop'

$manifest = Get-Content (Join-Path $PSScriptRoot 'package.json') -Raw | ConvertFrom-Json
$id = "$($manifest.publisher).$($manifest.name)"

# Retire toute version déjà installée, pour ne jamais en avoir deux.
Get-ChildItem $ExtensionsDir -Directory -Filter "$id-*" -ErrorAction SilentlyContinue |
    ForEach-Object { Remove-Item -Recurse -Force $_.FullName }

# Messages en ASCII : Windows PowerShell 5.1 lit un script sans BOM comme de l'ANSI.
if ($Uninstall) {
    Write-Host "Extension $id desinstallee. Dans VS Code : Developer: Reload Window."
    exit 0
}

$target = Join-Path $ExtensionsDir "$id-$($manifest.version)"
New-Item -ItemType Directory -Force $target | Out-Null

foreach ($item in 'package.json', 'language-configuration.json', 'README.md', 'syntaxes') {
    Copy-Item -Recurse -Force (Join-Path $PSScriptRoot $item) $target
}

Write-Host "Extension $id $($manifest.version) installee dans $target."
Write-Host "Dans VS Code : Ctrl+Maj+P puis Developer: Reload Window."
