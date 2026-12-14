<?php
namespace App\Services;
use Illuminate\Support\Str;
class ProductImageName
{
 public static function make(string $name,string $extension,string $label=''):string
 {
  $slug=Str::slug($name.($label?' '.$label:'')) ?: 'san-pham';
  $slug=rtrim(substr($slug,0,140),'-');
  return $slug.'-'.bin2hex(random_bytes(4)).'.'.strtolower($extension);
 }
 public static function extension(string $bytes):?string
 {
  return match((new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes)){
   'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif',default=>null,
  };
 }
}
