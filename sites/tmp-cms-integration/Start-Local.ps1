param([string]$PhpPath='C:\laragon\bin\php\php-8.3.28-nts-Win32-vs16-x64\php.exe')
$ErrorActionPreference='Stop'
$frontendPath=Join-Path $PSScriptRoot 'frontend'
if(!(Test-Path -LiteralPath $frontendPath)){$frontendPath=Join-Path $PSScriptRoot '../tmp-vn-nextjs'}
$backendPath=Join-Path $PSScriptRoot 'backend'
if(!(Test-Path -LiteralPath $backendPath)){$backendPath=Join-Path $PSScriptRoot 'cms-backend-20261212/backend'}
$frontendPath=(Resolve-Path -LiteralPath $frontendPath).Path
$backendPath=(Resolve-Path -LiteralPath $backendPath).Path
if(!(Test-Path -LiteralPath $PhpPath)){throw 'PHP executable not found. Supply -PhpPath.'}
if(!(Test-Path -LiteralPath (Join-Path $backendPath 'vendor/autoload.php'))){throw 'Run composer install in backend first.'}
if(!(Test-Path -LiteralPath (Join-Path $backendPath '.env'))){throw 'Configure backend .env and database first. Read INTEGRATION.md.'}
if(!(Test-Path -LiteralPath (Join-Path $frontendPath '.next/BUILD_ID'))){throw 'Run npm run build in frontend first.'}
$runtimePath=Join-Path $PSScriptRoot 'local-runtime'
New-Item -ItemType Directory -Path $runtimePath -Force | Out-Null
$phpIni=Join-Path $backendPath 'local-runtime/php.ini'
$phpArgs=@()
if(Test-Path -LiteralPath $phpIni){$phpArgs+=@('-c',('"'+$phpIni+'"'))}
$phpArgs+=@('-S','127.0.0.1:8080','../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')
$backendReady=$false
try{$r=Invoke-WebRequest 'http://127.0.0.1:8080/api/v1/site-status' -TimeoutSec 3;$backendReady=$r.StatusCode -eq 200}catch{}
if(!$backendReady){Start-Process -FilePath $PhpPath -ArgumentList $phpArgs -WorkingDirectory (Join-Path $backendPath 'public') -WindowStyle Hidden -RedirectStandardOutput (Join-Path $runtimePath 'backend.out.log') -RedirectStandardError (Join-Path $runtimePath 'backend.err.log') -PassThru | Select-Object -ExpandProperty Id | Set-Content (Join-Path $runtimePath 'backend.pid')}
$frontendReady=$false
try{$r=Invoke-WebRequest 'http://localhost:3100/' -TimeoutSec 3;$frontendReady=$r.StatusCode -eq 200}catch{}
if(!$frontendReady){Start-Process -FilePath (Get-Command node).Source -ArgumentList @('node_modules/next/dist/bin/next','start','--hostname','127.0.0.1','--port','3100') -WorkingDirectory $frontendPath -WindowStyle Hidden -RedirectStandardOutput (Join-Path $runtimePath 'frontend.out.log') -RedirectStandardError (Join-Path $runtimePath 'frontend.err.log') -PassThru | Select-Object -ExpandProperty Id | Set-Content (Join-Path $runtimePath 'frontend.pid')}
Write-Output 'Frontend: http://localhost:3100'
Write-Output 'CMS login: http://127.0.0.1:8080/admin/login'
Write-Output ('Local process IDs and logs: '+$runtimePath)
