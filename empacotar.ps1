# Monta o zip instalavel de um cliente: nucleo do plugin + pasta do cliente.
param([Parameter(Mandatory)][string]$Cliente)
Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem
New-Item -ItemType Directory -Force "$PSScriptRoot\dist\$Cliente" | Out-Null
$zip = "$PSScriptRoot\dist\$Cliente\tinti-cpt.zip"
if (Test-Path $zip) { Remove-Item $zip }
$z = [IO.Compression.ZipFile]::Open($zip, 'Create')
foreach ($par in @(@("$PSScriptRoot\plugin", 'tinti-cpt'), @("$PSScriptRoot\clientes\$Cliente", 'tinti-cpt/cliente'))) {
  Get-ChildItem $par[0] -Recurse -File | ForEach-Object {
    $nome = $par[1] + '/' + $_.FullName.Substring($par[0].Length + 1).Replace('\', '/')
    [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($z, $_.FullName, $nome)
  }
}
$z.Dispose()
$zip