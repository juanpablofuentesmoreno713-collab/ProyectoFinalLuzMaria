[CmdletBinding()]
param(
    [string]$ProjectRoot = "C:\xampp\htdocs\sigimo",
    [string]$BackupRoot = "C:\sigimo-backups",
    [string]$MySqlDumpPath = "C:\xampp\mysql\bin\mysqldump.exe",
    [string]$MySqlDefaultsFile = "C:\sigimo-secrets\mysql-backup.cnf",
    [string]$Database = "sigimo",
    [int]$RetentionDays = 30,
    [switch]$IncludeLocalEvidence
)

$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest

if ($Database -notmatch '^[A-Za-z0-9_]+$') {
    throw "El nombre de la base contiene caracteres no permitidos."
}
foreach ($path in @($ProjectRoot, $MySqlDumpPath, $MySqlDefaultsFile)) {
    if (-not (Test-Path -LiteralPath $path)) {
        throw "No existe: $path"
    }
}

New-Item -ItemType Directory -Force -Path $BackupRoot | Out-Null
$timestamp = (Get-Date).ToUniversalTime().ToString("yyyyMMddTHHmmssZ")
$temp = Join-Path $BackupRoot (".{0}.{1}" -f $timestamp, [guid]::NewGuid().ToString("N"))
$final = Join-Path $BackupRoot $timestamp
New-Item -ItemType Directory -Path $temp | Out-Null

try {
    $sql = Join-Path $temp "database.sql"
    $arguments = @(
        "--defaults-extra-file=$MySqlDefaultsFile",
        "--single-transaction",
        "--quick",
        "--routines",
        "--triggers",
        "--events",
        "--default-character-set=utf8mb4",
        $Database
    )
    $process = Start-Process -FilePath $MySqlDumpPath -ArgumentList $arguments -NoNewWindow -Wait -PassThru -RedirectStandardOutput $sql
    if ($process.ExitCode -ne 0) {
        throw "mysqldump terminó con código $($process.ExitCode)."
    }

    $items = @($sql)
    if ($IncludeLocalEvidence) {
        $remote = Join-Path $ProjectRoot "storage\remote"
        if (Test-Path -LiteralPath $remote) {
            $items += $remote
        }
    }
    foreach ($optional in @("VERSION", "composer.lock")) {
        $source = Join-Path $ProjectRoot $optional
        if (Test-Path -LiteralPath $source) {
            Copy-Item -LiteralPath $source -Destination $temp
            $items += (Join-Path $temp $optional)
        }
    }

    $archive = Join-Path $temp "sigimo-backup.zip"
    Compress-Archive -Path $items -DestinationPath $archive -CompressionLevel Optimal
    Remove-Item -LiteralPath $sql -Force

    $hash = Get-FileHash -Algorithm SHA256 -LiteralPath $archive
    "{0}  {1}" -f $hash.Hash.ToLowerInvariant(), (Split-Path $archive -Leaf) |
        Set-Content -LiteralPath (Join-Path $temp "SHA256SUMS") -Encoding ascii

    @(
        "created_at_utc=$timestamp",
        "database=$Database",
        "project_root=$ProjectRoot",
        "local_evidence_included=$($IncludeLocalEvidence.IsPresent)"
    ) | Set-Content -LiteralPath (Join-Path $temp "manifest.txt") -Encoding utf8

    Move-Item -LiteralPath $temp -Destination $final

    Get-ChildItem -LiteralPath $BackupRoot -Directory |
        Where-Object { $_.Name -match '^\d{8}T\d{6}Z$' -and $_.LastWriteTimeUtc -lt (Get-Date).ToUniversalTime().AddDays(-$RetentionDays) } |
        Remove-Item -Recurse -Force

    Write-Host "Respaldo completado: $final"
}
catch {
    if (Test-Path -LiteralPath $temp) {
        Remove-Item -LiteralPath $temp -Recurse -Force
    }
    throw
}
