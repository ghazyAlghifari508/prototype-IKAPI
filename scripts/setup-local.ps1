<#
.SYNOPSIS
  Safe IKAPI local setup for Windows PowerShell (B10).

.DESCRIPTION
  Prepares the existing Laravel repository without reinstalling it:
  environment file init (never overwrite), locked dependencies, APP_KEY only when empty,
  database target verification, normal migrations, optional explicit development seeding,
  frontend dependencies and build, then readiness summary.

  Never runs migrate:fresh/refresh/reset/db:wipe, never overwrites .env, never changes a valid
  APP_KEY, never resets development passwords, never installs system software, never touches Git.

.PARAMETER WithDevelopmentData
  Explicitly run B8 DevelopmentSeeder after migrations (requires DEVELOPMENT_SEED_PASSWORD and
  DEVELOPMENT_SEED_ALLOWED_DATABASES in .env).

.PARAMETER SkipFrontendBuild
  Install/verify frontend dependencies but do not run "npm run build".

.PARAMETER SkipDependencies
  Do not run composer install / npm install. Fails if dependencies are missing.

.PARAMETER PhpPath, ComposerPath, NodePath, NpmPath, MySqlPath
  Tool paths/commands for machines where the tools are not on PATH.
#>
[CmdletBinding()]
param(
    [switch]$WithDevelopmentData,
    [switch]$SkipFrontendBuild,
    [switch]$SkipDependencies,
    [string]$PhpPath = 'php',
    [string]$ComposerPath = 'composer',
    [string]$NodePath = 'node',
    [string]$NpmPath = 'npm',
    [string]$MySqlPath = 'mysql'
)

$ErrorActionPreference = 'Stop'

$RepoRoot = Split-Path -Parent $PSScriptRoot
$EnvFile = Join-Path $RepoRoot '.env'
$EnvTemplate = Join-Path $RepoRoot '.env.example'
$Checker = Join-Path $PSScriptRoot 'check-environment.ps1'
$script:Summary = New-Object System.Collections.ArrayList

function Write-Step([string]$Status, [string]$Label) {
    Write-Host ("[{0}] {1}" -f $Status, $Label)
    [void]$script:Summary.Add([pscustomobject]@{ Status = $Status; Label = $Label })
}

function Resolve-Tool([string]$Candidate) {
    if ([string]::IsNullOrWhiteSpace($Candidate)) { return $null }
    if (Test-Path -LiteralPath $Candidate) { return (Resolve-Path -LiteralPath $Candidate).Path }
    $cmd = Get-Command -Name $Candidate -ErrorAction SilentlyContinue
    if ($null -ne $cmd) { return $cmd.Source }
    return $null
}

function Resolve-Npm([string]$Candidate) {
    $resolved = Resolve-Tool $Candidate
    if ($null -ne $resolved -and $resolved -match '\.ps1$') {
        $cmdPath = $resolved -replace '\.ps1$','.cmd'
        if (Test-Path -LiteralPath $cmdPath) { return $cmdPath }
    }
    return $resolved
}

function Read-EnvFile([string]$Path) {
    $map = @{}
    if (-not (Test-Path -LiteralPath $Path)) { return $map }
    foreach ($line in (Get-Content -LiteralPath $Path)) {
        if ($line -match '^\s*([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$') {
            $key = $Matches[1]
            $value = $Matches[2].Trim()
            if ($value.Length -ge 2 -and $value.StartsWith('"') -and $value.EndsWith('"')) {
                $value = $value.Substring(1, $value.Length - 2)
            }
            $map[$key] = $value
        }
    }
    return $map
}

function Assert-DatabaseSafety([hashtable]$Map) {
    $appEnv = [string]$Map['APP_ENV']
    $connection = [string]$Map['DB_CONNECTION']
    $hostName = [string]$Map['DB_HOST']
    $database = [string]$Map['DB_DATABASE']
    $dbUrl = [string]$Map['DB_URL']

    if ($appEnv -eq 'production') { throw 'APP_ENV=production. Local setup refuses to touch a production environment.' }
    if (-not [string]::IsNullOrWhiteSpace($dbUrl)) { throw 'DB_URL is set. Unset it and configure DB_HOST/DB_DATABASE explicitly.' }
    if ($connection -ne 'mysql') { throw "DB_CONNECTION must be mysql (found '$connection')." }
    if (@('127.0.0.1','localhost','::1') -notcontains $hostName) { throw "DB_HOST must be localhost/127.0.0.1 (found '$hostName')." }
    if ([string]::IsNullOrWhiteSpace($database)) { throw 'DB_DATABASE is empty. Create ikapi_marketplace and set DB_DATABASE.' }
    if ($database -match '_test$') { throw "Refusing to migrate '$database': it looks like the disposable testing database." }
    if ($database -notlike 'ikapi_marketplace*') { throw "Refusing to migrate '$database': use ikapi_marketplace for local development." }
}

function Invoke-Required([string]$Label, [string]$File, [string[]]$Arguments) {
    Write-Host "==> $Label"
    $previousPreference = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        & $File @Arguments
    } finally {
        $ErrorActionPreference = $previousPreference
    }
    if ($LASTEXITCODE -ne 0) {
        throw "$Label failed (exit code $LASTEXITCODE)."
    }
}

try {
    if (-not (Test-Path -LiteralPath (Join-Path $RepoRoot 'artisan'))) {
        throw "Not an IKAPI repository root: $RepoRoot"
    }
    Set-Location -LiteralPath $RepoRoot

    Write-Host ''
    Write-Host 'IKAPI local setup (B10)'
    Write-Host '======================='

    # 1. Prerequisite/configuration checker (read-only)
    if (-not (Test-Path -LiteralPath $Checker)) { throw "Environment checker not found: $Checker" }
    if ($PSVersionTable.PSEdition -eq 'Desktop') {
        $hostExe = Join-Path $PSHOME 'powershell.exe'
    } else {
        $hostExe = (Get-Process -Id $PID).Path
    }
    $checkerArgs = @('-NoProfile','-ExecutionPolicy','Bypass','-File',$Checker,
        '-PhpPath',$PhpPath,'-ComposerPath',$ComposerPath,'-NodePath',$NodePath,'-NpmPath',$NpmPath,'-MySqlPath',$MySqlPath)
    & $hostExe @checkerArgs
    $checkerExit = $LASTEXITCODE
    if ($checkerExit -eq 2) { throw 'Environment prerequisites are not satisfied. Fix the checker failures and rerun setup.' }
    if ($checkerExit -eq 3) { throw 'Environment/configuration is invalid. Fix the checker failures and rerun setup.' }
    if ($checkerExit -ne 0) { throw "Environment checker failed unexpectedly (exit $checkerExit)." }
    Write-Step 'PASS' 'Environment checker'

    # 2. Environment file (never overwrite)
    if (-not (Test-Path -LiteralPath $EnvFile)) {
        if (-not (Test-Path -LiteralPath $EnvTemplate)) { throw '.env is missing and .env.example is not available.' }
        Copy-Item -LiteralPath $EnvTemplate -Destination $EnvFile
        Write-Step 'PASS' 'Environment file created from .env.example (fill database credentials if needed)'
    } else {
        Write-Step 'PASS' 'Existing .env preserved'
    }

    $envMap = Read-EnvFile $EnvFile
    Assert-DatabaseSafety $envMap
    Write-Step 'PASS' ("Database target approved: " + $envMap['DB_CONNECTION'] + "@" + $envMap['DB_HOST'] + "/" + $envMap['DB_DATABASE'])

    $php = Resolve-Tool $PhpPath
    if ($null -eq $php) { throw "PHP executable not found ('$PhpPath')." }
    $composer = Resolve-Tool $ComposerPath
    $node = Resolve-Tool $NodePath
    $npm = Resolve-Npm $NpmPath

    # Make explicitly provided tool locations usable by child processes (npm runs "node").
    # This changes only this PowerShell process, never the system PATH.
    foreach ($tool in @($php, $node)) {
        if ($null -ne $tool) {
            $toolDir = Split-Path -Parent $tool
            if ($toolDir -and -not ($env:PATH -split ';' | Where-Object { $_ -eq $toolDir })) {
                $env:PATH = $toolDir + ';' + $env:PATH
            }
        }
    }

    # 3. PHP dependencies (locked versions only)
    $vendorReady = Test-Path -LiteralPath (Join-Path $RepoRoot 'vendor\autoload.php')
    if ($SkipDependencies) {
        if (-not $vendorReady) { throw 'vendor/ is missing but -SkipDependencies was used.' }
        Write-Step 'SKIP' 'PHP dependency installation (already installed, skip requested)'
    } elseif ($vendorReady) {
        Write-Step 'SKIP' 'PHP dependency installation (vendor/ already present)'
    } else {
        if ($null -eq $composer) { throw "Composer executable not found ('$ComposerPath')." }
        if ($composer -match '\.phar$') {
            Invoke-Required 'composer install' $php @($composer,'install','--no-interaction','--prefer-dist')
        } else {
            Invoke-Required 'composer install' $composer @('install','--no-interaction','--prefer-dist')
        }
        Write-Step 'PASS' 'PHP dependencies installed from composer.lock'
    }

    # 4. APP_KEY only when empty
    $envMap = Read-EnvFile $EnvFile
    if ([string]::IsNullOrWhiteSpace($envMap['APP_KEY'])) {
        Invoke-Required 'Generate APP_KEY' $php @('artisan','key:generate','--no-interaction')
        $envMap = Read-EnvFile $EnvFile
        if ([string]::IsNullOrWhiteSpace($envMap['APP_KEY'])) { throw 'APP_KEY is still empty after key generation.' }
        Write-Step 'PASS' 'APP_KEY initialized'
    } else {
        Write-Step 'PASS' 'Existing APP_KEY preserved'
    }

    # 5. Actual database connection before mutation.
    # db:show only needs a reachable database; migrate:status fails on a brand-new
    # empty database because the migrations table does not exist yet.
    Write-Host '==> Verify database connection'
    & $php artisan db:show --no-interaction | Out-Null
    if ($LASTEXITCODE -ne 0) {
        $dbName = $envMap['DB_DATABASE']
        throw ("Cannot reach database '$dbName'. Create it manually first, then rerun setup:" + [Environment]::NewLine +
            "  CREATE DATABASE IF NOT EXISTS $dbName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;")
    }
    Write-Step 'PASS' 'Database connection verified'

    # 6. Pending migrations only
    Invoke-Required 'Apply pending migrations' $php @('artisan','migrate','--no-interaction')
    Write-Step 'PASS' 'Migrations applied (no reset)'

    # 7. Explicit development seeding
    if ($WithDevelopmentData) {
        $envMap = Read-EnvFile $EnvFile
        if ([string]::IsNullOrWhiteSpace($envMap['DEVELOPMENT_SEED_PASSWORD'])) {
            throw 'DEVELOPMENT_SEED_PASSWORD is not set in .env. Add a local-only value (12+ characters) and rerun with -WithDevelopmentData.'
        }
        $allowed = [string]$envMap['DEVELOPMENT_SEED_ALLOWED_DATABASES']
        if ($allowed -notlike ('*' + $envMap['DB_DATABASE'] + '*')) {
            throw "Add DEVELOPMENT_SEED_ALLOWED_DATABASES=$($envMap['DB_DATABASE']) to .env before development seeding."
        }
        Invoke-Required 'Seed development dataset' $php @('artisan','db:seed','--class=DevelopmentSeeder','--no-interaction')
        Write-Step 'PASS' 'Development dataset seeded (explicit opt-in)'
    } else {
        Write-Step 'SKIP' 'Development seeding (use -WithDevelopmentData to opt in)'
    }

    # 8. Frontend dependencies (locked)
    $frontendReady = Test-Path -LiteralPath (Join-Path $RepoRoot 'node_modules\vite')
    if ($SkipDependencies) {
        if (-not $frontendReady) { throw 'node_modules/ is missing but -SkipDependencies was used.' }
        Write-Step 'SKIP' 'Frontend dependency installation (already installed, skip requested)'
    } elseif ($frontendReady) {
        Write-Step 'SKIP' 'Frontend dependency installation (node_modules/ already present)'
    } else {
        if ($null -eq $npm) { throw "npm executable not found ('$NpmPath')." }
        if (Test-Path -LiteralPath (Join-Path $RepoRoot 'package-lock.json')) {
            Invoke-Required 'npm ci' $npm @('ci','--no-audit','--no-fund')
            Write-Step 'PASS' 'Frontend dependencies installed from package-lock.json'
        } else {
            Invoke-Required 'npm install' $npm @('install','--no-audit','--no-fund')
            Write-Step 'PASS' 'Frontend dependencies installed (package-lock.json missing)'
        }
    }

    # 9. Frontend build
    if ($SkipFrontendBuild) {
        Write-Step 'SKIP' 'Frontend build (-SkipFrontendBuild)'
    } else {
        if ($null -eq $npm) { throw "npm executable not found ('$NpmPath')." }
        Invoke-Required 'npm run build' $npm @('run','build')
        Write-Step 'PASS' 'Frontend assets built'
    }

    # 10. Final readiness
    Write-Host '==> Final readiness'
    & $php artisan --version
    & $php artisan about --only=environment
    Write-Step 'PASS' 'Application bootstrap'

    Write-Host ''
    Write-Host 'IKAPI Local Setup Summary'
    Write-Host '-------------------------'
    foreach ($item in $script:Summary) { Write-Host ("{0,-5} {1}" -f $item.Status, $item.Label) }
    Write-Host ''
    Write-Host 'Next:'
    Write-Host '  1. Terminal 1: php artisan serve'
    Write-Host '  2. Terminal 2: npm run dev   (or use the built assets from npm run build)'
    Write-Host '  3. Open http://127.0.0.1:8000'
    if (-not $WithDevelopmentData) {
        Write-Host '  4. Development accounts are not available until you opt in:'
        Write-Host '     set DEVELOPMENT_SEED_PASSWORD and DEVELOPMENT_SEED_ALLOWED_DATABASES in .env,'
        Write-Host '     then rerun: .\scripts\setup-local.ps1 -WithDevelopmentData'
    } else {
        Write-Host '  4. Use a documented account from docs/backend/development-data/04-development-accounts.md'
    }
    Write-Host ''
    Write-Step 'PASS' 'Local setup completed'
    exit 0
} catch {
    Write-Host ''
    Write-Host ("[FAIL] " + $_.Exception.Message) -ForegroundColor Red
    Write-Host 'Setup stopped before completing. Fix the message above and rerun.'
    Write-Host 'Troubleshooting: docs/backend/developer-setup/09-troubleshooting.md'
    exit 1
}
