<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anvinh_rfqs', fn (Blueprint $t) => $t->json('context')->nullable());
        Schema::table('sgo_orders', fn (Blueprint $t) => $t->string('tax_code', 30)->nullable());
        Schema::table('order_product', function (Blueprint $t) {
            $t->string('p_sku')->nullable();
            $t->string('p_unit')->nullable();
            $t->text('p_spec')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_product', fn (Blueprint $t) => $t->dropColumn(['p_sku', 'p_unit', 'p_spec']));
        Schema::table('sgo_orders', fn (Blueprint $t) => $t->dropColumn('tax_code'));
        Schema::table('anvinh_rfqs', fn (Blueprint $t) => $t->dropColumn('context'));
    }
};
