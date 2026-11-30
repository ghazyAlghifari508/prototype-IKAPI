<#
.SYNOPSIS
  Read-only IKAPI development environment checker (B10).

.DESCRIPTION
  Inspects the toolchain, repository, dependencies, environment and database readiness without
  changing any file, database or system setting. Safe to run on a fresh clone before vendor/,
  node_modules/ or .env exist.

.PARAMETER PhpPath
  php executable or command name (default: php).

.PARAMETER ComposerPath
  composer executable, .bat or .phar path (default: composer).

.PARAMETER NodePath
  node executable (default: node).

.PARAMETER NpmPath
  npm executable/.cmd/.ps1 (default: npm).

.PARAMETER MySqlPath
  mysql client (optional; the Laravel PDO connection is the authoritative DB check).

.PARAMETER EnvFile
  Optional explicit .env path (default: <repo>\.env).

.PARAMETER Diagnostic
  Print a redacted support summary after the checks.

.EXITCODE
  0 = ready (warnings allowed), 2 = missing/incompatible prerequisite, 3 = invalid configuration,
  4 = unexpected checker failure.
#>
[CmdletBinding()]
param(
    [string]$PhpPath = 'php',
    [string]$ComposerPath = 'composer',
    [string]$NodePath = 'node',
    [string]$NpmPath = 'npm',
    [string]$MySqlPath = 'mysql',
    [string]$EnvFile = '',
    [switch]$Diagnostic
)

$ErrorActionPreference = 'Stop'

$RepoRoot = Split-Path -Parent $PSScriptRoot
if ([string]::IsNullOrWhiteSpace($EnvFile)) { $EnvFile = Join-Path $RepoRoot '.env' }

$script:PrereqFailures = New-Object System.Collections.ArrayList
$script:ConfigFailures = New-Object System.Collections.ArrayList
$script:Warnings = New-Object System.Collections.ArrayList
$script:Actions = New-Object System.Collections.ArrayList
$script:Checks = New-Object System.Collections.ArrayList

function Write-Result([string]$Status, [string]$Message) {
    Write-Host ("[{0}] {1}" -f $Status, $Message)
    [void]$script:Checks.Add([pscustomobject]@{ Status = $Status; Message = $Message })
}

function Add-Failure([string]$Area, [string]$Message, [string]$Action) {
    Write-Result 'FAIL' $Message
    if ($Area -eq 'config') { [void]$script:ConfigFailures.Add($Message) }
    else { [void]$script:PrereqFailures.Add($Message) }
    if (-not [string]::IsNullOrWhiteSpace($Action)) { [void]$script:Actions.Add($Action) }
}

function Add-Warning([string]$Message, [string]$Action) {
    Write-Result 'WARN' $Message
    [void]$script:Warnings.Add($Message)
    if (-not [string]::IsNullOrWhiteSpace($Action)) { [void]$script:Actions.Add($Action) }
}

function Add-Skip([string]$Message) {
    Write-Result 'SKIP' $Message
}

function Resolve-Tool([string]$Candidate) {
    if ([string]::IsNullOrWhiteSpace($Candidate)) { return $null }
    if (Test-Path -LiteralPath $Candidate) { return (Resolve-Path -LiteralPath $Candidate).Path }
    $cmd = Get-Command -Name $Candidate -ErrorAction SilentlyContinue
    if ($null -ne $cmd) { return $cmd.Source }
    return $null
}

function Invoke-Capture([string]$File, [string[]]$Arguments) {
    # Windows PowerShell 5.1 turns native stderr into ErrorRecords; with the script-wide
    # ErrorActionPreference=Stop that would abort on harmless output (e.g. Composer's PHP banner).
    $previousPreference = $ErrorActionPreference
    $ErrorActionPreference = 'Continue'
    try {
        $output = & $File @Arguments 2>&1
        $code = $LASTEXITCODE
        return [pscustomobject]@{ Output = (($output | Out-String).Trim()); Code = $code }
    } catch {
        return [pscustomobject]@{ Output = $_.Exception.Message; Code = 127 }
    } finally {
        $ErrorActionPreference = $previousPreference
    }
}

function Test-MinVersion([string]$Actual, [string]$Minimum) {
    try {
        $clean = $Actual.Trim().TrimStart('v').Split('-')[0]
        return ([version]$clean -ge [version]$Minimum)
    } catch {
        return $false
    }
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

Write-Host ''
Write-Host 'IKAPI Development Environment Check'
Write-Host '-----------------------------------'

# 1. Repository
if ((Test-Path -LiteralPath (Join-Path $RepoRoot 'composer.json')) -and (Test-Path -LiteralPath (Join-Path $RepoRoot 'artisan'))) {
    Write-Result 'PASS' "Repository root detected: $RepoRoot"
} else {
    Add-Failure 'prereq' "Not an IKAPI repository root: $RepoRoot" 'Open the repository folder that contains composer.json and artisan.'
}

$git = Resolve-Tool 'git'
$branch = 'unknown'
$commit = 'unknown'
if ($null -eq $git) {
    Add-Warning 'Git is not available; branch/commit checks are skipped.' 'Install Git and reopen the terminal.'
} else {
    Write-Result 'PASS' "Git is available: $git"
    $branchResult = Invoke-Capture $git @('branch','--show-current')
    if ($branchResult.Code -eq 0 -and -not [string]::IsNullOrWhiteSpace($branchResult.Output)) { $branch = $branchResult.Output.Trim() }
    $commitResult = Invoke-Capture $git @('rev-parse','--short','HEAD')
    if ($commitResult.Code -eq 0) { $commit = $commitResult.Output.Trim() }
    Write-Result 'PASS' "Current branch: $branch (commit $commit)"
}

# 2. PHP
$php = Resolve-Tool $PhpPath
$phpVersion = ''
if ($null -eq $php) {
    Add-Failure 'prereq' "PHP is not available (tried '$PhpPath')." 'Install PHP 8.4+, add php.exe to PATH, or pass -PhpPath with the full php.exe path.'
} else {
    $phpResult = Invoke-Capture $php @('-r','echo PHP_VERSION;')
    if ($phpResult.Code -ne 0) {
        Add-Failure 'prereq' "PHP could not run ($php)." 'Check the PHP installation and run "php -v" in a terminal.'
    } else {
        $phpVersion = $phpResult.Output.Trim()
        if (Test-MinVersion $phpVersion '8.4.0') {
            Write-Result 'PASS' "PHP version is compatible: $phpVersion"
        } else {
            Add-Failure 'prereq' "PHP $phpVersion is below the required 8.4." 'Install PHP 8.4 (the version required by composer.json) and point PATH/-PhpPath to it.'
        }
    }
}

if ($null -ne $php) {
    $requiredExtensions = @('pdo','pdo_mysql','openssl','mbstring','ctype','fileinfo','tokenizer','xml','dom','filter','hash','iconv','json','libxml','session','pcre')
    $extResult = Invoke-Capture $php @('-m')
    if ($extResult.Code -ne 0) {
        Add-Failure 'prereq' 'Could not list PHP extensions.' 'Run "php -m" and check the PHP CLI configuration.'
    } else {
        $modules = @($extResult.Output -split "`r?`n" | ForEach-Object { $_.Trim().ToLower() })
        $missing = @($requiredExtensions | Where-Object { $modules -notcontains $_ })
        if ($missing.Count -eq 0) {
            Write-Result 'PASS' 'Required PHP extensions are enabled (including pdo_mysql).'
        } else {
            Add-Failure 'prereq' ("Missing PHP extension(s): " + ($missing -join ', ')) 'Enable the extension(s) in the PHP CLI php.ini, then run the checker again.'
        }
    }
}

# Make an explicitly provided PHP usable by wrapper commands (composer.bat/phar)
# without requiring the caller to modify the system PATH.
if ($null -ne $php) {
    $phpDir = Split-Path -Parent $php
    if ($phpDir -and (($env:PATH -split ';') -notcontains $phpDir)) {
        $env:PATH = $phpDir + ';' + $env:PATH
    }
}

# 3. Composer
$composer = Resolve-Tool $ComposerPath
$composerVersion = ''
if ($null -eq $composer) {
    Add-Failure 'prereq' "Composer is not available (tried '$ComposerPath')." 'Install Composer 2 or pass -ComposerPath with composer.phar/composer.bat.'
} else {
    if ($composer -match '\.phar$') {
        if ($null -eq $php) {
            Add-Failure 'prereq' 'Composer is a .phar but PHP is unavailable.' 'Fix PHP first, then rerun the checker.'
        } else {
            $composerResult = Invoke-Capture $php @($composer,'--version')
        }
    } else {
        $composerResult = Invoke-Capture $composer @('--version')
    }
    if ($composerResult.Code -ne 0) {
        Add-Failure 'prereq' 'Composer could not run (it may need PHP on PATH).' 'Run "composer --version" in the same terminal, or pass -PhpPath/-ComposerPath explicitly.'
    } else {
        if ($composerResult.Output -match 'Composer version\s+([0-9]+\.[0-9]+\.[0-9]+)') { $composerVersion = $Matches[1] }
        if ($composerVersion -match '^2\.') {
            Write-Result 'PASS' "Composer version is compatible: $composerVersion"
        } else {
            Add-Failure 'prereq' "Composer 2 is required (found '$composerVersion')." 'Update Composer to version 2.'
        }
    }
}

# 4. Node and npm
$node = Resolve-Tool $NodePath
$nodeVersion = ''
if ($null -eq $node) {
    Add-Failure 'prereq' "Node.js is not available (tried '$NodePath')." 'Install Node.js 20+ LTS, add it to PATH, or pass -NodePath.'
} else {
    $nodeResult = Invoke-Capture $node @('--version')
    if ($nodeResult.Code -ne 0) {
        Add-Failure 'prereq' 'Node.js could not run.' 'Run "node --version" in the same terminal.'
    } else {
        $nodeVersion = $nodeResult.Output.Trim()
        if (Test-MinVersion $nodeVersion '18.0.0') {
            Write-Result 'PASS' "Node.js version is compatible: $nodeVersion"
        } else {
            Add-Failure 'prereq' "Node.js $nodeVersion is too old for Vite 6 (minimum 18)." 'Install Node.js 20 or 22 LTS.'
        }
    }
}

# npm.cmd resolves "node" through PATH; make -NodePath usable the same way as -PhpPath.
if ($null -ne $node) {
    $nodeDir = Split-Path -Parent $node
    if ($nodeDir -and (($env:PATH -split ';') -notcontains $nodeDir)) {
        $env:PATH = $nodeDir + ';' + $env:PATH
    }
}

$npm = Resolve-Tool $NpmPath
if ($npm -ne $null -and $npm -match '\.ps1$') {
    $npmCmd = $npm -replace '\.ps1$','.cmd'
    if (Test-Path -LiteralPath $npmCmd) { $npm = $npmCmd }
}
if ($null -eq $npm) {
    Add-Failure 'prereq' "npm is not available (tried '$NpmPath')." 'Install Node.js (npm is bundled) and reopen the terminal.'
} else {
    $npmResult = Invoke-Capture $npm @('--version')
    if ($npmResult.Code -ne 0) {
        Add-Failure 'prereq' 'npm could not run (PowerShell execution policy or PATH issue).' 'Use npm.cmd, or run "npm --version" in the same terminal.'
    } else {
        Write-Result 'PASS' ("npm version: " + $npmResult.Output.Trim())
    }
}

# 5. Lockfiles and dependencies
foreach ($lock in @('composer.lock','package-lock.json')) {
    if (Test-Path -LiteralPath (Join-Path $RepoRoot $lock)) {
        Write-Result 'PASS' "Lockfile present: $lock"
    } else {
        Add-Failure 'prereq' "Missing lockfile: $lock" 'Use the committed repository; do not regenerate lockfiles as a setup workaround.'
    }
}

$vendorReady = Test-Path -LiteralPath (Join-Path $RepoRoot 'vendor\autoload.php')
$frontendReady = Test-Path -LiteralPath (Join-Path $RepoRoot 'node_modules\vite')
if ($vendorReady) { Write-Result 'PASS' 'PHP dependencies are installed (vendor/).' } else { Add-Warning 'PHP dependencies are not installed (vendor/ missing).' 'Run: composer install' }
if ($frontendReady) { Write-Result 'PASS' 'Frontend dependencies are installed (node_modules/).' } else { Add-Warning 'Frontend dependencies are not installed (node_modules/ missing).' 'Run: npm ci' }

# 6. Environment configuration
$envExists = Test-Path -LiteralPath $EnvFile
$envMap = Read-EnvFile $EnvFile
if (-not $envExists) {
    Add-Warning 'Environment file (.env) is not initialized.' 'Run scripts/setup-local.ps1 or copy .env.example to .env and fill the local database configuration.'
} else {
    Write-Result 'PASS' 'Environment file (.env) exists.'
    if (-not [string]::IsNullOrWhiteSpace($envMap['APP_KEY'])) {
        Write-Result 'PASS' 'APP_KEY is present (value not shown).'
    } else {
        Add-Warning 'APP_KEY is empty.' 'Run: php artisan key:generate (only when APP_KEY is empty)'
    }
}

# 7. Database target + application checks (only when bootstrap is possible)
if (-not $envExists -or -not $vendorReady -or $null -eq $php) {
    Add-Skip 'Database and application checks are skipped until .env, vendor/ and PHP are available.'
} else {
    $dbUrl = [string]$envMap['DB_URL']
    $dbConnection = [string]$envMap['DB_CONNECTION']
    $dbHost = [string]$envMap['DB_HOST']
    $dbName = [string]$envMap['DB_DATABASE']
    $appEnv = [string]$envMap['APP_ENV']

    if ($appEnv -eq 'production') {
        Add-Failure 'config' 'APP_ENV=production is not a local development configuration.' 'Use APP_ENV=local for local setup.'
    }
    if (-not [string]::IsNullOrWhiteSpace($dbUrl)) {
        Add-Failure 'config' 'DB_URL is set; the effective database target is ambiguous.' 'Unset DB_URL and configure DB_HOST/DB_DATABASE explicitly.'
    }
    if ($dbConnection -ne 'mysql') {
        Add-Failure 'config' "DB_CONNECTION must be mysql (found '$dbConnection')." 'Use the shared MySQL configuration.'
    }
    if (@('127.0.0.1','localhost','::1') -notcontains $dbHost) {
        Add-Failure 'config' "DB_HOST must be a local host (found '$dbHost')." 'Use 127.0.0.1 or localhost for local development.'
    }
    if ([string]::IsNullOrWhiteSpace($dbName)) {
        Add-Failure 'config' 'DB_DATABASE is empty.' 'Create/choose a local database and set DB_DATABASE.'
    } elseif ($dbName -match '_test$') {
        Add-Failure 'config' "DB_DATABASE '$dbName' looks like the disposable testing database." 'Use ikapi_marketplace for development; tests force their own _test database.'
    } elseif ($dbName -notlike 'ikapi_marketplace*') {
        Add-Failure 'config' "DB_DATABASE '$dbName' does not follow the ikapi_marketplace convention." 'Use ikapi_marketplace for local development.'
    } else {
        Write-Result 'PASS' "Database target: $dbConnection@$dbHost/$dbName"
    }

    $artisan = Join-Path $RepoRoot 'artisan'
    $appResult = Invoke-Capture $php @($artisan,'--version')
    if ($appResult.Code -eq 0) {
        Write-Result 'PASS' ("Laravel bootstraps: " + $appResult.Output.Trim())
        $dbResult = Invoke-Capture $php @($artisan,'db:show','--no-interaction')
        if ($dbResult.Code -ne 0) {
            Add-Failure 'config' 'Database connection failed.' 'Verify MySQL is running, the database exists and .env credentials are correct.'
        } else {
            Write-Result 'PASS' 'Database connection is reachable.'
            $migrationResult = Invoke-Capture $php @($artisan,'migrate:status','--no-interaction')
            if ($migrationResult.Code -ne 0 -and $migrationResult.Output -match 'Migration table not found') {
                Add-Warning 'No migrations have been applied yet.' 'Run: php artisan migrate'
            } elseif ($migrationResult.Code -ne 0) {
                Add-Failure 'config' 'Migration status could not be read.' 'Run: php artisan migrate:status'
            } elseif ($migrationResult.Output -match 'Pending') {
                Add-Warning 'Pending migrations were detected.' 'Run: php artisan migrate'
            } else {
                Write-Result 'PASS' 'No pending migrations detected.'
            }
        }
    } else {
        Add-Failure 'config' 'Laravel could not bootstrap.' 'Check APP_KEY, .env syntax and PHP dependencies. Run: php artisan --version'
    }
}

# 8. Testing database configuration
$phpunit = Join-Path $RepoRoot 'phpunit.xml'
if (Test-Path -LiteralPath $phpunit) {
    $phpunitText = Get-Content -LiteralPath $phpunit -Raw
    if ($phpunitText -match 'name="DB_DATABASE"[^>]*value="([^"]+)"') {
        $testDb = $Matches[1]
        if ($testDb -match '_test$') {
            Write-Result 'PASS' "Testing database configured as a disposable _test database: $testDb"
        } else {
            Add-Failure 'config' "Testing database '$testDb' is not a dedicated _test database." 'Restore the B4 phpunit.xml database configuration.'
        }
    } else {
        Add-Warning 'Could not read the forced testing database from phpunit.xml.' 'Verify the B4 test isolation configuration.'
    }
} else {
    Add-Failure 'config' 'phpunit.xml is missing.' 'Use the committed repository test configuration.'
}

Write-Host ''
if ($script:PrereqFailures.Count -eq 0 -and $script:ConfigFailures.Count -eq 0) {
    Write-Host 'Result: Setup prerequisites and configuration look ready.'
} elseif ($script:PrereqFailures.Count -gt 0) {
    Write-Host 'Result: Setup prerequisites are not satisfied.'
} else {
    Write-Host 'Result: Configuration or database needs attention.'
}

if ($script:Actions.Count -gt 0) {
    Write-Host ''
    Write-Host 'Next action:'
    $seen = @{}
    foreach ($action in $script:Actions) {
        if (-not $seen.ContainsKey($action)) { Write-Host " - $action"; $seen[$action] = $true }
    }
}

if ($Diagnostic) {
    Write-Host ''
    Write-Host 'IKAPI Local Development Diagnostic'
    Write-Host '---------------------------------'
    Write-Host ("Operating system: " + [System.Environment]::OSVersion.VersionString)
    Write-Host ("PowerShell version: " + $PSVersionTable.PSVersion.ToString())
    Write-Host ("Current branch: " + $branch)
    Write-Host ("Current commit: " + $commit)
    Write-Host ("PHP version: " + $(if ($phpVersion) { $phpVersion } else { 'not available' }))
    Write-Host ("Composer version: " + $(if ($composerVersion) { $composerVersion } else { 'not available' }))
    Write-Host ("Node.js version: " + $(if ($nodeVersion) { $nodeVersion } else { 'not available' }))
    Write-Host ("Environment file exists: " + $(if ($envExists) { 'Yes' } else { 'No' }))
    Write-Host ("APP_KEY present: " + $(if (-not [string]::IsNullOrWhiteSpace($envMap['APP_KEY'])) { 'Yes' } else { 'No' }))
    Write-Host ("PHP dependencies: " + $(if ($vendorReady) { 'installed' } else { 'missing' }))
    Write-Host ("Frontend dependencies: " + $(if ($frontendReady) { 'installed' } else { 'missing' }))
    if ($script:PrereqFailures.Count -gt 0) {
        Write-Host ("Failed step: " + $script:PrereqFailures[0])
    } elseif ($script:ConfigFailures.Count -gt 0) {
        Write-Host ("Failed step: " + $script:ConfigFailures[0])
    } else {
        Write-Host 'Failed step: none'
    }
    Write-Host 'Secrets are not included in this report. Do not paste .env contents or passwords.'
}

if ($script:ConfigFailures.Count -gt 0) { exit 3 }
if ($script:PrereqFailures.Count -gt 0) { exit 2 }
exit 0
