<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ApplicationDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('sgo_config')->updateOrInsert(
            ['id' => 1],
            [
                'company_name' => config('app.name', 'Website CMS'),
                'address' => 'Viet Nam',
                'warehouse' => null,
                'phone' => '0900000000',
                'email' => 'admin@example.com',
                'tax_code' => null,
                'link_fb' => null,
                'link_ig' => null,
                'link_youtube' => null,
                'zalo_number' => null,
                'path' => null,
                'title_seo' => config('app.name', 'Website CMS'),
                'description_seo' => 'Website Website CMS',
                'keywords_seo' => 'website',
                'content' => null,
                'introduct_title' => 'Gioi thieu',
                'introduction' => json_encode([]),
                'icon' => null,
                'support' => json_encode([]),
                'copyright' => 'Copyright ' . date('Y') . ' ' . config('app.name', 'Website CMS'),
                'maintenance_mode' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('config_payments')->updateOrInsert(
            ['id' => 1],
            [
                'type' => 'cod',
                'name' => 'Thanh toan khi nhan hang',
                'published' => false,
                'description' => 'Thanh toan bang tien mat khi nhan hang.',
                'payment_percentage' => 0,
                'bank_code' => null,
                'account_number' => null,
                'account_details' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('config_payments')->updateOrInsert(
            ['id' => 2],
            [
                'type' => 'bacs',
                'name' => 'Chuyen khoan ngan hang',
                'published' => false,
                'description' => 'Chuyen khoan theo thong tin tai khoan sau khi dat hang.',
                'payment_percentage' => 0,
                'bank_code' => null,
                'account_number' => null,
                'account_details' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('config_payments')->updateOrInsert(
            ['id' => 3],
            [
                'type' => 'currency',
                'name' => 'Dat coc online',
                'published' => false,
                'description' => 'Thanh toan dat coc theo ty le cau hinh.',
                'payment_percentage' => 30,
                'bank_code' => null,
                'account_number' => null,
                'account_details' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('banks')->updateOrInsert(
            ['bin' => '970436'],
            [
                'name' => 'Vietcombank',
                'code' => 'VCB',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('province')->updateOrInsert(
            ['province_id' => 1],
            [
                'name' => 'Ha Noi',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('district')->updateOrInsert(
            ['district_id' => 1],
            [
                'province_id' => 1,
                'name' => 'Ba Dinh',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('wards')->updateOrInsert(
            ['wards_id' => 1],
            [
                'district_id' => 1,
                'name' => 'Phuc Xa',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

    }
}
