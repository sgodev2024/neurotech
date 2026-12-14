<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class BankDirectory {
 public static function names(): array {
  $rows=json_decode(file_get_contents(config_path('banks-directory.json')),true,512,JSON_THROW_ON_ERROR);
  $names=array_column($rows,'name','bin');
  foreach(DB::table('banks')->pluck('name','bin') as $bin=>$name)$names[$bin]=$name;
  asort($names,SORT_NATURAL|SORT_FLAG_CASE);return $names;
 }
}
