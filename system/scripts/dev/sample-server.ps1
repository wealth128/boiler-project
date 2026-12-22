# Developer tool (documentations/developer/developer-guide.md, "Sample data"). Never used on the server.
# Starts the system at http://127.0.0.1:8000 on patient_census_test with made-up patients, so
# patient_census is not touched. Uses the built files, no debug, and opts its own PHP out of
# Windows power throttling, so the speed is close to the real server. Changes nothing in .env.
#   powershell -ExecutionPolicy Bypass -File scripts\dev\sample-server.ps1          start
#   powershell -ExecutionPolicy Bypass -File scripts\dev\sample-server.ps1 -Fresh   first put the sample data back as new
param([switch]$Fresh, [int]$Port = 8000)

$system = (Resolve-Path "$PSScriptRoot\..\..").Path
Set-Location $system

function Test-Listening([int]$p) { [bool](Get-NetTCPConnection -State Listen -LocalPort $p -ErrorAction SilentlyContinue) }

if (Get-CimInstance Win32_Process -Filter "Name='php.exe'" | Where-Object { $_.CommandLine -match 'artisan"?\s+test|pest|phpunit' }) {
    "The tests are running on this database. Wait until they are done, then start this again."; exit 1
}
if (Test-Listening $Port) { "Port $Port is in use. Stop 'composer run dev' first (Ctrl + C in its window), then start this again."; exit 1 }
if (Test-Path bootstrap\cache\config.php) { "A saved config was found. Run 'php artisan config:clear' first."; exit 1 }
if (Test-Path public\hot) {
    if (Test-Listening 5173) { "The Vite server is still running. Stop 'composer run dev' first, then start this again."; exit 1 }
    Remove-Item public\hot # left over from a stopped Vite server
}
if (-not (Test-Path public\build\manifest.json)) { "Run 'npm run build' first."; exit 1 }

$saved = @{ DB_DATABASE = $env:DB_DATABASE; APP_DEBUG = $env:APP_DEBUG }
$env:DB_DATABASE = 'patient_census_test'
$env:APP_DEBUG = 'false'
$server = $null

try {
    # What Laravel really uses, not only what was asked for.
    $state = (php artisan tinker --execute="echo 'DB=', DB::connection()->getDatabaseName(), ' VISITS=', Schema::hasTable('visits') ? DB::table('visits')->count() : 0;") -join ' '
    if ($state -notmatch 'DB=patient_census_test VISITS=(\d+)') { "Stopped: the test database could not be opened. $state"; exit 1 }

    if ($Fresh -or [int]$Matches[1] -eq 0) {
        "Filling patient_census_test with sample data ..."
        php artisan migrate:fresh --seeder=SampleDataSeeder
        if ($LASTEXITCODE -ne 0) { exit 1 }
    }

    $router = "$system\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
    $server = Start-Process php -ArgumentList '-S', "127.0.0.1:$Port", "`"$router`"" -WorkingDirectory "$system\public" -NoNewWindow -PassThru -RedirectStandardError "$env:TEMP\census-sample-server.log"
    & "$system\scripts\perf\unthrottle.ps1" -ProcessId $server.Id | Out-Null
    ""
    "SAMPLE DATA (patient_census_test): http://127.0.0.1:$Port"
    "Log in with the same admin password as in .env. Stop with Ctrl + C."
    $server.WaitForExit()
} finally {
    if ($server -and -not $server.HasExited) { Stop-Process -Id $server.Id }
    $env:DB_DATABASE = $saved.DB_DATABASE
    $env:APP_DEBUG = $saved.APP_DEBUG
}
