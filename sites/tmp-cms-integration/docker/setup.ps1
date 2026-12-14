$ErrorActionPreference='Stop'
$root=Split-Path $PSScriptRoot -Parent
$file=Join-Path $root '.env'
if(Test-Path -LiteralPath $file){Write-Output 'Existing Docker .env preserved.';exit 0}
function New-Secret([int]$length){$bytes=[byte[]]::new($length);[Security.Cryptography.RandomNumberGenerator]::Fill($bytes);return [Convert]::ToBase64String($bytes)}
$appKey='base64:'+(New-Secret 32)
$dbPassword=New-Secret 30
$rootPassword=New-Secret 30
[IO.File]::WriteAllText($file,"APP_KEY=$appKey`nDB_PASSWORD=$dbPassword`nDB_ROOT_PASSWORD=$rootPassword`n")
Write-Output 'Created local Docker secrets. Values were not printed.'
