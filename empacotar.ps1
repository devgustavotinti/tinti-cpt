# Sem parametro: dist/tinti-cpt.zip, so o codigo (e o que o botao de atualizar baixa).
# Com -Cliente: build/<cliente>/tinti-cpt.zip, codigo + dados do cliente (primeira instalacao).
param([string]$Cliente)
Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem
$partes = @(, @("$PSScriptRoot\plugin", 'tinti-cpt'))
$pasta = "$PSScriptRoot\dist"
if ($Cliente) {
  $partes += , @("$PSScriptRoot\clientes\$Cliente", 'tinti-cpt/cliente')
  $pasta = "$PSScriptRoot\build\$Cliente"
}
New-Item -ItemType Directory -Force $pasta | Out-Null
$zip = "$pasta\tinti-cpt.zip"
if (Test-Path $zip) { Remove-Item $zip }
$z = [IO.Compression.ZipFile]::Open($zip, 'Create')
foreach ($par in $partes) {
  Get-ChildItem $par[0] -Recurse -File | ForEach-Object {
    $nome = $par[1] + '/' + $_.FullName.Substring($par[0].Length + 1).Replace('\', '/')
    [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($z, $_.FullName, $nome)
  }
}
$z.Dispose()
$zip