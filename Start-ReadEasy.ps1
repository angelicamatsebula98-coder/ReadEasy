$ErrorActionPreference = 'Stop'
$siteRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$url = 'http://127.0.0.1:8766/'
$php = 'C:\xampp\php\php.exe'
if (-not (Test-Path -LiteralPath $php)) { throw 'PHP was not found in C:\xampp\php. Install or start XAMPP.' }
$process = Get-CimInstance Win32_Process -Filter "name = 'php.exe'" -ErrorAction SilentlyContinue | Where-Object { $_.CommandLine -like '*-S 127.0.0.1:8766*' }
if (-not $process) { Start-Process -FilePath $php -ArgumentList @('-S','127.0.0.1:8766','-t',$siteRoot) -WindowStyle Hidden }
$ready = $false
for ($i=0; $i -lt 30; $i++) { Start-Sleep -Milliseconds 250; try { $response=Invoke-WebRequest -Uri ($url+'app.php') -TimeoutSec 2 -UseBasicParsing; $ready=$response.StatusCode -eq 200 -and $response.Content -match '<title>.*ReadEasy</title>'; if ($ready) { break } } catch {} }
if (-not $ready) { throw 'ReadEasy PHP server did not start. Check XAMPP PHP and port 8766.' }
Start-Process ($url+'app.php')
