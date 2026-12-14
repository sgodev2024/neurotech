<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('local') || config('database.default')!=='mysql' || config('database.connections.mysql.host')!=='db' || config('database.connections.mysql.database')!=='thai_minh_cms')throw new RuntimeException('Local Docker database only.');
$input=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
if(!filter_var($input['email']??'',FILTER_VALIDATE_EMAIL)||strlen($input['password']??'')<20)throw new RuntimeException('Invalid local credentials.');
$existing=App\Models\User::where('email',$input['email'])->first();
if($existing){echo "Local account already exists; no credentials changed.\n";exit(0);}
$user=new App\Models\User();$user->name='Local CMS Administrator';$user->email=$input['email'];$user->password=Illuminate\Support\Facades\Hash::make($input['password']);$user->role_id=1;$user->is_active=true;$user->save();
echo "Created local CMS administrator.\n";
