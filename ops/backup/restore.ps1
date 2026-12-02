[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)][string]$BackupDirectory,
    [string]$ProjectRoot = "C:\xampp\htdocs\sigimo",
    [string]$MySqlPath = "C:\xampp\mysql\bin\mysql.exe",
    [string]$MySqlDefaultsFile = "C:\sigimo-secrets\mysql-backup.cnf",
    [string]$Database = "sigimo",
    [Parameter(Mandatory = $true)][ValidateSet("RESTORE_SIGIMO")][string]$Confirm
)

$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest

if ($Database -notmatch '^[A-Za-z0-9_]+$') {
    throw "El nombre de la base no es válido."
}
foreach ($path in @($BackupDirectory, $ProjectRoot, $MySqlPath, $MySqlDefaultsFile)) {
    if (-not (Test-Path -LiteralPath $path)) {
        throw "No existe: $path"
    }
}

$archive = Join-Path $BackupDirectory "sigimo-backup.zip"
$checksums = Join-Path $BackupDirectory "SHA256SUMS"
if (-not (Test-Path -LiteralPath $archive)) {
    throw "Falta sigimo-backup.zip."
}
if (Test-Path -LiteralPath $checksums) {
    $expected = ((Get-Content -LiteralPath $checksums -First 1) -split '\s+')[0]
    $actual = (Get-FileHash -Algorithm SHA256 -LiteralPath $archive).Hash.ToLowerInvariant()
    if ($expected.ToLowerInvariant() -ne $actual) {
        throw "El checksum del respaldo no coincide."
    }
}

$temp = Join-Path $env:TEMP ("sigimo-restore-" + [guid]::NewGuid().ToString("N"))
New-Item -ItemType Directory -Path $temp | Out-Null
$maintenanceActive = $false

try {
    Expand-Archive -LiteralPath $archive -DestinationPath $temp
    $sql = Join-Path $temp "database.sql"
    if (-not (Test-Path -LiteralPath $sql)) {
        throw "El archivo SQL no existe dentro del respaldo."
    }

    & php (Join-Path $ProjectRoot "bin\maintenance.php") on --message="Restauración en curso"
    if ($LASTEXITCODE -ne 0) { throw "No fue posible activar el modo mantenimiento." }
    $maintenanceActive = $true
    $command = '"{0}" --defaults-extra-file="{1}" --default-character-set=utf8mb4 {2} < "{3}"' -f $MySqlPath, $MySqlDefaultsFile, $Database, $sql
    & cmd.exe /d /s /c $command
    if ($LASTEXITCODE -ne 0) {
        throw "mysql terminó con código $LASTEXITCODE."
    }

    $remote = Join-Path $temp "remote"
    if (Test-Path -LiteralPath $remote) {
        $destination = Join-Path $ProjectRoot "storage\remote"
        New-Item -ItemType Directory -Force -Path $destination | Out-Null
        Copy-Item -Path (Join-Path $remote '*') -Destination $destination -Recurse -Force
    }

    & php (Join-Path $ProjectRoot "bin\maintenance.php") off
    if ($LASTEXITCODE -ne 0) { throw "La restauración terminó, pero no fue posible desactivar el modo mantenimiento." }
    $maintenanceActive = $false
    Write-Host "Restauración completada. Ejecuta los verificadores."
}
catch {
    if ($maintenanceActive) {
        Write-Warning "La restauración falló. El modo mantenimiento permanece ACTIVO hasta revisar el estado."
    }
    throw
}
finally {
    if (Test-Path -LiteralPath $temp) {
        Remove-Item -LiteralPath $temp -Recurse -Force
    }
}
