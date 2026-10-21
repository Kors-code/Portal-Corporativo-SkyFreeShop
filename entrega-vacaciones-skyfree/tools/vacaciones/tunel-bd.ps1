param(
    [Parameter(Mandatory = $true)][string] $Servidor,
    [Parameter(Mandatory = $true)][string] $Usuario,
    [Parameter(Mandatory = $true)][string] $Llave,
    [ValidateRange(1,65535)][int] $PuertoSsh = 22,
    [ValidateRange(1024,65535)][int] $PuertoLocal = 3307,
    [ValidateRange(1,65535)][int] $PuertoBd = 3306
)
$ErrorActionPreference = 'Stop'
if ($Servidor.StartsWith('-') -or $Servidor -notmatch '^[a-zA-Z0-9.:-]+$') { throw 'Servidor no valido' }
if ($Usuario -notmatch '^[a-zA-Z0-9_][a-zA-Z0-9_.-]*$') { throw 'Usuario no valido' }
if (-not (Test-Path -LiteralPath $Llave -PathType Leaf)) { throw 'No existe la llave privada indicada' }
Get-Command ssh -ErrorAction Stop | Out-Null
Write-Host "Tunel: 127.0.0.1:$PuertoLocal -> VPS 127.0.0.1:$PuertoBd. Mantener esta consola abierta; Ctrl+C para cerrar."
& ssh -N -T -i $Llave -p $PuertoSsh -o ExitOnForwardFailure=yes -o ServerAliveInterval=30 -o ServerAliveCountMax=3 -L "127.0.0.1:${PuertoLocal}:127.0.0.1:${PuertoBd}" "${Usuario}@${Servidor}"
if ($LASTEXITCODE -ne 0) { throw "SSH termino con codigo $LASTEXITCODE" }
