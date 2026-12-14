<?php
namespace App\Services;
class StorefrontPages {
 public const PAGES=[
 'mua-hang'=>['Chính sách mua hàng','chinh-sach-mua-hang'],
 'thanh-toan'=>['Hướng dẫn thanh toán','huong-dan-thanh-toan'],
 'van-chuyen'=>['Giao hàng và vận chuyển','giao-hang-va-van-chuyen'],
 'bao-hanh'=>['Chính sách bảo hành','chinh-sach-bao-hanh'],
 'doi-tra'=>['Đổi trả và hoàn tiền','doi-tra-va-hoan-tien'],
 'dieu-khoan'=>['Điều khoản sử dụng','dieu-khoan-su-dung'],
 'quyen-rieng-tu'=>['Quyền riêng tư','quyen-rieng-tu'],
 'dai-ly'=>['Chính sách đại lý','chinh-sach-dai-ly'],
 ];
 public static function slug(string $slug):string {
  foreach(self::PAGES as $key=>[$title,$alias])if(in_array($slug,[$key,$alias],true))return $key;
  return ['chinh-sach-giao-hang'=>'van-chuyen','chinh-sach-van-chuyen'=>'van-chuyen','chinh-sach-doi-tra'=>'doi-tra','chinh-sach-bao-mat'=>'quyen-rieng-tu','chinh-sach-bao-mat-thong-tin'=>'quyen-rieng-tu'][$slug]??$slug;
 }
 public static function url(string $slug):string{return rtrim(config('app.frontend_url',config('app.url')),'/').'/chinh-sach/'.self::slug($slug);}
}
