param([switch]$VerifyCleanBaseline)
$ErrorActionPreference='Stop'
Push-Location (Split-Path $PSScriptRoot -Parent)
try {
 docker compose config --quiet
 if($LASTEXITCODE){throw 'Compose configuration invalid'}
 docker compose up -d --build --wait --wait-timeout 300
 if($LASTEXITCODE){throw 'Docker stack did not become healthy'}
 if($VerifyCleanBaseline){
 docker compose cp docker/verify-database.php backend:/var/www/html/scripts/verify-database.php
 docker compose cp database-package/cms-database-clean-20261212/expected-counts.json backend:/tmp/expected-counts.json
 docker compose exec -T backend php scripts/verify-database.php /tmp/expected-counts.json
 if($LASTEXITCODE){throw 'Database differs from clean baseline. Do not overwrite existing data.'}
 }
 docker compose exec -T --user www-data backend php scripts/docker-local-fixture.php
 if($LASTEXITCODE){throw 'Could not create isolated fixture'}
 $previousOrigin=$env:INTEGRATION_FRONTEND
 try{$env:INTEGRATION_FRONTEND='http://localhost:3118';node ../tmp-vn-nextjs/scripts/check-cms-integration.mjs;if($LASTEXITCODE){throw 'Checkout integration failed'}}finally{$env:INTEGRATION_FRONTEND=$previousOrigin}
 $cms=Invoke-WebRequest 'http://localhost:8088/admin/login'
 if($cms.StatusCode -ne 200 -or !$cms.Content.Contains('password')){throw 'CMS login page unavailable'}
 docker compose ps
 Write-Output 'Docker API/database/checkout smoke checks passed. CMS admin CRUD/upload still requires browser verification.'
} finally {Pop-Location}
