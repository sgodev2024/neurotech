<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$expected=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);
$errors=[];$counts=[];
foreach($expected as $table=>$count){$actual=Illuminate\Support\Facades\DB::table($table)->count();$counts[$table]=$actual;if($actual!==$count)$errors[$table]=['expected'=>$count,'actual'=>$actual];}
$migrationNames=array_map(fn($p)=>basename($p,'.php'),glob(__DIR__.'/../database/migrations/*.php'));
$applied=Illuminate\Support\Facades\DB::table('migrations')->pluck('migration')->all();
$missing=array_values(array_diff($migrationNames,$applied));
echo json_encode(['passed'=>!$errors&&!$missing,'tableCount'=>count($counts),'rowMismatches'=>$errors,'missingMigrations'=>$missing],JSON_PRETTY_PRINT).PHP_EOL;
exit($errors||$missing?1:0);
