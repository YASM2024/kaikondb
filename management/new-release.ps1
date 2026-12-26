param(
    [Parameter(Mandatory, Position = 0)]
    [ValidatePattern('\A[0-9]+\.[0-9]+\.[0-9]+\z')]
    [string]$OldVersion,

    [Parameter(Mandatory, Position = 1)]
    [ValidatePattern('\A[0-9]+\.[0-9]+\.[0-9]+\z')]
    [string]$NewVersion
)

$ErrorActionPreference = 'Stop'
$releases = Join-Path (Split-Path -Parent $PSScriptRoot) 'releases'
$source = Join-Path $releases "k$OldVersion"
$destination = Join-Path $releases "k$NewVersion"
$systemInfo = 'app/Constants/SystemInfo.php'
$ignoreFile = Join-Path $releases '.gitignore'
$ignoreRule = "/k$OldVersion/*"

if (Test-Path -LiteralPath $destination) {
    throw "Destination already exists: $destination"
}

$contents = [IO.File]::ReadAllText((Join-Path $source $systemInfo))
$oldDeclaration = "const VERSION = '$OldVersion';"
if (-not $contents.Contains($oldDeclaration)) {
    throw "Expected VERSION $OldVersion in $source/$systemInfo"
}

New-Item -ItemType Directory -Path $destination -ErrorAction Stop | Out-Null
robocopy $source $destination /E /SL /SJ /R:1 /W:1 /NFL /NDL /NJH /NP
if ($LASTEXITCODE -ge 8) {
    throw "Robocopy failed with exit code $LASTEXITCODE."
}

[IO.File]::WriteAllText(
    (Join-Path $destination $systemInfo),
    $contents.Replace($oldDeclaration, "const VERSION = '$NewVersion';")
)

if (-not (Test-Path -LiteralPath $ignoreFile) -or
    (Get-Content -LiteralPath $ignoreFile) -cnotcontains $ignoreRule) {
    $newline = [Environment]::NewLine
    $prefix = ''
    if (Test-Path -LiteralPath $ignoreFile) {
        $existing = [IO.File]::ReadAllText($ignoreFile)
        if ($existing.Contains("`n") -and -not $existing.Contains("`r`n")) {
            $newline = "`n"
        }
        if ($existing.Length -gt 0 -and -not $existing.EndsWith("`n")) {
            $prefix = $newline
        }
    }
    [IO.File]::AppendAllText($ignoreFile, "$prefix$ignoreRule$newline")
}

Write-Output "Created $destination"
