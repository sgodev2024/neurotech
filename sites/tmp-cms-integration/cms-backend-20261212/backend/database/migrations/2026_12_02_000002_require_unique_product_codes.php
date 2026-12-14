<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('sgo_products')->select('code')->whereNotNull('code')->groupBy('code')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new \RuntimeException('Resolve duplicate product codes before enabling the An Vinh API.');
        }
        Schema::table('sgo_products', fn (Blueprint $t) => $t->unique('code', 'sgo_products_code_unique'));
    }

    public function down(): void
    {
        Schema::table('sgo_products', fn (Blueprint $t) => $t->dropUnique('sgo_products_code_unique'));
    }
};
